<div class="section">
    @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif

    <div class="dash-head">
        <div>
            <h2>Hi {{ auth()->user()->name }} 👋</h2>
            <div class="muted">
                {{ $this->rider->plate }} ·
                @if($this->rider->rating_count)<span class="stars">★ {{ number_format($this->rider->rating_avg, 1) }}</span> ({{ $this->rider->rating_count }}) ·@endif
                @if($this->rider->is_verified)<span class="vbadge">✔ Verified</span>@else<span class="pending">Verification pending</span>@endif
            </div>
        </div>
        <div class="status-switch">
            @foreach(['available' => '✅ Available', 'on_trip' => '🔴 On trip', 'offline' => '⚫ Offline'] as $k => $label)
                <button class="chip {{ $this->rider->status === $k ? 'on '.($k === 'available' ? 'ok' : ($k === 'on_trip' ? 'busy' : '')) : '' }}"
                        wire:click="setStatus('{{ $k }}')">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    <p class="muted small">Tip: set yourself <b>Offline</b> when you stop work. Riders not active for {{ config('ridefast.stale_hours') }} hours are shown as offline automatically.</p>

    @unless(auth()->user()->phone_verified_at)
        <div class="loccard verify">
            <div>
                <b>📱 Verify your phone</b>
                <div class="muted small">Your number is not verified yet, so you are hidden from the public list and will not get SMS alerts.</div>
            </div>
            @if(! $otpSent)
                <button type="button" class="btn solid sm" wire:click="sendVerification" wire:loading.attr="disabled">Send code</button>
            @else
                <form wire:submit="confirmVerification" class="row">
                    <input class="input code" inputmode="numeric" maxlength="6" wire:model="otp" placeholder="123456" autocomplete="one-time-code">
                    <button class="btn solid sm">Verify</button>
                </form>
            @endif
            @if($devCode)<div class="flash" style="width:100%">Dev mode (SMS_DRIVER=log): your code is <b>{{ $devCode }}</b></div>@endif
            @error('otp')<em style="color:#ff6b6b;font-style:normal;width:100%">{{ $message }}</em>@enderror
        </div>
    @endunless

    <div class="loccard">
        <div>
            <b>📍 My location</b>
            <div class="muted small">
                @if($this->rider->location_updated_at)
                    Updated {{ $this->rider->location_updated_at->diffForHumans() }}.
                    @if($this->rider->location_updated_at->lt(now()->subHours(config('ridefast.location_stale_hours'))))
                        <span class="pending">Out of date — you are hidden from "nearest" searches.</span>
                    @endif
                @else
                    <span class="pending">Not set — you will not appear in "nearest" searches.</span>
                @endif
                Passengers only see an approximate distance, never your exact spot.
            </div>
        </div>
        <button type="button" class="btn solid sm" x-data
            x-on:click="if (!navigator.geolocation) { alert('Your browser does not support location.'); return }
                navigator.geolocation.getCurrentPosition(
                    p => $wire.setLocation(p.coords.latitude, p.coords.longitude),
                    () => alert('Please allow location access in your browser.'),
                    { enableHighAccuracy: true, timeout: 10000 })">
            Update my location
        </button>
    </div>

    <h3>Ride requests</h3>
    <div class="list">
        @forelse($this->bookings as $b)
            <div class="req" wire:key="b-{{ $b->id }}">
                <div class="req-main">
                    <b>{{ $b->passenger_name }}</b>
                    <span class="status {{ ['pending'=>'available','accepted'=>'on_trip','completed'=>'offline','declined'=>'offline'][$b->status] }}">{{ ucfirst($b->status) }}</span>
                    <div class="muted">📍 {{ $b->pickup }}@if($b->dropoff) → {{ $b->dropoff }}@endif</div>
                    @if($b->estimated_fare)<div class="muted small">Est. KES {{ number_format($b->estimated_fare) }} ({{ $b->distance_km }} km)</div>@endif
                    @if($b->note)<div class="muted small">“{{ $b->note }}”</div>@endif
                    @if($b->review?->comment)<div class="small">💬 “{{ $b->review->comment }}” — {{ $b->review->reviewer }}</div>@endif
                    <div class="muted small">{{ $b->created_at->diffForHumans() }}</div>
                </div>
                <div class="req-actions">
                    @if(in_array($b->status, ['pending','accepted']))
                        <a class="btn primary sm" href="tel:+{{ $b->passenger_phone }}">📞 Call</a>
                        <a class="btn wa sm" href="{{ $b->whatsapp_url }}" target="_blank" rel="noopener">💬</a>
                    @endif
                    @if($b->status === 'pending')
                        <button class="btn solid sm" wire:click="accept({{ $b->id }})">Accept</button>
                        <button class="btn ghost sm" wire:click="decline({{ $b->id }})">Decline</button>
                    @elseif($b->status === 'accepted')
                        <button class="btn solid sm" wire:click="complete({{ $b->id }})">Trip done</button>
                    @elseif($b->status === 'completed')
                        @if($b->review)
                            <span class="stars">{{ str_repeat('★', $b->review->rating) }}<span class="off">{{ str_repeat('★', 5 - $b->review->rating) }}</span></span>
                        @elseif($b->rating_token && $b->completed_at && $b->completed_at->gt(now()->subDays(config('ridefast.rating_link_days'))))
                            <a class="btn wa sm" href="{{ $b->rating_whatsapp_url }}" target="_blank" rel="noopener">⭐ Ask for rating</a>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="empty">No requests yet. Stay set to Available to get found.</div>
        @endforelse
    </div>

    <h3>My profile</h3>
    <form wire:submit="saveProfile" class="form two">
        <label>County<select class="input" wire:model="county">@foreach(config('ridefast.counties') as $c)<option>{{ $c }}</option>@endforeach</select>@error('county')<em>{{ $message }}</em>@enderror</label>
        <label>Town / area<input class="input" wire:model="town">@error('town')<em>{{ $message }}</em>@enderror</label>
        <label>Stage / base<input class="input" wire:model="stage"></label>
        <label>Motorcycle model<input class="input" wire:model="model"></label>
        <label>Rate (KES/km)<input class="input" type="number" min="0" wire:model="rate_per_km">@error('rate_per_km')<em>{{ $message }}</em>@enderror</label>
        <label>Years riding<input class="input" type="number" min="0" wire:model="experience_years"></label>
        <fieldset class="full"><legend>Services</legend>
            @foreach(config('ridefast.services') as $key => $label)
                <label class="chip check"><input type="checkbox" value="{{ $key }}" wire:model="services"> {{ $label }}</label>
            @endforeach
        </fieldset>
        <div class="full row">
            <label class="chip check"><input type="checkbox" wire:model="accepts_mpesa"> I accept M-Pesa</label>
            <label class="chip check"><input type="checkbox" wire:model="spare_helmet"> Spare helmet for passengers</label>
            <label class="chip check"><input type="checkbox" wire:model="sms_alerts"> SMS me about new ride requests</label>
        </div>
        <label class="full">About you<textarea class="input" rows="3" wire:model="bio"></textarea></label>
        <button class="btn primary full">Save profile</button>
    </form>

    @script
    <script>
        $wire.on('request-location', () => {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(
                p => $wire.setLocation(p.coords.latitude, p.coords.longitude),
                () => {}, { enableHighAccuracy: true, timeout: 10000 });
        });
    </script>
    @endscript
</div>
