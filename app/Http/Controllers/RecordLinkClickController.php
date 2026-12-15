<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Support\TilePages;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives the beacon sent when someone clicks a tile (resources/js/app.js).
 *
 * This route skips CSRF checks: intranet pages are often left open all day, and a stale token
 * would silently lose the click. Instead it only accepts same-origin requests, and is throttled.
 */
class RecordLinkClickController extends Controller
{
    public function __invoke(Request $request, Link $link): Response
    {
        $site = $request->header('Sec-Fetch-Site');

        abort_if($site !== null && $site !== 'same-origin', 403);

        $validated = $request->validate([
            'page' => ['nullable', 'string', 'max:64', function (string $attribute, string $value, \Closure $fail) {
                if (! TilePages::find($value)) {
                    $fail('Unknown page.');
                }
            }],
        ]);

        $page = TilePages::find($validated['page'] ?? null);

        $link->clicks()->create([
            ...($page?->columns() ?? []),
            'user_id' => $request->user()?->id,
            'clicked_at' => now(),
        ]);

        return response()->noContent();
    }
}
