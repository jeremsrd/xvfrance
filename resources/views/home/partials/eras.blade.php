{{-- Les cinq époques : chaque panneau mène à la liste des matches de sa période --}}
<section class="mt-12 border-t border-filet bg-white py-12 lg:mt-16 lg:py-16" aria-labelledby="epoques">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <h2 id="epoques" class="font-display text-3xl font-bold uppercase tracking-tight text-encre">{{ $years }} ans en cinq époques</h2>
        <p class="mt-1 font-serif text-texte-2">Cinq tournants de l'histoire du XV de France.</p>
        <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-5">
            @foreach($eras as $era)
                <a href="{{ $era->url }}" class="group relative flex aspect-[3/4] flex-col justify-end overflow-hidden rounded-2xl bg-encre p-4 text-white {{ $focus }} focus-visible:ring-bleu-france @if($loop->last) col-span-2 aspect-auto min-h-56 md:col-span-1 md:aspect-[3/4] @endif">
                    @if($era->image)
                        <img src="{{ $era->image }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-70 motion-safe:transition-transform motion-safe:duration-500 group-hover:scale-105 {{ $loop->first ? 'sepia-[.6]' : 'grayscale-[.3]' }}">
                    @else
                        <span class="absolute inset-0 bg-gradient-to-br from-bleu-france to-rouge-france" aria-hidden="true"></span>
                    @endif
                    <span class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent" aria-hidden="true"></span>
                    <span class="relative">
                        <span class="block text-xs font-semibold text-blue-200">{{ $era->from }}–{{ $era->to ?? 'auj.' }}</span>
                        <span class="block font-display text-2xl font-bold uppercase leading-none">{{ $era->name }}</span>
                        <span class="mt-2 block text-xs leading-snug text-white/80">{{ $era->pitch }}</span>
                        <span class="mt-3 block text-xs font-semibold tabular-nums">
                            @if($era->record->total > 0)
                                {{ $fr($era->record->total) }} matches · {{ $era->record->winPctLabel(0) }} de victoires
                            @else
                                Aucun match en base
                            @endif
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
