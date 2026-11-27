<div class="auth">
    <h2>Rider login</h2>
    <form wire:submit="login" class="form">
        <label>Phone number
            <input class="input" type="tel" inputmode="tel" wire:model="phone" placeholder="0712 345 678" autocomplete="username">
            @error('phone')<em>{{ $message }}</em>@enderror
        </label>
        <label>Password
            <input class="input" type="password" wire:model="password" autocomplete="current-password">
            @error('password')<em>{{ $message }}</em>@enderror
        </label>
        <label class="inline"><input type="checkbox" wire:model="remember"> Keep me logged in</label>
        <button class="btn primary full" wire:loading.attr="disabled">Log in</button>
        <p class="muted center">New rider? <a href="{{ route('register') }}" wire:navigate>Register here</a></p>
    </form>
</div>
