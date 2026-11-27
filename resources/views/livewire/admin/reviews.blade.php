<div class="section">
    <h2>Reviews</h2>
    <p class="muted small">Hide reviews that are abusive, fake or off-topic. Hidden reviews are removed from the rider's average.</p>
    <div class="list">
        @forelse($reviews as $r)
            <div class="req" wire:key="rv-{{ $r->id }}">
                <div class="req-main">
                    <span class="stars">{{ str_repeat('★', $r->rating) }}<span class="off">{{ str_repeat('★', 5 - $r->rating) }}</span></span>
                    <b>{{ $r->rider->user->name }}</b> <span class="plate">{{ $r->rider->plate }}</span>
                    @if($r->is_hidden)<span class="pending">Hidden</span>@endif
                    <div class="muted small">by {{ $r->reviewer }} · {{ $r->created_at->diffForHumans() }}</div>
                    @if($r->comment)<div>“{{ $r->comment }}”</div>@endif
                </div>
                <div class="req-actions">
                    <button class="btn ghost sm" wire:click="toggle({{ $r->id }})">{{ $r->is_hidden ? 'Unhide' : 'Hide' }}</button>
                </div>
            </div>
        @empty
            <div class="empty">No reviews yet.</div>
        @endforelse
    </div>
    <div class="pager">{{ $reviews->links() }}</div>
</div>
