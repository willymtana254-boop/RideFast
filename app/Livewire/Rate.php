<?php

namespace App\Livewire;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Rate extends Component
{
    public string $token = '';
    public int $rating = 0;
    public string $comment = '';
    public bool $done = false;

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->booking; // 404 if the link is invalid
    }

    #[Computed]
    public function booking(): Booking
    {
        return Booking::with('rider.user', 'review')
            ->where('rating_token', $this->token)
            ->where('status', 'completed')
            ->firstOrFail();
    }

    #[Computed]
    public function expired(): bool
    {
        $b = $this->booking;
        return ! $b->completed_at
            || $b->completed_at->lt(now()->subDays(config('ridefast.rating_link_days')));
    }

    public function submit(): void
    {
        $b = $this->booking;

        if ($b->review || $this->expired) {
            return;
        }

        $this->validate([
            'rating'  => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:300',
        ], ['rating.between' => 'Please tap a star rating.', 'rating.required' => 'Please tap a star rating.']);

        $key = 'rate:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('rating', 'Too many ratings from this connection. Try again later.');
            return;
        }

        // One rating per passenger per rider per week: blocks repeat/fake ratings
        $recent = Review::where('rider_id', $b->rider_id)
            ->where('created_at', '>=', now()->subDays(7))
            ->whereHas('booking', fn ($q) => $q->where('passenger_phone', $b->passenger_phone))
            ->exists();

        if ($recent) {
            $this->addError('rating', 'You already rated this rider recently. Thank you!');
            return;
        }

        RateLimiter::hit($key, 3600);

        DB::transaction(function () use ($b) {
            Review::create([
                'booking_id' => $b->id,
                'rider_id'   => $b->rider_id,
                'rating'     => $this->rating,
                'comment'    => trim($this->comment) ?: null,
                'reviewer'   => mb_substr(strtok($b->passenger_name, ' ') ?: 'Passenger', 0, 40),
            ]);
            $b->rider->refreshRating();
        });

        $this->done = true;
        unset($this->booking);
    }

    public function render()
    {
        return view('livewire.rate');
    }
}
