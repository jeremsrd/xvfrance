{{-- Records en approche : joueurs en activité proches du record ou d'une place du top 10 --}}
<article class="rounded-2xl border border-filet bg-white p-6 sm:p-8 lg:col-span-5" aria-labelledby="records-en-approche">
    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-or-2">Records en approche</p>
    <h2 id="records-en-approche" class="mt-1 font-display text-3xl font-bold uppercase tracking-tight text-encre">Ce qu'ils vont battre</h2>
    @if($approaching->isEmpty())
        <p class="mt-5 font-serif text-texte-2">Aucun record en vue pour les joueurs en activité.</p>
    @else
        <ul class="mt-5 space-y-5">
            @foreach($approaching as $a)
                <li>
                    <a href="{{ route('players.show', $a->player) }}" class="font-semibold text-encre hover:underline">{{ $a->player->first_name }} {{ $a->player->last_name }}</a>
                    <p class="text-sm text-texte-2">
                        {{ $fr($a->total) }} {{ $a->label }} ·
                        @if($a->isRecord)
                            à <b class="text-rouge-france">{{ $fr($a->gap) }}</b> du record de {{ $a->target->player->first_name }} {{ $a->target->player->last_name }} ({{ $fr($a->target->total) }})
                        @else
                            à <b class="text-encre">{{ $fr($a->gap) }}</b> de {{ $a->target->player->last_name }}, {{ $a->targetRank }}<sup>e</sup> ({{ $fr($a->target->total) }})
                        @endif
                    </p>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-papier-2" aria-hidden="true"><span class="block h-full rounded-full {{ $a->isRecord ? 'bg-rouge-france' : 'bg-or' }}" style="width: {{ number_format($a->ratio * 100, 1, '.', '') }}%"></span></div>
                </li>
            @endforeach
        </ul>
    @endif
    <a href="{{ route('records.players') }}" class="mt-6 inline-block text-sm font-semibold text-bleu-france hover:underline">Tous les records des joueurs →</a>
</article>
