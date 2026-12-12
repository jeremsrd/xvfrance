# État du site et pistes de reprise

État au 12/12/2026.

## Prochaine séance

**À faire par l'utilisateur** :
1. ~~Tâche cron O2switch~~ : **créée le 12/12/2026** (API cPanel, `cd /home/saje9179/xvfrance && /usr/local/bin/php
   artisan schedule:run >> /dev/null 2>&1`, chaque minute). Les actus presse étaient figées au 29/11 sans elle.
   Récupération lancée à la main le 12/12 : 45 articles, `/actus` à jour (articles du 1er au 11/12).
   **Le Figaro** renvoie 403 depuis O2switch (IP du serveur bloquée : même flux et même en-tête passent en local).
   Choix de l'utilisateur : on le laisse dans `config/news.php` (ignoré proprement), pas de contournement.
2. **Ko-fi** : relier Stripe sur ko-fi.com/xvfrance et renommer la page (« Support Jérémy Sarda ») ; le bouton est
   masqué depuis le 29/11 (68d147e) : le remettre avec `KOFI_URL=https://ko-fi.com/xvfrance` dans le `.env` du serveur.

**À faire en séance, dans l'ordre proposé** :
1. **Résumé vidéo de la finale** (`video_url` de `2026-11-29-RSA.json`) dès que France Rugby le publie
   (le 29/11 au soir, seuls le match entier de World Rugby et des vidéos non officielles existaient).
2. **`prochains_matches.csv`** : vide depuis la finale ; y mettre le Tournoi 2027 dès que le calendrier est connu
   (date, heure de Paris, code, compétition, stade, stage). Sans match à venir, l'accueil montre le dernier match.
3. **Vérifier l'accueil en production** après quelques jours : actus presse qui tournent (cron), records en approche,
   page `/actus`. Le filtre presse écarte volontairement les Bleues et le rugby à 7 (`config/news.php`, `excluded`) :
   à rediscuter si l'utilisateur veut les garder.
4. **Chantier 2 : portraits des internationaux depuis Wikimedia Commons** (recherche automatique par l'API
   `prop=pageimages&pilicense=free` de Wikipédia fr, licence et crédit comme `venue_photos.csv`). Les vignettes Panini
   1971-1972 marquées « domaine public » sur Commons sont acceptées par l'utilisateur (7 des 15 Français du
   29/11/1970 en ont une). Elles alimenteront les portraits de « Ce jour-là » et les fiches joueurs.
5. **Chantier 3 : pages d'époque** (`/epoques/{slug}`) avec le récit en défilement ; les cinq époques et accroches
   sont dans `App\Support\Eras` ; leurs panneaux mènent pour l'instant à `/matches?de=…&a=…`.
6. Plus tard, mis de côté sans être écartés : défi du jour, carte du monde des adversaires, XV de légende, mur des
   internationaux (pour une autre page) ; 25 stades sans photo (Commons, comme les 90 autres) ; Armée britannique
   1940 (Gallica) et les autres pistes ci-dessous.

**Finale du Championnat des Nations, France-Afrique du Sud 40-34 (29/11/2026, Twickenham)** : feuille importée,
déployée et poussée (4193cbb, avec la nouvelle page d'accueil, merge 81b54e7), relevé equipe-france.fr compris. Tout vient de la page Wikipédia « 2026 Nations Championship Finals » (compositions, minutes
des remplacements, cartons, arbitre Karl Dickson) ; points par `apply_wiki.py` sur « 2026 Nations Championship ».
Moerat, Moodie et Tshituka (débutant) créés. Points à revoir :
- **80+1'** : Cros et Verhaeghe sortent, Lamothe revient (mêlées simulées après le jaune de Poirot et la blessure de
  Gros, France à 13) ; impossible de savoir qui Lamothe remplace : **non saisi** ;
- rouge d'Arendse (27') : saisi Arendse → Moodie à 46' (rouge de 20 minutes, Moodie seul entrant sans sortant) ;
- Guillard sorti 46-58 saisi en remplacement temporaire ;
- affluence de l'encadré (64 017) cumulée avec Écosse-Argentine : non saisie ;
- pas encore de résumé vidéo officiel (France Rugby) : à ajouter.

**France-Argentine (21/11/2026, 45-17)** : feuille importée, déployée et poussée (0d44702). Tout vient de l'encadré
et des compositions de la page Wikipédia « 2026 Nations Championship Northern Hemisphere Series » (minutes des
remplacements comprises, retours sur le terrain de Mauvaka/Lamothe, Gros/Poirot, Moreno, Isa, Petti) ; banc
français recoupé avec Planet Rugby. Vivas rouge 59', Montoya jaune 67'. 9 Argentins créés.
Guido Petti avait deux fiches : fusionnées dans « Guido Petti Pagadizábal » (migration 2026_11_23_100000, 9ce6d27),
redirection 301 de `/joueurs/guido-petti-131` dans `routes/web.php` (f8b7577). Les 11 commits en retard sont poussés.
Fait le 29/11 (déployé avec la finale) :
- relevé equipe-france.fr rafraîchi (cache `years/2026.html` vidé, `xv:fetch-equipe-france --venues`) : +3 matches
  de novembre, numéros de journée 4, 5, 6. Restent « 5 match(es) en base absent(s) du relevé », normaux : Angleterre
  1907, Allemagne 1932-1934, Armée britannique 1940, absents d'equipe-france.fr. Finale ajoutée le soir même ;
- affluence de France-Afrique du Sud (80 000, encadré Wikipédia) ajoutée ; toujours pas de cartons dans l'encadré.

**France-Afrique du Sud (13/11/2026, 21-19)** : feuille importée et déployée (88f63b8). Points à revoir :
- minutes des cartons (de Jager 12', Lucu 39', Wiese rouge 44', Montagne 69') et des remplacements sud-africains
  (35', 50', 57', 67') prises chez Sport News Africa, peu fiable (recoupées seulement en gros par RugbyPass) ;
  seul Grandidier-Nkanang 49' vient de RugbyPass. À confirmer quand l'encadré Wikipédia aura les cartons ;
- Hanekom entré après le rouge de 20 min de Wiese : saisi Wiese → Hanekom sans minute ;
- numéros 17 à 23 du banc français déduits de l'ordre de la liste FFR (numéros non affichés) ;
- affluence inconnue.
Numérotation atypique gardée telle que portée (Mauvaka titulaire en 16, Lamothe n°2 sur le banc ; bluff
sud-africain : titulaires en 16-17-18, Nche/Marx/Louw en 1-2-3). Le terrain place ces titulaires par poste et
le validateur ne fait plus qu'avertir (745cfc1).

**Soutien Ko-fi (26/10/2026)** : bouton commité (9690f9b), puis masqué le 29/11 (68d147e) tant que la page Ko-fi
n'est pas prête : l'adresse se lit dans `KOFI_URL` (vide = pas de bouton). Voir « Prochaine séance ».
L'affiliation est mise de côté tant que le trafic n'est pas mesuré (Search Console seulement, pas d'outil d'audience).

Fait le 29/11/2026 (tout est commité, déployé et poussé) :
- **Search Console** : sitemap bien envoyé (18/10, 8 342 URL, 0 erreur) ; JSON-LD des matches corrigé (54e45a1) :
  plus de `superEvent` (la compétition lue comme un événement sans date ni lieu, 2 erreurs bloquantes par feuille),
  ajout de `eventStatus`, `endDate`, `performer`. Restent des avertissements sans gravité (billetterie, organisateur,
  image) et une erreur sur les matches sans stade.
- **Nouvelle page d'accueil** (voir la section dédiée plus bas).

Fait les 17 et 18/10/2026 (tout est commité, déployé et poussé) :
- **Fiches joueurs d'après equipe-france.fr** : lieux de naissance, décès, tailles, poids
  (`xv:fetch-equipe-france-players`, `xv:import-equipe-france-players`).
- **Dates de naissance et de décès tranchées avec Wikidata et le fichier des décès de l'INSEE** :
  `scripts/wikipedia/naissances.py`, `dates_corrections.csv` (85 naissances, 98 décès, 3 lieux de décès),
  `xv:apply-date-corrections`. Erreurs connues d'equipe-france.fr écartées au relevé (`KNOWN_ERRORS`).
- **13 noms alignés sur Wikipédia** (`noms_ecarts.csv`, Porra sans numéro retrouvé par son nom).
- **Clubs** : tables `clubs` / `player_clubs`, `xv:import-clubs`, pages `/clubs` et `/clubs/{slug}`, clubs sur la
  fiche joueur (nom de l'époque). Un club renommé reste le même club, une fusion qui crée un club en fait un nouveau
  (UBB), sauf l'US perpignanaise et l'AS perpignanaise, rattachées à l'USA Perpignan (les Arlequins perpignanais
  restent à part). Choix de l'utilisateur, voir `docs/sources.md`.
- **Clubs d'après Wikipédia** (`scripts/wikipedia/clubs.py`, `wikipedia_clubs.csv`) pour les internationaux absents
  de la liste « This Is Rugby » : 7 internationaux sans club au lieu de 97 ; filtre par club sur `/joueurs`.
- **Accents des noms** : 107 internationaux corrigés d'après la liste Wikipédia (`noms_ecarts.csv`, `renommer.py`) ;
  règle : un accent connu est toujours mis (Benoît Dauga, Raphaël Ibañez gardés malgré Wikipédia), particule en
  minuscule (de Villiers). « Louis Péllissier » de Wikipédia écarté (graphie douteuse). Adversaires non vérifiés.
- **Recordmen des sélections** sur `/records` (`RecordsService::capsRecordHistory()`) : durée des règnes à l'échelle,
  puis frise (qui prend ou égale le record, quand, contre qui, jusqu'à quand, total en carrière).
- **Naissances des sélectionnés d'après 2020** : 14 dates ajoutées ou corrigées (`dates_corrections.csv`) ; les
  6 autres écarts avec Wikidata sont des erreurs de Wikidata (mois et jour inversés), base gardée.
- **Portraits sur la feuille de match** : la photo du joueur s'affiche à côté de son nom dans la liste (le numéro reste, le terrain garde les numéros).
- **Records découpés en deux pages** : `/records` (équipe : phares, écarts, scores, séries, époques, adversaires) et
  `/records/joueurs` (classements sélections hors banc, essais, points au barème de l'époque, capitanats ; recordmen
  successifs en onglets Sélections / Essais / Points, `#recordmen-essais` ouvre l'onglet). Dernier commit déployé : 83777e0.
- **Règnes de recordman sur la fiche joueur** (18/10) : « Recordman des essais de 1989 à 2025 », lien vers l'onglet de la
  frise (`RecordsService::playerRecordReigns()`, historiques en cache tant que les feuilles ne changent pas).
- **Accents des joueurs adverses** (18/10) : 155 noms (`noms_adversaires.csv`), d'après Wikidata (123) et l'orthographe
  espagnole (32) ; `accents_adversaires.py`, `renommer_adversaires.py`, `xv:apply-opponent-name-corrections`.
  Roumains sans source laissés en l'état (voir `docs/sources.md`).
- **Allemagne 1932, 1933, 1934** (18/10) : XV allemands et points des deux équipes d'après *L'Auto*, *France olympique*,
  *Le Miroir des sports* et *Match* (Gallica) ; sources contradictoires tranchées dans `docs/sources.md`.

Fait le 26/10/2026 (tout est commité, déployé et poussé ; dernier commit déployé 7b9ebd0) :
- **Sélections** : 137 remplacements finalesrugby.fr de plus (`apply.py` : fins de remplacement temporaire, talonneur
  → n° 16, voisinage dans l'ordre du site), Ondarts 1990 (42 sélections), Xavier Mignot à la place de Michalak au
  n° 14 du 19/06/2016 (Michalak 77). Traille, Szarzewski, Michalak conformes à la page des records.
- **Laravel 13.38** : le compte O2switch est en PHP 8.4.27 (`deploy.sh` affiche la version), plateforme Composer 8.4.27.
- **Numéros d'international après 2016** : laissés vides (aucune source FFR, voir piste 3).
- **Photos d'époque** sur la feuille de match : 37 photos 1906-1920 (`match_photos.csv`, `xv:import-match-photos`),
  visionneuse en surimpression.
- **Photos des stades** : 90 stades sur 133 d'après Wikimedia Commons, crédit affiché (`venue_photos.csv`,
  `scripts/wikipedia/stades.py`, `xv:import-venue-photos`), vignettes sur `/stades`.
- Gallica bloqué par Cloudflare (« you have been blocked ») dès la première page : Armée britannique 1940 reporté.

Reprendre par, dans l'ordre proposé :
1. **Matches de novembre 2026** : 07/11 Fidji, 13/11 Afrique du Sud, 21/11 Argentine, finales 27-29/11
   (`/feuille-de-match <date> <code>` une fois joués, puis commit et `./deploy.sh`).
2. **Équipe adverse et points d'Armée britannique 1940** : presse d'époque sur Gallica par Chrome, comme
   l'Allemagne 1932-1934 (fait le 18/10, méthode dans `docs/sources.md`). La validation
   refuse des points incomplets : il faut les marqueurs des deux équipes. 1940 : les 3 points français sont un
   « drop » de Thiers selon finalesrugby.fr, impossible (4 points en 1940), sans doute une pénalité.
   Tenté le 18/10 : Gallica renvoyait « 429 Too Many Requests » (même l'accueil) après le relevé de l'Allemagne,
   encore au bout de 20 minutes. Commencer la séance par là, à froid : recherche SRU sur la semaine du
   25/02/1940 (« rugby », « britannique »), puis *L'Auto*, *France olympique*, *Le Miroir des sports*, *Match*
   (ces quatre-là donnaient les équipes et les marqueurs en 1932-1934). Une requête à la fois, espacées.
   À trancher avec l'utilisateur (Allemagne) : le Pfisterer avant de 1932, rattaché à Walter Pfisterer par l'import
   (« Pfisterer II » en 1933 : deux frères ?), et Klingebiel 1932-1933, peut-être le « Karl Klingenberg » de 1931.
3. **Reste des sélections** (fait le 26/10/2026 : 137 remplacements appariés, Ondarts 1990, Mignot 2016 à la place
   de Michalak ; restent 7 remplacements sans vis-à-vis, voir `docs/sources.md`). Les 16 autres internationaux
   sans joueur en base (`php artisan xv:import-internationaux --report`) n'ont pas de match officiel dans la
   liste Wikipédia (1900, années 1960-1970, Gérard David 1999) : à vérifier un par un si besoin.
4. **Numéros d'international après 2016** (piste 3) : laissés vides (choix du 26/10/2026), faute de source FFR.
5. Plus tard :
   - décès après 1970 que ni Wikidata ni equipe-france.fr ne donnent, à chercher dans le fichier des décès de
     l'INSEE (API matchID `deces.matchid.io/deces/api/v1/search?lastName=…&firstName=…&birthDate=JJ/MM/AAAA` ;
     quota anonyme de quelques dizaines de requêtes, puis environ une heure d'attente) ;
   - 40 naissances où equipe-france.fr diffère de la base (`xv:import-equipe-france-players --report`), base gardée ;
   - 2 matches sans points (1927 GER, 1963 ROU), 58 matches sans stade, adjoints des sélectionneurs, photos
     d'équipe et de stades faites le 26/10/2026 (stades : Wikimedia Commons, 43 stades sans photo), qualité des données ;
6. **SEO** (18/10/2026) : www → sans www, `/sitemap.xml` de toutes les fiches, `robots.txt`, `canonical` sans
   les filtres des listes, descriptions accordées ; Open Graph / Twitter (image par défaut
   `public/images/partage.png`, portrait du joueur sur sa fiche) ; JSON-LD via `App\Support\JsonLd`
   (`SportsEvent` matches, `ProfilePage`/`Person` joueurs, `BreadcrumbList` dans `x-breadcrumb`, `WebSite`
   accueil). Search Console : propriété Domaine validée par TXT DNS (zone O2switch, ne pas supprimer), sitemap
   à envoyer. Plus tard : image de partage par match (score), suivi des pages « explorées, non indexées »
   (fiches de joueurs adverses à un seul match).

## Nouvelle page d'accueil (branche `accueil`, 29/11/2026)

Construite d'après `docs/specs/2026-11-29-page-accueil-design.md` et son plan (`…-plan.md`) : recherche unique
(`/recherche`), bandeau des stats, match du moment (avant-match / dernier match), records en approche, actus de la
base et liens presse (`/actus`), 10 derniers résultats, Ce jour-là (affiche + photo), cinq époques.
**En ligne depuis le 29/11/2026** (merge 81b54e7, migrations faites en local et en production). Construite par
sous-agents en 10 tâches, relue en entier (3 défauts corrigés : c4eb964). `./deploy.sh` lance maintenant
`xv:import-upcoming-matches`, `xv:generate-news` (20 actus de la base en 2026) et un premier `xv:fetch-press-news`
(6 flux : L'Équipe, Rugbyrama, franceinfo, RMC Sport, Le Monde, Le Figaro ; la FFR n'a pas de flux RSS).
Reste la tâche cron (voir « Prochaine séance ») ; tenir `prochains_matches.csv` à jour à chaque séance (le skill
`/feuille-de-match` le rappelle et rappelle d'importer la feuille dans les 24 h).
Choix faits pendant la construction : actus de la base seulement depuis 2026, sans page propre (seule `/actus`
est indexée) ; records qui font une actu = prendre/égaler le record ou entrer dans le top 10 ; bloc Actus de
l'accueil = 4 actus de la base + 4 de la presse (l'une complète l'autre) ; recherche par débuts de mots
(« banez » ne trouve pas Ibañez) ; maquette jetable conservée hors dépôt dans le scratchpad de la séance.
Chantiers suivants décidés : (2) portraits des internationaux depuis Wikimedia Commons (vignettes Panini 1971-1972
acceptées), (3) pages d'époque avec le récit en défilement (les panneaux mènent pour l'instant à `/matches?de=…&a=…`).
Mis de côté sans être écartés : défi du jour, carte du monde des adversaires, XV de légende, mur des internationaux.

## Où on en est

| Domaine | État |
|---------|------|
| Matches | 843 matches officiels (référence : liste Wikipédia, voir `docs/sources.md`) |
| Feuilles de match | 843 avec la composition française ; 842 avec la composition adverse ; points pour 839 (4 sans points), minute connue pour 80 % des points français ; remplacements français et remplaçants restés sur le banc (finalesrugby.fr) |
| Joueurs | 7 030, dont 1 254 Français ; 1 073 numéros d'international ; 1 214 dates de naissance, 938 lieux de naissance, 460 décès (equipe-france.fr, Wikidata, INSEE) |
| Clubs | 117 clubs, 1 121 internationaux reliés à au moins un club (1 368 passages) ; 97 sans club |
| Noms | 96 noms français corrigés d'après Wikipédia (`noms_ecarts.csv`) |
| Portraits | 119 joueurs d'avant 1930 |
| Sélectionneurs | 13 depuis 1963, avec leurs mandats (`selectionneurs.csv`) |

Chaînage des données au déploiement (`deploy.sh`) : `xv:import-venue-names` → `xv:compute-venue-flags` →
`xv:apply-name-corrections` → `xv:import-match-data --changed` → `xv:compute-primary-positions` →
`xv:import-internationaux` → `xv:apply-date-corrections` → `xv:import-equipe-france-players` → `xv:import-clubs` →
`xv:import-player-photos` → `xv:import-coaches` → `xv:remove-excluded-matches` → `xv:apply-equipe-france` →
`xv:import-venue-coordinates`. Le détail des sources et de leurs limites est dans `docs/sources.md`.

## Pistes

Classées de la plus utile à la plus accessoire. Chaque piste se fait par script, sans modèle de langage, sauf
mention contraire.

### 1. Points des 2 derniers matches sans points

27 des 29 matches sans points ont été repris les 05 et 06/10/2026. Sources, de la plus utile à la moins utile :
- **Wikipédia anglaise**, encadrés de match (`scripts/wikipedia/apply_wiki.py`, qui lit aussi les encadrés
  `home`/`away`, `{{#invoke:rugby box}}` et `homescore`/`awayscore`) : 2002-2024, Irlande 1996 ;
- **finalesrugby.fr** : marqueurs français avec minutes et remplacements, mais pas les marqueurs adverses
  (`/xv-de-france/{ville}-{domicile}-{extérieur}-{année}`, ex. `chicago-etats-unis-france-1976`,
  `bucarest-roumanie-france-1995`, `francfort-sur-le-main-allemagne-france-1927`) ;
- **Wikipédias française, allemande et italienne** : encadrés `{{match rugby}}` (Coupe du monde 1987, Tournoi 1925),
  page allemande « FIRA-Turnier 1936 », page italienne « Coppa Europa di rugby 1954 », récit du match
  dans « Australie-France en rugby à XV » (1990) ;
- equipe-france.fr pour le reste, après avoir divisé par deux les comptes doublés (USA 1991).

Barème : l'essai de pénalité vaut 7 points dès juin 2017 (tournée en Afrique du Sud, où les essais de règles
de World Rugby s'appliquaient), et non plus juillet (`EventType::points()`).

Restent 2 matches :

| Match | Ce qui manque |
|-------|---------------|
| 1927-05-15 GER 16-17 | Allemagne : aucun marqueur connu (FR : Ribère, Vellat ×2, Behoteguy, Destarac ×2 transf.) |
| 1963-12-15 ROU 6-6 | Roumanie : essai de Dragomirescu ; 3 points sans auteur (pénalité ou drop ?) |

Sources essayées sans succès : ESPN (pages, API et archives Wayback vides), rugbydatabase.co.nz (Cloudflare),
rugby.ro et rugbyromania.ro (la pénalité de Penciu qu'ils citent est celle de 1962). Pistes : Gallica (presse
de 1927), Le Monde ou L'Équipe de décembre 1963.

### 2. Matches à venir de novembre 2026

07/11 Fidji (fait), 13/11 Afrique du Sud (fait), 21/11 Argentine, puis les finales du Championnat des Nations (27-29/11).
**Méthode** : `/feuille-de-match <date> <code>` après chaque match, commit, `./deploy.sh`.

### 3. Numéros d'international après 2016

178 joueurs français n'ont pas de numéro : les sélectionnés depuis 2017 (la liste s'arrête au n° 1098) et
quelques anciens non rapprochés. **Attention** : la page Wikipédia numérote autrement que la FFR (date de première
sélection, titulaire puis remplaçant, ordre alphabétique). Il faut une source de numéros FFR (fiches ffr.fr ?) ou
prolonger la liste à la main avec la même règle.

**Tranché le 26/10/2026 : numéros laissés vides** tant qu'aucune source FFR n'est trouvée. Cherché sans succès :
fiches equipe-france.fr (pas de numéro), ffr.fr, presse. La FFR ne numérote pas les débutants d'un même match dans
l'ordre des maillots (19/06/2016 : n° 14, 13, 9, 7, 5, 4, 2), donc aucune règle à prolonger. Wikipédia numérote
jusqu'à 1214, mais son écart avec la FFR varie de 18 à 28 (Mignot : 1069 / 1087) et l'ordre dans un match diffère :
inutilisable. Seule piste restante : un annuaire imprimé récent de la FFR. `xv:import-internationaux` reprendrait
les numéros sans autre changement.

### 4. Fiches joueurs plus riches

- **equipe-france.fr** (fait le 17/10/2026) : chaque fiche donne prénoms complets, date et lieu de naissance, taille, poids, club
  (vérifié sur Cyril Baille). 1 269 pages à mettre en cache comme les pages de match (`xv:fetch-equipe-france`),
  puis à lire par script. Rattachement sûr par le slug du site.
- **Wikipédia** : la première phrase des articles donne naissance et décès (« né le … à …, mort le … à … »).
  L'API (`prop=extracts`) le fournit pour 50 joueurs par requête. Utile pour les dates de décès des anciens.
- **Clubs** : la liste « This Is Rugby » donne les clubs de 1 090 internationaux (colonne `clubs` de
  `internationaux_encyclo.csv`). Il faudrait une colonne ou une table des clubs.

### 5. Sélectionneurs (fait le 06/10/2026)

13 sélectionneurs depuis 1963 dans `database/data/sources/selectionneurs.csv`, importés par `xv:import-coaches`.
Les mandats sont bornés pour reproduire exactement le nombre de matches du tableau « Entraîneurs » de l'article
Wikipédia « Équipe de France de rugby à XV » (Fouroux jusqu'à Roumanie–France du 24/05/1990, Dubroca dès la
tournée de juin 1990 en Australie). Victoires, nuls et défaites concordent aussi, sauf Desclaux : 35-4-21 chez
nous, 36-4-20 dans le tableau, alors que nos scores 1973-1980 sont ceux de la liste des matches de Wikipédia.
Reste possible : les adjoints (entraîneurs des avants, des arrières…), et les comités de sélection d'avant 1963.

### 6. Photos restantes de l'ancien projet

Dans le zip « This Is Rugby » (à retélécharger, lien Dropbox de l'utilisateur) :
- **photos d'équipe** de 1906 à 1920 (25 de la France, une vingtaine d'adversaires) et 2 photos de match
  (France–Écosse 1920) : à afficher sur la feuille de match, ce qui demande un champ (`matches.photo_path`) ;
- **12 stades anciens** (Colombes 1924, Parc des Princes, Arms Park, Twickenham…) : à rattacher à `venues` ;
- les portraits écartés faute de certitude (Bancroft, Harper, Hunter, Mackrell, Halford…).
Mêmes règles : photos d'avant 1930 seulement, pas de photos de presse récentes.

### 7. Qualité des données

- **Matches sans composition adverse** (2) : Angleterre 1907, Armée britannique 1940 (absents d'equipe-france.fr) ;
  Allemagne 1932-1934 complétés le 18/10 d'après la presse d'époque (Gallica).
- **Internationaux introuvables sur le site** : Serin, Vidal et Bianco (1961), Halçarren (1964), Cardebat (1967)…
  (`xv:import-internationaux --report`).
- **Numéros de maillot attribués** par le générateur (722 joueurs sans numéro sur le site) : affichés comme s'ils
  étaient connus ; à masquer quand le poste est inconnu.
- **Erreurs du site repérées** : Eugène Billac cité en 1977, Laurent Pardo en 1924, « Roques » sans prénom en
  1973, les deux Andy Moore gallois confondus.
- **Joueurs adverses** : mêmes fautes que côté français (noms abrégés, homonymes) mais sans liste de référence ;
  à traiter seulement si une source fiable existe (ESPN, Wikipédia anglaise).
- **Stades** : erreurs listées dans la mémoire du projet (Carisbrook 2018, Lancaster Park 2013, SCG…) et 63
  matches sans stade.

### 8. Technique

- **PHP** : fait (compte O2switch en PHP 8.4, Laravel 13, voir `CLAUDE.md`).
- **Design** : refonte « Almanach du XV » faite et validée (octobre 2026) ; plus de session design globale prévue.
