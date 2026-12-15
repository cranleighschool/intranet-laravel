<?php

namespace App\Services;

use App\Contracts\TilePage;
use App\Models\Link;
use App\Models\LinkClick;
use App\Models\SubPage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LinkStatistics
{
    /**
     * Periods offered in the admin, in days (null = all time).
     *
     * @var array<int|string, int|null>
     */
    public const array PERIODS = [
        '7' => 7,
        '30' => 30,
        '90' => 90,
        '365' => 365,
        'all' => null,
    ];

    public static function since(?int $days): ?CarbonImmutable
    {
        return $days === null ? null : CarbonImmutable::today()->subDays($days - 1);
    }

    /**
     * Links ranked by clicks, each with a `clicks_count` attribute.
     *
     * @return Collection<int, Link>
     */
    public function popularLinks(?CarbonImmutable $since = null, ?TilePage $page = null, ?int $limit = null): Collection
    {
        $counts = $this->clicks($since, $page)
            ->select('link_id', DB::raw('count(*) as clicks_count'), DB::raw('max(clicked_at) as last_clicked_at'))
            ->groupBy('link_id')
            ->orderByDesc('clicks_count')
            ->when($limit, fn (Builder $q) => $q->limit($limit))
            ->toBase()
            ->get()
            ->keyBy('link_id');

        return Link::query()
            ->with('placements.subPage')
            ->whereIn('id', $counts->keys())
            ->get()
            ->each(function (Link $link) use ($counts) {
                $link->clicks_count = (int) $counts[$link->id]->clicks_count;
                $link->last_clicked_at = $counts[$link->id]->last_clicked_at;
            })
            ->sortByDesc('clicks_count')
            ->values();
    }

    public function totalClicks(?CarbonImmutable $since = null, ?TilePage $page = null): int
    {
        return $this->clicks($since, $page)->count();
    }

    /**
     * Clicks per page (main pages and sub-pages).
     *
     * @return Collection<string, int> keyed by page key (TilePage::key())
     */
    public function clicksByPage(?CarbonImmutable $since = null): Collection
    {
        return $this->clicks($since)
            ->select('audience', 'sub_page_id', DB::raw('count(*) as total'))
            ->groupBy('audience', 'sub_page_id')
            ->toBase()
            ->get()
            ->filter(fn (object $row) => $row->audience !== null || $row->sub_page_id !== null)
            ->mapWithKeys(fn (object $row) => [
                $row->audience ?? SubPage::KEY_PREFIX.$row->sub_page_id => (int) $row->total,
            ]);
    }

    /**
     * Clicks per day, including days with none.
     *
     * @return Collection<string, int> keyed by Y-m-d
     */
    public function dailyClicks(CarbonImmutable $since, ?TilePage $page = null): Collection
    {
        $totals = $this->clicks($since, $page)
            ->selectRaw('date(clicked_at) as day, count(*) as total')
            ->groupBy('day')
            ->toBase()
            ->pluck('total', 'day');

        $days = collect();
        for ($day = $since; $day->lte(CarbonImmutable::today()); $day = $day->addDay()) {
            $days[$day->toDateString()] = (int) ($totals[$day->toDateString()] ?? 0);
        }

        return $days;
    }

    /**
     * @return Builder<LinkClick>
     */
    private function clicks(?CarbonImmutable $since = null, ?TilePage $page = null): Builder
    {
        return LinkClick::query()
            ->when($since, fn (Builder $q) => $q->where('clicked_at', '>=', $since))
            ->when($page, fn (Builder $q) => $q->where(fn (Builder $q) => $page->constrain($q)));
    }
}
