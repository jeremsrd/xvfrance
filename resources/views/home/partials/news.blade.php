{{-- Actus : celles de la base (feuilles de match) et les titres de la presse --}}
<article class="rounded-2xl border border-filet bg-white p-6 sm:p-8 lg:col-span-7" aria-labelledby="actus">
    <div class="flex items-end justify-between gap-4">
        <h2 id="actus" class="font-display text-3xl font-bold uppercase tracking-tight text-encre">Actus</h2>
        <a href="{{ route('news.index') }}" class="text-sm font-semibold text-bleu-france hover:underline">Toutes les actus →</a>
    </div>
    @if($news->isEmpty())
        <p class="mt-4 font-serif text-texte-2">Pas encore d'actu : elles arrivent avec les prochains matches.</p>
    @else
        <ul class="mt-4 divide-y divide-filet">
            @foreach($news as $item)
                @include('news.partials.item', ['item' => $item])
            @endforeach
        </ul>
    @endif
</article>
