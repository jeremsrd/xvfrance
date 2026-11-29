<?php

namespace Tests\Feature;

use App\Livewire\GlobalSearch;
use App\Models\Club;
use App\Models\Country;
use App\Models\MatchLineup;
use App\Models\Player;
use App\Models\RugbyMatch;
use App\Models\Venue;
use App\Models\VenueName;
use App\Services\SearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private Country $fra;
    private Country $wal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fra = Country::factory()->france()->create();
        $this->wal = Country::factory()->create(['name' => 'Pays de Galles', 'code' => 'WAL']);
    }

    private function search(string $query): array
    {
        return app(SearchService::class)->search($query);
    }

    public function test_player_found_without_accents(): void
    {
        $ibanez = Player::factory()->create(['first_name' => 'Raphaël', 'last_name' => 'Ibañez', 'country_id' => $this->fra->id]);
        Player::factory()->create(['first_name' => 'Jean', 'last_name' => 'Martin', 'country_id' => $this->fra->id]);

        $this->assertSame('raphael ibanez', $ibanez->fresh()->search_key);
        $this->assertSame([$ibanez->id], $this->search('ibanez')['players']->pluck('id')->all());
        $this->assertSame([$ibanez->id], $this->search('Raphaël IBAÑEZ')['players']->pluck('id')->all());
    }

    public function test_french_players_come_first_then_by_caps(): void
    {
        $welsh = Player::factory()->create(['first_name' => 'Gareth', 'last_name' => 'Dupont', 'country_id' => $this->wal->id]);
        $fewCaps = Player::factory()->create(['first_name' => 'Louis', 'last_name' => 'Dupont', 'country_id' => $this->fra->id]);
        $manyCaps = Player::factory()->create(['first_name' => 'Antoine', 'last_name' => 'Dupont', 'country_id' => $this->fra->id]);
        MatchLineup::factory()->count(3)->create(['player_id' => $manyCaps->id]);

        $this->assertSame([$manyCaps->id, $fewCaps->id, $welsh->id], $this->search('dupont')['players']->pluck('id')->all());
    }

    public function test_match_found_by_country_and_year(): void
    {
        $match = RugbyMatch::factory()->create(['match_date' => '1999-03-06', 'opponent_id' => $this->wal->id]);
        RugbyMatch::factory()->create(['match_date' => '2000-02-19', 'opponent_id' => $this->wal->id]);

        $this->assertSame([$match->id], $this->search('galles 1999')['matches']->pluck('id')->all());
        $this->assertSame([$match->id], $this->search('France-Galles 1999')['matches']->pluck('id')->all());
        $this->assertSame([$this->wal->id], $this->search('galles 1999')['opponents']->pluck('id')->all());
    }

    public function test_opponent_found_by_name_or_code(): void
    {
        RugbyMatch::factory()->create(['opponent_id' => $this->wal->id]);

        $this->assertSame([$this->wal->id], $this->search('galles')['opponents']->pluck('id')->all());
        $this->assertSame([$this->wal->id], $this->search('wal')['opponents']->pluck('id')->all());
        // La France n'est pas un adversaire
        $this->assertTrue($this->search('france')['opponents']->isEmpty());
    }

    public function test_venue_found_by_former_name(): void
    {
        $venue = Venue::factory()->create(['name' => 'Principality Stadium', 'city' => 'Cardiff', 'country_id' => $this->wal->id]);
        VenueName::create(['venue_id' => $venue->id, 'name' => 'Millennium Stadium', 'used_until' => '2016-01-01']);
        Venue::factory()->create(['name' => 'Stade Yves-du-Manoir', 'city' => 'Colombes', 'country_id' => $this->fra->id]);

        $this->assertSame([$venue->id], $this->search('millennium')['venues']->pluck('id')->all());
        $this->assertSame(['Stade Yves-du-Manoir'], $this->search('colombes')['venues']->pluck('name')->all());
    }

    public function test_club_found_by_name_or_city(): void
    {
        Club::create(['name' => 'Stade toulousain', 'slug' => 'stade-toulousain', 'city' => 'Toulouse', 'country_id' => $this->fra->id]);
        Club::create(['name' => 'Racing 92', 'slug' => 'racing-92', 'city' => 'Colombes', 'country_id' => $this->fra->id]);

        $this->assertSame(['Stade toulousain'], $this->search('toulouse')['clubs']->pluck('name')->all());
        $this->assertSame(['Racing 92'], $this->search('racing')['clubs']->pluck('name')->all());
    }

    public function test_short_query_returns_empty_groups(): void
    {
        Player::factory()->create(['first_name' => 'Abel', 'last_name' => 'Azam', 'country_id' => $this->fra->id]);

        foreach (['a', ' ', ''] as $query) {
            $results = $this->search($query);
            $this->assertSame(['players', 'matches', 'opponents', 'venues', 'clubs'], array_keys($results));
            foreach ($results as $group) {
                $this->assertTrue($group->isEmpty());
            }
        }
    }

    public function test_search_page_renders_without_js(): void
    {
        RugbyMatch::factory()->create(['match_date' => '1999-03-06', 'opponent_id' => $this->wal->id]);

        $this->get('/recherche?q=galles')
            ->assertOk()
            ->assertSee('Pays de Galles')
            ->assertSee('<meta name="robots" content="noindex">', false);

        $this->get(route('search', ['q' => 'galles 1999']))
            ->assertOk()
            ->assertSee('France');

        $this->get('/recherche')->assertOk();
    }

    public function test_component_shows_grouped_results(): void
    {
        $match = RugbyMatch::factory()->score(45, 17)->create(['match_date' => '1999-03-06', 'opponent_id' => $this->wal->id]);
        Player::factory()->create(['first_name' => 'Raphaël', 'last_name' => 'Ibañez', 'country_id' => $this->fra->id]);

        Livewire::test(GlobalSearch::class)
            ->assertSee('action="' . route('search') . '"', false)
            ->set('query', 'galles 1999')
            ->assertSee('Matches')
            ->assertSee('France 45-17 Pays de Galles (06/03/1999)')
            ->assertSee(route('matches.show', $match))
            ->assertSee('Adversaires')
            ->assertSee('role="listbox"', false)
            ->set('query', 'ibanez')
            ->assertSee('Joueurs')
            ->assertSee('Raphaël Ibañez')
            ->assertSee('Voir tout');
    }
}
