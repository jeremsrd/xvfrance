<?php

namespace Tests\Feature;

use App\Enums\NewsKind;
use App\Models\NewsItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FetchPressNewsTest extends TestCase
{
    use RefreshDatabase;

    private const RSS_URL = 'https://rss.example.test/rugby.xml';
    private const ATOM_URL = 'https://atom.example.test/rugby.atom';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-29 18:00:00');
        config([
            'news.feeds' => [
                ['source' => 'Média RSS', 'url' => self::RSS_URL],
                ['source' => 'Média Atom', 'url' => self::ATOM_URL],
            ],
            'news.keywords' => ['XV de France', 'Bleus', 'équipe de France', 'Galthié'],
            'news.excluded' => ['Bleues', 'féminin'],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function rss(): string
    {
        return <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <rss version="2.0"><channel><title>Rugby</title><link>https://rss.example.test/</link>
              <item>
                <title>Fabien GALTHIE annonce sa liste pour la finale</title>
                <link>https://rss.example.test/2026/11/27/liste-galthie.php#xtor=RSS-3</link>
                <description>&lt;p&gt;Quarante-deux joueurs retenus.&lt;/p&gt;</description>
                <pubDate>Fri, 27 Nov 2026 14:30:00 +0100</pubDate>
              </item>
              <item>
                <title>Top 14 : Toulouse s'impose à Pau</title>
                <link>https://rss.example.test/2026/11/28/toulouse-pau.php</link>
                <description>Victoire bonifiée des Toulousains.</description>
                <pubDate>Sat, 28 Nov 2026 21:00:00 +0100</pubDate>
              </item>
            </channel></rss>
            XML;
    }

    private function atom(): string
    {
        return <<<'XML'
            <?xml version="1.0" encoding="utf-8"?>
            <feed xmlns="http://www.w3.org/2005/Atom"><title>Rugby</title>
              <entry>
                <title>Une finale pour l'histoire</title>
                <link rel="alternate" href="https://atom.example.test/finale"/>
                <updated>2026-11-29T10:00:00Z</updated>
                <summary>Le XV DE FRANCE défie l'Afrique du Sud à Twickenham.</summary>
              </entry>
              <entry>
                <title>Les Bleues battent l'Angleterre</title>
                <link rel="alternate" href="https://atom.example.test/bleues"/>
                <updated>2026-11-28T10:00:00Z</updated>
                <summary>L'équipe de France féminine s'impose.</summary>
              </entry>
            </feed>
            XML;
    }

    private function fakeFeeds(): void
    {
        Http::fake([
            self::RSS_URL => Http::response($this->rss()),
            self::ATOM_URL => Http::response($this->atom()),
        ]);
    }

    public function test_relevant_items_are_stored(): void
    {
        $this->fakeFeeds();

        $this->artisan('xv:fetch-press-news')->assertSuccessful();

        $items = NewsItem::where('kind', NewsKind::PRESS)->orderBy('published_at')->get();
        $this->assertCount(2, $items);

        $rss = $items[0];
        $this->assertSame('Fabien GALTHIE annonce sa liste pour la finale', $rss->title);
        $this->assertSame('Média RSS', $rss->source);
        $this->assertSame('https://rss.example.test/2026/11/27/liste-galthie.php', $rss->url);
        $this->assertTrue($rss->published_at->equalTo(Carbon::parse('2026-11-27 13:30:00', 'UTC')));
        $this->assertNull($rss->detail);

        $atom = $items[1];
        $this->assertSame('Une finale pour l\'histoire', $atom->title);
        $this->assertSame('Média Atom', $atom->source);
        $this->assertSame('https://atom.example.test/finale', $atom->url);
        $this->assertTrue($atom->published_at->equalTo(Carbon::parse('2026-11-29 10:00:00', 'UTC')));
    }

    public function test_running_twice_creates_no_duplicates(): void
    {
        $this->fakeFeeds();

        $this->artisan('xv:fetch-press-news')->assertSuccessful();
        $this->artisan('xv:fetch-press-news')->assertSuccessful();

        $this->assertSame(2, NewsItem::where('kind', NewsKind::PRESS)->count());
    }

    public function test_broken_feed_is_skipped(): void
    {
        NewsItem::create([
            'kind' => NewsKind::PRESS,
            'title' => 'Les Bleus à l\'entraînement',
            'url' => 'https://rss.example.test/ancienne',
            'source' => 'Média RSS',
            'published_at' => '2026-11-20 12:00:00',
        ]);
        Http::fake([
            self::RSS_URL => Http::response('Erreur', 500),
            self::ATOM_URL => Http::response('<feed><entry><title>Pas fini'),
        ]);

        $this->artisan('xv:fetch-press-news')
            ->expectsOutputToContain('Média RSS')
            ->expectsOutputToContain('Média Atom')
            ->assertSuccessful();

        $this->assertSame(1, NewsItem::where('kind', NewsKind::PRESS)->count());
    }

    public function test_feed_can_skip_links(): void
    {
        $this->fakeFeeds();
        config(['news.feeds.0.skip_links' => '/liste-galthie/']);

        $this->artisan('xv:fetch-press-news')->assertSuccessful();

        $this->assertSame(['https://atom.example.test/finale'], NewsItem::where('kind', NewsKind::PRESS)->pluck('url')->all());
    }

    public function test_old_press_items_are_pruned(): void
    {
        $this->fakeFeeds();
        NewsItem::create([
            'kind' => NewsKind::PRESS,
            'title' => 'Les Bleus en tournée',
            'url' => 'https://rss.example.test/vieille',
            'source' => 'Média RSS',
            'published_at' => '2026-08-01 12:00:00',
        ]);
        NewsItem::create([
            'kind' => NewsKind::RESULT,
            'title' => 'La France bat l\'Italie 30-10',
            'url' => '/matches/2026-02-05-italie',
            'published_at' => '2026-02-05 00:00:00',
        ]);

        $this->artisan('xv:fetch-press-news')->assertSuccessful();

        $this->assertFalse(NewsItem::where('url', 'https://rss.example.test/vieille')->exists());
        $this->assertTrue(NewsItem::where('kind', NewsKind::RESULT)->exists());
        $this->assertSame(2, NewsItem::where('kind', NewsKind::PRESS)->count());
    }

    public function test_item_without_date_keeps_its_first_fetch_date(): void
    {
        $rss = '<?xml version="1.0"?><rss version="2.0"><channel><title>Média RSS</title>'
            . '<item><title>Le XV de France à l\'entraînement</title><link>https://rss.example.test/sans-date</link></item>'
            . '</channel></rss>';
        Http::fake([self::RSS_URL => Http::response($rss), self::ATOM_URL => Http::response('', 500)]);

        $this->artisan('xv:fetch-press-news')->assertSuccessful();
        Carbon::setTestNow('2026-11-30 09:00:00');
        $this->artisan('xv:fetch-press-news')->assertSuccessful();

        $item = NewsItem::where('url', 'https://rss.example.test/sans-date')->sole();
        $this->assertSame('2026-11-29 18:00:00', $item->published_at->format('Y-m-d H:i:s'));
    }
}
