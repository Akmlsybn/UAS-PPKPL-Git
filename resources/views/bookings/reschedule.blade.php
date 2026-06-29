@extends('layouts.app')

@section('title', 'Reschedule Flight')

@section('content')
    <div class="mx-auto max-w-4xl space-y-8">
        <header class="space-y-2">
            <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">Reschedule Flight Schedule</h1>
            <p class="text-sm text-slate-400">Choose a new schedule for your booking <strong>{{ $booking->booking_code }}</strong>.</p>
        </header>

        @if ($errors->has('reschedule'))
            <div class="rounded-xl border border-red-500/20 bg-red-500/10 p-4 text-sm text-red-400">
                {{ $errors->first('reschedule') }}
            </div>
        @endif

        <section class="rounded-2xl border border-white/10 bg-slate-900/60 p-6 shadow-xl shadow-black/30 backdrop-blur-sm sm:p-7">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-sky-300 mb-4">Original Flight Details</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs uppercase tracking-wider text-slate-500">Flight</p>
                    <p class="mt-1 font-medium text-white">{{ $booking->flightSchedule->flight_number }}</p>
                    <p class="text-sm text-slate-400">{{ $booking->flightSchedule->airline?->airline_name ?? 'Airline Unavailable' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider text-slate-500">Route</p>
                    <p class="mt-1 font-medium text-white">{{ $booking->flightSchedule->origin }} → {{ $booking->flightSchedule->destination }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider text-slate-500">Departure Time</p>
                    <p class="mt-1 font-medium text-white">{{ optional($booking->flightSchedule->departure_date)->format('d M Y') }} {{ \Illuminate\Support\Str::substr((string) $booking->flightSchedule->departure_time, 0, 5) }}</p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-white/10 bg-slate-900/60 p-6 shadow-xl shadow-black/30 backdrop-blur-sm sm:p-7">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-sky-300 mb-4">Available Schedules for Reschedule</h2>

            @if ($alternativeSchedules->isEmpty())
                <div class="text-center py-8">
                    <p class="text-slate-400">No alternative flight schedules are currently available for this route.</p>
                </div>
            @else
                <form action="{{ url('/bookings/' . $booking->id . '/reschedule') }}" method="POST" class="space-y-6">
                    @csrf
                    <div class="space-y-3">
                        @foreach ($alternativeSchedules as $schedule)
                            @php
                                $seatClass = optional($booking->passengers->first())->seat_class ?? 'economy';
                                $classDetail = $schedule->seatClasses->firstWhere('seat_class', $seatClass);
                                $price = $classDetail ? $classDetail->class_price : $schedule->base_price;
                            @endphp
                            <label class="relative block cursor-pointer rounded-xl border border-white/10 bg-slate-950/40 p-4 hover:border-sky-500/40 transition">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-4">
                                        <input type="radio" id="schedule-{{ $schedule->id }}" name="new_flight_schedule_id" value="{{ $schedule->id }}" required class="h-4 w-4 border-slate-300 text-sky-600 focus:ring-sky-500 bg-slate-900">
                                        <div>
                                            <span class="font-bold text-white">{{ $schedule->flight_number }}</span>
                                            <span class="text-xs text-slate-500 ml-2">({{ $schedule->airline?->airline_name }})</span>
                                            <div class="text-sm text-slate-400 mt-1">
                                                {{ optional($schedule->departure_date)->format('d M Y') }} at {{ \Illuminate\Support\Str::substr((string) $schedule->departure_time, 0, 5) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs text-slate-500 uppercase tracking-wider">Estimated Total Price</div>
                                        <div class="text-lg font-bold text-white">IDR {{ number_format((float)$price * $booking->total_passengers, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-between pt-4 border-t border-white/10">
                        <a href="{{ route('bookings.success', ['booking' => $booking->id]) }}" id="reschedule-back-btn" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/10 bg-white/5 px-5 py-3 text-sm font-medium text-slate-200 transition hover:border-sky-500/40 hover:bg-sky-500/10 hover:text-white">
                            Back
                        </a>
                        <button type="submit" id="confirm-reschedule-btn" class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-sky-500 to-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/20 transition hover:from-sky-400 hover:to-indigo-500 hover:shadow-sky-500/35">
                            Confirm Reschedule
                        </button>
                    </div>

                </form>
            @endif
        </section>
    </div>
@endsection
