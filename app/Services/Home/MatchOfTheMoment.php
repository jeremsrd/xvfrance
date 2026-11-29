<?php

namespace App\Services\Home;

use App\Models\RugbyMatch;
use App\Models\UpcomingMatch;
use App\Support\RecordSummary;
use Illuminate\Support\Carbon;

/**
 * Match du moment de la page d'accueil : le prochain match connu (avec le face-à-face contre cet adversaire), ou à
 * défaut le dernier match joué.
 */
class MatchOfTheMoment
{
    /**
     * - `upcoming` / `live` (coup d'envoi passé, feuille pas encore importée) : upcoming, kickoff, record, last, firstYear ;
     * - `latest` : match (dernier joué) ;
     * - null si la base n'a aucun match.
     */
    public function get(): ?array
    {
        $upcoming = UpcomingMatch::next();

        if ($upcoming) {
            $kickoff = $upcoming->kickoff();
            $headToHead = RugbyMatch::where('opponent_id', $upcoming->opponent_id);
            $firstDate = (clone $headToHead)->min('match_date');

            return [
                'state' => $kickoff && $kickoff->lessThanOrEqualTo(Carbon::now()) ? 'live' : 'upcoming',
                'upcoming' => $upcoming,
                'kickoff' => $kickoff,
                'record' => RecordSummary::fromQuery($headToHead),
                'last' => (clone $headToHead)->with('venue')->orderByDesc('match_date')->take(3)->get(),
                'firstYear' => $firstDate ? Carbon::parse($firstDate)->year : null,
            ];
        }

        $match = RugbyMatch::with(['opponent', 'venue.names', 'edition.competition'])
            ->orderByDesc('match_date')
            ->first();

        return $match ? ['state' => 'latest', 'match' => $match] : null;
    }
}
