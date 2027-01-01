<?php

namespace App\Console\Commands;

use App\Models\LegacyQuestionnaire;
use App\Models\LegacyResponse;
use App\Services\LegacyDumpParser;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[Signature('app:import-legacy {path : Berkas SQL database versi 1.0}')]
#[Description('Mengimpor data versi 1.0 ke arsip; aman dijalankan berulang')]
class ImportLegacyCommand extends Command
{
    public function handle(LegacyDumpParser $parser): int
    {
        $path = $this->argument('path');

        if (! is_file($path)) {
            $this->error('Berkas tidak ditemukan.');

            return self::FAILURE;
        }

        $sql = file_get_contents($path);

        try {
            $questionnaires = $parser->questionnaires($sql);
            $responses = $parser->responses($sql);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        DB::transaction(function () use ($questionnaires, $responses): void {
            LegacyQuestionnaire::query()->toBase()->upsert($questionnaires, 'id');

            foreach (array_chunk($responses, 200) as $chunk) {
                LegacyResponse::query()->toBase()->upsert($chunk, 'id');
            }
        });

        $this->info(count($questionnaires).' kuesioner dan '.count($responses).' pengisian versi 1.0 tersimpan di arsip.');

        return self::SUCCESS;
    }
}
