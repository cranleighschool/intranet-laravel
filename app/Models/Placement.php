<?php

namespace App\Models;

use App\Contracts\TilePage;
use App\Enums\Audience;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A link placed on one page (a tag), with its position on that page. The page is one of the
 * four main pages (audience) or a sub-page.
 */
#[Fillable(['link_id', 'audience', 'sub_page_id', 'position'])]
class Placement extends Model
{
    protected function casts(): array
    {
        return [
            'audience' => Audience::class,
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Link, $this>
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }

    /**
     * @return BelongsTo<SubPage, $this>
     */
    public function subPage(): BelongsTo
    {
        return $this->belongsTo(SubPage::class);
    }

    /**
     * Load subPage first when working with many placements.
     */
    public function page(): TilePage
    {
        return $this->audience ?? $this->subPage;
    }
}
