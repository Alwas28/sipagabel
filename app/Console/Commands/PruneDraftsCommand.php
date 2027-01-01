<?php

namespace App\Console\Commands;

use App\Models\ResponseSession;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:prune-drafts')]
#[Description('Menghapus pengisian yang tidak diselesaikan, termasuk identitasnya')]
class PruneDraftsCommand extends Command
{
    public function handle(): int
    {
        $count = ResponseSession::query()
            ->whereNull('submitted_at')
            ->where('created_at', '<', now()->subHours(config('sipagabel.draft_hours')))
            ->delete();

        $this->info("{$count} pengisian yang tidak selesai dihapus.");

        return self::SUCCESS;
    }
}
