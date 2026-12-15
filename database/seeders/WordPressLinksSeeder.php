<?php

namespace Database\Seeders;

use App\Enums\Audience;
use App\Models\Link;
use App\Models\LinkAudience;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the tiles from the WordPress intranet (database/data/wordpress-links.json).
 *
 * A tile that appears on several pages with the same title and URL becomes one link tagged
 * with each of those pages, keeping its position on each. Safe to run more than once.
 */
class WordPressLinksSeeder extends Seeder
{
    public const string UPLOADS_URL = 'https://intranet.cranleigh.org/wp-content/uploads/';

    public const string LOCAL_ICON_FOLDER = 'icons/wordpress/';

    public function run(): void
    {
        $pages = json_decode(file_get_contents(database_path('data/wordpress-links.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach (Audience::cases() as $audience) {
            foreach ($pages[$audience->value] as $position => [$title, $url, $icon]) {
                $link = $this->findMatchingLink($title, $url) ?? Link::query()->create([
                    'title' => $title,
                    'url' => $url,
                    'icon' => self::iconFor($icon),
                ]);

                LinkAudience::query()->updateOrCreate(
                    ['link_id' => $link->id, 'audience' => $audience->value],
                    ['position' => $position + 1],
                );
            }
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

    private function findMatchingLink(string $title, string $url): ?Link
    {
        $key = self::normaliseUrl($url);

        return Link::query()
            ->whereRaw('lower(title) = ?', [Str::lower($title)])
            ->get()
            ->first(fn (Link $link) => self::normaliseUrl($link->url) === $key);
    }

    public static function normaliseUrl(string $url): string
    {
        return Str::of($url)->trim()->lower()->replaceMatches('#^https?://#', '')->rtrim('/')->toString();
    }
}
