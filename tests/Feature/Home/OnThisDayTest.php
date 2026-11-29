<?php

namespace Tests\Feature\Home;

use App\Enums\EventType;
use App\Enums\TeamSide;
use App\Models\MatchEvent;
use App\Models\MatchLineup;
use App\Models\MatchPhoto;
use App\Models\Player;
use App\Models\RugbyMatch;
use App\Models\Venue;
use App\Services\Home\OnThisDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OnThisDayTest extends TestCase
{
    use RefreshDatabase;

    private function photo(RugbyMatch $match, string $path = '/images/matches/photo.webp'): void
    {
        MatchPhoto::create(['match_id' => $match->id, 'path' => $path, 'width' => 800, 'height' => 600, 'position' => 1]);
    }

    public function test_exact_day_preferred_over_nearby(): void
    {
        $nearby = RugbyMatch::factory()->create(['match_date' => '2020-11-28']);
        $exact = RugbyMatch::factory()->create(['match_date' => '1970-11-29']);
        $further = RugbyMatch::factory()->create(['match_date' => '2010-12-02']);
        RugbyMatch::factory()->create(['match_date' => '2015-12-05']);
        RugbyMatch::factory()->create(['match_date' => '2026-11-29']);

        $day = (new OnThisDay())->for(Carbon::parse('2026-11-29'));

        $this->assertTrue($exact->is($day['main']));
        $this->assertTrue($day['exact']);
        $this->assertSame([$nearby->id, $further->id], $day['others']->pluck('id')->all());
    }

    public function test_older_match_with_photo_preferred_on_same_day(): void
    {
        RugbyMatch::factory()->create(['match_date' => '1990-01-11']);
        $old = RugbyMatch::factory()->create(['match_date' => '1913-01-11']);
        $this->photo($old, '/images/matches/1913.webp');
        RugbyMatch::factory()->create(['match_date' => '1960-01-11']);

        $day = (new OnThisDay())->for(Carbon::parse('2027-01-11'));

        $this->assertTrue($old->is($day['main']));
        $this->assertSame('/images/matches/1913.webp', $day['image']);
        $this->assertTrue($day['imageIsMatch']);
        $this->assertSame([1990, 1960], $day['others']->map(fn ($m) => $m->match_date->year)->all());
    }

    public function test_falls_back_to_venue_photo(): void
    {
        $venue = Venue::factory()->create(['photo_path' => '/images/stades/colombes.webp']);
        RugbyMatch::factory()->create(['match_date' => '1950-03-01', 'venue_id' => $venue->id]);

        $day = (new OnThisDay())->for(Carbon::parse('2027-03-01'));

        $this->assertSame('/images/stades/colombes.webp', $day['image']);
        $this->assertFalse($day['imageIsMatch']);

        $venue->update(['photo_path' => null]);
        $this->assertNull((new OnThisDay())->for(Carbon::parse('2027-03-01'))['image']);
    }

    public function test_portraits_captain_then_scorers_limited_to_four(): void
    {
        $match = RugbyMatch::factory()->create(['match_date' => '1920-01-01']);
        $lineup = function (array $player, bool $captain = false, bool $played = true, TeamSide $side = TeamSide::FRANCE) use ($match): Player {
            static $jersey = 0;
            $p = Player::factory()->create($player);
            MatchLineup::factory()->create([
                'match_id' => $match->id, 'player_id' => $p->id, 'jersey_number' => ++$jersey,
                'is_captain' => $captain, 'played' => $played, 'team_side' => $side,
            ]);

            return $p;
        };

        $plain1 = $lineup(['last_name' => 'Plain1', 'photo_path' => '/p/1.webp']);
        $plain2 = $lineup(['last_name' => 'Plain2', 'photo_path' => '/p/2.webp']);
        $scorer = $lineup(['last_name' => 'Marqueur', 'photo_path' => '/p/3.webp']);
        $lineup(['last_name' => 'SansPhoto']);
        $lineup(['last_name' => 'Banc', 'photo_path' => '/p/4.webp'], played: false);
        $lineup(['last_name' => 'Adverse', 'photo_path' => '/p/5.webp'], side: TeamSide::ADVERSAIRE);
        $plain3 = $lineup(['last_name' => 'Plain3', 'photo_path' => '/p/6.webp']);
        $captain = $lineup(['last_name' => 'Capitaine', 'photo_path' => '/p/7.webp'], captain: true);

        MatchEvent::factory()->create(['match_id' => $match->id, 'player_id' => $scorer->id, 'event_type' => EventType::ESSAI, 'minute' => 60]);
        MatchEvent::factory()->create(['match_id' => $match->id, 'player_id' => $scorer->id, 'event_type' => EventType::ESSAI, 'minute' => 70]);
        MatchEvent::factory()->create(['match_id' => $match->id, 'player_id' => $captain->id, 'event_type' => EventType::PENALITE, 'minute' => 5]);
        MatchEvent::factory()->create(['match_id' => $match->id, 'player_id' => null, 'event_type' => EventType::ESSAI_PENALITE]);
        MatchEvent::factory()->create(['match_id' => $match->id, 'player_id' => $plain3->id, 'event_type' => EventType::CARTON_JAUNE]);
        MatchEvent::factory()->create(['match_id' => $match->id, 'event_type' => EventType::ESSAI, 'team_side' => TeamSide::ADVERSAIRE]);

        $day = (new OnThisDay())->for(Carbon::parse('2027-01-01'));

        $this->assertTrue($captain->is($day['captain']));
        $this->assertCount(4, $day['portraits']);
        $this->assertTrue($captain->is($day['portraits'][0]['player']));
        $this->assertTrue($day['portraits'][0]['captain']);
        $this->assertTrue($scorer->is($day['portraits'][1]['player']));
        $this->assertSame('/p/3.webp', $day['portraits'][1]['url']);
        $this->assertFalse($day['portraits'][1]['captain']);
        $this->assertSame(
            [$plain1->id, $plain2->id],
            $day['portraits']->slice(2)->map(fn ($p) => $p['player']->id)->values()->all(),
        );
        $this->assertSame(['essai' => ['Marqueur' => 2], 'penalite' => ['Capitaine' => 1]], $day['scorers']);
        $this->assertNotContains($plain3->id, $day['portraits']->map(fn ($p) => $p['player']->id)->all());
    }

    public function test_returns_null_without_match_within_three_days(): void
    {
        RugbyMatch::factory()->create(['match_date' => '1990-06-10']);
        RugbyMatch::factory()->create(['match_date' => '1990-06-18']);
        RugbyMatch::factory()->create(['match_date' => '2027-06-14']);

        $this->assertNull((new OnThisDay())->for(Carbon::parse('2027-06-14')));
    }

    public function test_year_end_wrap(): void
    {
        $match = RugbyMatch::factory()->create(['match_date' => '1990-01-02']);

        $day = (new OnThisDay())->for(Carbon::parse('2026-12-30'));

        $this->assertTrue($match->is($day['main']));
        $this->assertFalse($day['exact']);
        $this->assertNull((new OnThisDay())->for(Carbon::parse('2026-12-29')));
    }

    public function test_february_29_does_not_crash(): void
    {
        $leap = RugbyMatch::factory()->create(['match_date' => '2000-02-29']);
        $march = RugbyMatch::factory()->create(['match_date' => '1990-03-03']);

        // Année non bissextile : le 29/02 compte comme le 28/02 (le 03/03 est à 3 jours)
        $day = (new OnThisDay())->for(Carbon::parse('2027-02-28'));
        $this->assertTrue($leap->is($day['main']));
        $this->assertSame([$march->id], $day['others']->pluck('id')->all());

        // Année bissextile : le jour même
        $day = (new OnThisDay())->for(Carbon::parse('2028-02-29'));
        $this->assertTrue($leap->is($day['main']));
        $this->assertTrue($day['exact']);
        $this->assertSame([$march->id], $day['others']->pluck('id')->all());

        // 04/03 d'une année non bissextile : le 29/02 (= 28/02) est à 4 jours
        $day = (new OnThisDay())->for(Carbon::parse('2027-03-04'));
        $this->assertTrue($march->is($day['main']));
        $this->assertCount(0, $day['others']);
    }
}
