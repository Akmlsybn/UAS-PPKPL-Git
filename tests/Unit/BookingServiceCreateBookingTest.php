<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Repositories\BookingRepository;
use App\Services\BookingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class BookingServiceCreateBookingTest extends TestCase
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
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_create_booking_throws_exception_when_seat_not_available(): void
    {
        $repository = Mockery::mock(BookingRepository::class);
        $service = new BookingService($repository);

        $data = [
            'flight_schedule_id' => 1,
            'customer_email' => 'user@example.com',
            'passengers' => [
                [
                    'name' => 'Budi',
                    'id_number' => '1234567890123456',
                    'seat_class' => 'economy',
                ],
            ],
        ];

        $repository->shouldReceive('checkSeatAvailability')
            ->once()
            ->with(1, 'economy', 1)
            ->andReturn(false);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('kursi economy tidak tersedia');

        $service->createBooking($data);
    }

    public function test_create_booking_returns_booking_when_data_valid_and_seat_available(): void
    {
        $repository = Mockery::mock(BookingRepository::class);
        $service = new BookingService($repository);

        $data = [
            'flight_schedule_id' => 1,
            'customer_email' => 'user@example.com',
            'passengers' => [
                [
                    'name' => 'Siti',
                    'id_number' => '1234567890123456',
                    'seat_class' => 'economy',
                ],
            ],
            'ancillary_services' => ['seat_selection'],
        ];

        $repository->shouldReceive('checkSeatAvailability')
            ->once()
            ->with(1, 'economy', 1)
            ->andReturn(true);

        $repository->shouldReceive('getSeatClassDetails')
            ->once()
            ->with(1, 'economy')
            ->andReturn((object) ['class_price' => 1000000]);

        $repository->shouldReceive('createBookingWithPassengers')
            ->once()
            ->withArgs(function (array $bookingData, array $passengersData) {
                return $bookingData['flight_schedule_id'] === 1
                    && $bookingData['total_passengers'] === 1
                    && $bookingData['customer_email'] === 'user@example.com'
                    && $bookingData['status'] === 'pending'
                    && is_string($bookingData['booking_code'])
                    && $bookingData['total_price'] === 1025000.0
                    && count($passengersData) === 1;
            })
            ->andReturn(new Booking([
                'flight_schedule_id' => 1,
                'booking_code' => 'BKTEST1234',
                'customer_email' => 'user@example.com',
                'total_passengers' => 1,
                'status' => 'pending',
                'total_price' => 1025000.0,
            ]));

        $booking = $service->createBooking($data);

        $this->assertInstanceOf(Booking::class, $booking);
        $this->assertSame('BKTEST1234', $booking->booking_code);
    }

    public function test_create_booking_throws_validation_exception_when_passengers_empty(): void
    {
        $repository = Mockery::mock(BookingRepository::class);
        $service = new BookingService($repository);

        $data = [
            'flight_schedule_id' => 1,
            'customer_email' => 'user@example.com',
            'passengers' => [],
        ];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('passengers harus berupa array dan tidak boleh kosong');

        $service->createBooking($data);
    }
}
