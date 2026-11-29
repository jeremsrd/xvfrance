{{--
    Recherche unique. Combobox ARIA : flèches haut/bas pour parcourir les résultats, Entrée pour ouvrir le résultat
    choisi (sinon le formulaire envoie vers /recherche, ce qui marche aussi sans JS), Échap pour fermer la liste.
--}}
<div class="relative mx-auto w-full max-w-2xl text-left"
     x-data="{
        open: true,
        active: -1,
        options() { return [...$refs.listbox.querySelectorAll('[role=option]')] },
        move(step) {
            const options = this.options();
            if (!options.length) return;
            this.open = true;
            this.active = (this.active + step + options.length) % options.length;
            options[this.active].scrollIntoView({ block: 'nearest' });
        },
        choose(event) {
            const option = this.options()[this.active];
            if (this.open && option) {
                event.preventDefault();
                window.location.href = option.href;
            }
        },
        close() { this.open = false; this.active = -1 },
     }"
     x-on:click.outside="close()">

    <form action="{{ route('search') }}" method="get" role="search"
          class="flex items-center gap-2 rounded-full bg-white p-1.5 pl-6 shadow-xl focus-within:ring-2 focus-within:ring-bleu-france">
        <span aria-hidden="true" class="text-texte-2">🔍</span>
        <label for="global-search-q" class="sr-only">Rechercher un joueur, un match, un adversaire, un stade ou un club</label>
        <input id="global-search-q" name="q" type="search" autocomplete="off" spellcheck="false"
               wire:model.live.debounce.250ms="query"
               placeholder="{{ $placeholder }}"
               role="combobox" aria-autocomplete="list" aria-controls="global-search-results"
               aria-expanded="{{ $searched ? 'true' : 'false' }}"
               x-bind:aria-expanded="open && {{ $searched ? 'true' : 'false' }} ? 'true' : 'false'"
               x-bind:aria-activedescendant="active >= 0 ? 'global-search-option-' + active : null"
               x-on:input="open = true; active = -1"
               x-on:focus="open = true"
               x-on:keydown.arrow-down.prevent="move(1)"
               x-on:keydown.arrow-up.prevent="move(-1)"
               x-on:keydown.enter="choose($event)"
               x-on:keydown.escape.prevent="close()"
               class="min-w-0 flex-1 border-0 bg-transparent py-2.5 text-base text-texte placeholder:text-texte-2 focus:outline-hidden focus:ring-0 [&::-webkit-search-cancel-button]:hidden">
        <button type="submit" class="rounded-full bg-rouge-france px-5 py-2.5 font-semibold text-white hover:bg-rouge-france-light focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-encre focus-visible:ring-offset-2">Chercher</button>
    </form>

    <div id="global-search-results" x-ref="listbox" role="listbox" aria-label="Résultats de la recherche"
         x-show="open" @unless($searched) hidden @endunless
         class="absolute inset-x-0 top-full z-30 mt-2 max-h-[70vh] overflow-y-auto rounded-2xl border border-filet bg-white py-2 text-texte shadow-2xl">
        @php $n = 0; @endphp
        @if($searched)
            @forelse($groups as $key => $group)
                <div role="group" aria-labelledby="global-search-group-{{ $key }}" class="py-1">
                    <p id="global-search-group-{{ $key }}" class="px-5 pb-1 pt-2 text-xs font-semibold uppercase tracking-[0.15em] text-texte-2">{{ $group['title'] }}</p>
                    @foreach($group['items'] as $item)
                        <a href="{{ $item['url'] }}" id="global-search-option-{{ $n }}" role="option" tabindex="-1"
                           x-bind:aria-selected="active === {{ $n }} ? 'true' : 'false'"
                           x-bind:class="active === {{ $n }} && 'bg-papier-2'"
                           x-on:mouseenter="active = {{ $n }}"
                           class="flex items-baseline justify-between gap-4 px-5 py-2 hover:bg-papier-2">
                            <span class="font-medium text-encre">{{ $item['label'] }}</span>
                            @if($item['detail'])<span class="shrink-0 text-sm text-texte-2">{{ $item['detail'] }}</span>@endif
                        </a>
                        @php $n++; @endphp
                    @endforeach
                    @if($group['more'])
                        <a href="{{ $group['more'] }}" id="global-search-option-{{ $n }}" role="option" tabindex="-1"
                           x-bind:aria-selected="active === {{ $n }} ? 'true' : 'false'"
                           x-bind:class="active === {{ $n }} && 'bg-papier-2'"
                           x-on:mouseenter="active = {{ $n }}"
                           class="block px-5 py-1.5 text-sm font-semibold text-bleu-france hover:bg-papier-2">Voir tout <span class="sr-only">({{ mb_strtolower($group['title']) }})</span> →</a>
                        @php $n++; @endphp
                    @endif
                </div>
            @empty
                <p class="px-5 py-3 text-texte-2">Aucun résultat pour « {{ $query }} ».</p>
            @endforelse
            <a href="{{ route('search', ['q' => $query]) }}" id="global-search-option-{{ $n }}" role="option" tabindex="-1"
               x-bind:aria-selected="active === {{ $n }} ? 'true' : 'false'"
               x-bind:class="active === {{ $n }} && 'bg-papier-2'"
               x-on:mouseenter="active = {{ $n }}"
               class="mt-1 block border-t border-filet px-5 pb-1 pt-3 text-sm text-texte-2 hover:bg-papier-2">Toutes les réponses pour « {{ $query }} »</a>
        @endif
    </div>
</div>
