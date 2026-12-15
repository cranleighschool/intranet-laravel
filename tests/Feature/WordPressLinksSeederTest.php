<?php

use App\Models\Link;
use App\Models\LinkAudience;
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

    expect(Link::count())->toBe(80)
        ->and(LinkAudience::count())->toBe(110);
});
