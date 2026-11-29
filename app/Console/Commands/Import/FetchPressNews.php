<?php

namespace App\Console\Commands\Import;

use App\Enums\NewsKind;
use App\Models\NewsItem;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

/**
 * Actus de la presse : lit les flux RSS 2.0 / Atom de config('news.feeds'), garde les articles qui parlent du XV de
 * France (config('news.keywords') dans le titre ou la description) et enregistre titre, lien, date et source, rien
 * d'autre. Un flux en panne est signalé puis ignoré. Lancée toutes les trois heures par le planificateur.
 */
class FetchPressNews extends Command
{
    protected $signature = 'xv:fetch-press-news';

    protected $description = 'Récupère les titres de presse sur le XV de France (flux RSS) pour les actus de l\'accueil';

    public function handle(): int
    {
        $keywords = $this->patterns(config('news.keywords', []));
        $excluded = $this->patterns(config('news.excluded', []));
        $since = now()->subDays((int) config('news.retention_days', 90));
        $saved = 0;

        foreach (config('news.feeds', []) as $feed) {
            try {
                $items = $this->read($feed['url']);
            } catch (Throwable $e) {
                $this->warn("{$feed['source']} : flux ignoré ({$e->getMessage()})");
                continue;
            }

            foreach ($items as $item) {
                if (isset($feed['skip_links']) && preg_match($feed['skip_links'], $item['url'])) {
                    continue;
                }
                $text = $this->normalize($item['title'] . ' ' . $item['description']);
                if (!$this->matches($text, $keywords) || $this->matches($text, $excluded)) {
                    continue;
                }
                if ($item['published_at']?->lt($since)) {
                    continue;
                }

                // Sans date dans le flux, l'article garde la date de son premier relevé (sinon il resterait en tête)
                $existing = NewsItem::where('kind', NewsKind::PRESS)->where('url', $item['url'])->first();
                if ($existing) {
                    $existing->update(array_filter([
                        'title' => $item['title'],
                        'source' => $feed['source'],
                        'published_at' => $item['published_at'],
                    ]));
                } else {
                    NewsItem::create([
                        'kind' => NewsKind::PRESS,
                        'url' => $item['url'],
                        'title' => $item['title'],
                        'source' => $feed['source'],
                        'published_at' => $item['published_at'] ?? now(),
                    ]);
                }
                $saved++;
            }
        }

        $pruned = NewsItem::where('kind', NewsKind::PRESS)->where('published_at', '<', $since)->delete();
        $this->info("{$saved} article(s) de presse enregistré(s), {$pruned} ancien(s) supprimé(s).");

        return self::SUCCESS;
    }

    /**
     * Articles d'un flux RSS 2.0 ou Atom.
     *
     * @return list<array{title: string, url: string, description: string, published_at: Carbon}>
     */
    private function read(string $url): array
    {
        $response = Http::timeout(10)->withUserAgent('xvfrance.fr / 1.0')->get($url);
        if (!$response->successful()) {
            throw new \RuntimeException("HTTP {$response->status()}");
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($response->body(), SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($xml === false) {
            throw new \RuntimeException('XML illisible');
        }

        $items = [];
        if (isset($xml->channel)) {
            foreach ($xml->channel->item as $entry) {
                $items[] = $this->item((string) $entry->title, (string) $entry->link, (string) $entry->description, (string) $entry->pubDate);
            }
        } elseif ($xml->getName() === 'feed') {
            $atom = $xml->children('http://www.w3.org/2005/Atom');
            foreach ($atom->entry as $entry) {
                $link = '';
                foreach ($entry->link as $candidate) {
                    $attributes = $candidate->attributes();
                    $rel = (string) $attributes['rel'];
                    if ($link === '' || $rel === 'alternate') {
                        $link = (string) $attributes['href'];
                    }
                }
                $items[] = $this->item((string) $entry->title, $link, (string) ($entry->summary ?: $entry->content), (string) ($entry->updated ?: $entry->published));
            }
        } else {
            throw new \RuntimeException('ni RSS ni Atom');
        }

        return array_values(array_filter($items, fn (array $item) => $item['title'] !== '' && $item['url'] !== ''));
    }

    /** @return array{title: string, url: string, description: string, published_at: Carbon} */
    private function item(string $title, string $link, string $description, string $date): array
    {
        $url = trim(Str::before(trim($link), '#'));
        if (!preg_match('#^https?://#i', $url) || mb_strlen($url) > 500) {
            $url = '';
        }

        try {
            $publishedAt = $date !== '' ? Carbon::parse($date)->utc() : null;
        } catch (Throwable) {
            $publishedAt = null;
        }

        return [
            'title' => Str::limit($this->plain($title), 250),
            'url' => $url,
            'description' => $this->plain($description),
            'published_at' => $publishedAt,
        ];
    }

    /** Texte sans balises ni entités (certains flux encodent deux fois) */
    private function plain(string $text): string
    {
        $text = html_entity_decode(strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** Sans casse ni accents ; tirets et espaces insécables ramenés à « - » et « » */
    private function normalize(string $text): string
    {
        $text = preg_replace(['/[\x{2010}-\x{2015}]/u', '/[\x{00A0}\x{202F}]/u'], ['-', ' '], $text);

        return mb_strtolower(Str::ascii($text));
    }

    /**
     * Expressions des mots-clés, en mot entier (pas de limite de mot au bout d'un mot-clé qui finit par un tiret).
     *
     * @param  list<string>  $words
     * @return list<string>
     */
    private function patterns(array $words): array
    {
        return array_map(function (string $word) {
            $word = $this->normalize($word);
            $pattern = preg_quote($word, '/');
            if (preg_match('/^[a-z0-9]/', $word)) {
                $pattern = '(?<![a-z0-9])' . $pattern;
            }
            if (preg_match('/[a-z0-9]$/', $word)) {
                $pattern .= '(?![a-z0-9])';
            }

            return '/' . $pattern . '/';
        }, $words);
    }

    /** @param  list<string>  $patterns */
    private function matches(string $text, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }
}
