<?php

namespace App\Http\Controllers;

use App\Enums\Audience;
use App\Models\Link;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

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
            'audience' => ['nullable', Rule::enum(Audience::class)],
        ]);

        $link->clicks()->create([
            'audience' => $validated['audience'] ?? null,
            'user_id' => $request->user()?->id,
            'clicked_at' => now(),
        ]);

        return response()->noContent();
    }
}
