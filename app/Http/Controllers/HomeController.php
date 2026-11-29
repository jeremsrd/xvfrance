<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Enums\TeamSide;
use App\Models\MatchEvent;
use App\Enums\NewsKind;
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
            'news' => $this->homeNews(),
            'recent' => RugbyMatch::with(['opponent', 'edition.competition'])->orderByDesc('match_date')->take(10)->get(),
            // Le jour de Paris, en date simple : OnThisDay compare des dates dans le fuseau de l'application
            'onThisDay' => $onThisDay->for(Carbon::parse($today->toDateString())),
            'eras' => $eras,
        ]);
    }

    /**
     * 8 actus : la moitié de la base, la moitié de la presse (sinon la presse, plus fréquente, chasse les actus de la
     * base) ; quand une sorte en a moins de 4, l'autre complète. Triées de la plus récente à la plus ancienne.
     */
    private function homeNews(int $total = 8): \Illuminate\Support\Collection
    {
        $database = NewsItem::latestFirst()->whereIn('kind', NewsKind::fromDatabase())->take($total)->get();
        $press = NewsItem::latestFirst()->where('kind', NewsKind::PRESS)->take($total)->get();
        $half = intdiv($total, 2);
        $fromDatabase = max($half, $total - $press->count());

        return $database->take($fromDatabase)
            ->merge($press->take($total - min($fromDatabase, $database->count())))
            ->sortByDesc(fn (NewsItem $item) => $item->published_at->timestamp)
            ->values();
    }
}
