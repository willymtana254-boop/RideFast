<?php

namespace App\Livewire;

use App\Models\Booking;
use App\Models\Rider;
use App\Jobs\SendSms;
use App\Support\Geo;
use App\Support\Otp;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public string $county = '';
    public string $town = '';
    public string $stage = '';
    public string $model = '';
    public ?string $rate_per_km = null;
    public ?string $experience_years = null;
    public array $services = [];
    public bool $accepts_mpesa = true;
    public bool $spare_helmet = false;
    public string $bio = '';
    public bool $sms_alerts = true;

    public string $otp = '';
    public bool $otpSent = false;
    public ?string $devCode = null;

    public function mount(): void
    {
        $r = $this->rider;
        abort_unless($r, 403);

        $this->fill([
            'county' => $r->county, 'town' => $r->town, 'stage' => (string) $r->stage,
            'model' => (string) $r->model, 'rate_per_km' => (string) $r->rate_per_km,
            'experience_years' => (string) $r->experience_years,
            'services' => $r->services ?? [], 'accepts_mpesa' => $r->accepts_mpesa,
            'spare_helmet' => $r->spare_helmet, 'sms_alerts' => $r->sms_alerts, 'bio' => (string) $r->bio,
        ]);
    }

    #[Computed]
    public function rider(): ?Rider
    {
        return auth()->user()->rider;
    }

    #[Computed]
    public function bookings()
    {
        return $this->rider->bookings()->with('review', 'rider.user')->latest()->limit(30)->get();
    }

    public function setStatus(string $status): void
    {
        abort_unless(in_array($status, ['available', 'on_trip', 'offline']), 422);
        $this->rider->update(['status' => $status, 'last_active_at' => now()]);
        unset($this->rider);
        $this->dispatch('toast', message: 'Status updated.');

        // Going available is a good moment to refresh where the rider is
        if ($status === 'available') {
            $this->dispatch('request-location');
        }
    }

    public function setLocation(float $lat, float $lng): void
    {
        if (! Geo::inKenya($lat, $lng)) {
            $this->dispatch('toast', message: 'That location looks to be outside Kenya.');
            return;
        }

        // ~110 m precision is plenty for "nearest rider" and protects the rider
        $this->rider->update([
            'lat' => round($lat, 3),
            'lng' => round($lng, 3),
            'location_updated_at' => now(),
            'last_active_at' => now(),
        ]);
        unset($this->rider);
        $this->dispatch('toast', message: 'Location updated.');
    }

    public function accept(int $id): void
    {
        $b = $this->myBooking($id);
        if ($b->status !== 'pending') return;
        $b->update(['status' => 'accepted', 'accepted_at' => now()]);

        if (config('ridefast.sms.passenger_updates')) {
            $u = auth()->user();
            SendSms::dispatchAfterResponse(
                $b->passenger_phone,
                "RideFast: {$u->name} ({$this->rider->plate}) accepted your ride request. Call {$u->phone_display}. Wear a helmet and agree the fare first."
            );
        }
        $this->rider->update(['status' => 'on_trip', 'last_active_at' => now()]);
        unset($this->rider, $this->bookings);
        $this->dispatch('toast', message: 'Accepted. Call or WhatsApp the passenger now.');
    }

    public function decline(int $id): void
    {
        $b = $this->myBooking($id);
        if ($b->status === 'pending') $b->update(['status' => 'declined']);
        unset($this->bookings);
    }

    public function complete(int $id): void
    {
        $b = $this->myBooking($id);
        if ($b->status !== 'accepted') return;

        $min = config('ridefast.min_trip_minutes');
        if ($b->accepted_at && $b->accepted_at->gt(now()->subMinutes($min))) {
            $this->dispatch('toast', message: 'This trip only just started. Mark it done when the ride is finished.');
            return;
        }

        $b->update([
            'status' => 'completed',
            'completed_at' => now(),
            'rating_token' => $token = Str::random(40),
        ]);

        if (config('ridefast.sms.rating_link')) {
            SendSms::dispatchAfterResponse(
                $b->passenger_phone,
                'RideFast: How was your ride with '.auth()->user()->name.'? Rate it in 10 seconds: '.route('rate', $token)
            );
        }
        $this->rider->update(['status' => 'available', 'last_active_at' => now()]);
        unset($this->rider, $this->bookings);
        $this->dispatch('toast', message: 'Trip completed. You are available again.');
    }

    public function saveProfile(): void
    {
        $data = $this->validate([
            'county'           => ['required', Rule::in(config('ridefast.counties'))],
            'town'             => 'required|string|max:80',
            'stage'            => 'nullable|string|max:80',
            'model'            => 'nullable|string|max:60',
            'rate_per_km'      => 'nullable|integer|min:0|max:500',
            'experience_years' => 'nullable|integer|min:0|max:50',
            'services'         => 'array',
            'services.*'       => Rule::in(array_keys(config('ridefast.services'))),
            'accepts_mpesa'    => 'boolean',
            'spare_helmet'     => 'boolean',
            'sms_alerts'       => 'boolean',
            'bio'              => 'nullable|string|max:500',
        ]);

        $this->rider->update([
            ...$data,
            'stage' => $data['stage'] ?: null,
            'model' => $data['model'] ?: null,
            'bio' => $data['bio'] ?: null,
            'rate_per_km' => (int) $data['rate_per_km'],
            'experience_years' => (int) $data['experience_years'],
            'last_active_at' => now(),
        ]);
        unset($this->rider);
        $this->dispatch('toast', message: 'Profile saved.');
    }

    public function sendVerification(): void
    {
        $result = Otp::send(auth()->user()->phone);
        if (! $result['ok']) {
            $this->addError('otp', $result['error']);
            return;
        }
        $this->otpSent = true;
        $this->devCode = $result['dev'];
    }

    public function confirmVerification()
    {
        $this->validate(['otp' => 'required|digits:6'], ['otp.digits' => 'The code is 6 digits.']);

        if (! Otp::check(auth()->user()->phone, $this->otp)) {
            $this->addError('otp', 'Wrong or expired code.');
            return;
        }

        auth()->user()->forceFill(['phone_verified_at' => now()])->save();
        session()->flash('status', 'Phone verified. You now appear in the public list.');

        return $this->redirectRoute('dashboard');
    }

    private function myBooking(int $id): Booking
    {
        return Booking::where('rider_id', $this->rider->id)->findOrFail($id);
    }

    public function render()
    {
        return view('livewire.dashboard');
    }
}
