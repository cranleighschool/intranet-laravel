<?php

namespace App\Models;

use App\Contracts\TilePage;
use App\Enums\Audience;
use App\Enums\School;
use Database\Factories\LinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
#[Fillable(['title', 'url', 'opens_sub_page_id', 'icon', 'background_colour', 'is_active'])]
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
     * @return HasMany<Placement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /**
     * @return HasMany<LinkClick, $this>
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(LinkClick::class);
    }

    /**
     * The sub-page this tile opens, instead of a web address.
     *
     * @return BelongsTo<SubPage, $this>
     */
    public function opensSubPage(): BelongsTo
    {
        return $this->belongsTo(SubPage::class, 'opens_sub_page_id');
    }

    /**
     * Active links on one page, in that page's order. Tiles that open a hidden sub-page are left out.
     *
     * @param  Builder<self>  $query
     */
    protected function scopeOnPage(Builder $query, TilePage $page): void
    {
        $query->where('links.is_active', true)
            ->join('placements', 'placements.link_id', '=', 'links.id')
            ->where(fn (Builder $query) => $page->constrain($query))
            ->where(fn (Builder $query) => $query
                ->whereNull('links.opens_sub_page_id')
                ->orWhereHas('opensSubPage', fn (Builder $query) => $query->where('is_active', true)))
            ->with('opensSubPage')
            ->orderBy('placements.position')
            ->orderBy('links.title')
            ->select('links.*');
    }

    /**
     * Where the tile goes when shown on $page. A tile that opens a sub-page passes the page it is on,
     * so the sub-page's breadcrumbs lead back to where the visitor came from.
     */
    public function hrefOn(TilePage $page): string
    {
        return $this->opensSubPage
            ? route('sub-page', ['subPage' => $this->opensSubPage, 'from' => $page->key()])
            : (string) $this->url;
    }

    /**
     * The pages the link is on: main pages first, then sub-pages by title.
     *
     * @return Collection<int, TilePage>
     */
    public function pages(): Collection
    {
        $this->loadMissing('placements.subPage');

        /** @var Collection<int, TilePage> $pages */
        $pages = $this->audiences();

        return $pages->concat($this->subPages());
    }

    /**
     * @return Collection<int, Audience>
     */
    public function audiences(): Collection
    {
        return $this->placements->pluck('audience')->filter()
            ->sortBy(fn (Audience $a) => array_search($a, Audience::cases()))->values();
    }

    /**
     * @return Collection<int, SubPage>
     */
    public function subPages(): Collection
    {
        $this->loadMissing('placements.subPage');

        return $this->placements->pluck('subPage')->filter()->sortBy('title')->values();
    }

    /**
     * @return Collection<int, School>
     */
    public function schools(): Collection
    {
        return $this->pages()->flatMap(fn (TilePage $page) => $page->schools())->unique()->values();
    }

    /**
     * Replace the pages the link is on. New pages get the link at the end; kept pages keep its position.
     *
     * @param  iterable<TilePage>  $pages
     */
    public function syncPages(iterable $pages): void
    {
        $wanted = collect($pages)->keyBy(fn (TilePage $page) => $page->key());

        DB::transaction(function () use ($wanted) {
            $existing = $this->placements()->with('subPage')->get()->toBase()
                ->keyBy(fn (Placement $placement) => $placement->page()->key());

            $this->placements()->whereKey($existing->except($wanted->keys()->all())->pluck('id')->all())->delete();

            foreach ($wanted->except($existing->keys()->all()) as $page) {
                $lastPosition = Placement::query()->where(fn (Builder $query) => $page->constrain($query))->max('position');

                $this->placements()->create([...$page->columns(), 'position' => (int) $lastPosition + 1]);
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
