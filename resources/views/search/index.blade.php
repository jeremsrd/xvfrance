@extends('layouts.app')

@section('title', $query !== '' ? 'Recherche « ' . $query . ' » — XV de France' : 'Recherche — XV de France')

@section('meta_description', 'Chercher un joueur, un match, un adversaire, un stade ou un club dans l\'histoire du XV de France.')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('breadcrumb')
    <x-breadcrumb :items="['Recherche' => null]" />
@endsection

@section('content')

    <x-page.hero kicker="Tout le XV de France" title="Recherche">
        <form action="{{ route('search') }}" method="get" role="search"
              class="mt-8 flex max-w-2xl items-center gap-2 rounded-full bg-white p-1.5 pl-6 shadow-xl focus-within:ring-2 focus-within:ring-white">
            <span aria-hidden="true" class="text-texte-2">🔍</span>
            <label for="search-page-q" class="sr-only">Rechercher un joueur, un match, un adversaire, un stade ou un club</label>
            <input id="search-page-q" name="q" type="search" value="{{ $query }}" autocomplete="off"
                   placeholder="Un joueur, un match, un stade, un club…"
                   class="min-w-0 flex-1 border-0 bg-transparent py-2.5 text-base text-texte placeholder:text-texte-2 focus:outline-hidden focus:ring-0">
            <button type="submit" class="rounded-full bg-rouge-france px-5 py-2.5 font-semibold text-white hover:bg-rouge-france-light focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-encre focus-visible:ring-offset-2">Chercher</button>
        </form>
    </x-page.hero>

    <section class="py-12">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            @if(! $searched)
                <p class="text-texte-2">Tapez au moins deux lettres : un nom de joueur (« Ibañez »), un adversaire et une année (« Galles 1999 »), un stade, une ville ou un club.</p>
            @elseif($groups === [])
                <p class="text-texte-2">Aucun résultat pour « {{ $query }} ». Essayez un nom seul, ou un adversaire suivi d'une année.</p>
            @else
                <div class="grid gap-8 lg:grid-cols-2">
                    @foreach($groups as $key => $group)
                        <section aria-labelledby="search-group-{{ $key }}" class="overflow-hidden rounded-xl border border-filet bg-white">
                            <div class="flex items-baseline justify-between gap-4 border-b border-filet px-5 py-3">
                                <h2 id="search-group-{{ $key }}" class="font-display text-2xl font-bold uppercase tracking-tight text-encre">
                                    {{ $group['title'] }} <span class="text-base font-semibold text-texte-2 tabular-nums">{{ count($group['items']) }}</span>
                                </h2>
                                @if($group['more'])
                                    <a href="{{ $group['more'] }}" class="text-sm font-semibold text-bleu-france hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-bleu-france">Voir tout <span class="sr-only">({{ mb_strtolower($group['title']) }})</span> →</a>
                                @endif
                            </div>
                            <ul class="divide-y divide-filet">
                                @foreach($group['items'] as $item)
                                    <li>
                                        <a href="{{ $item['url'] }}" class="flex items-baseline justify-between gap-4 px-5 py-2.5 hover:bg-papier focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-bleu-france">
                                            <span class="font-medium text-encre">{{ $item['label'] }}</span>
                                            @if($item['detail'])<span class="shrink-0 text-sm text-texte-2">{{ $item['detail'] }}</span>@endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

@endsection
