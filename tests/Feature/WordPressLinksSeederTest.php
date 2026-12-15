<?php

use App\Models\Link;
use App\Models\Placement;
use App\Models\SubPage;
use Database\Seeders\WordPressLinksSeeder;
use Illuminate\Support\Facades\Storage;

it('uses a local copy of an icon when one has been copied across', function () {
    Storage::fake('public');
    Storage::disk('public')->put('icons/wordpress/2025/07/gmail-1.png', 'png');

    $this->seed(WordPressLinksSeeder::class);

    expect(Link::where('title', 'Google Mail')->value('icon'))->toBe('icons/wordpress/2025/07/gmail-1.png')
        ->and(Link::where('title', 'iSAMS')->value('icon'))->toBe(WordPressLinksSeeder::UPLOADS_URL.'2013/11/icon-info.png');
});

it('imports every tile once per page and merges shared links', function () {
    Storage::fake('public');

    $this->seed(WordPressLinksSeeder::class);
    $this->seed(WordPressLinksSeeder::class); // safe to run twice

    expect(Link::count())->toBe(89)
        ->and(Placement::count())->toBe(120)
        ->and(SubPage::count())->toBe(3);
});

it('turns the tile for an old WordPress page into a tile that opens its sub-page', function () {
    Storage::fake('public');

    $this->seed(WordPressLinksSeeder::class);

    $subPage = SubPage::where('slug', 'e-safety-resources')->sole();
    $tile = Link::where('title', 'e-safety resources')->sole();

    expect($tile->opens_sub_page_id)->toBe($subPage->id)
        ->and($tile->url)->toBeNull()
        ->and(Link::query()->onPage($subPage)->pluck('title')->first())->toBe('BBC Webwise');
});

it('points every old address of a WordPress page at the same sub-page', function () {
    Storage::fake('public');

    $this->seed(WordPressLinksSeeder::class);

    $videos = SubPage::where('slug', 'safeguarding-videos')->sole();
    $tile = Link::where('title', 'Safeguarding Video')->sole();

    expect($tile->opens_sub_page_id)->toBe($videos->id)
        ->and($tile->pages()->map->key()->all())->toEqualCanonicalizing(['senior-staff', 'prep-staff'])
        ->and(Link::where('title', 'Staff Information Hub')->sole()->opensSubPage->slug)->toBe('staff-information-hub');
});
