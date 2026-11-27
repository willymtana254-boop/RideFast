<?php

namespace App\Livewire\Auth;

use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Login extends Component
{
    public string $phone = '';
    public string $password = '';
    public bool $remember = true;

    public function login()
    {
        $this->validate(['phone' => 'required', 'password' => 'required']);

        $phone = Phone::normalize($this->phone);
        $key = 'login:'.($phone ?? 'x').'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('phone', 'Too many attempts. Try again in a few minutes.');
            return;
        }

        if (! $phone || ! Auth::attempt(['phone' => $phone, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key, 300);
            $this->addError('phone', 'Wrong phone number or password.');
            return;
        }

        RateLimiter::clear($key);
        session()->regenerate();

        return auth()->user()->isAdmin()
            ? $this->redirectRoute('admin.riders')
            : $this->redirectIntended(route('dashboard'));
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
