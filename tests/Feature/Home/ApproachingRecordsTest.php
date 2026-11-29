<?php

namespace Tests\Feature\Home;

use App\Enums\EventType;
use App\Models\MatchEvent;
use App\Models\MatchLineup;
use App\Models\Player;
use App\Models\RugbyMatch;
use App\Services\Home\ApproachingRecords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ApproachingRecordsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-29 10:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** $count sélections jouées, une par match, à partir de $from (une semaine d'écart) */
    private function caps(Player $player, int $count, string $from): void
    {
        $date = Carbon::parse($from);
        foreach (range(1, $count) as $_) {
            MatchLineup::factory()->create([
                'match_id' => RugbyMatch::factory()->create(['match_date' => $date->toDateString()])->id,
                'player_id' => $player->id,
            ]);
            $date->addWeek();
        }
    }

    private function tries(Player $player, int $count, RugbyMatch $match): void
    {
        MatchEvent::factory()->count($count)->create(['match_id' => $match->id, 'player_id' => $player->id, 'event_type' => EventType::ESSAI]);
    }

    public function test_active_player_close_to_record_comes_first(): void
    {
        [$holder, $second, $close, $chaser, $tryHolder] = Player::factory()->count(5)->create();
        $this->caps($holder, 10, '2005-01-01');
        $this->caps($second, 9, '2010-01-01');
        // Actif, à 1 du 2ᵉ des sélections : rapport 8/9, mais pas un record
        $this->caps($close, 8, '2026-01-01');
        // Actif, à 3 du record des essais : rapport 3/6 seulement, mais un record passe devant
        $this->caps($chaser, 3, '2025-02-01');
        $this->tries($chaser, 3, RugbyMatch::whereDate('match_date', '2025-02-01')->sole());
        $this->tries($tryHolder, 6, RugbyMatch::factory()->create(['match_date' => '1999-01-01']));

        $items = (new ApproachingRecords())->get();

        $this->assertSame([$chaser->id, $close->id], $items->map(fn ($i) => $i->player->id)->all());
        $first = $items->first();
        $this->assertTrue($first->isRecord);
        $this->assertSame('essais', $first->board);
        $this->assertSame('essais', $first->label);
        $this->assertSame(3, $first->total);
        $this->assertSame(3, $first->gap);
        $this->assertTrue($tryHolder->is($first->target->player));
        $this->assertSame(1, $first->targetRank);
        $other = $items->last();
        $this->assertSame('selections', $other->board);
        $this->assertSame('sélections', $other->label);
        $this->assertSame(2, $other->targetRank);
        $this->assertFalse($other->isRecord);
        $this->assertEqualsWithDelta(8 / 9, $other->ratio, 0.0001);
    }

    public function test_inactive_player_is_ignored(): void
    {
        [$holder, $retired] = Player::factory()->count(2)->create();
        $this->caps($holder, 10, '2005-01-01');
        // Dernière sélection il y a trois ans
        $this->caps($retired, 9, '2023-01-01');

        $this->assertCount(0, (new ApproachingRecords())->get());
    }

    public function test_target_outside_top_ten_is_ignored(): void
    {
        $old = RugbyMatch::factory()->create(['match_date' => '2000-01-01']);
        foreach (range(12, 2) as $count) {
            $this->tries(Player::factory()->create(), $count, $old);
        }
        // Actif avec 1 essai : le joueur juste devant (2 essais) est 11ᵉ
        $active = Player::factory()->create();
        $this->caps($active, 1, '2026-06-01');
        $this->tries($active, 1, RugbyMatch::whereDate('match_date', '2026-06-01')->sole());

        $this->assertCount(0, (new ApproachingRecords())->get());
    }

    public function test_player_listed_once_and_limit_respected(): void
    {
        $this->tries(Player::factory()->create(), 10, RugbyMatch::factory()->create(['match_date' => '2000-01-01']));
        foreach (range(1, 6) as $count) {
            $player = Player::factory()->create();
            $this->caps($player, 1, '2026-0' . $count . '-01');
            $this->tries($player, $count, RugbyMatch::whereDate('match_date', '2026-0' . $count . '-01')->sole());
        }

        $items = (new ApproachingRecords())->get();
        $ids = $items->map(fn ($i) => $i->player->id);

        $this->assertCount(4, $items);
        $this->assertSame($ids->unique()->count(), $ids->count());
        $this->assertCount(2, (new ApproachingRecords())->get(2));
    }

    public function test_cached_result_is_read_back_from_a_serializing_store(): void
    {
        // Comme le cache « database » de production : valeurs sérialisées, aucun objet accepté au retour
        config(['cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
        Cache::forgetDriver('array');
        $holder = Player::factory()->create();
        $this->caps($holder, 3, '2005-01-01');
        $active = Player::factory()->create();
        $this->caps($active, 2, '2026-01-01');

        (new ApproachingRecords())->get();
        $items = (new ApproachingRecords())->get();

        $this->assertTrue($active->is($items->sole()->player));
        $this->assertTrue($holder->is($items->sole()->target->player));
        $this->assertSame(3, $items->sole()->target->total);
    }
}
