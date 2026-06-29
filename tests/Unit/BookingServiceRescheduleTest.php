<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\FlightSchedule;
use App\Models\Passenger;
use App\Models\Ticket;
use App\Repositories\BookingRepository;
use App\Services\BookingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class BookingServiceRescheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::dropIfExists('bookings');
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code')->unique();
            $table->string('status');
            $table->integer('flight_schedule_id');
            $table->integer('total_passengers');
            $table->decimal('total_price', 12, 2);
            $table->json('ancillary_services')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_reschedule_throws_exception_when_booking_not_found(): void
    {
        $repository = Mockery::mock(BookingRepository::class);
        $service = new BookingService($repository);

        $repository->shouldReceive('getBookingWithRelations')
            ->once()
            ->with(1)
            ->andReturn(null);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Booking tidak ditemukan');

        $service->rescheduleBooking(1, 2);
    }

    public function test_reschedule_throws_exception_when_booking_not_paid(): void
    {
        $repository = Mockery::mock(BookingRepository::class);
        $service = new BookingService($repository);

        $booking = new Booking([
            'id' => 1,
            'status' => 'pending',
        ]);

        $repository->shouldReceive('getBookingWithRelations')
            ->once()
            ->with(1)
            ->andReturn($booking);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Hanya booking yang telah dibayar yang dapat di-reschedule');

        $service->rescheduleBooking(1, 2);
    }

    public function test_reschedule_throws_exception_when_flight_already_departed(): void
    {
        $repository = Mockery::mock(BookingRepository::class);
        $service = new BookingService($repository);

        $oldFlight = new FlightSchedule([
            'departure_date' => Carbon::now()->subDays(1),
            'departure_time' => '10:00:00',
        ]);

        $booking = new Booking([
            'id' => 1,
            'status' => 'paid',
            'flight_schedule_id' => 1,
        ]);
        $booking->setRelation('flightSchedule', $oldFlight);

        $repository->shouldReceive('getBookingWithRelations')
            ->once()
            ->with(1)
            ->andReturn($booking);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Tidak dapat melakukan reschedule karena penerbangan asli sudah berangkat atau terlewat');

        $service->rescheduleBooking(1, 2);
    }

    public function test_reschedule_throws_exception_when_seats_not_available_on_new_flight(): void
    {
        $repository = Mockery::mock(BookingRepository::class);
        $service = new BookingService($repository);

        $oldFlight = new FlightSchedule([
            'departure_date' => Carbon::now()->addDays(2),
            'departure_time' => '10:00:00',
        ]);

        $booking = new Booking([
            'id' => 1,
            'status' => 'paid',
            'flight_schedule_id' => 1,
            'total_passengers' => 2,
        ]);
        $booking->setRelation('flightSchedule', $oldFlight);

        $passenger = new Passenger(['seat_class' => 'economy']);
        $booking->setRelation('passengers', collect([$passenger]));

        $repository->shouldReceive('getBookingWithRelations')
            ->once()
            ->with(1)
            ->andReturn($booking);

        $repository->shouldReceive('checkSeatAvailability')
            ->once()
            ->with(2, 'economy', 2)
            ->andReturn(false);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('kursi economy tidak tersedia');

        $service->rescheduleBooking(1, 2);
    }

    public function test_reschedule_succeeds_when_all_conditions_met(): void
    {
        $repository = Mockery::mock(BookingRepository::class);
        $service = new BookingService($repository);

        $oldFlight = new FlightSchedule([
            'departure_date' => Carbon::now()->addDays(2),
            'departure_time' => '10:00:00',
        ]);

        $booking = new Booking([
            'id' => 1,
            'status' => 'paid',
            'flight_schedule_id' => 1,
            'total_passengers' => 1,
            'ancillary_services' => [],
        ]);
        $booking->setRelation('flightSchedule', $oldFlight);

        $passenger = new Passenger(['seat_class' => 'economy']);
        $booking->setRelation('passengers', collect([$passenger]));

        $repository->shouldReceive('getBookingWithRelations')
            ->once()
            ->with(1)
            ->andReturn($booking);

        $repository->shouldReceive('checkSeatAvailability')
            ->once()
            ->with(2, 'economy', 1)
            ->andReturn(true);

        $repository->shouldReceive('getSeatClassDetails')
            ->once()
            ->with(2, 'economy')
            ->andReturn((object) ['class_price' => 1500000]);

        $repository->shouldReceive('rescheduleBookingInTransaction')
            ->once()
            ->withArgs(function ($b, $newSchedId, $newPrice, $seatCls, $paxCount, $newSeats) use ($booking) {
                return $b->id === $booking->id
                    && $newSchedId === 2
                    && $newPrice === 1500000.0
                    && $seatCls === 'economy'
                    && $paxCount === 1
                    && is_array($newSeats);
            })
            ->andReturn($booking);

        $result = $service->rescheduleBooking(1, 2);
        $this->assertSame($booking, $result);
    }
}
