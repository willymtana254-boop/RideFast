<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rider extends Model
{
    protected $fillable = [
        'user_id', 'national_id', 'national_id_hash', 'plate', 'model', 'county', 'town', 'stage',
        'experience_years', 'rate_per_km', 'services', 'bio', 'status',
        'accepts_mpesa', 'spare_helmet', 'is_active', 'last_active_at',
        'lat', 'lng', 'location_updated_at', 'sms_alerts',
    ];

    protected $hidden = ['national_id', 'national_id_hash'];

    protected function casts(): array
    {
        return [
            'national_id'    => 'encrypted',
            'services'       => 'array',
            'accepts_mpesa'  => 'boolean',
            'spare_helmet'   => 'boolean',
            'is_active'      => 'boolean',
            'sms_alerts'     => 'boolean',
            'verified_at'    => 'datetime',
            'last_active_at' => 'datetime',
            'rating_avg'     => 'float',
            'lat'            => 'float',
            'lng'            => 'float',
            'location_updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }

    /** Recalculate the cached average from visible (not hidden) reviews. */
    public function refreshRating(): void
    {
        $stats = $this->reviews()->where('is_hidden', false)
            ->selectRaw('count(*) as c, avg(rating) as a')->first();

        $this->forceFill([
            'rating_count' => (int) $stats->c,
            'rating_avg'   => $stats->c ? round((float) $stats->a, 2) : null,
        ])->save();
    }

    public function scopeListed(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->when(config('ridefast.require_phone_verification'),
                fn ($q) => $q->whereHas('user', fn ($u) => $u->whereNotNull('phone_verified_at')));
    }

    /** "available" only counts if the rider has checked in recently. */
    public function scopeAvailableNow(Builder $q): Builder
    {
        return $q->where('status', 'available')
                 ->where('last_active_at', '>=', now()->subHours(config('ridefast.stale_hours')));
    }

    public function getLiveStatusAttribute(): string
    {
        if ($this->status === 'available'
            && (! $this->last_active_at
                || $this->last_active_at->lt(now()->subHours(config('ridefast.stale_hours'))))) {
            return 'offline';
        }
        return $this->status;
    }

    public function getIsVerifiedAttribute(): bool
    {
        return $this->verified_at !== null;
    }

    public function getWhatsappUrlAttribute(): string
    {
        $text = rawurlencode("Hi {$this->user->name}, I found you on RideFast.");
        return "https://wa.me/{$this->user->phone}?text={$text}";
    }

    public function touchActive(): void
    {
        $this->forceFill(['last_active_at' => now()])->save();
    }
}
