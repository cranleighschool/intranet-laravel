<?php

namespace App\Livewire\Admin\Links;

use App\Contracts\TilePage;
use App\Models\Link;
use App\Models\SubPage;
use App\Services\LinkStatistics;
use App\Support\TilePages;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin')]
#[Title('Links')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** Key of the page to filter by (TilePage::key()), or 'none' */
    #[Url(as: 'on', except: '')]
    public string $onPage = '';

    #[Url(except: '')]
    public string $status = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'onPage', 'status'])) {
            $this->resetPage();
        }
    }

    public function toggleActive(Link $link): void
    {
        $link->load('placements');
        $this->authorize('update', $link);

        $link->update(['is_active' => ! $link->is_active]);

        $this->dispatch('notify', message: $link->title.($link->is_active ? ' is now visible.' : ' is now hidden.'));
    }

    public function delete(Link $link): void
    {
        $link->load('placements');
        $this->authorize('delete', $link);

        $link->delete();

        $this->dispatch('notify', message: 'Deleted '.$link->title.'.');
    }

    public function render(): View
    {
        $user = auth()->user();
        $managedAudiences = collect($user->managedAudiences())->map->value;
        $managedSubPages = SubPage::query()->get()->filter(fn (SubPage $subPage) => $user->managesPage($subPage))->modelKeys();

        $links = Link::query()
            ->with(['placements.subPage', 'opensSubPage'])
            ->withCount([
                'clicks',
                'clicks as recent_clicks_count' => fn (Builder $q) => $q->where('clicked_at', '>=', LinkStatistics::since(30)),
            ])
            // Scoped admins see links on their schools' pages, plus links on no page at all.
            ->unless($user->isSuperAdmin(), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereHas('placements', fn (Builder $q) => $q->whereIn('audience', $managedAudiences)->orWhereIn('sub_page_id', $managedSubPages))
                ->orWhereDoesntHave('placements')))
            ->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('title', 'like', '%'.$this->search.'%')
                ->orWhere('url', 'like', '%'.$this->search.'%')))
            ->when($this->onPage === 'none', fn (Builder $q) => $q->doesntHave('placements'))
            ->when(TilePages::find($this->onPage), fn (Builder $q, TilePage $page) => $q->whereHas('placements', fn (Builder $q) => $page->constrain($q)))
            ->when($this->status === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when($this->status === 'hidden', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy('title')
            ->paginate(25);

        return view('livewire.admin.links.index', [
            'links' => $links,
            'pages' => TilePages::all(),
        ]);
    }
}
