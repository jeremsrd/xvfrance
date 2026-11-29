@extends('layouts.app')

@section('title', 'Actus du XV de France — résultats, nouveaux internationaux, records et presse')

@section('meta_description', 'Les actus du XV de France : résultats, premières sélections et records tirés des feuilles de match, et les titres de la presse.')

@section('breadcrumb')
    <x-breadcrumb :items="['Actus' => null]" />
@endsection

@section('content')

    <x-page.hero kicker="Tout le XV de France" title="Actus"
                 subtitle="Résultats, nouveaux internationaux et records tirés des feuilles de match, et les titres de la presse sur le XV de France." />

    <section class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <nav class="flex flex-wrap gap-2 text-sm" aria-label="Sortes d'actus">
                @foreach([null => 'Toutes'] + $kinds as $value => $label)
                    @php $active = ($value ?: null) === $kind; @endphp
                    <a href="{{ route('news.index', array_filter(['sorte' => $value ?: null])) }}" @if($active) aria-current="page" @endif
                       class="rounded-full border px-4 py-1.5 font-semibold focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-bleu-france {{ $active ? 'border-encre bg-encre text-white' : 'border-filet bg-white text-encre hover:border-encre/40' }}">{{ $label }}</a>
                @endforeach
            </nav>

            @if($news->isEmpty())
                <p class="mt-8 rounded-2xl border border-dashed border-filet p-6 font-serif text-texte-2">Pas encore d'actu : elles arrivent avec les prochains matches.</p>
            @else
                <ul class="mt-6 divide-y divide-filet rounded-2xl border border-filet bg-white px-6">
                    @foreach($news as $item)
                        @include('news.partials.item', ['item' => $item, 'dateFormat' => 'd/m/Y'])
                    @endforeach
                </ul>
                <div class="mt-8">{{ $news->links() }}</div>
            @endif
        </div>
    </section>
@endsection
