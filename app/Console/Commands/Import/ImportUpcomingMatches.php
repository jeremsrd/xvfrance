<?php

namespace App\Console\Commands\Import;

use App\Models\Country;
use App\Models\UpcomingMatch;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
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
            if ($line === [null]) {
                continue; // ligne vide
            }
            if (count($line) !== count($header)) {
                $problems[] = [$line[0] ?? '', '', count($line) . ' colonne(s) au lieu de ' . count($header)];
                continue;
            }
            $row = array_combine($header, $line);
            $date = rescue(fn () => Carbon::createFromFormat('!Y-m-d', $row['date']), null, false);
            if (!$date || $date->format('Y-m-d') !== $row['date']) {
                $problems[] = [$row['date'], $row['adversaire'], 'date invalide (attendu AAAA-MM-JJ)'];
                continue;
            }
            if ($row['heure'] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $row['heure'])) {
                $problems[] = [$row['date'], $row['adversaire'], 'heure invalide (attendu HH:MM)'];
                continue;
            }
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
