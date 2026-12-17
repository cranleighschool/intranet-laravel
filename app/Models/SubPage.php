<?php

namespace App\Models;

use App\Contracts\TilePage;
use App\Enums\School;
use Database\Factories\SubPageFactory;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * An extra page of tiles, such as /e-safety-resources, opened from a tile on another page.
 *
 * @property School|null $school Null for a page shared by both schools
 */
#[Fillable(['title', 'slug', 'school', 'is_active'])]
class SubPage extends Model implements TilePage
{
    /** @use HasFactory<SubPageFactory> */
    use HasFactory, LogsActivity;

    public const string KEY_PREFIX = 'sub-page-';

    /**
     * Slugs that would clash with the app's own URLs.
     *
     * @var list<string>
     */
    public const array RESERVED_SLUGS = [
        'admin', 'api', 'auth', 'build', 'favicon', 'images', 'links', 'livewire', 'login', 'logout',
        'prep', 'robots', 'safeguarding-video', 'senior', 'storage', 'up',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'school' => School::class,
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<Placement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /**
     * Tiles (on any page) that open this sub-page.
     *
     * @return HasMany<Link, $this>
     */
    public function tilesOpeningIt(): HasMany
    {
        return $this->hasMany(Link::class, 'opens_sub_page_id');
    }

    /**
     * The pages above this one for breadcrumbs, top first: the page it was opened from, that page's
     * parent if it is a sub-page too, and so on, for as far as each step is certain (see openedFrom).
     * The home page is not included.
     *
     * @param  TilePage|null  $from  The page the visitor came from, if a tile on it opens this page
     * @return list<TilePage>
     */
    public function trail(?TilePage $from = null): array
    {
        $trail = [];
        $seen = [$this->key()];
        $parent = $this->openedFrom($from);

        while ($parent && ! in_array($parent->key(), $seen, true)) {
            array_unshift($trail, $parent);
            $seen[] = $parent->key();
            $parent = $parent instanceof self ? $parent->openedFrom() : null;
        }

        return $trail;
    }

    /**
     * The page this one was opened from: $preferred, if a visible tile on it opens this page, or else the
     * only visible page with such a tile. Null when several pages have one, because any guess would be
     * wrong for some visitors (e.g. "Prep Staff" for a Senior teacher following a direct link).
     */
    public function openedFrom(?TilePage $preferred = null): ?TilePage
    {
        $pages = $this->tilesOpeningIt()
            ->where('is_active', true)
            ->with('placements.subPage')
            ->get()
            ->flatMap(fn (Link $tile) => $tile->pages())
            ->reject(fn (TilePage $page) => $page instanceof self && ! $page->is_active)
            ->unique(fn (TilePage $page) => $page->key());

        if ($preferred && $pages->contains(fn (TilePage $page) => $page->key() === $preferred->key())) {
            return $preferred;
        }

        return $pages->count() === 1 ? $pages->first() : null;
    }

    public function label(): string
    {
        return $this->title;
    }

    public function url(): string
    {
        return route('sub-page', $this);
    }

    public function key(): string
    {
        return self::KEY_PREFIX.$this->id;
    }

    public function schools(): array
    {
        return $this->school ? [$this->school] : School::all();
    }

    public function schoolLabel(): string
    {
        return $this->school?->label() ?? 'Both schools';
    }

    public function constrain(Builder $query): void
    {
        $query->where('sub_page_id', $this->id);
    }

    public function columns(): array
    {
        return ['audience' => null, 'sub_page_id' => $this->id];
    }
}
