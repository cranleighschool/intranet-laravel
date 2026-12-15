<?php

namespace App\Models;

use App\Enums\Audience;
use App\Enums\School;
use Database\Factories\LinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property-read string|null $icon_url
 * @property int|null $clicks_count Set by withCount() or LinkStatistics
 * @property string|null $last_clicked_at Set by LinkStatistics
 */
#[Fillable(['title', 'url', 'icon', 'background_colour', 'is_active'])]
class Link extends Model
{
    /** @use HasFactory<LinkFactory> */
    use HasFactory, LogsActivity;

    public const string DEFAULT_BACKGROUND = '#021E42';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'background_colour' => self::DEFAULT_BACKGROUND,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    /**
     * @return HasMany<LinkAudience, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(LinkAudience::class);
    }

    /**
     * @return HasMany<LinkClick, $this>
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(LinkClick::class);
    }

    /**
     * Active links on one page, in that page's order.
     *
     * @param  Builder<self>  $query
     */
    protected function scopeOnPage(Builder $query, Audience $audience): void
    {
        $query->where('is_active', true)
            ->join('link_audience', 'link_audience.link_id', '=', 'links.id')
            ->where('link_audience.audience', $audience->value)
            ->orderBy('link_audience.position')
            ->orderBy('links.title')
            ->select('links.*');
    }

    /**
     * @return Collection<int, Audience>
     */
    public function audiences(): Collection
    {
        return $this->placements->pluck('audience')->sortBy(fn (Audience $a) => array_search($a, Audience::cases()))->values();
    }

    /**
     * @return Collection<int, School>
     */
    public function schools(): Collection
    {
        return $this->audiences()->map(fn (Audience $audience) => $audience->school())->unique()->values();
    }

    /**
     * Replace the link's tags. New tags go to the end of their page; kept tags keep their position.
     *
     * @param  iterable<Audience>  $audiences
     */
    public function syncAudiences(iterable $audiences): void
    {
        $wanted = collect($audiences)->map(fn (Audience $a) => $a->value)->unique();

        DB::transaction(function () use ($wanted) {
            $this->placements()->whereNotIn('audience', $wanted)->delete();

            $existing = $this->placements()->pluck('audience')->map(fn (Audience $a) => $a->value);

            foreach ($wanted->diff($existing) as $audience) {
                $this->placements()->create([
                    'audience' => $audience,
                    'position' => (int) LinkAudience::query()->where('audience', $audience)->max('position') + 1,
                ]);
            }
        });

        $this->unsetRelation('placements');
    }

    /**
     * URL of the icon: an uploaded file, or a remote image imported from WordPress.
     *
     * @return Attribute<string|null, never>
     */
    protected function iconUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (blank($this->icon)) {
                return null;
            }

            return Str::startsWith($this->icon, ['http://', 'https://'])
                ? $this->icon
                : Storage::disk('public')->url($this->icon);
        });
    }

    public function hasUploadedIcon(): bool
    {
        return filled($this->icon) && ! Str::startsWith($this->icon, ['http://', 'https://']);
    }
}
