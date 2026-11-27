<?php

namespace App\Livewire\Admin;

use App\Models\Rider;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Riders extends Component
{
    use WithPagination;

    public function paginationView() { return 'pagination.ridefast'; }

    #[Url(except: 'pending')] public string $tab = 'pending'; // pending | verified | suspended

    public function updatedTab(): void { $this->resetPage(); }

    public function verify(int $id): void
    {
        Rider::findOrFail($id)->update(['verified_at' => now()]);
        $this->dispatch('toast', message: 'Rider verified.');
    }

    public function unverify(int $id): void
    {
        Rider::findOrFail($id)->update(['verified_at' => null]);
    }

    public function toggleActive(int $id): void
    {
        $r = Rider::findOrFail($id);
        $r->update(['is_active' => ! $r->is_active]);
    }

    public function render()
    {
        $riders = Rider::with('user')
            ->when($this->tab === 'pending', fn ($q) => $q->where('is_active', true)->whereNull('verified_at'))
            ->when($this->tab === 'verified', fn ($q) => $q->where('is_active', true)->whereNotNull('verified_at'))
            ->when($this->tab === 'suspended', fn ($q) => $q->where('is_active', false))
            ->latest()->paginate(20);

        return view('livewire.admin.riders', ['riders' => $riders]);
    }
}
