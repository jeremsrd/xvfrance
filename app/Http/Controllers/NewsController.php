<?php

namespace App\Http\Controllers;

use App\Enums\NewsKind;
use App\Models\NewsItem;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    /** Filtres de la page : ?sorte=base (actus tirées des feuilles de match) ou ?sorte=presse */
    public const KINDS = ['base' => 'xvfrance', 'presse' => 'Presse'];

    public function index(Request $request)
    {
        $kind = $request->query('sorte');
        $kind = is_string($kind) && array_key_exists($kind, self::KINDS) ? $kind : null;

        $news = NewsItem::latestFirst()
            ->when($kind === 'base', fn ($q) => $q->whereIn('kind', NewsKind::fromDatabase()))
            ->when($kind === 'presse', fn ($q) => $q->where('kind', NewsKind::PRESS))
            ->paginate(30)
            ->withQueryString();

        return view('news.index', ['news' => $news, 'kind' => $kind, 'kinds' => self::KINDS]);
    }
}
