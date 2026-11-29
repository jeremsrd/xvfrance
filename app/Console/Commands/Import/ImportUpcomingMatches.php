<?php

namespace App\Console\Commands\Import;

use App\Models\Country;
use App\Models\UpcomingMatch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Matches à venir : prochains_matches.csv (date, heure de Paris, code World Rugby de l'adversaire, compétition, stade,
 * stage), tenu à jour pendant les séances. La table est reconstruite à chaque import.
 */
class ImportUpcomingMatches extends Command
{
    protected $signature = 'xv:import-upcoming-matches
        {file=database/data/sources/prochains_matches.csv : Matches à venir du XV de France}
        {--dry-run : Afficher le bilan sans rien écrire}';

    protected $description = 'Reconstruit la liste des matches à venir (page d\'accueil)';

    public function handle(): int
    {
        $path = $this->argument('file');
        $path = str_starts_with($path, '/') ? $path : base_path($path);
        if (!is_file($path)) {
            $this->error("Fichier introuvable : {$path}");
            return self::FAILURE;
        }

        $countries = Country::pluck('id', 'code');
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, escape: '');
        $matches = [];
        $problems = [];
        while (($line = fgetcsv($handle, escape: '')) !== false) {
            $row = array_combine($header, $line);
            if (!isset($countries[$row['adversaire']])) {
                $problems[] = [$row['date'], $row['adversaire'], 'pays absent de la base'];
                continue;
            }

            $matches[] = [
                'match_date' => $row['date'],
                'kickoff_time' => $row['heure'] ?: null,
                'opponent_id' => $countries[$row['adversaire']],
                'competition' => $row['competition'] ?: null,
                'venue' => $row['stade'] ?: null,
                'stage' => $row['stage'] ?: null,
            ];
        }
        fclose($handle);

        if ($problems) {
            $this->warn('Lignes ignorées :');
            $this->table(['Date', 'Adversaire', 'Problème'], $problems);
        }
        if (!$this->option('dry-run')) {
            DB::transaction(function () use ($matches) {
                UpcomingMatch::query()->delete();
                foreach ($matches as $match) {
                    UpcomingMatch::create($match);
                }
            });
        }
        $this->info(count($matches) . ' match(es) à venir' . ($this->option('dry-run') ? ' (dry-run)' : '') . '.');

        return self::SUCCESS;
    }
}
