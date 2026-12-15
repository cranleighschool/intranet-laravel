<?php

namespace App\Contracts;

use App\Enums\School;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * A page of tiles: one of the four main pages (App\Enums\Audience) or a sub-page (App\Models\SubPage).
 */
interface TilePage
{
    public function label(): string;

    public function url(): string;

    /**
     * Stable identifier, used in forms and click beacons: "senior-staff" or "sub-page-3".
     */
    public function key(): string;

    /**
     * The schools this page belongs to, which decide which admins can manage it.
     *
     * @return list<School>
     */
    public function schools(): array;

    /**
     * Restrict a query on placements (or clicks) to this page.
     */
    public function constrain(Builder $query): void;

    /**
     * The columns that put a placement (or click) on this page.
     *
     * @return array{audience: string|null, sub_page_id: int|null}
     */
    public function columns(): array;
}
