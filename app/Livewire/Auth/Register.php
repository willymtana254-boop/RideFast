<?php

namespace App\Livewire\Auth;

use App\Models\Rider;
use App\Models\User;
use App\Support\Otp;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Register extends Component
{
    public string $step = 'form';        // form | verify
    public string $code = '';
    public ?string $devCode = null;

    public string $name = '';
    public string $phone = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $national_id = '';
    public string $plate = '';
    public string $model = '';
    public string $county = '';
    public string $town = '';
    public string $stage = '';
    public ?string $experience_years = null;
    public ?string $rate_per_km = null;
    public array $services = ['passenger'];
    public bool $accepts_mpesa = true;
    public bool $spare_helmet = false;
    public string $bio = '';
    public bool $consent = false;

    protected function rules(): array
    {
        return [
            'name'             => 'required|string|min:3|max:80',
            'phone'            => 'required',
            'password'         => 'required|min:6|confirmed',
            'national_id'      => 'required|digits_between:7,9',
            'plate'            => 'required',
            'model'            => 'nullable|string|max:60',
            'county'           => ['required', Rule::in(config('ridefast.counties'))],
            'town'             => 'required|string|max:80',
            'stage'            => 'nullable|string|max:80',
            'experience_years' => 'nullable|integer|min:0|max:50',
            'rate_per_km'      => 'nullable|integer|min:0|max:500',
            'services'         => 'array',
            'services.*'       => Rule::in(array_keys(config('ridefast.services'))),
            'bio'              => 'nullable|string|max:500',
            'consent'          => 'accepted',
        ];
    }

    protected function messages(): array
    {
        return [
            'national_id.digits_between' => 'Enter your national ID number (7–9 digits).',
            'consent.accepted' => 'You must agree before registering.',
        ];
    }

    /** Validates the form and the uniqueness rules. Returns [phone, plate, hash] or null. */
    private function checkedDetails(): ?array
    {
        $phone = Phone::normalize($this->phone);
        $plate = Phone::plate($this->plate);
        $hash = hash_hmac('sha256', $this->national_id, config('app.key'));

        if (! $phone) { $this->addError('phone', 'Enter a valid number, e.g. 0712 345 678.'); return null; }
        if (! $plate) { $this->addError('plate', 'Enter a valid plate, e.g. KMFB 123A or KDJ 123B.'); return null; }
        if (User::where('phone', $phone)->exists()) { $this->addError('phone', 'This number is already registered. Please log in.'); return null; }
        if (Rider::where('plate', $plate)->exists()) { $this->addError('plate', 'This plate is already registered.'); return null; }
        if (Rider::where('national_id_hash', $hash)->exists()) { $this->addError('national_id', 'This ID is already registered.'); return null; }

        return [$phone, $plate, $hash];
    }

    /** Step 1: check the form, then text a code to the phone. */
    public function sendCode(): void
    {
        $this->validate();

        $details = $this->checkedDetails();
        if (! $details) return;

        $result = Otp::send($details[0]);
        if (! $result['ok']) {
            $this->addError('phone', $result['error']);
            return;
        }

        $this->devCode = $result['dev'];
        $this->code = '';
        $this->step = 'verify';
    }

    public function resend(): void
    {
        $phone = Phone::normalize($this->phone);
        if (! $phone) { $this->step = 'form'; return; }

        $result = Otp::send($phone);
        if (! $result['ok']) {
            $this->addError('code', $result['error']);
            return;
        }
        $this->devCode = $result['dev'];
        $this->dispatch('toast', message: 'A new code has been sent.');
    }

    public function backToForm(): void
    {
        $this->step = 'form';
        $this->resetErrorBag();
    }

    /** Step 2: confirm the code and create the account. */
    public function verify()
    {
        $this->validate(['code' => 'required|digits:6'], ['code.digits' => 'The code is 6 digits.']);

        $details = $this->checkedDetails(); // re-check in case someone registered meanwhile
        if (! $details) { $this->step = 'form'; return; }
        [$phone, $plate, $hash] = $details;

        if (! Otp::check($phone, $this->code)) {
            $this->addError('code', 'Wrong or expired code. Check the SMS or request a new one.');
            return;
        }

        $user = DB::transaction(function () use ($phone, $plate, $hash) {
            $user = User::create([
                'name' => $this->name, 'phone' => $phone,
                'password' => $this->password, 'role' => 'rider',
                'phone_verified_at' => now(),
            ]);

            $user->rider()->create([
                'national_id' => $this->national_id, 'national_id_hash' => $hash,
                'plate' => $plate, 'model' => $this->model ?: null,
                'county' => $this->county, 'town' => $this->town, 'stage' => $this->stage ?: null,
                'experience_years' => (int) $this->experience_years,
                'rate_per_km' => (int) $this->rate_per_km,
                'services' => $this->services,
                'bio' => $this->bio ?: null,
                'accepts_mpesa' => $this->accepts_mpesa,
                'spare_helmet' => $this->spare_helmet,
                'status' => 'available',
                'last_active_at' => now(),
            ]);

            return $user;
        });

        Auth::login($user, true);
        session()->regenerate();
        session()->flash('status', 'Welcome to RideFast! Your phone is verified and you are live. Our team will verify your ID and plate soon to give you the Verified badge.');

        return $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
