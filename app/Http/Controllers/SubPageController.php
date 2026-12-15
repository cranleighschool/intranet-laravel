<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Models\SubPage;
use App\Support\TilePages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SubPageController extends Controller
{
    public function __invoke(Request $request, SubPage $subPage): View
    {
        abort_unless($subPage->is_active, 404);

        return view('pages.tiles', [
            'page' => $subPage,
            'trail' => $subPage->trail(TilePages::find($request->string('from')->toString())),
            'links' => Link::query()->onPage($subPage)->get(),
        ]);
    }
}
