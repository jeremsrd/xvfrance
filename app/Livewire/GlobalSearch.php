<?php

namespace App\Livewire;

use App\Services\SearchService;
use Livewire\Component;

/**
 * Barre de recherche unique : résultats groupés au fil de la frappe. Sans JS, le formulaire envoie vers /recherche.
 */
class GlobalSearch extends Component
{
    public string $query = '';

    /** Texte d'aide de la barre */
    public string $placeholder = 'Un joueur, un match, un stade, un club…';

    public function render(SearchService $search)
    {
        $groups = $search->present($search->search($this->query), $this->query);

        return view('livewire.global-search', [
            'groups' => $groups,
            'searched' => mb_strlen(trim($this->query)) >= SearchService::MIN_LENGTH,
        ]);
    }
}
