<div>
    <section class="hero">
        <div class="tag">🏍️ Boda Boda Network · Kenya</div>
        <h1>Find a rider<br><span class="accent">near you.</span></h1>
        <p>See who is available right now, call or WhatsApp the rider directly, or send a ride request. Pay cash or M-Pesa.</p>
        <div class="row">
            <a href="#riders" class="btn primary">Browse riders</a>
            <a href="{{ route('register') }}" class="btn secondary" wire:navigate>I am a rider</a>
        </div>
    </section>

    <div class="stats">
        <div><b>{{ $total }}</b><span>Riders</span></div>
        <div><b class="ok">{{ $free }}</b><span>Available now</span></div>
        <div><b>{{ $busy }}</b><span>On a trip</span></div>
    </div>

    <section class="section" id="riders">
        <div class="controls">
            <input class="input" type="search" wire:model.live.debounce.400ms="search"
                   placeholder="🔍 Name, stage, town or plate…">
            <select class="input" wire:model.live="county">
                <option value="">All counties</option>
                @foreach(config('ridefast.counties') as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
            </select>
            <div class="chips">
                <button class="chip {{ $filter === 'all' ? 'on' : '' }}" wire:click="$set('filter','all')">All</button>
                <button class="chip {{ $filter === 'available' ? 'on ok' : '' }}" wire:click="$set('filter','available')">✅ Available</button>
                <button class="chip {{ $filter === 'on_trip' ? 'on busy' : '' }}" wire:click="$set('filter','on_trip')">🔴 On trip</button>
                <label class="chip check"><input type="checkbox" wire:model.live="verifiedOnly"> ✔ Verified only</label>
            </div>
        </div>

        <div class="nearbar">
            @if($myLat === null)
                <button type="button" class="btn secondary sm" x-data
                    x-on:click="if (!navigator.geolocation) { alert('Your browser does not support location.'); return }
                        navigator.geolocation.getCurrentPosition(
                            p => $wire.setMyLocation(p.coords.latitude, p.coords.longitude),
                            () => alert('Please allow location access to find riders near you.'),
                            { enableHighAccuracy: true, timeout: 10000 })">
                    📍 Find riders near me
                </button>
            @else
                <span class="chip on ok">📍 Nearest first</span>
                <select class="input" wire:model.live="radius" aria-label="Search radius">
                    @foreach([3, 5, 10, 25] as $km)<option value="{{ $km }}">Within {{ $km }} km</option>@endforeach
                </select>
                <button type="button" class="chip" wire:click="clearMyLocation">✕ Clear</button>
            @endif
        </div>

        <div class="grid" wire:loading.class="dim">
            @forelse($riders as $r)
                <article class="card" wire:key="r-{{ $r->id }}" wire:click="openRider({{ $r->id }})">
                    <div class="card-top">
                        <div class="avatar">{{ mb_strtoupper(mb_substr($r->user->name, 0, 1)) }}</div>
                        <div>
                            <div class="name">
                                {{ $r->user->name }}
                                @if($r->is_verified)<span class="vbadge" title="ID & plate verified">✔ Verified</span>@endif
                            </div>
                            <div class="muted">📍 {{ $r->stage ? $r->stage.', ' : '' }}{{ $r->town }}, {{ $r->county }}
                                @if(isset($r->distance_km))<span class="dist">🧭 {{ \App\Support\Geo::label($r->distance_km) }} away</span>@endif
                            </div>
                        </div>
                    </div>
                    <span class="plate">{{ $r->plate }}</span>
                    @if($r->rating_count)<span class="stars">★ {{ number_format($r->rating_avg, 1) }} <small class="muted">({{ $r->rating_count }})</small></span>@else<span class="muted small">New rider</span>@endif
                    <div class="muted small">
                        {{ $r->model ?: 'Motorcycle' }} · {{ $r->experience_years }} yr{{ $r->experience_years == 1 ? '' : 's' }}
                        @if($r->accepts_mpesa) · M-Pesa @endif
                        @if($r->spare_helmet) · Spare helmet @endif
                    </div>
                    <div class="card-foot">
                        <span class="rate">KES {{ $r->rate_per_km ?: '—' }}/km</span>
                        <span class="status {{ $r->live_status }}">
                            {{ ['available' => 'Available', 'on_trip' => 'On trip', 'offline' => 'Offline'][$r->live_status] }}
                        </span>
                    </div>
                </article>
            @empty
                <div class="empty">🏍️<br>
                    @if($myLat !== null)
                        No riders with a recent location within {{ $radius }} km. Try a bigger radius or clear your location.
                    @else
                        No riders found. Try another county or clear the filters.
                    @endif
                </div>
            @endforelse
        </div>

        @if(method_exists($riders, 'links'))<div class="pager">{{ $riders->links() }}</div>@endif
    </section>

    {{-- RIDER MODAL --}}
    @if($this->selected)
        @php($s = $this->selected)
        <div class="overlay" wire:click.self="closeRider">
            <div class="modal">
                <button class="x" wire:click="closeRider" aria-label="Close">✕</button>
                <div class="card-top">
                    <div class="avatar lg">{{ mb_strtoupper(mb_substr($s->user->name, 0, 1)) }}</div>
                    <div>
                        <div class="name big">{{ $s->user->name }}
                            @if($s->is_verified)<span class="vbadge">✔ Verified</span>@endif</div>
                        <div class="muted">📍 {{ $s->stage ? $s->stage.', ' : '' }}{{ $s->town }}, {{ $s->county }}</div>
                        <span class="plate">{{ $s->plate }}</span>
                        <span class="status {{ $s->live_status }}">{{ ucfirst(str_replace('_',' ',$s->live_status)) }}</span>
                    </div>
                </div>

                <dl class="facts">
                    <div><dt>Bike</dt><dd>{{ $s->model ?: '—' }}</dd></div>
                    <div><dt>Experience</dt><dd>{{ $s->experience_years }} yrs</dd></div>
                    <div><dt>Rate</dt><dd>KES {{ $s->rate_per_km ?: '—' }} / km</dd></div>
                    <div><dt>Payment</dt><dd>Cash{{ $s->accepts_mpesa ? ' · M-Pesa' : '' }}</dd></div>
                    <div><dt>Spare helmet</dt><dd>{{ $s->spare_helmet ? 'Yes' : 'Ask rider' }}</dd></div>
                    <div><dt>Services</dt><dd>{{ collect($s->services)->map(fn($k) => config("ridefast.services.$k"))->filter()->implode(', ') ?: 'Passengers' }}</dd></div>
                </dl>
                @if($s->bio)<p class="bio">{{ $s->bio }}</p>@endif

                @if($s->rating_count)
                    <div class="rating-sum"><span class="stars">★ {{ number_format($s->rating_avg, 1) }}</span> from {{ $s->rating_count }} rating{{ $s->rating_count == 1 ? '' : 's' }}</div>
                    @foreach($this->reviews as $rv)
                        <div class="review">
                            <span class="stars">{{ str_repeat('★', $rv->rating) }}<span class="off">{{ str_repeat('★', 5 - $rv->rating) }}</span></span>
                            <span class="muted small">{{ $rv->reviewer }} · {{ $rv->created_at->diffForHumans() }}</span>
                            @if($rv->comment)<div class="small">{{ $rv->comment }}</div>@endif
                        </div>
                    @endforeach
                @endif

                <div class="row">
                    <a class="btn primary" href="tel:+{{ $s->user->phone }}">📞 Call</a>
                    <a class="btn wa" href="{{ $s->whatsapp_url }}" target="_blank" rel="noopener">💬 WhatsApp</a>
                </div>

                @if($s->live_status === 'available')
                    <h3>Or send a ride request</h3>
                    <div class="form">
                        <label>Your name<input class="input" wire:model="passenger_name" autocomplete="name">@error('passenger_name')<em>{{ $message }}</em>@enderror</label>
                        <label>Your phone<input class="input" type="tel" inputmode="tel" wire:model="passenger_phone" placeholder="0712 345 678" autocomplete="tel">@error('passenger_phone')<em>{{ $message }}</em>@enderror</label>
                        <label>Pickup point (landmark)<input class="input" wire:model="pickup" placeholder="e.g. Naivas Kilifi, main gate">@error('pickup')<em>{{ $message }}</em>@enderror</label>
                        <label>Drop-off<input class="input" wire:model="dropoff" placeholder="e.g. Kilifi Hospital">@error('dropoff')<em>{{ $message }}</em>@enderror</label>
                        <label>Approx. distance (km), optional<input class="input" type="number" step="0.1" min="0" inputmode="decimal" wire:model.live.debounce.500ms="distance_km">@error('distance_km')<em>{{ $message }}</em>@enderror</label>
                        @if($this->estimatedFare)
                            <div class="fare">Estimated fare: <b>KES {{ number_format($this->estimatedFare) }}</b> <span class="muted small">— final fare is agreed with the rider</span></div>
                        @endif
                        <label>Note<input class="input" wire:model="note" placeholder="Luggage, 2 passengers, etc.">@error('note')<em>{{ $message }}</em>@enderror</label>
                        <button class="btn primary full" wire:click="requestRide" wire:loading.attr="disabled">Send request</button>
                    </div>
                @else
                    <p class="muted center">This rider is not available right now.</p>
                @endif
            </div>
        </div>
    @endif
</div>
