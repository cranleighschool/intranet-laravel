<?php

namespace App\Support;

use App\Contracts\TilePage;
use App\Enums\Audience;
use App\Models\SubPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TilePages
{
    /**
     * The four main pages, then the sub-pages by title.
     *
     * @return Collection<int, TilePage>
     */
    public static function all(): Collection
    {
        /** @var Collection<int, TilePage> $pages */
        $pages = collect(Audience::cases());

        return $pages->concat(SubPage::query()->orderBy('title')->get());
    }

    /**
     * Find a page from its key ("senior-staff" or "sub-page-3").
     */
    public static function find(?string $key): ?TilePage
    {
        if (blank($key)) {
            return null;
        }

        if (Str::startsWith($key, SubPage::KEY_PREFIX)) {
            return SubPage::query()->find((int) Str::after($key, SubPage::KEY_PREFIX));
        }

        return Audience::tryFrom($key);
    }
}
