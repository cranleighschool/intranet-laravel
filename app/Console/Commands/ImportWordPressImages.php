<?php

namespace App\Console\Commands;

use App\Enums\Audience;
use App\Models\Link;
use Database\Seeders\WordPressLinksSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Signature('intranet:import-wordpress-images')]
#[Description('Copy tile icons and home page photos from the WordPress intranet into this app')]
class ImportWordPressImages extends Command
{
    private const string UPLOADS = WordPressLinksSeeder::UPLOADS_URL;

    public function handle(): int
    {
        $links = Link::query()->where('icon', 'like', self::UPLOADS.'%')->get();
        $copied = [];

        $this->components->info("Copying {$links->count()} link icons.");

        foreach ($links as $link) {
            // Several links share an icon: download each file once.
            $path = $copied[$link->icon] ??= $this->download($link->icon, WordPressLinksSeeder::LOCAL_ICON_FOLDER.Str::after($link->icon, self::UPLOADS));

            if ($path) {
                $link->update(['icon' => $path]);
            }
        }

        $this->components->info('Copying home page photos and the CEOP badge.');

        foreach (Audience::cases() as $audience) {
            $this->downloadToPublic($audience->imageUrl(), 'images/audiences/'.$audience->value.'.jpg');
        }
        $this->downloadToPublic(self::UPLOADS.'2016/09/CEOP.gif', 'images/CEOP.gif');

        return self::SUCCESS;
    }

    private function download(string $url, string $path): ?string
    {
        $response = Http::timeout(20)->get($url);

        if (! $response->successful() || ! str_starts_with($response->header('Content-Type'), 'image/')) {
            $this->components->warn("Skipped {$url} ({$response->status()})");

            return null;
        }

        Storage::disk('public')->put($path, $response->body());
        $this->line("  {$path}");

        return $path;
    }

    private function downloadToPublic(string $url, string $publicPath): void
    {
        if (file_exists(public_path($publicPath))) {
            return; // already copied
        }

        $response = Http::timeout(20)->get($url);

        if ($response->successful()) {
            file_put_contents(public_path($publicPath), $response->body());
            $this->line("  public/{$publicPath}");
        } else {
            $this->components->warn("Skipped {$url} ({$response->status()})");
        }
    }
}
