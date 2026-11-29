{{-- Une actu : de la base (étiquette « xvfrance », lien interne) ou de la presse (étiquette du média, nouvel onglet) --}}
@php $press = !$item->kind->isFromDatabase(); @endphp
<li class="py-3">
    <a href="{{ $item->url }}" @if($press) target="_blank" rel="noopener" @endif class="group block rounded focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-bleu-france">
        <span class="flex flex-wrap items-center gap-2">
            @if($press)
                <span class="rounded bg-papier-2 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-texte-2">{{ $item->source ?? 'Presse' }}</span>
            @else
                <span class="rounded bg-encre px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">xvfrance</span>
            @endif
            <time datetime="{{ $item->published_at->toDateString() }}" class="text-xs text-texte-2">{{ $item->published_at->format($dateFormat ?? 'd/m') }}</time>
        </span>
        <span class="mt-1 block {{ $press ? 'text-texte' : 'font-semibold text-encre' }} group-hover:underline">{{ $item->title }}@if($press) <span aria-hidden="true">↗</span><span class="sr-only">(nouvel onglet)</span>@endif</span>
        @if($item->detail)<span class="block text-sm text-texte-2">{{ $item->detail }}</span>@endif
    </a>
</li>
