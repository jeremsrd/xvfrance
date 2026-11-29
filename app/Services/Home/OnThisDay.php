<?php

namespace App\Services\Home;

use App\Enums\EventType;
use App\Enums\TeamSide;
use App\Models\MatchEvent;
use App\Models\MatchLineup;
use App\Models\RugbyMatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * « Ce jour-là » de la page d'accueil : un match joué le même jour (mois et jour) une année passée, à défaut le plus
 * proche à ± 3 jours, avec son image, son capitaine, ses marqueurs et quelques portraits.
 */
class OnThisDay
{
    private const WINDOW = 3;

    /**
     * Tableau main, exact, image, imageIsMatch, captain, scorers ([type => [nom => nombre]], joueurs français),
     * portraits (4 au plus : capitaine, marqueurs, autres), others (3 au plus) ; null si aucun match à ± 3 jours.
     */
    public function for(Carbon $day): ?array
    {
        $day = $day->copy()->startOfDay();

        $candidates = $this->candidates($day)
            ->map(fn (RugbyMatch $m) => [$m, $this->gap($day, $m->match_date)])
            ->filter(fn (array $c) => $c[1] <= self::WINDOW)
            // Le jour même d'abord ; à écart égal, un match avec photo passe devant ; puis le plus récent
            ->sort(fn (array $a, array $b) => [$a[1], $b[0]->photos->isNotEmpty(), $b[0]->match_date]
                <=> [$b[1], $a[0]->photos->isNotEmpty(), $a[0]->match_date])
            ->values();

        if ($candidates->isEmpty()) {
            return null;
        }

        [$main, $gap] = $candidates->first();
        $photo = $main->photos->first();

        // Points seulement (pas les cartons), toujours dans cet ordre ; les noms dans l'ordre du match
        $types = [EventType::ESSAI, EventType::TRANSFORMATION, EventType::PENALITE, EventType::DROP];
        $events = MatchEvent::with('player')
            ->where('match_id', $main->id)
            ->whereIn('event_type', $types)
            ->where('team_side', TeamSide::FRANCE)
            ->whereNotNull('player_id')
            ->orderBy('minute')->orderBy('id')
            ->get();
        $scorerIds = $events->pluck('player_id')->flip();
        $scorers = collect($types)
            ->mapWithKeys(fn (EventType $type) => [$type->value => $events
                ->filter(fn (MatchEvent $e) => $e->event_type === $type)
                ->map(fn (MatchEvent $e) => $e->player->last_name)
                ->countBy()->all()])
            ->filter();

        $lineup = MatchLineup::with('player')
            ->where('match_id', $main->id)
            ->where('team_side', TeamSide::FRANCE)
            ->played()
            ->orderBy('jersey_number')
            ->get();

        $portraits = $lineup
            ->filter(fn (MatchLineup $l) => $l->player->photo_path)
            ->sortBy(fn (MatchLineup $l) => [$l->is_captain ? 0 : 1, isset($scorerIds[$l->player_id]) ? 0 : 1, $l->jersey_number])
            ->take(4)
            ->map(fn (MatchLineup $l) => ['player' => $l->player, 'url' => $l->player->photo_path, 'captain' => (bool) $l->is_captain])
            ->values();

        return [
            'main' => $main,
            'exact' => $gap === 0,
            'image' => $photo?->path ?? $main->venue?->photo_path,
            'imageIsMatch' => $photo !== null,
            'captain' => $lineup->firstWhere('is_captain', true)?->player,
            'scorers' => $scorers->all(),
            'portraits' => $portraits,
            'others' => $candidates->slice(1)->take(3)->map(fn (array $c) => $c[0])->values(),
        ];
    }

    /**
     * Matches des années passées dont le mois et le jour tombent dans la fenêtre de ± 3 jours (fin d'année comprise).
     * Un 29/02 compte comme le 28/02 d'une année non bissextile.
     */
    private function candidates(Carbon $day): Collection
    {
        $monthDays = [];
        for ($offset = -self::WINDOW; $offset <= self::WINDOW; $offset++) {
            $date = $day->copy()->addDays($offset);
            $monthDays[] = [$date->month, $date->day];
            if ($date->month === 2 && $date->day === 28 && !$date->isLeapYear()) {
                $monthDays[] = [2, 29];
            }
        }

        return RugbyMatch::with(['opponent', 'venue.names', 'edition.competition', 'photos'])
            ->whereYear('match_date', '<', $day->year)
            ->where(function (Builder $query) use ($monthDays) {
                foreach ($monthDays as [$month, $dayOfMonth]) {
                    $query->orWhere(fn (Builder $q) => $q->whereMonth('match_date', $month)->whereDay('match_date', $dayOfMonth));
                }
            })
            ->get();
    }

    /** Écart en jours entre $day et l'anniversaire de $date le plus proche (année précédente, en cours ou suivante) */
    private function gap(Carbon $day, Carbon $date): int
    {
        return collect([$day->year - 1, $day->year, $day->year + 1])
            ->map(fn (int $year) => (int) abs($day->diffInDays($this->anniversary($date, $year), false)))
            ->min();
    }

    /** Le même mois et jour une autre année, sans débordement : un 29/02 devient le 28/02 d'une année non bissextile */
    private function anniversary(Carbon $date, int $year): Carbon
    {
        $month = Carbon::create($year, $date->month, 1);

        return $month->day(min($date->day, $month->daysInMonth));
    }
}
