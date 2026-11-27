<?php

namespace App\Jobs;

use App\Support\Sms;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Sent with SendSms::dispatchAfterResponse(...) so the user's request is not slowed
 * down and no queue worker is needed. Move to ShouldQueue later if volume grows.
 */
class SendSms
{
    use Dispatchable;

    public function __construct(public string $phone, public string $message) {}

    public function handle(): void
    {
        Sms::send($this->phone, $this->message);
    }
}
