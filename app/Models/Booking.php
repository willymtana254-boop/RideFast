<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'rider_id', 'passenger_name', 'passenger_phone', 'pickup', 'dropoff',
        'distance_km', 'estimated_fare', 'note', 'status',
        'accepted_at', 'completed_at', 'rating_token',
    ];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function rider(): BelongsTo { return $this->belongsTo(Rider::class); }
    public function review(): HasOne { return $this->hasOne(Review::class); }

    public function getRatingWhatsappUrlAttribute(): string
    {
        $text = rawurlencode("Thanks for riding with {$this->rider->user->name}! Please rate your trip (10 seconds): ".route('rate', $this->rating_token));
        return "https://wa.me/{$this->passenger_phone}?text={$text}";
    }

    public function getWhatsappUrlAttribute(): string
    {
        $text = rawurlencode("Hi {$this->passenger_name}, this is your RideFast rider. I got your request from {$this->pickup}.");
        return "https://wa.me/{$this->passenger_phone}?text={$text}";
    }
}
