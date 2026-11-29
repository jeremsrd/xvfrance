{{-- Bandeau des stats : bilan depuis 1906 et cinq chiffres cliquables --}}
<section class="border-t border-white/10 bg-encre-2 text-white" aria-label="Le XV de France en chiffres">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-12 lg:items-center lg:px-8">
        <div class="lg:col-span-4">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-300">Bilan depuis {{ $firstYear }}</p>
            <p class="mt-1 flex items-baseline gap-3"><span class="font-display text-6xl font-bold leading-none tabular-nums">{{ $record->winPctLabel() }}</span><span class="text-blue-200">de victoires</span></p>
            <div class="mt-3 flex h-2.5 overflow-hidden rounded-full bg-white/10" role="img" aria-label="{{ $record->wins }} victoires, {{ $record->draws }} nuls, {{ $record->losses }} défaites">
                <span class="bg-emerald-400" style="width: {{ $pct($record->wins, $record->total) }}%"></span>
                <span class="bg-amber-300" style="width: {{ $pct($record->draws, $record->total) }}%"></span>
                <span class="bg-rouge-france" style="width: {{ $pct($record->losses, $record->total) }}%"></span>
            </div>
            <p class="mt-2 text-sm text-blue-200">{{ $fr($record->wins) }} victoires · {{ $fr($record->draws) }} nuls · {{ $fr($record->losses) }} défaites</p>
        </div>
        <ul class="grid grid-cols-2 gap-4 sm:grid-cols-5 lg:col-span-8">
            @foreach([['matches.index', $stats['matches'], 'matches'], ['players.index', $stats['players'], 'internationaux'], ['records.players', $stats['tries'], 'essais marqués'], ['opponents.index', $stats['opponents'], 'adversaires'], ['venues.index', $stats['venues'], 'stades']] as [$route, $value, $label])
                <li @class(['col-span-2 sm:col-span-1' => $loop->last])>
                    <a href="{{ route($route) }}" class="block rounded-xl border border-white/10 bg-white/[0.04] px-3 py-4 text-center hover:bg-white/10 {{ $focus }} focus-visible:ring-white focus-visible:ring-offset-encre-2">
                        <span class="block font-display text-4xl font-bold tabular-nums">{{ $fr($value) }}</span>
                        <span class="mt-1 block text-xs uppercase tracking-wider text-blue-300">{{ $label }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>
