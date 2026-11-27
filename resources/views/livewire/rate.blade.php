<div class="auth">
    @if($this->booking->review || $done)
        <div class="empty">⭐<br><b>Thank you!</b><br>Your rating helps other passengers choose safe riders.</div>
    @elseif($this->expired)
        <div class="empty">⌛<br>This rating link has expired.</div>
    @else
        <h2>Rate your ride</h2>
        <p class="muted">How was your trip with <b>{{ $this->booking->rider->user->name }}</b> ({{ $this->booking->rider->plate }})?</p>

        <form wire:submit="submit" class="form">
            <div class="stars-input" role="radiogroup" aria-label="Rating">
                @foreach(range(1, 5) as $n)
                    <button type="button" class="star {{ $rating >= $n ? 'on' : '' }}" wire:click="$set('rating', {{ $n }})" aria-label="{{ $n }} star{{ $n > 1 ? 's' : '' }}">★</button>
                @endforeach
            </div>
            @error('rating')<em>{{ $message }}</em>@enderror

            <label>Comment (optional)
                <textarea class="input" rows="3" wire:model="comment" placeholder="Was the rider safe, polite and on time? Did they charge the agreed fare?"></textarea>
                @error('comment')<em>{{ $message }}</em>@enderror
            </label>
            <button class="btn primary full" wire:loading.attr="disabled">Submit rating</button>
        </form>
    @endif
</div>
