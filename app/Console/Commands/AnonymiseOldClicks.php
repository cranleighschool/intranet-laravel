<?php

namespace App\Console\Commands;

use App\Models\LinkClick;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('intranet:anonymise-clicks')]
#[Description('Remove who made each tile click once the click is more than a year old (the click itself is kept for statistics)')]
class AnonymiseOldClicks extends Command
{
    /**
     * How long a click keeps the user who made it. The privacy notice promises this period.
     */
    public const int KEEP_USER_FOR_MONTHS = 12;

    public function handle(): int
    {
        $anonymised = LinkClick::query()
            ->whereNotNull('user_id')
            ->where('clicked_at', '<', now()->subMonths(self::KEEP_USER_FOR_MONTHS))
            ->update(['user_id' => null]);

        $this->components->info("Anonymised {$anonymised} clicks.");

        return self::SUCCESS;
    }
}
