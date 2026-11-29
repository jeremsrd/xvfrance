@extends('layouts.app')

@section('title', 'XV de France — L\'histoire complète depuis 1906')

@php
    $fr = fn ($n, $d = 0) => number_format($n, $d, ',', "\u{202F}");
    $pct = fn ($n, $total) => $total > 0 ? number_format($n / $total * 100, 2, '.', '') : 0;
    $focus = 'focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2';
    $resultDot = fn ($r) => match ($r) { 'Victoire' => ['V', 'bg-gagne'], 'Défaite' => ['D', 'bg-perdu'], default => ['N', 'bg-egal'] };
@endphp

@push('head')
{!! \App\Support\JsonLd::script([
    '@type' => 'WebSite',
    'name' => 'xvfrance.fr',
    'alternateName' => 'XV de France — L\'histoire complète depuis 1906',
    'url' => route('home'),
    'inLanguage' => 'fr-FR',
    'description' => 'Site de référence francophone sur l\'histoire du XV de France de rugby depuis 1906 : tous les matches, compositions, marqueurs et statistiques.',
]) !!}
@endpush

@section('content')
    @include('home.partials.hero')
    @include('home.partials.stats')

    <div class="bg-papier text-texte">
        {{-- Le présent : match du moment + records en approche --}}
        <section class="mx-auto grid max-w-6xl gap-6 px-4 pt-12 sm:px-6 lg:grid-cols-12 lg:px-8 lg:pt-16">
            @include('home.partials.moment')
            @include('home.partials.approaching')
        </section>

        {{-- L'actualité : actus + derniers résultats --}}
        <section class="mx-auto grid max-w-6xl gap-6 px-4 pt-6 sm:px-6 lg:grid-cols-12 lg:px-8">
            @include('home.partials.news')
            @include('home.partials.recent')
        </section>

        {{-- L'histoire --}}
        @include('home.partials.on-this-day')
        @include('home.partials.eras')
    </div>
@endsection
