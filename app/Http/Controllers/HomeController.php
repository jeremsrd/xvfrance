<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Enums\TeamSide;
use App\Models\MatchEvent;
use App\Models\NewsItem;
use App\Models\Player;
use App\Models\RugbyMatch;
use App\Models\UpcomingMatch;
use App\Models\Venue;
use App\Services\Home\ApproachingRecords;
use App\Services\Home\MatchOfTheMoment;
use App\Services\Home\OnThisDay;
use App\Support\Eras;
use App\Support\RecordSummary;
use Illuminate\Support\Carbon;

class HomeController extends Controller
{
    public function index(MatchOfTheMoment $moment, ApproachingRecords $approaching, OnThisDay $onThisDay)
    {
        $record = RecordSummary::fromQuery(RugbyMatch::query());
        $firstDate = RugbyMatch::min('match_date');
        $firstYear = $firstDate ? Carbon::parse($firstDate)->year : 1906;
        $today = Carbon::now(UpcomingMatch::TIMEZONE);

        $stats = [
            'matches' => $record->total,
            'players' => Player::french()->count(),
            'tries' => MatchEvent::where('team_side', TeamSide::FRANCE)->where('event_type', EventType::ESSAI)->count(),
            'opponents' => RugbyMatch::distinct()->count('opponent_id'),
            'venues' => Venue::has('matches')->count(),
        ];

        // Bilan de chaque époque, sur sa période (l'époque en cours va jusqu'à l'année courante)
        $eras = collect(Eras::all())->map(fn (array $era) => (object) ($era + [
            'record' => RecordSummary::fromQuery(RugbyMatch::whereYear('match_date', '>=', $era['from'])
                ->whereYear('match_date', '<=', $era['to'] ?? $today->year)),
            'url' => route('matches.index', array_filter(['de' => $era['from'], 'a' => $era['to']])),
        ]));

        return view('home.index', [
            'record' => $record,
            'firstYear' => $firstYear,
            'years' => $today->year - $firstYear,
            'today' => $today,
            'stats' => $stats,
            'moment' => $moment->get(),
            'approaching' => $approaching->get(4),
            'news' => NewsItem::latestFirst()->take(8)->get(),
            'recent' => RugbyMatch::with(['opponent', 'edition.competition'])->orderByDesc('match_date')->take(10)->get(),
            // Le jour de Paris, en date simple : OnThisDay compare des dates dans le fuseau de l'application
            'onThisDay' => $onThisDay->for(Carbon::parse($today->toDateString())),
            'eras' => $eras,
        ]);
    }
}
