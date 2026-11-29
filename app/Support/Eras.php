<?php

namespace App\Support;

/**
 * Les cinq époques de l'histoire du XV de France (panneaux de la page d'accueil). Le professionnalisme commence en
 * 1996, première saison après l'ouverture d'août 1995 ; `to` vaut null pour l'époque en cours.
 */
final class Eras
{
    /** @return array<int, array{name: string, from: int, to: ?int, pitch: string, image: ?string}> */
    public static function all(): array
    {
        return [
            ['name' => 'Les débuts', 'from' => 1906, 'to' => 1931,
                'pitch' => 'Du premier match en 1906 à l\'exclusion du Tournoi en 1931',
                'image' => '/images/matches/1911-01-28-eng-france.webp'],
            ['name' => 'L\'exil et le retour', 'from' => 1932, 'to' => 1967,
                'pitch' => 'Les années sans Tournoi, la guerre, le retour en 1947 et les premiers titres',
                'image' => '/images/stades/stade-olympique-yves-du-manoir.webp'],
            ['name' => 'Les Grands Chelems', 'from' => 1968, 'to' => 1995,
                'pitch' => 'Les Grands Chelems de 1968, 1977, 1981 et 1987, la première finale de Coupe du monde',
                'image' => '/images/stades/parc-des-princes.webp'],
            ['name' => 'Le professionnalisme', 'from' => 1996, 'to' => 2019,
                'pitch' => 'Le passage au professionnalisme, les finales de Coupe du monde 1999 et 2011',
                'image' => '/images/stades/stade-de-france.webp'],
            ['name' => 'L\'ère Galthié', 'from' => 2020, 'to' => null,
                'pitch' => 'Le Grand Chelem 2022, la Coupe du monde à domicile',
                'image' => null],
        ];
    }
}
