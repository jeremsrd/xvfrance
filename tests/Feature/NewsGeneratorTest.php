<?php

namespace Tests\Feature;

use App\Enums\EventType;
use App\Enums\NewsKind;
use App\Models\Competition;
use App\Models\CompetitionEdition;
use App\Models\Country;
use App\Models\MatchEvent;
use App\Models\MatchLineup;
use App\Models\NewsItem;
use App\Models\Player;
use App\Models\RugbyMatch;
use App\Services\Home\NewsGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class NewsGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private function country(string $code, string $name): Country
    {
        return Country::factory()->create(['code' => $code, 'name' => $name]);
    }

    private function match(string $date, ?Country $opponent = null, array $attributes = []): RugbyMatch
    {
        return RugbyMatch::factory()->create(['match_date' => $date, 'opponent_id' => ($opponent ?? Country::factory()->create())->id] + $attributes);
    }

    /** Sélection jouée (ou banc si $played est faux), numéros de maillot distincts dans le match */
    private function cap(Player $player, RugbyMatch $match, bool $played = true): void
    {
        MatchLineup::factory()->create([
            'match_id' => $match->id,
            'player_id' => $player->id,
            'jersey_number' => MatchLineup::where('match_id', $match->id)->count() + 1,
            'played' => $played,
        ]);
    }

    private function tries(Player $player, int $count, RugbyMatch $match): void
    {
        MatchEvent::factory()->count($count)->create(['match_id' => $match->id, 'player_id' => $player->id, 'event_type' => EventType::ESSAI]);
    }

    /** Actus « record » d'un classement (les autres classements bougent aussi avec si peu de données) */
    private function recordNews(string $label): Collection
    {
        return NewsItem::where('kind', NewsKind::RECORD)->get()->filter(fn (NewsItem $n) => str_contains($n->title, " des {$label} "))->values();
    }

    public function test_result_news_for_each_match_since_start(): void
    {
        $edition = CompetitionEdition::factory()->create([
            'competition_id' => Competition::factory()->create(['name' => 'Championnat des Nations'])->id,
            'year' => 2026, 'label' => 'Championnat des Nations 2026',
        ]);
        $argentina = $this->match('2026-11-21', $this->country('ARG', 'Argentine'), ['france_score' => 45, 'opponent_score' => 17, 'edition_id' => $edition->id]);
        $this->match('2026-11-13', $this->country('RSA', 'Afrique du Sud'), ['france_score' => 19, 'opponent_score' => 21]);
        $this->match('2026-02-15', $this->country('WAL', 'Pays de Galles'), ['france_score' => 20, 'opponent_score' => 20]);

        $created = (new NewsGenerator())->generate();

        $results = NewsItem::where('kind', NewsKind::RESULT)->orderBy('published_at')->get();
        $this->assertSame($created, NewsItem::count());
        $this->assertSame([
            'La France fait match nul face au pays de Galles 20-20',
            'La France s\'incline face à l\'Afrique du Sud 19-21',
            'La France bat l\'Argentine 45-17',
        ], $results->pluck('title')->all());
        $last = $results->last();
        $this->assertSame('Championnat des Nations 2026', $last->detail);
        $this->assertSame(route('matches.show', $argentina, false), $last->url);
        $this->assertSame('2026-11-21', $last->published_at->toDateString());
        $this->assertTrue($argentina->is($last->match));
    }

    public function test_older_matches_are_ignored(): void
    {
        $this->match('2025-12-31');
        $this->match('2026-03-01');

        (new NewsGenerator())->generate();

        $this->assertSame(1, NewsItem::where('kind', NewsKind::RESULT)->count());
        $this->assertSame(0, (new NewsGenerator())->generate(new \Illuminate\Support\Carbon('2026-06-01')));
    }

    public function test_debut_news_lists_new_internationals(): void
    {
        $fiji = $this->match('2026-11-07', $this->country('FIJ', 'Fidji'));
        $first = Player::factory()->create(['first_name' => 'Léo', 'last_name' => 'Barré', 'cap_number' => 1252]);
        $second = Player::factory()->create(['first_name' => 'Jean', 'last_name' => 'Dupuy']);
        $veteran = Player::factory()->create();
        $bench = Player::factory()->create();
        $this->cap($veteran, $this->match('2020-01-01'));
        $this->cap($first, $fiji);
        $this->cap($veteran, $fiji);
        $this->cap($second, $fiji);
        $this->cap($bench, $fiji, played: false);
        // Une seule première sélection au match suivant (le remplaçant resté sur le banc)
        $argentina = $this->match('2026-11-21', $this->country('ARG', 'Argentine'));
        $this->cap($bench, $argentina);
        $this->cap($first, $argentina);

        (new NewsGenerator())->generate();

        $debuts = NewsItem::where('kind', NewsKind::DEBUT)->orderBy('published_at')->get();
        $this->assertCount(2, $debuts);
        $this->assertSame('2 nouveaux internationaux face aux Fidji', $debuts[0]->title);
        $this->assertSame("Léo Barré (n° 1\u{202F}252), Jean Dupuy", $debuts[0]->detail);
        $this->assertSame(route('matches.show', $fiji, false), $debuts[0]->url);
        $this->assertSame('Première sélection face à l\'Argentine', $debuts[1]->title);
        $this->assertSame($bench->fullName(), $debuts[1]->detail);
    }

    public function test_record_taken_creates_news(): void
    {
        $holder = Player::factory()->create();
        $chaser = Player::factory()->create(['first_name' => 'Antoine', 'last_name' => 'Dupont']);
        $this->tries($holder, 3, $this->match('2000-01-01'));
        $this->tries($chaser, 2, $this->match('2010-01-01'));
        $equal = $this->match('2026-02-01');
        $this->cap($chaser, $equal);
        $this->tries($chaser, 1, $equal);
        $take = $this->match('2026-03-01');
        $this->cap($chaser, $take);
        $this->tries($chaser, 1, $take);
        // Un essai de plus une fois seul recordman : pas de nouvelle actu
        $extend = $this->match('2026-04-01');
        $this->cap($chaser, $extend);
        $this->tries($chaser, 1, $extend);

        (new NewsGenerator())->generate();

        $news = $this->recordNews('essais');
        $this->assertSame([
            'Antoine Dupont égale le record des essais (3)',
            'Antoine Dupont prend le record des essais (4)',
        ], $news->pluck('title')->all());
        $this->assertTrue($chaser->is($news[1]->player));
        $this->assertTrue($take->is($news[1]->match));
        $this->assertStringStartsWith(route('players.show', $chaser, false), $news[1]->url);
        $this->assertSame('2026-03-01', $news[1]->published_at->toDateString());
    }

    public function test_entering_top_ten_creates_news(): void
    {
        $old = $this->match('2000-01-01');
        foreach (range(20, 11) as $count) {
            $this->tries(Player::factory()->create(), $count, $old);
        }
        $player = Player::factory()->create(['first_name' => 'Damian', 'last_name' => 'Penaud']);
        $this->tries($player, 10, $old);
        // 11 essais : égale le 10ᵉ, ce qui compte comme une entrée
        $match = $this->match('2026-07-04');
        $this->cap($player, $match);
        $this->tries($player, 1, $match);

        (new NewsGenerator())->generate();

        $news = $this->recordNews('essais');
        $this->assertSame(['Damian Penaud entre dans le top 10 des essais (11)'], $news->pluck('title')->all());
        $this->assertTrue($player->is($news->sole()->player));
    }

    public function test_moving_within_top_ten_creates_nothing(): void
    {
        $old = $this->match('2000-01-01');
        foreach (range(20, 9) as $count) {
            $this->tries(Player::factory()->create(), $count, $old);
        }
        // 5ᵉ avec 14 essais, puis 3ᵉ avec 17
        $player = Player::factory()->create();
        $this->tries($player, 14, $old);
        $match = $this->match('2026-07-04');
        $this->cap($player, $match);
        $this->tries($player, 3, $match);

        (new NewsGenerator())->generate();

        $this->assertCount(0, $this->recordNews('essais'));
    }

    public function test_generation_is_idempotent(): void
    {
        $player = Player::factory()->create();
        $match = $this->match('2026-07-04', $this->country('NZL', 'Nouvelle-Zélande'));
        $this->cap($player, $match);
        $this->tries($player, 2, $match);

        $first = (new NewsGenerator())->generate();
        $second = (new NewsGenerator())->generate();

        $this->assertGreaterThan(0, $first);
        $this->assertSame($first, $second);
        $this->assertSame($first, NewsItem::count());
    }

    public function test_press_items_are_kept(): void
    {
        $press = NewsItem::create([
            'kind' => NewsKind::PRESS, 'title' => 'Le XV de France en tournée', 'source' => 'L\'Équipe',
            'url' => 'https://www.lequipe.fr/rugby/article', 'published_at' => '2026-11-20 08:00:00',
        ]);
        $this->match('2026-11-21');

        $this->artisan('xv:generate-news')->assertSuccessful();

        $this->assertTrue(NewsItem::whereKey($press->id)->exists());
        $this->assertFalse(NewsKind::PRESS->isFromDatabase());
        $this->assertTrue(NewsKind::RESULT->isFromDatabase());
        $this->assertSame(2, NewsItem::count());
        $this->assertSame(NewsKind::RESULT, NewsItem::latestFirst()->first()->kind);
    }
}
