<div class="auth wide">
    <h2>Rider registration</h2>
    <p class="muted">Takes 2 minutes. You go live immediately; we verify your ID and plate afterwards to give you the <b>✔ Verified</b> badge.</p>

    @if($step === 'form')
    <form wire:submit="sendCode" class="form two">
        <label>Full name (as on ID) *<input class="input" wire:model="name" autocomplete="name">@error('name')<em>{{ $message }}</em>@enderror</label>
        <label>Phone number *<input class="input" type="tel" inputmode="tel" wire:model="phone" placeholder="0712 345 678" autocomplete="tel">@error('phone')<em>{{ $message }}</em>@enderror</label>

        <label>Password *<input class="input" type="password" wire:model="password" autocomplete="new-password">@error('password')<em>{{ $message }}</em>@enderror</label>
        <label>Confirm password *<input class="input" type="password" wire:model="password_confirmation" autocomplete="new-password"></label>

        <label>National ID number * <small>(private, never shown publicly)</small><input class="input" inputmode="numeric" wire:model="national_id">@error('national_id')<em>{{ $message }}</em>@enderror</label>
        <label>Motorcycle plate *<input class="input" wire:model="plate" placeholder="KMFB 123A" style="text-transform:uppercase">@error('plate')<em>{{ $message }}</em>@enderror</label>

        <label>Motorcycle model<input class="input" wire:model="model" placeholder="Boxer 150, TVS HLX…">@error('model')<em>{{ $message }}</em>@enderror</label>
        <label>Years riding<input class="input" type="number" min="0" wire:model="experience_years">@error('experience_years')<em>{{ $message }}</em>@enderror</label>

        <label>County *
            <select class="input" wire:model="county"><option value="">Select county</option>
                @foreach(config('ridefast.counties') as $c)<option>{{ $c }}</option>@endforeach
            </select>@error('county')<em>{{ $message }}</em>@enderror
        </label>
        <label>Town / area *<input class="input" wire:model="town" placeholder="e.g. Kilifi Town, Mtwapa">@error('town')<em>{{ $message }}</em>@enderror</label>

        <label>Your stage / base<input class="input" wire:model="stage" placeholder="e.g. Bus Park stage">@error('stage')<em>{{ $message }}</em>@enderror</label>
        <label>Rate (KES per km)<input class="input" type="number" min="0" wire:model="rate_per_km">@error('rate_per_km')<em>{{ $message }}</em>@enderror</label>

        <fieldset class="full">
            <legend>Services</legend>
            @foreach(config('ridefast.services') as $key => $label)
                <label class="chip check"><input type="checkbox" value="{{ $key }}" wire:model="services"> {{ $label }}</label>
            @endforeach
        </fieldset>

        <div class="full row">
            <label class="chip check"><input type="checkbox" wire:model="accepts_mpesa"> I accept M-Pesa</label>
            <label class="chip check"><input type="checkbox" wire:model="spare_helmet"> I carry a spare helmet for passengers</label>
        </div>

        <label class="full">About you<textarea class="input" rows="3" wire:model="bio" placeholder="Working hours, areas you know well…"></textarea>@error('bio')<em>{{ $message }}</em>@enderror</label>

        <label class="full inline consent">
            <input type="checkbox" wire:model="consent">
            <span>I confirm I have a valid licence and insurance, and I agree that my name, phone number, plate and stage are shown publicly so passengers can contact me. My ID number is kept private and used only for verification.</span>
        </label>
        @error('consent')<em class="full">{{ $message }}</em>@enderror

        <button class="btn primary full" wire:loading.attr="disabled">Continue → verify my phone</button>
    </form>
    @else
    <form wire:submit="verify" class="form">
        <p>We sent a 6-digit code by SMS to <b>{{ $phone }}</b>.</p>
        @if($devCode)<div class="flash">Dev mode (SMS_DRIVER=log): your code is <b>{{ $devCode }}</b></div>@endif
        <label>Enter the code
            <input class="input code" inputmode="numeric" maxlength="6" wire:model="code" autocomplete="one-time-code" placeholder="123456">
            @error('code')<em>{{ $message }}</em>@enderror
        </label>
        @error('phone')<em>{{ $message }}</em>@enderror
        <button class="btn primary full" wire:loading.attr="disabled">Verify &amp; go live →</button>
        <div class="row">
            <button type="button" class="btn ghost sm" wire:click="resend">Resend code</button>
            <button type="button" class="btn ghost sm" wire:click="backToForm">← Change my details</button>
        </div>
    </form>
    @endif
</div>
