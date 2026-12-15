<?php

namespace App\Livewire\Admin;

use App\Contracts\TilePage;
use App\Enums\Audience;
use App\Models\Placement;
use App\Models\SubPage;
use App\Support\TilePages;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Drag-and-drop ordering of the tiles on one page: a main page or a sub-page.
 *
 * @property-read TilePage $page
 */
#[Layout('layouts::admin')]
class PageOrder extends Component
{
    #[Locked]
    public string $pageKey;

    public function mount(?Audience $audience = null, ?SubPage $subPage = null): void
    {
        $page = $audience ?? $subPage;

        abort_unless($page instanceof TilePage && auth()->user()->managesPage($page), 403);

        $this->pageKey = $page->key();
    }

    #[Computed]
    public function page(): TilePage
    {
        $page = TilePages::find($this->pageKey);

        abort_unless($page && auth()->user()->managesPage($page), 403);

        return $page;
    }

    /**
     * Called by wire:sort with the placement id that moved and its new (0-based) position.
     */
    public function sort(int $placementId, int $position): void
    {
        DB::transaction(function () use ($placementId, $position) {
            $ids = $this->placements()->pluck('id')->reject(fn (int $id) => $id === $placementId)->values();

            abort_unless($this->placements()->whereKey($placementId)->exists(), 404);

            $ids->splice(max(0, min($position, $ids->count())), 0, [$placementId]);

            foreach ($ids as $index => $id) {
                Placement::query()->whereKey($id)->update(['position' => $index + 1]);
            }
        });
    }

    public function removeFromPage(int $placementId): void
    {
        $placement = $this->placements()->with('link')->findOrFail($placementId);
        $placement->delete();

        $this->dispatch('notify', message: $placement->link->title.' removed from '.$this->page->label().'.');
    }

    /**
     * @return Builder<Placement>
     */
    private function placements(): Builder
    {
        return Placement::query()->where(fn (Builder $query) => $this->page->constrain($query));
    }

    public function render(): View
    {
        return view('livewire.admin.page-order', [
            'page' => $this->page,
            'placements' => $this->placements()->with('link.opensSubPage')->orderBy('position')->orderBy('id')->get(),
        ])->title('Order: '.$this->page->label());
    }
}
