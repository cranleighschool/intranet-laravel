<?php

namespace App\Livewire\Admin;

use App\Enums\Audience;
use App\Models\Link;
use App\Models\Placement;
use App\Models\SubPage;
use App\Services\LinkStatistics;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render(LinkStatistics $statistics): View
    {
        $last30 = LinkStatistics::since(30);

        return view('livewire.admin.dashboard', [
            'linkCount' => Link::query()->count(),
            'activeLinkCount' => Link::query()->where('is_active', true)->count(),
            'clicksLast7' => $statistics->totalClicks(LinkStatistics::since(7)),
            'clicksLast30' => $statistics->totalClicks($last30),
            'byPage' => $statistics->clicksByPage($last30),
            'linksPerAudience' => Placement::query()->whereNotNull('audience')->selectRaw('audience, count(*) as total')->groupBy('audience')->pluck('total', 'audience'),
            'subPages' => SubPage::query()->withCount('placements')->orderBy('title')->get(),
            'popular' => $statistics->popularLinks($last30, limit: 10),
            'audiences' => Audience::cases(),
        ]);
    }
}
