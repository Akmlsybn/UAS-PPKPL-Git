<?php

namespace Database\Seeders;

use App\Models\Airline;
use App\Models\Airport;
use App\Models\FlightSchedule;
use App\Models\FlightSeatClass;
use App\Models\Route;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;

class FlightSeeder extends Seeder
{
    public function run(): void
    {
        // Mantra sakti: Matikan penjagaan $fillable sementara khusus proses Seeding
        Model::unguard();

        $cgk = Airport::query()->firstOrCreate(['airport_code' => 'CGK'], [
            'airport_name' => 'Soekarno-Hatta International Airport',
            'city_name' => 'Jakarta',
            'country_name' => 'Indonesia',
        ]);

        $dps = Airport::query()->firstOrCreate(['airport_code' => 'DPS'], [
            'airport_name' => 'I Gusti Ngurah Rai International Airport',
            'city_name' => 'Denpasar',
            'country_name' => 'Indonesia',
        ]);

        $sub = Airport::query()->firstOrCreate(['airport_code' => 'SUB'], [
            'airport_name' => 'Juanda International Airport',
            'city_name' => 'Surabaya',
            'country_name' => 'Indonesia',
        ]);

        $airlines = [
            Airline::query()->firstOrCreate(['airline_code' => 'GA'], ['airline_name' => 'Garuda Indonesia']),
            Airline::query()->firstOrCreate(['airline_code' => 'QZ'], ['airline_name' => 'AirAsia Indonesia']),
            Airline::query()->firstOrCreate(['airline_code' => 'ID'], ['airline_name' => 'Batik Air']),
            Airline::query()->firstOrCreate(['airline_code' => 'QG'], ['airline_name' => 'Citilink Indonesia']),
            Airline::query()->firstOrCreate(['airline_code' => 'JT'], ['airline_name' => 'Lion Air']),
        ];

        $routes = [
            'CGK-SUB' => Route::query()->firstOrCreate(['route_code' => 'CGK-SUB'], ['origin_id' => $cgk->id, 'destination_id' => $sub->id, 'distance_km' => 690]),
            'CGK-DPS' => Route::query()->firstOrCreate(['route_code' => 'CGK-DPS'], ['origin_id' => $cgk->id, 'destination_id' => $dps->id, 'distance_km' => 980]),
            'SUB-CGK' => Route::query()->firstOrCreate(['route_code' => 'SUB-CGK'], ['origin_id' => $sub->id, 'destination_id' => $cgk->id, 'distance_km' => 690]),
            'SUB-DPS' => Route::query()->firstOrCreate(['route_code' => 'SUB-DPS'], ['origin_id' => $sub->id, 'destination_id' => $dps->id, 'distance_km' => 410]),
            'DPS-CGK' => Route::query()->firstOrCreate(['route_code' => 'DPS-CGK'], ['origin_id' => $dps->id, 'destination_id' => $cgk->id, 'distance_km' => 980]),
            'DPS-SUB' => Route::query()->firstOrCreate(['route_code' => 'DPS-SUB'], ['origin_id' => $dps->id, 'destination_id' => $sub->id, 'distance_km' => 410]),
        ];

        $routeConfigs = [
            'CGK-SUB' => ['origin' => 'CGK', 'dest' => 'SUB', 'price' => 760000, 'dur' => 95],
            'CGK-DPS' => ['origin' => 'CGK', 'dest' => 'DPS', 'price' => 1680000, 'dur' => 155],
            'SUB-CGK' => ['origin' => 'SUB', 'dest' => 'CGK', 'price' => 740000, 'dur' => 95],
            'SUB-DPS' => ['origin' => 'SUB', 'dest' => 'DPS', 'price' => 940000, 'dur' => 80],
            'DPS-CGK' => ['origin' => 'DPS', 'dest' => 'CGK', 'price' => 1710000, 'dur' => 155],
            'DPS-SUB' => ['origin' => 'DPS', 'dest' => 'SUB', 'price' => 980000, 'dur' => 80],
        ];

        $statusCycle = ['scheduled', 'scheduled', 'boarding', 'scheduled'];
        
        // Kunci utamanya: Mulai dari HARI INI
        $baseDate = Carbon::today(); 
        $slots = ['08:00', '13:30', '19:15'];
        $flightCounter = 101;

        foreach ($routeConfigs as $code => $cfg) {
            $route = $routes[$code];

            for ($d = 0; $d < 8; $d++) { // Stok tiket 5 hari ke depan
                $dateStr = $baseDate->copy()->addDays($d)->toDateString();

                foreach ($slots as $sIdx => $timeStr) {
                    $airline = $airlines[$flightCounter % count($airlines)];
                    $fNum = sprintf('%s-%03d', $airline->airline_code, $flightCounter);

                    $depAt = Carbon::createFromFormat('Y-m-d H:i', "$dateStr $timeStr");
                    $arrAt = $depAt->copy()->addMinutes($cfg['dur']);
                    $finalPrice = $cfg['price'] + ($d * 25000);

                    $schedule = FlightSchedule::query()->updateOrCreate(
                        ['flight_number' => $fNum, 'departure_date' => $dateStr],
                        [
                            'airline_id' => $airline->id,
                            'route_id' => $route->id,
                            'origin' => $cfg['origin'],
                            'destination' => $cfg['dest'],
                            'departure_time' => $depAt->toTimeString(),
                            'arrival_time' => $arrAt->toTimeString(),
                            'base_price' => $finalPrice,
                            'flight_status' => $statusCycle[($d + $sIdx) % count($statusCycle)],
                        ]
                    );

                    $classes = [
                        'economy' => ['seat_capacity' => 180, 'available_seats' => 150, 'class_price' => $finalPrice],
                        'business' => ['seat_capacity' => 24, 'available_seats' => 20, 'class_price' => round($finalPrice * 2.5)],
                        'first_class' => ['seat_capacity' => 8, 'available_seats' => 5, 'class_price' => round($finalPrice * 4.0)],
                    ];

                    foreach ($classes as $cName => $cVal) {
                        FlightSeatClass::query()->updateOrCreate(
                            ['flight_schedule_id' => $schedule->id, 'seat_class' => $cName],
                            $cVal
                        );
                    }

                    $flightCounter++;
                }
            }
        }
    }
}