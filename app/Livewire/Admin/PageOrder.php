<?php

namespace App\Livewire\Admin;

use App\Enums\Audience;
use App\Models\LinkAudience;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Drag-and-drop ordering of the tiles on one page.
 */
#[Layout('layouts::admin')]
class PageOrder extends Component
{
    #[Locked]
    public Audience $audience;

    public function mount(Audience $audience): void
    {
        abort_unless(auth()->user()->managesAudience($audience), 403);

        $this->audience = $audience;
    }

    /**
     * Called by wire:sort with the placement id that moved and its new (0-based) position.
     */
    public function sort(int $placementId, int $position): void
    {
        abort_unless(auth()->user()->managesAudience($this->audience), 403);

        DB::transaction(function () use ($placementId, $position) {
            $ids = $this->placements()->pluck('id')->reject(fn (int $id) => $id === $placementId)->values();

            abort_unless($this->placements()->whereKey($placementId)->exists(), 404);

            $ids->splice(max(0, min($position, $ids->count())), 0, [$placementId]);

            foreach ($ids as $index => $id) {
                LinkAudience::query()->whereKey($id)->update(['position' => $index + 1]);
            }
        });
    }

    public function removeFromPage(int $placementId): void
    {
        abort_unless(auth()->user()->managesAudience($this->audience), 403);

        $placement = $this->placements()->with('link')->findOrFail($placementId);
        $placement->delete();

        $this->dispatch('notify', message: $placement->link->title.' removed from '.$this->audience->label().'.');
    }

    /**
     * @return Builder<LinkAudience>
     */
    private function placements()
    {
        return LinkAudience::query()->where('audience', $this->audience->value);
    }

    public function render(): View
    {
        return view('livewire.admin.page-order', [
            'placements' => $this->placements()->with('link')->orderBy('position')->orderBy('id')->get(),
        ])->title('Order: '.$this->audience->label());
    }
}
