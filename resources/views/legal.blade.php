@extends('layouts.app')

@section('title', 'Mentions légales — xvfrance.fr')

@section('meta_description', 'Éditeur, hébergeur, cookies et mesure d\'audience du site xvfrance.fr.')

@section('breadcrumb')
    <x-breadcrumb :items="['Mentions légales' => null]" />
@endsection

@section('content')

    <x-page.hero title="Mentions légales" />

    <section class="py-12">
        <div class="mx-auto max-w-3xl space-y-10 px-4 font-serif leading-relaxed text-texte-2 sm:px-6 lg:px-8">
            <div>
                <h2 class="font-display text-2xl font-bold uppercase text-encre">Éditeur</h2>
                <p class="mt-3">Ce site est édité par Jérémy Sardà, qui en est aussi le directeur de la publication.</p>
                <p class="mt-2">Contact : <a href="mailto:contact@millorem.com" class="text-bleu-france underline underline-offset-2">contact@millorem.com</a></p>
            </div>

            <div>
                <h2 class="font-display text-2xl font-bold uppercase text-encre">Hébergeur</h2>
                <p class="mt-3">o2switch, SAS au capital de 100 000 €, RCS Clermont-Ferrand 510 909 807, Chemin des Pardiaux, 63000 Clermont-Ferrand, téléphone 04 44 44 60 40. Site : <a href="https://www.o2switch.fr/" class="text-bleu-france underline underline-offset-2">o2switch.fr</a></p>
            </div>

            <div>
                <h2 class="font-display text-2xl font-bold uppercase text-encre">Cookies et mesure d'audience</h2>
                <p class="mt-3">Ce site ne dépose aucun cookie. Il mesure ses visites de façon anonyme avec Umami, installé sur un serveur de Millorem hébergé par OVHcloud dans l’Union européenne (Pologne) : aucune donnée n'est transmise à un tiers, et les données sont effacées au bout de 25 mois.</p>
                <p class="mt-2">Les résumés vidéo des matches viennent de services extérieurs (YouTube, TF1+…). Leur lecteur, et les cookies qu'il dépose, ne se chargent que si vous cliquez pour lancer la vidéo.</p>
            </div>

            <div>
                <h2 class="font-display text-2xl font-bold uppercase text-encre">Actualités de presse</h2>
                <p class="mt-3">Les actualités de presse ne reprennent que le titre, la source et la date de chaque article, avec un lien vers l'article d'origine.</p>
            </div>
        </div>
    </section>
@endsection
