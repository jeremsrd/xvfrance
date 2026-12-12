<?php

/*
 * Actus de la presse (xv:fetch-press-news) : titres des flux RSS/Atom de quelques médias, filtrés sur le XV de France.
 * Seuls titre, source, date et lien sont gardés (pas de texte repris ni réécrit).
 *
 * Flux vérifiés le 29/11/2026. Écartés : FFR (aucun flux), L'Équipe www.lequipe.fr/rss/… (403 hors navigateur, d'où
 * l'adresse dwh.lequipe.fr), Midi Olympique (midi-olympique.fr/rss.xml renvoie le flux de Rugbyrama, même rédaction).
 */
return [

    'feeds' => [
        ['source' => 'L\'Équipe', 'url' => 'https://dwh.lequipe.fr/api/edito/rss?path=/Rugby/'],
        ['source' => 'Rugbyrama', 'url' => 'https://www.rugbyrama.fr/rss.xml'],
        ['source' => 'franceinfo', 'url' => 'https://www.francetvinfo.fr/sports/rugby.rss'],
        // RMC Sport glisse dans son flux des fiches thématiques (« Fabien Galthié », « All Blacks ») : liens en _DN-….html
        ['source' => 'RMC Sport', 'url' => 'https://rmcsport.bfmtv.com/rss/rugby/', 'skip_links' => '/_DN-\d+\.html$/'],
        ['source' => 'Le Monde', 'url' => 'https://www.lemonde.fr/rugby/rss_full.xml'],
        // 403 depuis O2switch depuis décembre 2026 (IP du serveur bloquée, passe en local) : gardé au cas où ça se lève
        ['source' => 'Le Figaro', 'url' => 'https://www.lefigaro.fr/rss/figaro_rugby.xml'],
    ],

    // Un article est gardé si son titre ou sa description contient l'un de ces mots (sans casse ni accents, mot entier)
    'keywords' => [
        'XV de France',
        'Bleus',
        'équipe de France',
        'Galthié',
        'France -',   // « France - Afrique du Sud »
        'France-',    // « France-Afrique du Sud »
        '- France',   // « Angleterre - France »
    ],

    // … sauf s'il contient l'un de ceux-ci (équipes de France féminine, à 7, des moins de 20 ans ; L'Équipe marque
    // « (F) » et « (H) » les résumés vidéo du rugby à 7)
    'excluded' => [
        'Bleues',
        'féminin',
        'féminine',
        '(F)',
        '(H)',
        'à 7',
        'à VII',
        'rugby à sept',
        'Sevens',
        'SVNS',
        'Dubaï',
        'moins de 20',
        'U20',
    ],

    // Les actus presse plus anciennes sont supprimées
    'retention_days' => 90,

];
