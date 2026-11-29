<?php

namespace App\Services\Home;

use App\Enums\NewsKind;
use App\Enums\TeamSide;
use App\Models\MatchLineup;
use App\Models\NewsItem;
use App\Models\Player;
use App\Models\RugbyMatch;
use App\Services\RecordsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Actus de la base, tirées des feuilles de match : résultat, premières sélections et records de chaque match
 * depuis $from. Idempotent : les actus de la base sont supprimées puis recréées, les actus de presse restent.
 */
class NewsGenerator
{
    /** Classements suivis => libellé dans les titres */
    private const BOARDS = ['selections' => 'sélections', 'essais' => 'essais', 'points' => 'points'];

    private const TOP = 10;

    public function __construct(private RecordsService $records = new RecordsService())
    {
    }

    public function generate(Carbon $from = new Carbon('2026-01-01')): int
    {
        return DB::transaction(function () use ($from) {
            NewsItem::whereIn('kind', NewsKind::fromDatabase())->delete();

            $matches = RugbyMatch::with(['opponent', 'edition.competition'])
                ->whereDate('match_date', '>=', $from->toDateString())
                ->orderBy('match_date')->orderBy('id')
                ->get();
            if ($matches->isEmpty()) {
                return 0;
            }

            $lineups = MatchLineup::with('player')->played()
                ->where('team_side', TeamSide::FRANCE)
                ->whereIn('match_id', $matches->modelKeys())
                ->orderBy('jersey_number')
                ->get()
                ->groupBy('match_id');
            $firstCaps = $this->firstCapDates($lineups->flatten()->pluck('player_id')->unique()->all());

            $created = 0;
            // Les classements juste avant le premier match, puis après chaque journée : chaque « après » sert
            // d'« avant » à la journée suivante (deux calculs par journée et par classement au lieu de deux par match)
            $before = $this->standingsAt($matches->first()->match_date, inclusive: false);
            foreach ($matches->groupBy(fn (RugbyMatch $m) => $m->match_date->toDateString()) as $date => $sameDay) {
                $after = $this->standingsAt(Carbon::parse($date), inclusive: true);
                foreach ($sameDay as $match) {
                    $played = $lineups->get($match->id, collect());
                    $created += $this->result($match);
                    $created += $this->debuts($match, $played->filter(fn (MatchLineup $l) => ($firstCaps[$l->player_id] ?? null) === $date));
                    $created += $this->recordsOf($match, $played->pluck('player'), $before, $after);
                }
                $before = $after;
            }

            return $created;
        });
    }

    private function result(RugbyMatch $match): int
    {
        $score = $match->france_score . '-' . $match->opponent_score;
        $title = match (true) {
            $match->france_score > $match->opponent_score => 'La France bat ' . $match->opponent->withArticle() . ' ' . $score,
            $match->france_score < $match->opponent_score => 'La France s\'incline face ' . $match->opponent->withArticle('à') . ' ' . $score,
            default => 'La France fait match nul face ' . $match->opponent->withArticle('à') . ' ' . $score,
        };

        $this->create($match, NewsKind::RESULT, $title, $match->edition?->label ?: $match->edition?->competition?->name, $this->matchUrl($match));

        return 1;
    }

    /** @param  Collection<int, MatchLineup>  $debutants */
    private function debuts(RugbyMatch $match, Collection $debutants): int
    {
        if ($debutants->isEmpty()) {
            return 0;
        }
        $opponent = $match->opponent->withArticle('à');
        $title = $debutants->count() === 1
            ? 'Première sélection face ' . $opponent
            : $debutants->count() . ' nouveaux internationaux face ' . $opponent;
        $names = $debutants->map(fn (MatchLineup $l) => $l->player->fullName()
            . ($l->player->cap_number ? ' (n° ' . $this->number($l->player->cap_number) . ')' : ''));

        $this->create($match, NewsKind::DEBUT, $title, $names->implode(', '), $this->matchUrl($match));

        return 1;
    }

    /**
     * Une actu par joueur et par classement quand il prend ou égale la 1re place, ou entre dans le top 10
     * (égaler le 10ᵉ compte) ; monter à l'intérieur du top 10 n'en fait pas.
     *
     * @param  Collection<int, Player>  $players  joueurs français qui ont joué le match
     * @param  array<string, array{totals: array<int, int>, ranked: list<int>}>  $before
     * @param  array<string, array{totals: array<int, int>, ranked: list<int>}>  $after
     */
    private function recordsOf(RugbyMatch $match, Collection $players, array $before, array $after): int
    {
        $created = 0;
        foreach ($players as $player) {
            foreach (self::BOARDS as $board => $label) {
                $old = $before[$board]['totals'][$player->id] ?? null;
                $new = $after[$board]['totals'][$player->id] ?? null;
                if ($new === null || $new === $old) {
                    continue;
                }
                $oldRank = $old === null ? null : $this->rank($before[$board]['ranked'], $old);
                $newRank = $this->rank($after[$board]['ranked'], $new);
                $wasSole = $oldRank === 1 && $this->holders($before[$board]['ranked'], $old) === 1;
                $isSole = $newRank === 1 && $this->holders($after[$board]['ranked'], $new) === 1;

                $verb = match (true) {
                    $isSole && !$wasSole => 'prend le record',
                    $newRank === 1 && $oldRank !== 1 => 'égale le record',
                    $newRank <= self::TOP && ($oldRank === null || $oldRank > self::TOP) => 'entre dans le top ' . self::TOP,
                    default => null,
                };
                if ($verb === null) {
                    continue;
                }
                $this->create(
                    $match, NewsKind::RECORD,
                    $player->fullName() . ' ' . $verb . ' des ' . $label . ' (' . $this->number($new) . ')',
                    null,
                    // Fragment propre à l'actu : un joueur peut en avoir plusieurs (classements, matches) et (kind, url) est unique
                    route('players.show', $player, false) . '#record-' . $board . '-' . $match->match_date->toDateString(),
                    $player,
                );
                $created++;
            }
        }

        return $created;
    }

    /**
     * Totaux de chaque classement à une date (types simples : rien n'est gardé des modèles).
     *
     * @return array<string, array{totals: array<int, int>, ranked: list<int>}>
     */
    private function standingsAt(Carbon $date, bool $inclusive): array
    {
        $boards = [];
        foreach (array_keys(self::BOARDS) as $board) {
            $totals = $this->records->standings($board, $date, $inclusive)
                ->mapWithKeys(fn (object $row) => [$row->player->id => $row->total])
                ->all();
            $ranked = array_values($totals);
            rsort($ranked);
            $boards[$board] = ['totals' => $totals, 'ranked' => $ranked];
        }

        return $boards;
    }

    /** Rang d'un total dans un classement trié décroissant : 1 + nombre de totaux strictement supérieurs */
    private function rank(array $ranked, int $total): int
    {
        $rank = 1;
        foreach ($ranked as $other) {
            if ($other <= $total) {
                break;
            }
            $rank++;
        }

        return $rank;
    }

    /** Nombre de joueurs à ce total (pour savoir si la 1re place est partagée) */
    private function holders(array $ranked, int $total): int
    {
        return count(array_filter($ranked, fn (int $other) => $other === $total));
    }

    /**
     * Date (Y-m-d) de la première sélection jouée de chaque joueur.
     *
     * @param  list<int>  $playerIds
     * @return array<int, string>
     */
    private function firstCapDates(array $playerIds): array
    {
        return MatchLineup::query()->played()
            ->where('match_lineups.team_side', TeamSide::FRANCE)
            ->whereIn('match_lineups.player_id', $playerIds)
            ->join('matches', 'matches.id', '=', 'match_lineups.match_id')
            ->groupBy('match_lineups.player_id')
            ->selectRaw('match_lineups.player_id AS player_id, MIN(matches.match_date) AS first_date')
            ->pluck('first_date', 'player_id')
            ->map(fn (string $date) => Carbon::parse($date)->toDateString())
            ->all();
    }

    private function create(RugbyMatch $match, NewsKind $kind, string $title, ?string $detail, string $url, ?Player $player = null): void
    {
        NewsItem::create([
            'kind' => $kind,
            'title' => $title,
            'detail' => $detail,
            'url' => $url,
            'published_at' => $match->match_date->toDateString(),
            'match_id' => $match->id,
            'player_id' => $player?->id,
        ]);
    }

    private function matchUrl(RugbyMatch $match): string
    {
        return route('matches.show', $match, false);
    }

    private function number(int $n): string
    {
        return number_format($n, 0, ',', "\u{202F}");
    }
}
