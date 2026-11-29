<?php

namespace App\Services;

use App\Models\Club;
use App\Models\Country;
use App\Models\Player;
use App\Models\RugbyMatch;
use App\Models\Venue;
use App\Models\VenueName;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Recherche unique de l'accueil : joueurs, matches, adversaires, stades et clubs, sans tenir compte des accents
 * ni de la casse. Chaque mot de la requête doit commencer un mot de ce qui est cherché, dans n'importe quel ordre.
 */
class SearchService
{
    public const MIN_LENGTH = 2;

    /** Mots ignorés pour trouver l'adversaire d'un match : « France-Galles 1999 », « France contre Galles » */
    private const MATCH_NOISE = ['france', 'contre', 'vs', 'v', 'face', 'a', 'match'];

    /**
     * @return array{players: Collection<int, Player>, matches: Collection<int, RugbyMatch>, opponents: Collection<int, Country>, venues: Collection<int, Venue>, clubs: Collection<int, Club>}
     */
    public function search(string $query, int $perGroup = 5): array
    {
        $normalized = Venue::normalizeName($query);
        $groups = ['players' => collect(), 'matches' => collect(), 'opponents' => collect(), 'venues' => collect(), 'clubs' => collect()];
        if (mb_strlen($normalized) < self::MIN_LENGTH) {
            return $groups;
        }

        // Seulement lettres et chiffres : rien qui puisse servir de joker dans un LIKE
        $words = array_slice(array_values(array_filter(explode(' ', preg_replace('/[^a-z0-9 ]/', '', $normalized)), fn ($w) => $w !== '')), 0, 8);
        $year = collect($words)->first(fn ($w) => preg_match('/^(18|19|20)\d{2}$/', $w));
        $nameWords = array_values(array_filter($words, fn ($w) => $w !== $year));
        $countryWords = array_values(array_filter($nameWords, fn ($w) => !in_array($w, self::MATCH_NOISE, true)));

        $opponents = $this->opponents($countryWords);

        return [
            'players' => $this->players($nameWords, $perGroup),
            'matches' => $year ? $this->matches($opponents, (int) $year, $perGroup) : collect(),
            'opponents' => $opponents->take($perGroup)->values(),
            'venues' => $this->venues($words, $perGroup),
            'clubs' => $this->clubs($words, $perGroup),
        ];
    }

    /**
     * Résultats prêts à afficher, groupe par groupe : titre, lignes (texte, précision, lien) et lien « voir tout ».
     *
     * @return array<string, array{title: string, more: ?string, items: array<int, array{label: string, detail: ?string, url: string}>}>
     */
    public function present(array $results, string $query): array
    {
        $groups = [];
        $add = function (string $key, string $title, ?string $more, callable $item) use (&$groups, $results) {
            if ($results[$key]->isNotEmpty()) {
                $groups[$key] = ['title' => $title, 'more' => $more, 'items' => $results[$key]->map($item)->values()->all()];
            }
        };

        $add('players', 'Joueurs', route('players.index', ['search' => trim($query), 'team' => 'tous']), fn (Player $p) => [
            'label' => $p->fullName(),
            'detail' => trim(($p->country?->name ?? '') . ' · ' . $p->caps . ' sélection' . ($p->caps > 1 ? 's' : ''), ' ·'),
            'url' => route('players.show', $p),
        ]);

        $first = $results['matches']->first();
        $add('matches', 'Matches', $first ? route('matches.index', [
            'search' => $first->opponent->name, 'de' => $first->match_date->year, 'a' => $first->match_date->year,
        ]) : null, fn (RugbyMatch $m) => [
            'label' => self::matchLabel($m),
            'detail' => $m->edition?->label,
            'url' => route('matches.show', $m),
        ]);

        $add('opponents', 'Adversaires', route('opponents.index'), fn (Country $c) => [
            'label' => trim($c->flag_emoji . ' ' . $c->name),
            'detail' => $c->matches_count . ' match' . ($c->matches_count > 1 ? 'es' : ''),
            'url' => route('opponents.show', $c->code),
        ]);

        $add('venues', 'Stades', route('venues.index'), fn (Venue $v) => [
            'label' => $v->name,
            'detail' => $v->city,
            'url' => route('venues.show', $v),
        ]);

        $add('clubs', 'Clubs', route('clubs.index'), fn (Club $c) => [
            'label' => $c->name,
            'detail' => $c->city,
            'url' => route('clubs.show', $c),
        ]);

        return $groups;
    }

    /** « France 45-17 Argentine (21/11/2026) » : la France toujours en premier */
    public static function matchLabel(RugbyMatch $match): string
    {
        return sprintf('France %d-%d %s (%s)', $match->france_score, $match->opponent_score,
            $match->opponent->name, $match->match_date->format('d/m/Y'));
    }

    private function players(array $words, int $limit): Collection
    {
        if ($words === []) {
            return collect();
        }

        $franceId = Country::where('code', 'FRA')->value('id');
        $query = Player::with('country')->withCount(['lineups as caps' => fn ($q) => $q->played()]);
        // Chaque mot est le début d'un mot de la clé : « dupont », « ibanez », « jean louis »
        foreach ($words as $word) {
            $query->where(fn ($q) => $q->where('search_key', 'like', "{$word}%")->orWhere('search_key', 'like', "% {$word}%"));
        }

        return $query
            ->orderByRaw('CASE WHEN country_id = ? THEN 0 ELSE 1 END', [$franceId ?? 0])
            ->orderByDesc('caps')->orderBy('last_name')->orderBy('first_name')
            ->limit($limit)->get();
    }

    /** Adversaires de la France dont le nom ou le code contient tous les mots (débuts de mots), les plus affrontés d'abord */
    private function opponents(array $words): Collection
    {
        if ($words === []) {
            return collect();
        }

        return Country::where('code', '!=', 'FRA')->has('matchesAsOpponent')
            ->withCount('matchesAsOpponent as matches_count')->get()
            ->filter(fn (Country $c) => $this->containsAll(Venue::normalizeName($c->name) . ' ' . mb_strtolower($c->code), $words))
            ->sortBy([['matches_count', 'desc'], ['name', 'asc']])
            ->values();
    }

    private function matches(Collection $opponents, int $year, int $limit): Collection
    {
        if ($opponents->isEmpty()) {
            return collect();
        }

        return RugbyMatch::with(['opponent', 'edition'])
            ->whereIn('opponent_id', $opponents->pluck('id'))
            ->whereYear('match_date', $year)
            ->orderBy('match_date')
            ->limit($limit)->get();
    }

    /** Stades par nom, ville ou ancien nom, ceux où la France a le plus joué d'abord */
    private function venues(array $words, int $limit): Collection
    {
        return Venue::with('names')->withCount('matches')->get()
            ->filter(fn (Venue $v) => $this->containsAll(Venue::normalizeName(implode(' ', [
                $v->name, $v->city, ...$v->names->map(fn (VenueName $n) => $n->name),
            ])), $words))
            ->sortBy([['matches_count', 'desc'], ['name', 'asc']])->take($limit)->values();
    }

    /** Clubs par nom ou ville (« toulouse » trouve le Stade toulousain), ceux qui ont le plus d'internationaux d'abord */
    private function clubs(array $words, int $limit): Collection
    {
        return Club::withCount(['memberships as internationals_count' => fn ($q) => $q->select(DB::raw('count(distinct player_id)'))])
            ->orderByDesc('internationals_count')->orderBy('name')->get()
            ->filter(fn (Club $c) => $this->containsAll(Venue::normalizeName($c->name . ' ' . $c->city), $words))
            ->take($limit)->values();
    }

    /** Chaque mot commence un des mots du texte (« galles » dans « pays de galles », « nz » dans « nzl ») */
    private function containsAll(string $haystack, array $words): bool
    {
        $haystack = ' ' . $haystack;
        foreach ($words as $word) {
            if (!str_contains($haystack, ' ' . $word)) {
                return false;
            }
        }

        return true;
    }
}
