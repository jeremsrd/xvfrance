{{-- Les 10 derniers résultats --}}
<article class="rounded-2xl border border-filet bg-white p-6 sm:p-8 lg:col-span-5" aria-labelledby="derniers-resultats">
    <div class="flex items-end justify-between gap-4">
        <h2 id="derniers-resultats" class="font-display text-3xl font-bold uppercase tracking-tight text-encre">Derniers résultats</h2>
        <a href="{{ route('matches.index') }}" class="text-sm font-semibold text-bleu-france hover:underline">Tous <span class="sr-only">les matches</span>→</a>
    </div>
    @if($recent->isEmpty())
        <p class="mt-4 font-serif text-texte-2">Aucun match en base pour l'instant.</p>
    @else
        <ol class="mt-4 divide-y divide-filet">
            @foreach($recent as $m)
                @php [$letter, $bg] = $resultDot($m->result); @endphp
                <li><a href="{{ route('matches.show', $m) }}" class="group flex items-center gap-3 py-3">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold text-white {{ $bg }}"><span class="sr-only">{{ $m->result }}</span><span aria-hidden="true">{{ $letter }}</span></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold text-encre group-hover:underline"><span aria-hidden="true">{{ $m->opponent->flag_emoji }}</span> {{ $m->opponent->name }}</span>
                        <span class="block truncate text-xs text-texte-2">{{ $m->match_date->format('d/m/Y') }}@if($m->edition?->competition) · {{ $m->edition->competition->short_name }}@endif</span>
                    </span>
                    <span class="font-display text-2xl font-bold tabular-nums text-encre">{{ $m->france_score }}-{{ $m->opponent_score }}</span>
                </a></li>
            @endforeach
        </ol>
    @endif
</article>
