<?php

namespace App\Console\Commands\Maintenance;

use App\Services\Home\NewsGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class GenerateNews extends Command
{
    protected $signature = 'xv:generate-news {--from=2026-01-01 : Premier jour des matches traités (AAAA-MM-JJ)}';

    protected $description = 'Recrée les actus de la base (résultats, premières sélections, records) à partir des feuilles de match';

    public function handle(NewsGenerator $generator): int
    {
        try {
            $from = Carbon::createFromFormat('!Y-m-d', (string) $this->option('from'));
        } catch (\Throwable) {
            $from = false;
        }
        if (!$from) {
            $this->error('Date --from invalide (format attendu : AAAA-MM-JJ).');

            return self::FAILURE;
        }

        $count = $generator->generate($from);
        $this->info("{$count} actu(s) de la base générée(s) depuis le {$from->format('d/m/Y')}.");

        return self::SUCCESS;
    }
}
