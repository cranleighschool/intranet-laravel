<?php

namespace Database\Seeders;

use App\Contracts\TilePage;
use App\Enums\Audience;
use App\Enums\School;
use App\Models\Link;
use App\Models\Placement;
use App\Models\SubPage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the tiles from the WordPress intranet (database/data/wordpress-links.json).
 *
 * A tile that appears on several pages with the same title and URL becomes one link tagged
 * with each of those pages, keeping its position on each. Sub-pages (such as e-safety resources)
 * replace WordPress pages: a tile pointing at the old page's address opens the sub-page instead.
 * Safe to run more than once.
 */
class WordPressLinksSeeder extends Seeder
{
    public const string UPLOADS_URL = 'https://intranet.cranleigh.org/wp-content/uploads/';

    public const string LOCAL_ICON_FOLDER = 'icons/wordpress/';

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/wordpress-links.json')), true, flags: JSON_THROW_ON_ERROR);

        /** @var array<string, SubPage> $replacedPages normalised old URL => sub-page */
        $replacedPages = [];

        /** @var array<string, SubPage> $subPages slug => sub-page */
        $subPages = [];

        foreach ($data['sub-pages'] as $subPageData) {
            $subPage = $subPages[$subPageData['slug']] = SubPage::query()->updateOrCreate(
                ['slug' => $subPageData['slug']],
                ['title' => $subPageData['title'], 'school' => School::tryFrom($subPageData['school'] ?? '')],
            );

            // One WordPress page can have had more than one address (/safeguarding-video and /safeguarding-videos).
            foreach ($subPageData['replaces'] as $oldUrl) {
                $replacedPages[self::normaliseUrl($oldUrl)] = $subPage;
            }
        }

        foreach (Audience::cases() as $audience) {
            $this->seedTiles($audience, $data[$audience->value], $replacedPages);
        }

        foreach ($data['sub-pages'] as $subPageData) {
            $this->seedTiles($subPages[$subPageData['slug']], $subPageData['tiles'], $replacedPages);
        }
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string}>  $tiles
     * @param  array<string, SubPage>  $replacedPages
     */
    private function seedTiles(TilePage $page, array $tiles, array $replacedPages): void
    {
        foreach ($tiles as $position => [$title, $url, $icon]) {
            $opens = $replacedPages[self::normaliseUrl($url)] ?? null;

            $link = $this->findMatchingLink($title, $url, $opens) ?? Link::query()->create([
                'title' => $title,
                'url' => $opens ? null : $url,
                'opens_sub_page_id' => $opens?->id,
                'icon' => self::iconFor($icon),
            ]);

            Placement::query()->updateOrCreate(
                ['link_id' => $link->id, ...$page->columns()],
                ['position' => $position + 1],
            );
        }
    }

    /**
     * The local copy made by intranet:import-wordpress-images if it's there (e.g. copied across from
     * another install), otherwise the image on the WordPress site.
     */
    public static function iconFor(string $uploadPath): string
    {
        $local = self::LOCAL_ICON_FOLDER.$uploadPath;

        return Storage::disk('public')->exists($local) ? $local : self::UPLOADS_URL.$uploadPath;
    }

    private function findMatchingLink(string $title, string $url, ?SubPage $opens): ?Link
    {
        $key = self::normaliseUrl($url);

        return Link::query()
            ->whereRaw('lower(title) = ?', [Str::lower($title)])
            ->get()
            ->first(fn (Link $link) => $opens
                ? $link->opens_sub_page_id === $opens->id
                : $link->url !== null && self::normaliseUrl($link->url) === $key);
    }

    public static function normaliseUrl(string $url): string
    {
        return Str::of($url)->trim()->lower()->replaceMatches('#^https?://#', '')->rtrim('/')->toString();
    }
}
