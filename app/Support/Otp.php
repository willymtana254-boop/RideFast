<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class Otp
{
    private const TTL_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;

    /** @return array{ok: bool, error: ?string, dev: ?string} */
    public static function send(string $phone): array
    {
        $ip = request()->ip();

        if (Cache::has("otp-cool:$phone")) {
            return self::fail('Please wait a minute before asking for another code.');
        }
        if (RateLimiter::tooManyAttempts("otp-phone:$phone", 3) || RateLimiter::tooManyAttempts("otp-ip:$ip", 10)) {
            return self::fail('Too many code requests. Please try again later.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put("otp:$phone", [
            'h' => hash_hmac('sha256', $code, config('app.key')),
            'a' => 0,
            'exp' => now()->addMinutes(self::TTL_MINUTES)->timestamp,
        ], now()->addMinutes(self::TTL_MINUTES));

        RateLimiter::hit("otp-phone:$phone", 600);
        RateLimiter::hit("otp-ip:$ip", 3600);
        Cache::put("otp-cool:$phone", 1, 60);

        $sent = Sms::send($phone, "Your RideFast code is {$code}. It expires in ".self::TTL_MINUTES.' minutes. Do not share it.');

        if (! $sent) {
            Cache::forget("otp:$phone");
            Cache::forget("otp-cool:$phone");
            return self::fail('We could not send the SMS. Check the number and try again.');
        }

        // Only in local development with the log driver: show the code on screen
        $dev = (Sms::driver() === 'log' && app()->isLocal()) ? $code : null;

        return ['ok' => true, 'error' => null, 'dev' => $dev];
    }

    public static function check(string $phone, string $code): bool
    {
        $key = "otp:$phone";
        $data = Cache::get($key);

        if (! $data || $data['exp'] < now()->timestamp) {
            Cache::forget($key);
            return false;
        }

        if ($data['a'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);
            return false;
        }

        if (hash_equals($data['h'], hash_hmac('sha256', $code, config('app.key')))) {
            Cache::forget($key);
            return true;
        }

        $data['a']++;
        Cache::put($key, $data, \Carbon\Carbon::createFromTimestamp($data['exp']));
        return false;
    }

    private static function fail(string $msg): array
    {
        return ['ok' => false, 'error' => $msg, 'dev' => null];
    }
}
