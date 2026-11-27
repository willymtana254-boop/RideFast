<?php

namespace App\Livewire\Admin;

use App\Models\Review;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Reviews extends Component
{
    use WithPagination;

    public function paginationView() { return 'pagination.ridefast'; }

    public function toggle(int $id): void
    {
        $r = Review::with('rider')->findOrFail($id);
        $r->update(['is_hidden' => ! $r->is_hidden]);
        $r->rider->refreshRating();
    }

    public function render()
    {
        return view('livewire.admin.reviews', [
            'reviews' => Review::with('rider.user')->latest()->paginate(20),
        ]);
    }
}
