<?php

namespace App\Http\Controllers;

use App\Enums\Audience;
use App\Models\Link;
use Illuminate\Contracts\View\View;

class AudiencePageController extends Controller
{
    public function __invoke(string $school, string $group): View
    {
        $audience = Audience::fromPath($school, $group);

        return view('pages.audience', [
            'audience' => $audience,
            'links' => Link::query()->onPage($audience)->get(),
        ]);
    }
}
