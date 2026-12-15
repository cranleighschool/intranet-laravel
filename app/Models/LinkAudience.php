<?php

namespace App\Models;

use App\Enums\Audience;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A link placed on one page (a tag), with its position on that page.
 */
#[Table('link_audience')]
#[Fillable(['link_id', 'audience', 'position'])]
class LinkAudience extends Model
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
}
