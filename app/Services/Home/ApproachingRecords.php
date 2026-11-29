<?php

namespace App\Services\Home;

use App\Enums\TeamSide;
use App\Models\MatchLineup;
use App\Models\Player;
use App\Services\RecordsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Records en approche de la page d'accueil : les joueurs en activité qui approchent d'un rang du top 10 (ou du record)
 * des sélections, des essais ou des points, avec le joueur juste devant eux et l'écart à combler.
 */
class ApproachingRecords
{
    private const BOARDS = ['selections' => 'sélections', 'essais' => 'essais', 'points' => 'points'];

    public function __construct(private RecordsService $records = new RecordsService())
    {
    }

    /**
     * Records d'abord, puis les plus proches de leur cible (rapport total / cible) ; un joueur une seule fois.
     *
     * @return Collection<int, object{player: Player, board: string, label: string, total: int, gap: int, target: object{player: Player, total: int}, targetRank: int, isRecord: bool, ratio: float}>
     */
    public function get(int $limit = 4): Collection
    {
        $key = 'approaching:' . md5($this->records->dataFingerprint()) . ':' . Carbon::now()->year;

        // Le cache de production n'accepte pas d'objets au retour (cache.serializable_classes) : des tableaux simples,
        // puis les joueurs rechargés
        $rows = collect(Cache::remember($key, now()->addWeek(), fn () => $this->compute()->map(fn ($item) => [
            'player' => $item->player->id,
            'board' => $item->board,
            'total' => $item->total,
            'target' => $item->target->player->id,
            'targetTotal' => $item->target->total,
            'targetRank' => $item->targetRank,
        ])->all()))->take($limit);
        $players = Player::whereIn('id', $rows->pluck('player')->merge($rows->pluck('target')))->get()->keyBy('id');

        return $rows->map(fn (array $row) => (object) [
            'player' => $players[$row['player']],
            'board' => $row['board'],
            'label' => self::BOARDS[$row['board']],
            'total' => $row['total'],
            'gap' => $row['targetTotal'] - $row['total'],
            'target' => (object) ['player' => $players[$row['target']], 'total' => $row['targetTotal']],
            'targetRank' => $row['targetRank'],
            'isRecord' => $row['targetRank'] === 1,
            'ratio' => $row['total'] / $row['targetTotal'],
        ])->values();
    }

    /** @return Collection<int, object>  tous les joueurs en approche, dans l'ordre d'affichage */
    private function compute(): Collection
    {
        // En activité : au moins une sélection jouée depuis le 1er janvier de l'année précédente
        $active = MatchLineup::where('team_side', TeamSide::FRANCE)->played()
            ->whereHas('match', fn ($q) => $q->whereDate('match_date', '>=', Carbon::now()->subYear()->startOfYear()->toDateString()))
            ->distinct()->pluck('player_id')->flip();

        $items = collect();
        foreach (self::BOARDS as $board => $label) {
            $standings = $this->records->standings($board);
            foreach ($standings as $i => $row) {
                if (!isset($active[$row->player->id])) {
                    continue;
                }
                // Cible : le premier joueur au-dessus avec un total strictement supérieur
                $target = $standings->slice(0, $i)->reverse()->first(fn ($r) => $r->total > $row->total);
                if (!$target) {
                    continue;
                }
                // Rang de ce total (1 = record), les ex aequo partageant le même rang
                $targetRank = $standings->search(fn ($r) => $r->total === $target->total) + 1;
                $items->push((object) [
                    'player' => $row->player,
                    'board' => $board,
                    'label' => $label,
                    'total' => $row->total,
                    'gap' => $target->total - $row->total,
                    'target' => $target,
                    'targetRank' => $targetRank,
                    'isRecord' => $targetRank === 1,
                    'ratio' => $row->total / $target->total,
                ]);
            }
        }

        return $items
            ->filter(fn ($item) => $item->targetRank <= 10)
            ->sortBy([fn ($a, $b) => $b->isRecord <=> $a->isRecord, fn ($a, $b) => $b->ratio <=> $a->ratio])
            ->unique(fn ($item) => $item->player->id)
            ->values();
    }
}
