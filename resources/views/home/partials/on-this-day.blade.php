{{-- Ce jour-là : l'affiche d'un match joué ce jour (ou à 3 jours près) une année passée --}}
@php
    use App\Support\FrenchDate;
    $eventLabels = ['essai' => 'Essais', 'transformation' => 'Transformations', 'penalite' => 'Pénalités', 'drop' => 'Drops'];
    $dayLabel = FrenchDate::long($today, year: false);
@endphp
<section class="mx-auto mt-12 max-w-6xl border-t border-filet px-4 pt-12 sm:px-6 lg:mt-16 lg:px-8 lg:pt-16" aria-labelledby="ce-jour-la">
    @if(!$onThisDay)
        <h2 id="ce-jour-la" class="text-xs font-semibold uppercase tracking-[0.2em] text-or-2">{{ $dayLabel }} dans l'histoire</h2>
        <p class="mt-4 rounded-2xl border border-dashed border-filet p-6 font-serif text-texte-2">Le XV de France n'a jamais joué à cette période de l'année.</p>
    @else
        @php
            $d = $onThisDay;
            $m = $d['main'];
            $ago = $today->year - $m->match_date->year;
            $hasPhoto = (bool) $d['image'];
            $ports = $d['portraits'];
        @endphp
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-or-2">{{ $d['exact'] ? $dayLabel . ' dans l\'histoire' : 'Autour du ' . $dayLabel . ' dans l\'histoire' }}</p>
        <div class="mt-4 grid gap-8 lg:grid-cols-12 lg:items-center">
            <figure class="lg:col-span-7">
                {{-- L'affiche du match : la photo (du match, sinon du stade) en fond, sous un dégradé sombre --}}
                <div class="relative flex aspect-[4/3] w-full flex-col justify-between overflow-hidden rounded-2xl bg-encre p-5 text-white sm:aspect-[16/8] sm:p-8">
                    @if($hasPhoto)
                        <img src="{{ $d['image'] }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover {{ $d['imageIsMatch'] ? 'sepia-[.4]' : '' }}">
                        <span class="absolute inset-0 bg-gradient-to-t from-encre/95 via-encre/60 to-encre/30" aria-hidden="true"></span>
                    @endif
                    <span class="pointer-events-none absolute -bottom-10 -right-4 select-none font-display text-[9rem] font-bold leading-none text-white/[0.05] sm:text-[16rem]" aria-hidden="true">{{ $m->match_date->year }}</span>
                    <span class="relative text-xs font-semibold uppercase tracking-[0.2em] text-blue-200">{{ ucfirst(FrenchDate::long($m->match_date)) }}</span>
                    <span class="relative grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-3 text-center sm:gap-4">
                        <span><span class="block text-4xl sm:text-6xl" aria-hidden="true">{{ $m->home_team_flag }}</span><span class="mt-2 block truncate font-display text-lg font-bold uppercase sm:text-2xl">{{ $m->home_team_name }}</span></span>
                        <span class="whitespace-nowrap font-display text-5xl font-bold tabular-nums sm:text-8xl">{{ $m->home_score }}<span class="mx-1 text-white/30 sm:mx-2">–</span>{{ $m->away_score }}</span>
                        <span><span class="block text-4xl sm:text-6xl" aria-hidden="true">{{ $m->away_team_flag }}</span><span class="mt-2 block truncate font-display text-lg font-bold uppercase sm:text-2xl">{{ $m->away_team_name }}</span></span>
                    </span>
                    <span class="relative flex flex-wrap justify-between gap-2 text-sm text-blue-200">
                        <span>@if($m->venue){{ $m->venue->nameOn($m->match_date) }}, {{ $m->venue->city }}@endif</span>
                        @if($hasPhoto)<span class="text-xs text-blue-200/80">{{ $d['imageIsMatch'] ? 'Photo du match' : 'Photo : le stade' }}</span>@endif
                    </span>
                </div>
                @if($ports->isNotEmpty())
                    <div class="mt-3 grid grid-cols-4 gap-3">
                        @foreach($ports as $p)
                            <a href="{{ route('players.show', $p['player']) }}" class="group block rounded-xl {{ $focus }} focus-visible:ring-bleu-france">
                                <img src="{{ $p['url'] }}" alt="{{ $p['player']->first_name }} {{ $p['player']->last_name }}" loading="lazy" class="aspect-[3/4] w-full rounded-xl object-cover object-top ring-1 ring-filet group-hover:ring-encre/40">
                                <span class="mt-1 block truncate text-xs font-semibold text-encre group-hover:underline">{{ $p['player']->last_name }}@if($p['captain']) <span class="font-normal text-texte-2">(cap.)</span>@endif</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </figure>
            <div class="lg:col-span-5">
                <p class="text-sm text-texte-2">Il y a {{ $ago }} an{{ $ago > 1 ? 's' : '' }} · {{ FrenchDate::long($m->match_date, weekday: true) }}</p>
                <h2 id="ce-jour-la" class="mt-2 font-display text-4xl font-bold uppercase leading-[0.95] tracking-tight text-encre sm:text-5xl">
                    {{ $m->home_team_name }} {{ $m->home_score }}–{{ $m->away_score }} {{ $m->away_team_name }}
                </h2>
                <p class="mt-2 text-texte-2">
                    @if($m->edition?->competition){{ $m->edition->competition->name }} {{ $m->edition->year }}@endif
                    @if($m->edition?->competition && $m->venue) · @endif
                    @if($m->venue){{ $m->venue->nameOn($m->match_date) }}, {{ $m->venue->city }}@endif
                </p>
                <dl class="mt-5 space-y-2 font-serif text-[15px]">
                    @if($d['captain'])<div><dt class="inline font-semibold">Capitaine :</dt> <dd class="inline">{{ $d['captain']->first_name }} {{ $d['captain']->last_name }}</dd></div>@endif
                    @foreach($eventLabels as $type => $label)
                        @if(!empty($d['scorers'][$type]))
                            <div><dt class="inline font-semibold">{{ $label }} :</dt> <dd class="inline">{{ collect($d['scorers'][$type])->map(fn ($n, $name) => $n > 1 ? "$name ($n)" : $name)->join(', ') }}</dd></div>
                        @endif
                    @endforeach
                </dl>
                <a href="{{ route('matches.show', $m) }}" class="mt-6 inline-flex min-h-[44px] items-center gap-2 rounded-full bg-encre px-5 font-semibold text-white hover:bg-encre-2 {{ $focus }} focus-visible:ring-bleu-france">La feuille de match <span aria-hidden="true">→</span></a>
                @if($d['others']->isNotEmpty())
                    <p class="mt-6 text-sm text-texte-2">Autour de cette date :
                        @foreach($d['others'] as $o)
                            <a href="{{ route('matches.show', $o) }}" class="font-semibold text-bleu-france hover:underline">{{ FrenchDate::long($o->match_date) }}, {{ $o->opponent->name }} {{ $o->france_score }}-{{ $o->opponent_score }}</a>@if(!$loop->last) · @endif
                        @endforeach
                    </p>
                @endif
            </div>
        </div>
    @endif
</section>
