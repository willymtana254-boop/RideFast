<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Sms
{
    public static function driver(): string
    {
        return config('ridefast.sms.driver', 'log');
    }

    /** $phone is 2547XXXXXXXX. Returns true if the provider accepted the message. */
    public static function send(string $phone, string $message): bool
    {
        if (self::driver() !== 'africastalking') {
            Log::info("[SMS to +{$phone}] {$message}");
            return true;
        }

        $c = config('ridefast.sms');
        $base = $c['sandbox'] ? 'https://api.sandbox.africastalking.com' : 'https://api.africastalking.com';

        $payload = ['username' => $c['username'], 'to' => '+'.$phone, 'message' => $message];
        if (! empty($c['sender_id'])) {
            $payload['from'] = $c['sender_id'];
        }

        try {
            $res = Http::asForm()
                ->withHeaders(['apiKey' => (string) $c['api_key'], 'Accept' => 'application/json'])
                ->timeout(15)
                ->post($base.'/version1/messaging', $payload);

            $status = (int) $res->json('SMSMessageData.Recipients.0.statusCode', 0);
            $ok = $res->successful() && in_array($status, [100, 101, 102], true);

            if (! $ok) {
                Log::warning('SMS failed', ['to' => $phone, 'http' => $res->status(), 'body' => $res->body()]);
            }
            return $ok;
        } catch (\Throwable $e) {
            Log::error('SMS exception: '.$e->getMessage(), ['to' => $phone]);
            return false;
        }
    }
}
