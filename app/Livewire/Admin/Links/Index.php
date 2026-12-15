<?php

namespace App\Livewire\Admin\Links;

use App\Enums\Audience;
use App\Models\Link;
use App\Services\LinkStatistics;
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

    #[Url(except: '')]
    public string $audience = '';

    #[Url(except: '')]
    public string $status = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'audience', 'status'])) {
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
        $managed = collect($user->managedAudiences())->map->value;

        $links = Link::query()
            ->with('placements')
            ->withCount([
                'clicks',
                'clicks as recent_clicks_count' => fn (Builder $q) => $q->where('clicked_at', '>=', LinkStatistics::since(30)),
            ])
            // Scoped admins see links on their schools' pages, plus links on no page at all.
            ->unless($user->isSuperAdmin(), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereHas('placements', fn (Builder $q) => $q->whereIn('audience', $managed))
                ->orWhereDoesntHave('placements')))
            ->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('title', 'like', '%'.$this->search.'%')
                ->orWhere('url', 'like', '%'.$this->search.'%')))
            ->when($this->audience === 'none', fn (Builder $q) => $q->doesntHave('placements'))
            ->when(Audience::tryFrom($this->audience), fn (Builder $q, Audience $audience) => $q->whereHas('placements', fn (Builder $q) => $q->where('audience', $audience->value)))
            ->when($this->status === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when($this->status === 'hidden', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy('title')
            ->paginate(25);

        return view('livewire.admin.links.index', [
            'links' => $links,
            'audiences' => Audience::cases(),
        ]);
    }
}
