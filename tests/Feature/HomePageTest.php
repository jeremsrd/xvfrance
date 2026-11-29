<?php

namespace Tests\Feature;

use App\Enums\NewsKind;
use App\Models\Country;
use App\Models\NewsItem;
use App\Models\RugbyMatch;
use App\Models\UpcomingMatch;
use App\Support\Eras;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-29 10:00', UpcomingMatch::TIMEZONE));
        Country::factory()->france()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Texte de la page, entités HTML décodées (les apostrophes sont échappées par Blade) */
    private function text(TestResponse $response): string
    {
        return html_entity_decode($response->getContent(), ENT_QUOTES | ENT_HTML5);
    }

    public function test_home_shows_all_sections(): void
    {
        RugbyMatch::factory()->create(['match_date' => '1906-01-01']);
        foreach (range(1, 12) as $i) {
            RugbyMatch::factory()->create(['match_date' => Carbon::parse('2026-01-01')->addDays($i * 7)->toDateString()]);
        }
        foreach (range(1, 10) as $i) {
            NewsItem::create(['kind' => NewsKind::RESULT, 'title' => "Actu numéro {$i}", 'url' => "/matches/actu-{$i}", 'published_at' => "2026-11-" . (10 + $i)]);
        }
        NewsItem::create(['kind' => NewsKind::PRESS, 'title' => 'Le groupe des Bleus', 'url' => 'https://example.com/bleus', 'source' => "L'Équipe", 'published_at' => '2026-11-28']);

        $response = $this->get(route('home'))->assertOk();
        $text = $this->text($response);

        foreach (['Tout le XV de France', 'Bilan depuis 1906', 'Records en approche', 'Actus', 'Toutes les actus',
            'Derniers résultats', "dans l'histoire", 'cinq époques'] as $section) {
            $this->assertStringContainsString($section, $text, $section);
        }
        $this->assertStringContainsString('wire:', $response->getContent(), 'recherche Livewire');
        $response->assertViewHas('recent', fn ($recent) => $recent->count() === 10);
        $response->assertViewHas('news', fn ($news) => $news->count() === 8);
        $this->assertStringContainsString('Le groupe des Bleus', $text);
        $this->assertMatchesRegularExpression('#href="https://example.com/bleus"\s+target="_blank" rel="noopener"#', $response->getContent());
        $this->assertStringNotContainsString('Actu numéro 1<', $text, 'la plus ancienne actu dépasse les 8');
        $this->assertStringNotContainsString('fictif', mb_strtolower($text));
        $this->assertStringNotContainsString('maquette', mb_strtolower($text));
    }

    public function test_home_shows_upcoming_match_and_head_to_head_percentage(): void
    {
        $rsa = Country::factory()->create(['name' => 'Afrique du Sud', 'code' => 'RSA']);
        RugbyMatch::factory()->score(30, 10)->create(['match_date' => '1952-02-16', 'opponent_id' => $rsa->id]);
        RugbyMatch::factory()->score(10, 30)->create(['match_date' => '2025-11-08', 'opponent_id' => $rsa->id]);
        UpcomingMatch::create(['match_date' => '2026-11-29', 'kickoff_time' => '17:40', 'opponent_id' => $rsa->id,
            'competition' => 'Championnat des Nations', 'venue' => 'Twickenham, Londres', 'stage' => 'finale']);

        $response = $this->get(route('home'))->assertOk();
        $text = $this->text($response);

        $this->assertStringContainsString('Prochain match', $text);
        $this->assertStringContainsString('France – Afrique du Sud', $text);
        $this->assertStringContainsString('Twickenham, Londres', $text);
        $this->assertStringContainsString('Face-à-face depuis 1952', $text);
        $this->assertStringContainsString('Tout le face-à-face', $text);
        $this->assertStringContainsString('2026-11-29T17:40:00+01:00', $text, 'coup d\'envoi ISO 8601 pour le compte à rebours');
        $this->assertMatchesRegularExpression("#text-emerald-300[^>]*>50\u{00A0}%</span>\s*<span[^>]*>de victoires face à l'Afrique du Sud#u", $text);

        // Après le coup d'envoi, sans feuille de match : pas de compte à rebours
        Carbon::setTestNow(Carbon::parse('2026-11-29 18:30', UpcomingMatch::TIMEZONE));
        $this->assertStringContainsString('Match en cours ou terminé, feuille de match bientôt', $this->text($this->get(route('home'))));
    }

    public function test_head_to_head_percentage_is_red_below_half(): void
    {
        $nzl = Country::factory()->create(['name' => 'Nouvelle-Zélande', 'code' => 'NZL']);
        RugbyMatch::factory()->score(10, 30)->create(['match_date' => '2025-11-08', 'opponent_id' => $nzl->id]);
        UpcomingMatch::create(['match_date' => '2026-12-05', 'kickoff_time' => '21:10', 'opponent_id' => $nzl->id]);

        $this->assertMatchesRegularExpression("#text-red-300[^>]*>0\u{00A0}%</span>#u", $this->text($this->get(route('home'))));
    }

    public function test_home_shows_latest_match_without_upcoming(): void
    {
        $arg = Country::factory()->create(['name' => 'Argentine', 'code' => 'ARG']);
        $match = RugbyMatch::factory()->score(45, 17)->create(['match_date' => '2026-11-22', 'opponent_id' => $arg->id, 'is_home' => true]);

        $text = $this->text($this->get(route('home'))->assertOk());

        $this->assertStringContainsString('Dernier match', $text);
        $this->assertStringNotContainsString('Prochain match', $text);
        $this->assertStringContainsString(route('matches.show', $match), $text);
        $this->assertMatchesRegularExpression('#45<span[^>]*>–</span>17#u', $text);
    }

    public function test_home_renders_on_empty_database_sections(): void
    {
        // Aucun match : tous les blocs affichent leur état vide
        $text = $this->text($this->get(route('home'))->assertOk());
        $this->assertStringContainsString('Aucun record en vue', $text);
        $this->assertStringContainsString("Pas encore d'actu", $text);
        $this->assertStringContainsString("Le XV de France n'a jamais joué à cette période de l'année", $text);

        // Un match, mais rien à venir, pas d'actu, aucun record en vue, rien ce jour-là
        RugbyMatch::factory()->create(['match_date' => '2026-06-01']);
        $text = $this->text($this->get(route('home'))->assertOk());
        $this->assertStringContainsString('Dernier match', $text);
        $this->assertStringContainsString('Aucun record en vue', $text);
        $this->assertStringContainsString("Pas encore d'actu", $text);
    }

    public function test_home_shows_on_this_day_poster(): void
    {
        $wal = Country::factory()->create(['name' => 'Pays de Galles', 'code' => 'WAL']);
        $match = RugbyMatch::factory()->score(11, 5)->create(['match_date' => '1970-11-29', 'opponent_id' => $wal->id]);
        // La veille, plus récent : ne doit pas passer devant le match du jour même (jour de Paris, pas d'UTC)
        RugbyMatch::factory()->create(['match_date' => '2020-11-28', 'opponent_id' => $wal->id]);

        $text = $this->text($this->get(route('home'))->assertOk());

        $this->assertStringContainsString('29 novembre dans l\'histoire', $text);
        $this->assertStringContainsString('Il y a 56 ans', $text);
        $this->assertStringContainsString('La feuille de match', $text);
        $this->assertStringContainsString(route('matches.show', $match), $text);
    }

    public function test_era_panels_link_to_period_filter(): void
    {
        RugbyMatch::factory()->score(20, 10)->create(['match_date' => '1977-03-19']);
        RugbyMatch::factory()->score(10, 20)->create(['match_date' => '1985-03-16']);

        $eras = Eras::all();
        $this->assertCount(5, $eras);
        $this->assertSame(['Les débuts', "L'exil et le retour", 'Les Grands Chelems', 'Le professionnalisme', "L'ère Galthié"], array_column($eras, 'name'));
        $this->assertSame('Les Grands Chelems de 1968, 1977, 1981 et 1987, la première finale de Coupe du monde', $eras[2]['pitch']);
        $this->assertNull($eras[4]['to']);
        $this->assertNull($eras[4]['image']);

        $response = $this->get(route('home'))->assertOk();
        $response->assertSee('/matches?de=1968&amp;a=1995', false);
        $response->assertSee('/matches?de=2020"', false);
        $this->assertStringContainsString('2 matches · 50 % de victoires', str_replace("\u{00A0}", ' ', $this->text($response)));
    }

    public function test_news_page_paginates_and_filters(): void
    {
        foreach (range(1, 32) as $i) {
            NewsItem::create(['kind' => NewsKind::RESULT, 'title' => sprintf('Résultat %02d', $i), 'url' => "/matches/r-{$i}",
                'published_at' => Carbon::parse('2026-01-01')->addDays($i)]);
        }
        NewsItem::create(['kind' => NewsKind::PRESS, 'title' => 'Article de presse', 'url' => 'https://example.com/a',
            'source' => 'Rugbyrama', 'published_at' => '2026-11-28']);

        $first = $this->text($this->get(route('news.index'))->assertOk());
        $this->assertStringContainsString('Article de presse', $first);
        $this->assertStringContainsString('Résultat 32', $first);
        $this->assertStringNotContainsString('Résultat 03', $first);

        $second = $this->text($this->get(route('news.index', ['page' => 2]))->assertOk());
        $this->assertStringContainsString('Résultat 03', $second);
        $this->assertStringContainsString('Résultat 01', $second);

        $press = $this->text($this->get(route('news.index', ['sorte' => 'presse']))->assertOk());
        $this->assertStringContainsString('Article de presse', $press);
        $this->assertStringNotContainsString('Résultat 32', $press);

        $base = $this->text($this->get(route('news.index', ['sorte' => 'base']))->assertOk());
        $this->assertStringNotContainsString('Article de presse', $base);
        $this->assertStringContainsString('Résultat 32', $base);
    }

    public function test_news_page_renders_without_news(): void
    {
        $this->assertStringContainsString("Pas encore d'actu", $this->text($this->get(route('news.index'))->assertOk()));
    }

    public function test_sitemap_lists_news_page(): void
    {
        $this->get(route('sitemap'))->assertOk()->assertSee('<loc>' . route('news.index') . '</loc>', false);
    }

    public function test_home_news_block_mixes_database_and_press_items(): void
    {
        NewsItem::create(['kind' => NewsKind::RESULT, 'title' => 'Résultat ancien', 'url' => '/matches/ancien', 'published_at' => '2026-11-01']);
        for ($i = 1; $i <= 8; $i++) {
            NewsItem::create(['kind' => NewsKind::PRESS, 'title' => "Presse {$i}", 'url' => "https://example.com/p{$i}", 'source' => 'Le Monde', 'published_at' => '2026-11-2' . $i]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Résultat ancien')
            ->assertSee('Presse 8')
            ->assertDontSee('Presse 1')
            ->assertViewHas('news', fn ($news) => $news->count() === 8);
    }
}
