<div class="section">
    <h2>Rider verification</h2>
    <p class="muted small">Check the national ID, driving licence, insurance and that the plate matches the motorcycle, then verify.</p>
    <div class="chips">
        @foreach(['pending' => 'Pending', 'verified' => 'Verified', 'suspended' => 'Suspended'] as $k => $l)
            <button class="chip {{ $tab === $k ? 'on' : '' }}" wire:click="$set('tab','{{ $k }}')">{{ $l }}</button>
        @endforeach
    </div>

    <div class="list">
        @forelse($riders as $r)
            <div class="req" wire:key="a-{{ $r->id }}">
                <div class="req-main">
                    <b>{{ $r->user->name }}</b> <span class="plate">{{ $r->plate }}</span>
                    <div class="muted">{{ $r->user->phone_display }}@unless($r->user->phone_verified_at) <span class="pending">(phone not verified)</span>@endunless · {{ $r->town }}, {{ $r->county }}</div>
                    <div class="muted small">ID: {{ $r->national_id }} · Registered {{ $r->created_at->diffForHumans() }}</div>
                </div>
                <div class="req-actions">
                    @if(! $r->is_verified)
                        <button class="btn solid sm" wire:click="verify({{ $r->id }})">Verify</button>
                    @else
                        <button class="btn ghost sm" wire:click="unverify({{ $r->id }})">Remove badge</button>
                    @endif
                    <button class="btn ghost sm" wire:click="toggleActive({{ $r->id }})" wire:confirm="Are you sure?">
                        {{ $r->is_active ? 'Suspend' : 'Reinstate' }}
                    </button>
                </div>
            </div>
        @empty
            <div class="empty">Nothing here.</div>
        @endforelse
    </div>
    <div class="pager">{{ $riders->links() }}</div>
</div>
