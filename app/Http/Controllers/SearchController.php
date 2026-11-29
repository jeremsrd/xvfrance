<?php

namespace App\Http\Controllers;

use App\Services\SearchService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, SearchService $search)
    {
        $q = $request->query('q');
        $query = is_string($q) ? mb_substr(trim($q), 0, 100) : '';

        return view('search.index', [
            'query' => $query,
            'groups' => $search->present($search->search($query, 20), $query),
            'searched' => mb_strlen($query) >= SearchService::MIN_LENGTH,
        ]);
    }
}
