{{-- Bandeau et recherche unique --}}
<section class="relative bg-encre text-white">
    <div class="absolute inset-0 overflow-hidden" aria-hidden="true">
        <img src="/images/matches/1906-01-01-nzl-match.webp" alt="" class="h-full w-full object-cover opacity-20 grayscale">
        <div class="absolute inset-0 bg-gradient-to-b from-encre/40 via-encre/70 to-encre"></div>
    </div>
    <div class="relative mx-auto max-w-4xl px-4 pb-14 pt-16 text-center sm:px-6 lg:pb-20 lg:pt-24">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-300">L'almanach du XV de France · depuis {{ $firstYear }}</p>
        <h1 class="mt-4 font-display text-6xl font-bold uppercase leading-[0.9] tracking-tight sm:text-7xl lg:text-8xl">Tout le XV de France</h1>
        <p class="mt-4 font-serif text-xl italic text-blue-100 sm:text-2xl">
            {{ $fr($stats['matches']) }} matches, {{ $fr($stats['players']) }} internationaux, {{ $years }} ans d'histoire
        </p>
        <div class="mt-8">
            <livewire:global-search />
        </div>
        <nav class="mt-6 flex flex-wrap justify-center gap-2 text-sm" aria-label="Raccourcis">
            @foreach(['matches.index' => 'Matches', 'players.index' => 'Joueurs', 'opponents.index' => 'Adversaires', 'records.index' => 'Records', 'venues.index' => 'Stades', 'clubs.index' => 'Clubs', 'coaches.index' => 'Sélectionneurs'] as $route => $label)
                <a href="{{ route($route) }}" class="rounded-full border border-white/20 px-4 py-1.5 text-blue-100 hover:bg-white/10 {{ $focus }} focus-visible:ring-white focus-visible:ring-offset-encre">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</section>
