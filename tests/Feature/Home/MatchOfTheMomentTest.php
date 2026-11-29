<?php

namespace Tests\Feature\Home;

use App\Models\Country;
use App\Models\RugbyMatch;
use App\Models\UpcomingMatch;
use App\Services\Home\MatchOfTheMoment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MatchOfTheMomentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_upcoming_state_with_head_to_head(): void
    {
        Carbon::setTestNow('2026-11-29 10:00');
        $rsa = Country::factory()->create(['code' => 'RSA']);
        RugbyMatch::factory()->score(30, 10)->create(['match_date' => '1952-02-16', 'opponent_id' => $rsa->id]);
        $recent = RugbyMatch::factory()->score(10, 30)->create(['match_date' => '2025-11-08', 'opponent_id' => $rsa->id]);
        RugbyMatch::factory()->score(50, 0)->create(['match_date' => '2026-11-15']);
        $upcoming = UpcomingMatch::create(['match_date' => '2026-11-29', 'kickoff_time' => '17:40', 'opponent_id' => $rsa->id]);

        $moment = (new MatchOfTheMoment())->get();

        $this->assertSame('upcoming', $moment['state']);
        $this->assertTrue($upcoming->is($moment['upcoming']));
        $this->assertSame('16:40', $moment['kickoff']->copy()->utc()->format('H:i'));
        $this->assertSame(1, $moment['record']->wins);
        $this->assertSame(1, $moment['record']->losses);
        $this->assertCount(2, $moment['last']);
        $this->assertTrue($recent->is($moment['last']->first()));
        $this->assertSame(1952, $moment['firstYear']);
    }

    public function test_live_state_after_kickoff_without_sheet(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 18:30', UpcomingMatch::TIMEZONE));
        $rsa = Country::factory()->create(['code' => 'RSA']);
        UpcomingMatch::create(['match_date' => '2026-11-29', 'kickoff_time' => '17:40', 'opponent_id' => $rsa->id]);

        $moment = (new MatchOfTheMoment())->get();

        $this->assertSame('live', $moment['state']);
        $this->assertSame(0, $moment['record']->total);
        $this->assertCount(0, $moment['last']);
    }

    public function test_latest_state_without_upcoming_match(): void
    {
        Carbon::setTestNow('2026-11-29 10:00');
        RugbyMatch::factory()->create(['match_date' => '2025-03-15']);
        $latest = RugbyMatch::factory()->create(['match_date' => '2026-11-22']);

        $moment = (new MatchOfTheMoment())->get();

        $this->assertSame('latest', $moment['state']);
        $this->assertTrue($latest->is($moment['match']));
        $this->assertTrue($moment['match']->relationLoaded('opponent'));
        $this->assertTrue($moment['match']->venue->relationLoaded('names'));
    }

    public function test_null_without_any_match(): void
    {
        $this->assertNull((new MatchOfTheMoment())->get());
    }
}
