<?php

namespace App\Livewire;

use App\Jobs\SendSms;
use App\Models\Booking;
use App\Models\Rider;
use App\Support\Geo;
use App\Support\Phone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Directory extends Component
{
    use WithPagination;

    public function paginationView() { return 'pagination.ridefast'; }

    #[Url(as: 'q', except: '')] public string $search = '';
    #[Url(except: '')] public string $county = '';
    #[Url(except: 'all')] public string $filter = 'all';      // all | available | on_trip
    #[Url(except: false)] public bool $verifiedOnly = false;

    // Passenger's location: kept in the page only, never stored. ~110 m precision.
    public ?float $myLat = null;
    public ?float $myLng = null;
    public int $radius = 10;

    public ?int $selectedId = null;

    public string $passenger_name = '';
    public string $passenger_phone = '';
    public string $pickup = '';
    public string $dropoff = '';
    public ?string $distance_km = null;
    public string $note = '';

    public function updated($name): void
    {
        if (in_array($name, ['search', 'county', 'filter', 'verifiedOnly'])) {
            $this->resetPage();
        }
    }

    public function setMyLocation(float $lat, float $lng): void
    {
        if (! Geo::inKenya($lat, $lng)) {
            $this->dispatch('toast', message: 'Your location looks to be outside Kenya.');
            return;
        }
        $this->myLat = round($lat, 3);
        $this->myLng = round($lng, 3);
        $this->resetPage();
    }

    public function clearMyLocation(): void
    {
        $this->myLat = null;
        $this->myLng = null;
    }

    public function openRider(int $id): void
    {
        $this->selectedId = $id;
        $this->resetErrorBag();
    }

    public function closeRider(): void
    {
        $this->selectedId = null;
        $this->resetErrorBag();
    }

    #[Computed]
    public function selected(): ?Rider
    {
        return $this->selectedId
            ? Rider::listed()->with('user')->find($this->selectedId)
            : null;
    }

    #[Computed]
    public function reviews()
    {
        return $this->selected
            ? $this->selected->reviews()->where('is_hidden', false)->latest()->limit(5)->get()
            : collect();
    }

    #[Computed]
    public function estimatedFare(): ?int
    {
        if (! $this->selected || ! is_numeric($this->distance_km) || (float) $this->distance_km <= 0) {
            return null;
        }
        return (int) round(((float) $this->distance_km) * $this->selected->rate_per_km);
    }

    public function requestRide(): void
    {
        $rider = $this->selected;
        abort_unless($rider, 404);

        $this->validate([
            'passenger_name'  => 'required|string|min:2|max:80',
            'passenger_phone' => 'required',
            'pickup'          => 'required|string|max:120',
            'dropoff'         => 'nullable|string|max:120',
            'distance_km'     => 'nullable|numeric|min:0.1|max:200',
            'note'            => 'nullable|string|max:255',
        ]);

        $phone = Phone::normalize($this->passenger_phone);
        if (! $phone) {
            $this->addError('passenger_phone', 'Enter a valid Safaricom/Airtel number, e.g. 0712 345 678.');
            return;
        }

        if ($rider->live_status !== 'available') {
            $this->addError('pickup', 'This rider is no longer available. Please pick another rider.');
            return;
        }

        $key = 'ride-request:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('pickup', 'Too many requests. Please wait a few minutes.');
            return;
        }
        RateLimiter::hit($key, 600);

        $booking = Booking::create([
            'rider_id'        => $rider->id,
            'passenger_name'  => $this->passenger_name,
            'passenger_phone' => $phone,
            'pickup'          => $this->pickup,
            'dropoff'         => $this->dropoff ?: null,
            'distance_km'     => is_numeric($this->distance_km) ? $this->distance_km : null,
            'estimated_fare'  => $this->estimatedFare,
            'note'            => $this->note ?: null,
        ]);

        $this->reset(['passenger_name', 'passenger_phone', 'pickup', 'dropoff', 'distance_km', 'note', 'selectedId']);
        // Text the rider (max one alert a minute per rider, so nobody can spam them)
        if ($rider->sms_alerts && Cache::add('sms-alert:'.$rider->id, 1, 60)) {
            SendSms::dispatchAfterResponse(
                $rider->user->phone,
                "RideFast: {$booking->passenger_name} needs a ride from ".Str::limit($booking->pickup, 40).'. Call '.Phone::display($phone).' or open '.url('/dashboard').' to respond.'
            );
        }

        $this->dispatch('toast', message: "Request sent to {$rider->user->name}. They will call or WhatsApp you.");
    }

    private function baseQuery()
    {
        return Rider::listed()->with('user')
            ->when($this->county, fn ($q) => $q->where('county', $this->county))
            ->when($this->verifiedOnly, fn ($q) => $q->whereNotNull('verified_at'))
            ->when($this->filter === 'available', fn ($q) => $q->availableNow())
            ->when($this->filter === 'on_trip', fn ($q) => $q->where('status', 'on_trip'))
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w
                    ->where('plate', 'like', $s)
                    ->orWhere('town', 'like', $s)
                    ->orWhere('stage', 'like', $s)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $s)));
            });
    }

    public function render()
    {
        if ($this->myLat !== null && $this->myLng !== null) {
            // Nearest mode: SQL narrows to a bounding box, PHP does the exact distance.
            [$minLat, $maxLat, $minLng, $maxLng] = Geo::box($this->myLat, $this->myLng, $this->radius);
            $rank = ['available' => 0, 'on_trip' => 1, 'offline' => 2];

            $riders = $this->baseQuery()
                ->where('location_updated_at', '>=', now()->subHours(config('ridefast.location_stale_hours')))
                ->whereBetween('lat', [$minLat, $maxLat])
                ->whereBetween('lng', [$minLng, $maxLng])
                ->get()
                ->each(fn ($r) => $r->distance_km = Geo::km($this->myLat, $this->myLng, $r->lat, $r->lng))
                ->filter(fn ($r) => $r->distance_km <= $this->radius)
                // available riders first, then closest
                ->sort(fn ($a, $b) => [$rank[$a->live_status], $a->distance_km] <=> [$rank[$b->live_status], $b->distance_km])
                ->take(30)
                ->values();
        } else {
            $riders = $this->baseQuery()
                ->orderByRaw("case when status = 'available' then 0 when status = 'on_trip' then 1 else 2 end")
                ->orderByRaw('verified_at is null')
                ->latest('last_active_at')
                ->paginate(12);
        }

        return view('livewire.directory', [
            'riders' => $riders,
            'total' => Rider::listed()->count(),
            'free' => Rider::listed()->availableNow()->count(),
            'busy' => Rider::listed()->where('status', 'on_trip')->count(),
        ]);
    }
}
