<?php

use App\Models\Rider;
use App\Support\Sms;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// Riders who forgot to go offline stop showing as "available"
Schedule::call(fn () => Rider::where('status', 'available')
    ->where('last_active_at', '<', now()->subHours(config('ridefast.stale_hours')))
    ->update(['status' => 'offline']))->hourly()->name('riders-expire-stale');

// Daily nudge to active riders whose location is out of date
Schedule::call(function () {
    Rider::listed()->with('user')
        ->where('sms_alerts', true)
        ->where('status', 'available')
        ->where('last_active_at', '>=', now()->subHours(config('ridefast.stale_hours')))
        ->where(fn ($q) => $q->whereNull('location_updated_at')
            ->orWhere('location_updated_at', '<', now()->subHours(config('ridefast.location_stale_hours'))))
        ->each(function (Rider $r) {
            if (Cache::add('sms-loc:'.$r->id, 1, now()->addDay())) {
                Sms::send($r->user->phone, 'RideFast: your location is out of date, so nearby passengers cannot find you. Open '.url('/dashboard').' and tap Update my location.');
            }
        });
})->hourly()->name('riders-location-reminder');
