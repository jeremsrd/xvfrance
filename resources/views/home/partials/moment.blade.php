{{-- Le match du moment : prochain match et face-à-face, sinon le dernier match joué --}}
@php use App\Support\FrenchDate; @endphp
<article class="relative overflow-hidden rounded-2xl bg-encre-2 p-6 text-white sm:p-8 lg:col-span-7" aria-labelledby="match-du-moment">
    @if($moment && in_array($moment['state'], ['upcoming', 'live'], true))
        @php
            $up = $moment['upcoming'];
            $opponent = $up->opponent;
            $kickoff = $moment['kickoff'];
            $h2h = $moment['record'];
            $now = \Illuminate\Support\Carbon::now(\App\Models\UpcomingMatch::TIMEZONE);
            $day = $up->match_date->isSameDay($now) ? 'aujourd\'hui' : ($up->match_date->isSameDay($now->copy()->addDay()) ? 'demain' : FrenchDate::long($up->match_date));
            $stage = \App\Enums\MatchStage::tryFrom((string) $up->stage);
            $knockout = $stage && !in_array($stage, [\App\Enums\MatchStage::POULE, \App\Enums\MatchStage::JOURNEE, \App\Enums\MatchStage::TEST], true);
            $label = collect([$up->competition, $knockout ? $stage->label() : null, $up->venue])->filter()->join(' · ');
            $live = 'Match en cours ou terminé, feuille de match bientôt';
            // Texte du compte à rebours rendu côté serveur (sans JS), puis tenu à jour par Alpine
            $countdown = null;
            if ($kickoff && $moment['state'] === 'upcoming') {
                $diff = $now->diff($kickoff);
                $countdown = 'dans ' . ($diff->days ? $diff->days . ' j ' : '') . $diff->h . ' h ' . str_pad($diff->i, 2, '0', STR_PAD_LEFT);
            }
        @endphp
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red-300"
           @if($kickoff)
               x-data="{
                   kickoff: Date.parse('{{ $kickoff->toIso8601String() }}'),
                   now: Date.now(),
                   init() { setInterval(() => this.now = Date.now(), 30000) },
                   get label() {
                       const left = Math.floor((this.kickoff - this.now) / 60000);
                       if (left <= 0) return @js($live);
                       const d = Math.floor(left / 1440), h = Math.floor(left % 1440 / 60), m = left % 60;
                       return 'dans ' + (d ? d + ' j ' : '') + h + ' h ' + String(m).padStart(2, '0');
                   },
               }"
           @endif>
            {{ $moment['state'] === 'live' ? 'Le match du jour' : 'Prochain match' }} · {{ $day }}@if($kickoff) à {{ $kickoff->format('H:i') }}@endif
            @if($kickoff)
                · <span x-text="label" data-kickoff="{{ $kickoff->toIso8601String() }}">{{ $countdown ?? $live }}</span>
            @endif
        </p>
        <h2 id="match-du-moment" class="mt-3 font-display text-4xl font-bold uppercase tracking-tight sm:text-5xl">France – {{ $opponent->name }}</h2>
        @if($label)<p class="text-blue-200">{{ $label }}</p>@endif

        @if($h2h->total > 0)
            <p class="mt-6 text-xs font-semibold uppercase tracking-[0.2em] text-blue-300">Face-à-face depuis {{ $moment['firstYear'] }}</p>
            <dl class="mt-2 grid grid-cols-3 gap-3 text-center">
                @foreach([['victoires', $h2h->wins, 'text-emerald-300'], ['nuls', $h2h->draws, 'text-amber-300'], ['défaites', $h2h->losses, 'text-red-300']] as [$name, $value, $color])
                    <div class="flex flex-col-reverse rounded-xl bg-encre-3/70 py-3"><dt class="text-xs text-blue-200">{{ $name }}</dt><dd class="font-display text-4xl font-bold tabular-nums {{ $color }}">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <ul class="mt-5 space-y-1.5 text-sm">
                @foreach($moment['last'] as $m)
                    @php [$letter, $bg] = $resultDot($m->result); @endphp
                    <li><a href="{{ route('matches.show', $m) }}" class="flex items-center gap-3 text-blue-100 hover:text-white hover:underline">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $bg }}"><span class="sr-only">{{ $m->result }}</span><span aria-hidden="true">{{ $letter }}</span></span>
                        <span class="font-display text-lg font-semibold tabular-nums text-white">{{ $m->france_score }}-{{ $m->opponent_score }}</span>
                        <span>{{ FrenchDate::long($m->match_date) }}</span>
                    </a></li>
                @endforeach
            </ul>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('opponents.show', $opponent) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-white px-5 font-semibold text-encre hover:bg-blue-50 {{ $focus }} focus-visible:ring-white focus-visible:ring-offset-encre-2">Tout le face-à-face <span aria-hidden="true">→</span></a>
                <p class="text-right">
                    <span class="block font-display text-5xl font-bold leading-none tabular-nums {{ $h2h->winPct >= 50 ? 'text-emerald-300' : 'text-red-300' }}">{{ $h2h->winPctLabel(0) }}</span>
                    <span class="mt-1 block text-sm text-blue-200">de victoires face {{ $opponent->withArticle('à') }}</span>
                </p>
            </div>
        @else
            <p class="mt-6 font-serif text-lg text-blue-100">Première confrontation de l'histoire face {{ $opponent->withArticle('à') }}.</p>
        @endif

    @elseif($moment)
        {{-- Pas de match à venir connu : le dernier match joué --}}
        @php
            $lm = $moment['match'];
            $tone = match ($lm->result) { 'Victoire' => 'bg-gagne', 'Défaite' => 'bg-perdu', default => 'bg-egal' };
        @endphp
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red-300">Dernier match · {{ FrenchDate::long($lm->match_date) }}</p>
        <h2 id="match-du-moment" class="sr-only">Dernier match</h2>
        <div class="mt-6 grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-3 sm:gap-6">
            <div class="text-right">
                <span class="block text-3xl sm:text-5xl" aria-hidden="true">{{ $lm->home_team_flag }}</span>
                <span class="mt-1 block truncate font-display text-xl font-bold uppercase sm:text-3xl">{{ $lm->home_team_name }}</span>
            </div>
            <div class="whitespace-nowrap font-display text-5xl font-bold tabular-nums sm:text-7xl">{{ $lm->home_score }}<span class="mx-1 text-white/30 sm:mx-3">–</span>{{ $lm->away_score }}</div>
            <div>
                <span class="block text-3xl sm:text-5xl" aria-hidden="true">{{ $lm->away_team_flag }}</span>
                <span class="mt-1 block truncate font-display text-xl font-bold uppercase sm:text-3xl">{{ $lm->away_team_name }}</span>
            </div>
        </div>
        <p class="mt-6 flex flex-wrap items-center gap-x-3 gap-y-2 text-blue-200">
            <span class="rounded-full px-3 py-0.5 text-xs font-semibold text-white {{ $tone }}">{{ $lm->result === 'Nul' ? 'Match nul' : $lm->result . ' de la France' }}</span>
            @if($lm->edition?->competition)<span>{{ $lm->edition->competition->name }} {{ $lm->edition->year }}</span>@endif
            @if($lm->venue)<span>{{ $lm->venue->nameOn($lm->match_date) }}, {{ $lm->venue->city }}</span>@endif
        </p>
        <div class="mt-6 flex flex-wrap items-center gap-3">
            <a href="{{ route('matches.show', $lm) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-white px-5 font-semibold text-encre hover:bg-blue-50 {{ $focus }} focus-visible:ring-white focus-visible:ring-offset-encre-2">La feuille de match <span aria-hidden="true">→</span></a>
            @if($lm->video_url)
                <a href="{{ route('matches.show', $lm) }}#video" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-white/30 px-5 font-semibold text-white hover:bg-white/10 {{ $focus }} focus-visible:ring-white focus-visible:ring-offset-encre-2"><span aria-hidden="true">▶</span> Résumé vidéo</a>
            @endif
        </div>

    @else
        <h2 id="match-du-moment" class="font-display text-3xl font-bold uppercase tracking-tight">Le match du moment</h2>
        <p class="mt-4 font-serif text-blue-100">Aucun match en base pour l'instant.</p>
    @endif
</article>
