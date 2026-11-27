<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0D0F0F">
    <title>{{ $title ?? 'RideFast KE — Find a Boda Boda Rider Near You' }}</title>
    <meta name="description" content="Find boda boda riders near you in Kenya. See who is available, call or WhatsApp directly, and pay with cash or M-Pesa.">
    <link rel="stylesheet" href="{{ asset('css/ridefast.css') }}">
    @livewireStyles
</head>
<body>
<nav class="nav">
    <a href="{{ route('home') }}" class="logo" wire:navigate>Ride<span>Fast</span><sup>KE</sup></a>
    <div class="nav-links">
        <a href="{{ route('home') }}" class="btn ghost" wire:navigate>Find a rider</a>
        @auth
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.riders') }}" class="btn ghost" wire:navigate>Riders</a>
                <a href="{{ route('admin.reviews') }}" class="btn ghost" wire:navigate>Reviews</a>
            @else
                <a href="{{ route('dashboard') }}" class="btn solid" wire:navigate>My dashboard</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn ghost">Log out</button></form>
        @else
            <a href="{{ route('login') }}" class="btn ghost" wire:navigate>Rider login</a>
            <a href="{{ route('register') }}" class="btn solid" wire:navigate>Register</a>
        @endauth
    </div>
</nav>

<main>{{ $slot }}</main>

<footer class="footer">
    &copy; {{ date('Y') }} <span>RideFast KE</span> — Always wear a helmet. Agree the fare before you ride. 🇰🇪
</footer>

<div class="toast" id="toast"></div>
@livewireScripts
<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('toast', (e) => {
            const t = document.getElementById('toast');
            t.textContent = e.message; t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 3500);
        });
    });
</script>
</body>
</html>
