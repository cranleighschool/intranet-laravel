<?php

namespace App\Livewire\Admin;

use App\Enums\Audience;
use App\Services\LinkStatistics;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Statistics')]
class Statistics extends Component
{
    #[Url]
    public string $period = '30';

    #[Url(except: '')]
    public string $audience = '';

    public function render(LinkStatistics $statistics): View
    {
        $days = LinkStatistics::PERIODS[$this->period] ?? 30;
        $since = LinkStatistics::since($days);
        $audience = Audience::tryFrom($this->audience);

        // The chart covers the chosen period, or the last year for "all time".
        $chartSince = $since ?? LinkStatistics::since(365);
        $daily = $statistics->dailyClicks($chartSince, $audience);

        // Long periods are charted by week so the bars stay readable.
        $chart = $daily->count() > 90
            ? $daily->groupBy(fn ($total, $date) => CarbonImmutable::parse($date)->startOfWeek()->toDateString(), preserveKeys: true)->map->sum()
            : $daily;

        $total = $statistics->totalClicks($since, $audience);

        return view('livewire.admin.statistics', [
            'periods' => ['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last year', 'all' => 'All time'],
            'audiences' => Audience::cases(),
            'total' => $total,
            'byAudience' => $statistics->clicksByAudience($since),
            'popular' => $statistics->popularLinks($since, $audience),
            'chart' => $chart,
            'chartIsWeekly' => $daily->count() > 90,
        ]);
    }
}
