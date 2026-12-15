<?php

namespace App\Services;

use App\Enums\Audience;
use App\Models\Link;
use App\Models\LinkClick;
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
    public function popularLinks(?CarbonImmutable $since = null, ?Audience $audience = null, ?int $limit = null): Collection
    {
        $counts = $this->clicks($since, $audience)
            ->select('link_id', DB::raw('count(*) as clicks_count'), DB::raw('max(clicked_at) as last_clicked_at'))
            ->groupBy('link_id')
            ->orderByDesc('clicks_count')
            ->when($limit, fn (Builder $q) => $q->limit($limit))
            ->toBase()
            ->get()
            ->keyBy('link_id');

        return Link::query()
            ->with('placements')
            ->whereIn('id', $counts->keys())
            ->get()
            ->each(function (Link $link) use ($counts) {
                $link->clicks_count = (int) $counts[$link->id]->clicks_count;
                $link->last_clicked_at = $counts[$link->id]->last_clicked_at;
            })
            ->sortByDesc('clicks_count')
            ->values();
    }

    public function totalClicks(?CarbonImmutable $since = null, ?Audience $audience = null): int
    {
        return $this->clicks($since, $audience)->count();
    }

    /**
     * Clicks per page.
     *
     * @return Collection<string, int> keyed by audience value
     */
    public function clicksByAudience(?CarbonImmutable $since = null): Collection
    {
        return $this->clicks($since)
            ->whereNotNull('audience')
            ->select('audience', DB::raw('count(*) as total'))
            ->groupBy('audience')
            ->pluck('total', 'audience')
            ->map(fn ($total) => (int) $total);
    }

    /**
     * Clicks per day, including days with none.
     *
     * @return Collection<string, int> keyed by Y-m-d
     */
    public function dailyClicks(CarbonImmutable $since, ?Audience $audience = null): Collection
    {
        $totals = $this->clicks($since, $audience)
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
    private function clicks(?CarbonImmutable $since = null, ?Audience $audience = null): Builder
    {
        return LinkClick::query()
            ->when($since, fn (Builder $q) => $q->where('clicked_at', '>=', $since))
            ->when($audience, fn (Builder $q) => $q->where('audience', $audience->value));
    }
}
