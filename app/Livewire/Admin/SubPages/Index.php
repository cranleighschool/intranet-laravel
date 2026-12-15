<?php

namespace App\Livewire\Admin\SubPages;

use App\Models\SubPage;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Sub-pages')]
class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', SubPage::class);
    }

    public function delete(int $subPageId): void
    {
        $subPage = SubPage::query()->findOrFail($subPageId);
        $this->authorize('delete', $subPage);

        if ($subPage->tilesOpeningIt()->exists()) {
            $this->dispatch('notify', message: 'Change the tiles that open '.$subPage->title.' first.');

            return;
        }

        $subPage->delete();

        $this->dispatch('notify', message: 'Deleted '.$subPage->title.'.');
    }

    public function render(): View
    {
        return view('livewire.admin.sub-pages.index', [
            'subPages' => SubPage::query()
                ->withCount(['placements', 'tilesOpeningIt'])
                ->with('tilesOpeningIt.placements.subPage')
                ->orderBy('title')
                ->get(),
        ]);
    }
}
