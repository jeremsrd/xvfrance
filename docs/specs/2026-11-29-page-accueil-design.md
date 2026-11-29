# Nouvelle page d'accueil — conception

Rédigé le 29/11/2026 à partir de la séance de travail et de la maquette jetable `/maquette-accueil`
(locale, `SpikeHomeController` + `resources/views/spike/accueil.blade.php`), validée bloc par bloc.

## Intention

L'accueil actuel est petit, sans image, et ne montre pas la richesse de la base. Le visiteur doit comprendre
en quelques secondes **deux choses à la fois** :

1. c'est **l'almanach complet** du XV de France depuis 1906 (profondeur, beaucoup de données) ;
2. le site est **vivant et moderne** : à jour, relié à l'actualité, interactif.

L'utilisateur **n'a pas le temps de rédiger** : tout ce qui « vit » sur la page doit se mettre à jour seul
(à chaque import de feuille de match, ou par tâche planifiée).

## Objectifs

- Montrer la profondeur dès le haut de page (chiffres de la base, recherche sur tout).
- Faire vivre l'accueil autour des matches (avant-match, résultat, records qui tombent, actus).
- Donner envie de fouiller l'histoire (Ce jour-là, époques).
- Plus d'images, en respectant les règles de photos du site (photos d'avant 1930, pas de photos de presse récentes ;
  exception acceptée par l'utilisateur : les vignettes Panini marquées domaine public sur Commons, chantier 2).

## Non-objectifs (chantiers séparés, plus tard)

- **Portraits des internationaux depuis Wikimedia Commons** (chantier 2) : recherche automatique, licence, crédit.
  L'accueil utilise seulement les portraits déjà en base (`players.photo_path`).
- **Pages d'époque** (chantier 3) : une page par époque avec le récit en défilement (bloc « récit » de la séance).
  En attendant, chaque panneau d'époque mène à la liste des matches filtrée sur sa période.
- **Mur des internationaux** : pour une autre page, plus tard.
- Pistes mises de côté sans être écartées : défi du jour, carte du monde des adversaires, XV de légende.

## Anti-objectifs (échec même si « ça marche »)

- **Aucun texte réécrit ou résumé par une IA** dans les actus : risque d'erreur (le site vit de sa fiabilité) et
  risque SEO (contenu généré en série). Les actus presse sont un **titre + source + date + lien**, rien d'autre.
- Rien qui demande à l'utilisateur d'écrire régulièrement.
- Aucun chiffre affiché qui ne vienne pas de la base (la maquette en avait de fictifs : ils disparaissent).
- Un bloc qui reste vide ou cassé faute de données (prévoir l'état « rien à montrer » de chaque bloc).
- Des liens qui mènent tous au même endroit (cf. panneaux d'époque de la maquette).

## La page, de haut en bas

L'ordre suit le temps : la recherche, puis le présent (match, records), l'actualité, puis l'histoire.
Rendu de référence : la maquette `/maquette-accueil` (style « Almanach du XV », couleurs et polices du `@theme`).

### 1. Bandeau et recherche

- Fond `encre`, photo d'archive très estompée (premier match de 1906, `/images/matches/1906-01-01-nzl-match.webp`).
- Surtitre « L'almanach du XV de France · depuis 1906 », titre « Tout le XV de France », ligne
  « {matches} matches, {internationaux} internationaux, {années} ans d'histoire » (chiffres calculés).
- **Recherche unique** (nouveau composant Livewire) : une barre qui cherche à la fois dans
  - les **joueurs** (français et adverses, nom et prénom, sans tenir compte des accents) ;
  - les **matches** (adversaire + année, ex. « Galles 1999 », « France-Galles 1999 ») ;
  - les **adversaires** (pays), les **stades** (nom, ville, anciens noms via `venue_names`), les **clubs**.
  Résultats groupés par type, quelques-uns par groupe, au fil de la frappe, avec un lien « voir tout » vers la liste
  existante du type (ex. `/joueurs?search=…`). Entrée sur un résultat = sa fiche. Doit marcher sans JS (le formulaire
  envoie vers une page de résultats).
- Raccourcis sous la barre : Matches, Joueurs, Adversaires, Records, Stades, Clubs, Sélectionneurs.

### 2. Bandeau des stats

Fond `encre-2`. À gauche le **bilan depuis 1906** : % de victoires (grand), barre victoires/nuls/défaites, détail
« 469 victoires · 34 nuls · 339 défaites ». À droite cinq chiffres cliquables : matches (→ `/matches`),
internationaux (→ `/joueurs`), essais marqués (→ `/records/joueurs`), adversaires (→ `/adversaires`),
stades (→ `/stades`). Tout calculé (même calculs que la maquette).

### 3. Le match du moment (gauche) + Records en approche (droite)

**Match du moment** (carte sombre) — deux états :

- **Avant un match** (un match à venir est connu et n'a pas encore de feuille en base) : « Prochain match · date à heure ·
  dans X j Y h », « France – {adversaire} », compétition et stade, puis le **face-à-face** : victoires / nuls / défaites
  contre cet adversaire, les 3 dernières rencontres (V/N/D, score, date, lien), un bouton « Tout le face-à-face »
  (→ `/adversaires/{code}`) et, **sur la même ligne, à droite du bouton**, le **% de victoires face à l'adversaire**
  (le % seul sur une ligne, « de victoires face à l'Afrique du Sud » en dessous ; vert si ≥ 50 %, rouge sinon).
- **Sinon** : le **dernier match** (score, compétition, stade, lien vers la feuille, vidéo si connue), comme le bloc
  « Dernier match » actuel mais dans le format de la carte.
- Le passage d'un état à l'autre est automatique : dès que la feuille du match est importée, le match à venir
  correspondant n'est plus « à venir ». Entre le coup d'envoi et l'import, afficher « Match en cours ou terminé,
  feuille de match bientôt » plutôt qu'un compte à rebours négatif.

**Matches à venir** : nouvelle source `database/data/sources/prochains_matches.csv`
(date, heure de Paris, code adversaire, compétition, stade, stage), importée au déploiement comme les autres sources,
tenue à jour pendant les séances (`/feuille-de-match` est l'occasion naturelle). *Choix de Claude* : un CSV plutôt
qu'une ressource Filament, pour rester dans la chaîne de données habituelle.

**Records en approche** (carte claire) : « Ce qu'ils vont battre ». Calculé, jamais saisi :

- joueurs **en activité** = au moins une sélection jouée depuis le 1er janvier de l'année précédente ;
- trois classements : **sélections** (hors banc), **essais**, **points** (barème de l'époque), ceux de `RecordsService` ;
- pour chaque joueur actif, le premier joueur au-dessus de lui avec un total supérieur ; on garde ceux dont la cible est
  dans le **top 10** ; on montre d'abord les **records** (cible = 1er), puis les plus proches (rapport total/cible) ;
  un joueur une seule fois ; **4 au plus** ;
- affichage : nom (lien fiche), « 31 essais · à 3 de Clerc, 3ᵉ (34) » ou « à N du record de X », jauge (rouge pour
  un record, or sinon) ; lien « Tous les records des joueurs ».
- Mis en cache tant que les feuilles de match ne changent pas (comme les historiques de `RecordsService`).

### 4. Actus (gauche) + 10 derniers résultats (droite)

**Actus** : 6 à 8 lignes mêlant deux sortes d'actus, triées par date, lien « Toutes les actus » vers `/actus`.

- **Actus de la base** (étiquette « xvfrance », titre en gras, lien interne), créées **automatiquement** après l'import
  des feuilles de match (nouvelle commande `xv:generate-news`, idempotente, ajoutée à la chaîne de `deploy.sh`) :
  - **résultat** : « La France bat l'Argentine 45-17 » (+ compétition) → feuille de match ;
  - **premières sélections** : « 3 nouveaux internationaux face à l'Argentine » / « Première sélection face aux Fidji »,
    avec les noms (et numéros d'international quand ils existent) → feuille de match ;
  - **record battu ou égalé** (sélections, essais, points ; record absolu ou entrée dans le top 10) → fiche joueur ou
    page des records. S'appuie sur le même calcul que « Records en approche ».
  - Date de l'actu = date du match. Pas de texte au-delà du titre et d'une ligne de détail.
  - **Point de départ** (*choix de Claude*) : les actus de la base ne sont créées que pour les matches **à partir du
    1er janvier 2026**, pas sur tout l'historique. Une actu « résultat » pour un match de 1925 n'a pas de sens, et
    840 entrées quasi identiques iraient contre l'anti-objectif SEO. La commande ne traite donc que les matches
    récents, et le calcul des records se fait sur les classements juste avant chacun de ces matches.
  - **Pas de page propre par actu** (*choix de Claude*) : chaque actu de la base mène à la feuille de match ou à la
    fiche du joueur ; seule `/actus` (paginée) est indexée. La commande peut donc supprimer et recréer les actus de
    la base sans gérer d'adresses ni de redirections.
  - **Quels records font une actu** (*choix de Claude*) : seulement (a) **prendre ou égaler le record absolu**
    (1re place) et (b) **entrer dans le top 10** d'un classement (sélections, essais, points). Monter à l'intérieur du
    top 10 ne fait pas d'actu. Égaler le 10e compte comme une entrée. Lien : la fiche du joueur.
- **Actus de la presse** (étiquette du média, titre normal, flèche ↗, ouverture dans un nouvel onglet) : titres des
  **flux RSS** de quelques médias, filtrés sur le XV de France, récupérés **plusieurs fois par jour** par une tâche
  planifiée (`xv:fetch-press-news`). Seuls titre, source, date, lien sont gardés.
  - Sources candidates à vérifier : FFR, L'Équipe (rugby), Rugbyrama, Midi Olympique. Le filtre (mots-clés
    « XV de France », « Bleus », noms du staff…) et la liste exacte des flux sont laissés au constructeur.
  - Conservation : on garde l'historique en base (table d'actus), la page `/actus` le pagine.
  - **Tâche planifiée** : il n'y a aujourd'hui aucune tâche planifiée sur le serveur. Il faudra ajouter dans le cPanel
    d'O2switch une tâche cron `php artisan schedule:run` chaque minute (action de l'utilisateur, à documenter dans le
    README).
- **Page `/actus`** : liste paginée des deux sortes d'actus, filtre par sorte. À ajouter au sitemap.

**Derniers résultats** : les **10 derniers matches** (V/N/D en pastille, drapeau + adversaire, date, compétition,
score), lien « Tous » vers `/matches`.

### 5. Ce jour-là

- Choix du match : un match joué **le jour même** (mois et jour) une année passée ; s'il y en a plusieurs, **celui qui
  a une photo de match passe devant**, sinon le plus récent. À défaut de match le jour même, le plus proche à ± 3 jours.
  Si aucun : le bloc affiche un message (« Le XV de France n'a jamais joué à cette période de l'année ») ou est masqué
  (au constructeur de choisir, le premier semble plus cohérent avec la page actuelle).
- Colonne image (gauche) :
  - une **affiche** du match : date, drapeaux, noms, score en très grand, stade ; année en filigrane ;
  - **fond de l'affiche = la photo** du match si elle existe (`match_photos`), sinon celle du **stade**
    (`venues.photo_path`), sous un dégradé sombre ; mention « Photo du match » / « Photo : le stade » ; sans photo
    du tout, fond `encre` uni ;
  - en dessous, **jusqu'à 4 portraits** de joueurs français du match (capitaine d'abord, puis les marqueurs, puis les
    autres), avec lien vers la fiche ; aujourd'hui seuls les portraits déjà en base (d'avant 1930) — le chantier 2
    les étendra ; crédit sous la rangée si la source l'exige.
- Colonne texte (droite) : « Il y a N ans · dimanche 29 novembre 1970 », le score (domicile – extérieur),
  compétition et stade, **capitaine**, **marqueurs** par type (essais, transformations, pénalités, drops, avec le
  nombre), bouton « La feuille de match », puis « Autour de cette date : » les autres matches (date complète,
  adversaire, score, lien), 3 au plus.

### 6. Les époques

« 120 ans en cinq époques » (le nombre d'années calculé), sous-titre « Cinq tournants de l'histoire du XV de France ».
Cinq panneaux verticaux avec photo, période, nom, phrase d'accroche, et le bilan calculé de la période
(« 242 matches · 58 % de victoires ») :

| Époque | Années | Accroche | Image |
|---|---|---|---|
| Les débuts | 1906-1931 | Du premier match en 1906 à l'exclusion du Tournoi en 1931 | photo de match 1911 |
| L'exil et le retour | 1932-1967 | Les années sans Tournoi, la guerre, le retour en 1947 et les premiers titres | Colombes |
| Les Grands Chelems | 1968-1995 | Les Grands Chelems de 1968, 1977, 1981 et 1987, la première finale de Coupe du monde | Parc des Princes |
| Le professionnalisme | 1996-2019 | Le passage au professionnalisme, les finales de Coupe du monde 1999 et 2011 | Stade de France |
| L'ère Galthié | 2020-aujourd'hui | Le Grand Chelem 2022, la Coupe du monde à domicile | dégradé bleu-rouge (pas de photo récente) |

*Choix de Claude, validés par l'utilisateur pour le découpage* : le professionnalisme commence en 1996 (première
saison après l'ouverture d'août 1995). Les accroches sont de Claude : à relire par l'utilisateur.

Lien de chaque panneau : la liste des matches **filtrée sur la période**. La liste ne sait filtrer que par décennie
(`decade`) : il faut lui ajouter un filtre de période (années de début et de fin, ou un paramètre `epoque`).
Quand les pages d'époque existeront (chantier 3), les panneaux y mèneront.

### Ce qui disparaît de l'accueil actuel

L'encadré « Bilan historique » (remplacé par le bandeau des stats), « Dernier match » (fondu dans le match du moment),
« Repères » (plus large victoire, adversaire n° 1) et « Explorer l'almanach » (remplacé par les raccourcis sous la
recherche). *Choix de Claude, à confirmer* : les « Repères » ne sont pas repris ; ils pourraient revenir dans le bandeau
des stats si l'utilisateur y tient.

## Contraintes

- Stack du projet : Laravel 13, Blade + Livewire 3, Alpine, Tailwind v4 (`npm run build`), MySQL, O2switch mutualisé.
- Le compte à rebours peut être en Alpine (pas de JS applicatif en dehors de Livewire/Alpine).
- Données sources en CSV dans `database/data/sources/`, commandes `xv:` dans `app/Console/Commands/Import/` ou
  `Maintenance/`, ajoutées à la chaîne de `deploy.sh` si elles dérivent des feuilles de match.
- Performances : la page actuelle charge tous les matches pour « Ce jour-là » ; la nouvelle page cumule plusieurs
  calculs (records, face-à-face, époques) : mettre en cache ce qui ne dépend que des feuilles de match.
- SEO : conserver le JSON-LD `WebSite` de l'accueil ; `/actus` au sitemap ; actus de la base indexables.
- Mobile : chaque rangée à deux colonnes passe en une colonne ; les cinq panneaux d'époque en grille de deux.
- Accessibilité : contrastes du thème, focus visibles, textes alternatifs (portraits nommés, photos décoratives
  `alt=""`), la recherche utilisable au clavier.
- Tests : la suite actuelle (`php artisan test`) doit rester verte ; ajouter des tests pour la recherche, la génération
  des actus de la base, les records en approche et le choix du match de « Ce jour-là ».

## Laissé au constructeur

- Le schéma exact de la table des actus et des matches à venir.
- La mise en œuvre de la recherche (requêtes, normalisation des accents, ordre des résultats).
- Les flux RSS retenus et le filtre de pertinence.
- Le découpage en composants Blade / Livewire, le cache.
- La suppression de la maquette (`SpikeHomeController`, vue `spike/`, route `/maquette-accueil`) une fois la vraie page
  en place.
