<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\RugbyMatch;
use App\Models\UpcomingMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UpcomingMatchesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function csv(string $rows): string
    {
        $csv = tempnam(sys_get_temp_dir(), 'prochains') . '.csv';
        file_put_contents($csv, "date,heure,adversaire,competition,stade,stage\n" . $rows);

        return $csv;
    }

    public function test_import_rebuilds_upcoming_matches(): void
    {
        $rsa = Country::factory()->create(['code' => 'RSA']);
        Country::factory()->create(['code' => 'ENG']);
        $csv = $this->csv("2026-11-29,17:40,RSA,Championnat des Nations,\"Twickenham, Londres\",finale\n"
            . "2027-02-06,,ENG,Tournoi des 6 Nations,,\n");

        $this->artisan('xv:import-upcoming-matches', ['file' => $csv])->assertSuccessful();
        $this->artisan('xv:import-upcoming-matches', ['file' => $csv])->assertSuccessful();
        @unlink($csv);

        $this->assertSame(2, UpcomingMatch::count());
        $first = UpcomingMatch::where('opponent_id', $rsa->id)->first();
        $this->assertSame('Twickenham, Londres', $first->venue);
        $this->assertSame('finale', $first->stage);
        $this->assertNull(UpcomingMatch::where('opponent_id', '!=', $rsa->id)->first()->kickoff_time);
    }

    public function test_unknown_country_is_skipped_with_warning(): void
    {
        $csv = $this->csv("2026-11-29,17:40,XXX,Championnat des Nations,,\n");

        $this->artisan('xv:import-upcoming-matches', ['file' => $csv])
            ->expectsOutputToContain('XXX')
            ->assertSuccessful();
        @unlink($csv);

        $this->assertSame(0, UpcomingMatch::count());
    }

    public function test_next_returns_earliest_future_match(): void
    {
        Carbon::setTestNow('2026-11-29 10:00');
        $country = Country::factory()->create();
        UpcomingMatch::create(['match_date' => '2026-11-20', 'opponent_id' => $country->id]);
        UpcomingMatch::create(['match_date' => '2027-02-06', 'opponent_id' => $country->id]);
        $expected = UpcomingMatch::create(['match_date' => '2026-11-29', 'kickoff_time' => '17:40', 'opponent_id' => $country->id]);

        $this->assertTrue($expected->is(UpcomingMatch::next()));
        $this->assertTrue($country->is(UpcomingMatch::next()->opponent));
    }

    public function test_upcoming_match_disappears_once_sheet_is_imported(): void
    {
        Carbon::setTestNow('2026-11-29 10:00');
        $country = Country::factory()->create();
        UpcomingMatch::create(['match_date' => '2026-11-29', 'kickoff_time' => '17:40', 'opponent_id' => $country->id]);
        RugbyMatch::factory()->create(['match_date' => '2026-11-30', 'opponent_id' => $country->id]);

        $this->assertNull(UpcomingMatch::next());
    }

    public function test_kickoff_is_paris_time(): void
    {
        $match = new UpcomingMatch(['match_date' => '2026-11-29', 'kickoff_time' => '17:40']);

        $this->assertSame('16:40', $match->kickoff()->utc()->format('H:i'));
        $this->assertNull((new UpcomingMatch(['match_date' => '2026-11-29']))->kickoff());
    }

    public function test_blank_short_and_invalid_lines_are_skipped(): void
    {
        Country::factory()->create(['code' => 'RSA']);
        $csv = $this->csv("2026-11-29,17:40,RSA,Championnat des Nations,,finale\n"
            . "\n"
            . "2027-02-06,ENG\n"
            . "06/02/2027,,RSA,,,\n"
            . "2027-02-13,25:00,RSA,,,\n");

        $this->artisan('xv:import-upcoming-matches', ['file' => $csv])->assertSuccessful();
        @unlink($csv);

        $this->assertSame(1, UpcomingMatch::count());
    }
}
