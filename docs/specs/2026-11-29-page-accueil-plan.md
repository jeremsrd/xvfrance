# Nouvelle page d'accueil — plan de construction

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Remplacer l'accueil de xvfrance.fr par la page validée dans la maquette `/maquette-accueil` : recherche unique, stats, match du moment, records en approche, actus (base + presse), 10 derniers résultats, Ce jour-là, époques.

**Architecture:** Chaque bloc « vivant » a son service dans `app/Services/Home/` (une responsabilité, testé seul) ; `HomeController` les assemble et la vue est découpée en partiels `resources/views/home/partials/`. Deux nouvelles tables (`upcoming_matches`, `news_items`) alimentées par des commandes `xv:` : l'une à partir d'un CSV au déploiement, l'autre à partir des feuilles de match (déploiement) et des flux RSS (tâche planifiée).

**Tech Stack:** Laravel 13 (PHP 8.4), Livewire 3, Alpine (fourni par Livewire), Tailwind v4 (`npm run build`), MySQL 8 (tests : SQLite en mémoire, `RefreshDatabase`, factories existantes).

**Spec:** `docs/specs/2026-11-29-page-accueil-design.md` (à lire avant chaque tâche). Rendu de référence : `app/Http/Controllers/SpikeHomeController.php` et `resources/views/spike/accueil.blade.php` (maquette jetable : on peut en reprendre le balisage, pas les données fictives).

## Global Constraints

- Code en anglais, contenu affiché en français ; dates affichées `d/m/Y` ou via `App\Support\FrenchDate`.
- Commandes Artisan préfixées `xv:`, dans `app/Console/Commands/Import/` ou `Maintenance/`.
- Données sources en CSV dans `database/data/sources/`, jamais dans `storage/`.
- Le fuseau de l'application est `UTC` ; les heures de coup d'envoi sont saisies **heure de Paris** (`Europe/Paris`).
- Aucun texte d'actu rédigé ou résumé par une IA : actus presse = titre + source + date + lien.
- Aucun chiffre affiché qui ne vienne pas de la base ; chaque bloc a un état « rien à montrer ».
- Pas de JS applicatif hors Livewire/Alpine ; la recherche marche aussi sans JS.
- Photos : seulement celles déjà en base (`match_photos`, `venues.photo_path`, `players.photo_path`).
- `php artisan test` reste vert à chaque commit ; `npm run build` après tout changement de classes Tailwind.

## Review Focus

1. **Match à venir déjà joué** : dès que la feuille du match est importée (même adversaire, date à ± 1 jour), il ne doit plus apparaître comme « prochain match » → test `test_upcoming_match_disappears_once_sheet_is_imported` (Task 2).
2. **Coup d'envoi passé, feuille pas encore importée** : afficher « Match en cours ou terminé », jamais un compte à rebours négatif → test `test_live_state_after_kickoff_without_sheet` (Task 3).
3. **Recherche avec ou sans accents, ou trop courte** : « ibanez » trouve Raphaël Ibañez, « galles 1999 » trouve le match, une requête de moins de 2 caractères renvoie des groupes vides sans erreur → tests de Task 7.
4. **Flux RSS en panne ou mal formé, ou relu deux fois** : la commande ne plante pas, garde les actus déjà en base, ne crée pas de doublons → tests de Task 6.
5. **29 février et jours sans match** : « Ce jour-là » un 29/02 d'une année non bissextile ne plante pas (pas de `->year()` sur un 29/02), et un jour sans match à ± 3 jours renvoie `null` → tests de Task 8.

---

### Task 1: Filtre de période sur la liste des matches

**Files:**
- Modify: `app/Livewire/MatchList.php` (propriétés, `$queryString`, `resetFilters()`, `render()`, indicateur `filtered`)
- Test: `tests/Feature/PublicPagesTest.php`

**Interfaces:**
- Produces: `/matches?de=1968&a=1995` filtre les matches dont l'année est comprise entre 1968 et 1995 inclus (paramètres d'URL `de` et `a`, propriétés `public string $from = ''`, `public string $to = ''`, alias d'URL via `$queryString = ['from' => ['as' => 'de', 'except' => ''], 'to' => ['as' => 'a', 'except' => '']]`). Utilisé par Task 9 (panneaux d'époque).

- [ ] **Step 1: Write the failing test** `test_match_list_filters_by_period` : trois matches (1960, 1970, 2000) ; `Livewire::withQueryParams(['de' => '1968', 'a' => '1995'])->test(MatchList::class)` voit le match de 1970 et pas les deux autres ; `de` seul (`1968`) voit 1970 et 2000.
- [ ] **Step 2: Run** `php artisan test --filter=test_match_list_filters_by_period` → FAIL.
- [ ] **Step 3: Implement** : `whereYear('match_date', '>=', (int) $from)` si `$from`, `<=` `(int) $to` si `$to` ; les deux remis à zéro par `resetFilters()` et comptés dans `filtered`.
- [ ] **Step 4: Run** `php artisan test --filter=PublicPagesTest` → PASS.
- [ ] **Step 5: Commit** `feat: filtre de période sur la liste des matches`

### Task 2: Matches à venir (table, CSV, import)

**Files:**
- Create: `database/migrations/2026_11_29_100000_create_upcoming_matches_table.php`, `app/Models/UpcomingMatch.php`, `app/Console/Commands/Import/ImportUpcomingMatches.php`, `database/data/sources/prochains_matches.csv`
- Modify: `deploy.sh` (après `xv:import-match-data`)
- Test: `tests/Feature/UpcomingMatchesTest.php`

**Interfaces:**
- Produces:
  - table `upcoming_matches` : `id`, `match_date` (date), `kickoff_time` (time, nullable, heure de Paris), `opponent_id` (FK countries), `competition` (string 150, nullable), `venue` (string 150, nullable : « Twickenham, Londres »), `stage` (string 30, nullable, valeur de `MatchStage`), timestamps.
  - `UpcomingMatch::next(): ?UpcomingMatch` : le plus proche à partir d'aujourd'hui (date ≥ aujourd'hui − 1 jour) **sans** `RugbyMatch` du même adversaire à ± 1 jour ; relation `opponent()`.
  - `UpcomingMatch::kickoff(): ?Carbon` : date + heure interprétées en `Europe/Paris` (null sans heure).
  - CSV `prochains_matches.csv`, colonnes `date,heure,adversaire,competition,stade,stage` (`adversaire` = code World Rugby). Première ligne : `2026-11-29,17:40,RSA,Championnat des Nations,"Twickenham, Londres",finale`.
  - `php artisan xv:import-upcoming-matches {file=database/data/sources/prochains_matches.csv}` : vide la table puis la reconstruit ; code pays inconnu = avertissement, ligne ignorée.

- [ ] **Step 1: Write the failing tests** :
  - `test_import_rebuilds_upcoming_matches` : CSV temporaire de 2 lignes → 2 lignes en base ; relancé → toujours 2.
  - `test_unknown_country_is_skipped_with_warning` : code `XXX` → 0 ligne, sortie contient `XXX`.
  - `test_next_returns_earliest_future_match` (avec `Carbon::setTestNow('2026-11-29 10:00')`).
  - `test_upcoming_match_disappears_once_sheet_is_imported` : un `RugbyMatch` même adversaire le lendemain → `next()` renvoie `null`.
  - `test_kickoff_is_paris_time` : `2026-11-29 17:40` → `kickoff()->utc()->format('H:i') === '16:40'`.
- [ ] **Step 2: Run** `php artisan test --filter=UpcomingMatchesTest` → FAIL.
- [ ] **Step 3: Implement** migration, modèle, commande (même structure que `ImportVenuePhotos` : chemin relatif à `base_path`, `--dry-run`), CSV, ligne `$DEPLOY_PHP artisan xv:import-upcoming-matches --no-interaction` dans `deploy.sh` juste après `xv:import-match-data`.
- [ ] **Step 4: Run** `php artisan test --filter=UpcomingMatchesTest` → PASS ; `php artisan migrate && php artisan xv:import-upcoming-matches` en local → 1 match.
- [ ] **Step 5: Commit** `feat: matches à venir (prochains_matches.csv)`

### Task 3: Match du moment

**Files:**
- Create: `app/Services/Home/MatchOfTheMoment.php`
- Test: `tests/Feature/Home/MatchOfTheMomentTest.php`

**Interfaces:**
- Consumes: `UpcomingMatch::next()`, `UpcomingMatch::kickoff()` (Task 2), `App\Support\RecordSummary::fromQuery()`.
- Produces: `MatchOfTheMoment::get(): ?array` :
  - `['state' => 'upcoming'|'live', 'upcoming' => UpcomingMatch, 'kickoff' => ?Carbon, 'record' => RecordSummary (face-à-face), 'last' => Collection<RugbyMatch> (3 au plus, du plus récent au plus ancien), 'firstYear' => int]` quand `next()` existe ; `state` vaut `live` si `kickoff` est passé ;
  - sinon `['state' => 'latest', 'match' => RugbyMatch (dernier joué, avec opponent, venue.names, edition.competition)]` ;
  - `null` si la base n'a aucun match.

- [ ] **Step 1: Write the failing tests** : `test_upcoming_state_with_head_to_head` (2 matches passés contre RSA dont 1 victoire → `record->wins === 1`, `last` count 2), `test_live_state_after_kickoff_without_sheet` (`setTestNow` après le coup d'envoi → `state === 'live'`), `test_latest_state_without_upcoming_match`, `test_null_without_any_match`.
- [ ] **Step 2: Run** `php artisan test --filter=MatchOfTheMomentTest` → FAIL.
- [ ] **Step 3: Implement** `get()`.
- [ ] **Step 4: Run** → PASS.
- [ ] **Step 5: Commit** `feat: service du match du moment`

### Task 4: Classements à une date et records en approche

**Files:**
- Modify: `app/Services/RecordsService.php` (nouvelles méthodes publiques ; `playerRecordReigns()` réutilise `dataFingerprint()`)
- Create: `app/Services/Home/ApproachingRecords.php`
- Test: `tests/Feature/RecordsServiceTest.php`, `tests/Feature/Home/ApproachingRecordsTest.php`

**Interfaces:**
- Produces:
  - `RecordsService::dataFingerprint(): string` : l'empreinte déjà calculée dans `playerRecordReigns()` (counts + `max(updated_at)` de matches, lineups, events), extraite telle quelle.
  - `RecordsService::standings(string $board, ?Carbon $until = null, bool $inclusive = true): Collection<int, object{player: Player, total: int}>` : classement **complet**, trié par total décroissant puis `player_id`, `$board` ∈ `'selections'|'essais'|'points'` (mêmes règles que `mostAppearances` hors banc, `topTryScorers`, `topPointScorers` au barème de l'époque), limité aux matches jusqu'à `$until` (inclus si `$inclusive`, sinon strictement avant).
  - `ApproachingRecords::get(int $limit = 4): Collection<int, object{player: Player, board: string, label: string, total: int, gap: int, target: object{player: Player, total: int}, targetRank: int, isRecord: bool, ratio: float}>` ; `label` ∈ `sélections|essais|points`. Mis en cache (`Cache::remember`) sur la clé `approaching:` + md5 de `dataFingerprint()` + année courante.

Règles (copiées de la spec) : joueur **actif** = au moins une sélection jouée (`played()`) depuis le 1er janvier de l'année précédente ; cible = premier joueur au-dessus avec un total **strictement** supérieur ; `targetRank` = rang de ce total (1 = record) ; on ne garde que `targetRank <= 10` ; ordre : records d'abord, puis `ratio = total / target.total` décroissant ; un joueur une seule fois ; `$limit` au plus.

- [ ] **Step 1: Write the failing tests** :
  - `RecordsServiceTest::test_standings_until_date` : un joueur avec 1 essai en 2020 et 1 en 2024 → `standings('essais', 2022-01-01)` le donne à 1, sans date à 2 ; `inclusive: false` à la date du match de 2024 → 1.
  - `ApproachingRecordsTest::test_active_player_close_to_record_comes_first`, `test_inactive_player_is_ignored` (dernière sélection il y a 3 ans), `test_target_outside_top_ten_is_ignored`, `test_player_listed_once_and_limit_respected`.
- [ ] **Step 2: Run** `php artisan test --filter='RecordsServiceTest|ApproachingRecordsTest'` → FAIL.
- [ ] **Step 3: Implement** `dataFingerprint()`, `standings()` (les méthodes `top*` existantes peuvent s'appuyer dessus si ça reste simple, sinon les laisser), `ApproachingRecords::get()`.
- [ ] **Step 4: Run** `php artisan test` → PASS (les tests existants des records compris).
- [ ] **Step 5: Commit** `feat: classements à une date et records en approche`

### Task 5: Actus de la base

**Files:**
- Create: `database/migrations/2026_11_29_110000_create_news_items_table.php`, `app/Enums/NewsKind.php`, `app/Models/NewsItem.php`, `app/Services/Home/NewsGenerator.php`, `app/Console/Commands/Maintenance/GenerateNews.php`
- Modify: `deploy.sh` (après `xv:import-internationaux` et `xv:apply-name-corrections`, pour avoir noms et numéros définitifs)
- Test: `tests/Feature/NewsGeneratorTest.php`

**Interfaces:**
- Consumes: `RecordsService::standings()` (Task 4).
- Produces:
  - `enum NewsKind: string { RESULT = 'resultat'; DEBUT = 'premiere_selection'; RECORD = 'record'; PRESS = 'presse'; }` avec `isFromDatabase(): bool` (vrai sauf `PRESS`).
  - table `news_items` : `id`, `kind` (string 30), `title` (string 255), `detail` (string 255 nullable), `url` (string 500), `source` (string 100 nullable, nom du média), `published_at` (datetime), `match_id` (FK nullable, cascade), `player_id` (FK nullable, cascade), timestamps ; index unique sur `url` pour `PRESS` seulement (index unique `(kind, url)`), index sur `published_at`.
  - `NewsItem` : casts `kind` → `NewsKind`, `published_at` → datetime ; scope `latestFirst()`.
  - `NewsGenerator::generate(Carbon $from = new Carbon('2026-01-01')): int` : supprime les actus `isFromDatabase()` puis les recrée pour chaque match à partir de `$from` ; renvoie le nombre créé.
  - `php artisan xv:generate-news {--from=2026-01-01}`.

Contenu (copié de la spec, pour chaque match, `published_at` = date du match) :
- `RESULT` : « La France bat l'Argentine 45-17 » / « La France s'incline face à l'Afrique du Sud 19-21 » / « La France fait match nul face à … 20-20 » (articles via `Country::withArticle()`, `withArticle('à')`) ; `detail` = nom de la compétition ; `url` = feuille de match.
- `DEBUT` : joueurs français dont c'est la première sélection jouée : « Première sélection face aux Fidji » (1 joueur) ou « 3 nouveaux internationaux face à l'Argentine » ; `detail` = noms, suivis de « (n° 1 252) » si `cap_number` ; `url` = feuille de match.
- `RECORD` : comparer `standings($board, $date, inclusive: false)` et `standings($board, $date)` pour `selections`, `essais`, `points`. Une actu par joueur français du match et par classement quand (a) il prend ou égale la 1re place, ou (b) il entre dans le top 10 (rang ≤ 10 après, > 10 ou absent avant ; égaler le 10e compte). Titres : « Antoine Dupont prend le record des essais (39) », « … égale le record des sélections (118) », « … entre dans le top 10 des points (412) ». `player_id` renseigné, `url` = fiche joueur. Monter à l'intérieur du top 10 ne fait **pas** d'actu.

- [ ] **Step 1: Write the failing tests** : `test_result_news_for_each_match_since_start`, `test_older_matches_are_ignored`, `test_debut_news_lists_new_internationals` (2 débutants dont un avec `cap_number`), `test_record_taken_creates_news`, `test_entering_top_ten_creates_news`, `test_moving_within_top_ten_creates_nothing`, `test_generation_is_idempotent` (deux exécutions → même nombre), `test_press_items_are_kept` (une actu `PRESS` survit à la génération).
- [ ] **Step 2: Run** `php artisan test --filter=NewsGeneratorTest` → FAIL.
- [ ] **Step 3: Implement** migration, enum, modèle, `NewsGenerator`, commande, ligne `deploy.sh`.
- [ ] **Step 4: Run** `php artisan test --filter=NewsGeneratorTest` → PASS ; en local `php artisan migrate && php artisan xv:generate-news` puis vérifier à la main les actus de novembre 2026 (3 résultats, 1 première sélection face aux Fidji).
- [ ] **Step 5: Commit** `feat: actus générées à partir des feuilles de match`

### Task 6: Actus de la presse (RSS) et tâche planifiée

**Files:**
- Create: `config/news.php`, `app/Console/Commands/Import/FetchPressNews.php`
- Modify: `routes/console.php` (planification), `README.md` (tâche cron O2switch)
- Test: `tests/Feature/FetchPressNewsTest.php`

**Interfaces:**
- Consumes: `NewsItem`, `NewsKind::PRESS` (Task 5).
- Produces:
  - `config('news.feeds')` : liste de `['source' => 'L\'Équipe', 'url' => '…']` ; `config('news.keywords')` : mots qui rendent un article pertinent (au minimum `XV de France`, `Bleus`, `équipe de France`, `Galthié`), comparés sans casse ni accents au titre et à la description. Le constructeur choisit et vérifie les flux réels (FFR, L'Équipe rugby, Rugbyrama, Midi Olympique) ; un flux introuvable n'est pas listé.
  - `php artisan xv:fetch-press-news` : pour chaque flux, `Http::timeout(10)->get()`, lecture RSS 2.0 et Atom ; garde titre, lien, date (`pubDate`/`updated`, à défaut maintenant), source ; `updateOrCreate` sur `(kind=presse, url)` ; supprime les actus presse de plus de 90 jours. Un flux en erreur ou illisible : avertissement, on passe au suivant, code de sortie succès.
  - Planification : `Schedule::command('xv:fetch-press-news')->everyThreeHours()->withoutOverlapping();` dans `routes/console.php`.
  - README : section « Tâche planifiée » : dans le cPanel d'O2switch, tâche cron chaque minute `cd ~/xvfrance && php artisan schedule:run >> /dev/null 2>&1` (adapter le chemin et le binaire PHP à ceux de `deploy.sh`).

- [ ] **Step 1: Write the failing tests** (avec `Http::fake` et deux flux de test en config) : `test_relevant_items_are_stored` (2 articles dont 1 pertinent → 1 actu, bonne source et bonne date), `test_running_twice_creates_no_duplicates`, `test_broken_feed_is_skipped` (500 sur un flux, XML invalide sur l'autre → succès, actus existantes conservées), `test_old_press_items_are_pruned`.
- [ ] **Step 2: Run** `php artisan test --filter=FetchPressNewsTest` → FAIL.
- [ ] **Step 3: Implement** config, commande, planification, README.
- [ ] **Step 4: Run** `php artisan test --filter=FetchPressNewsTest` → PASS ; en local `php artisan xv:fetch-press-news` → quelques actus réelles ; `php artisan schedule:list` montre la tâche.
- [ ] **Step 5: Commit** `feat: actus de la presse par flux RSS`

### Task 7: Recherche unique

**Files:**
- Create: `database/migrations/2026_11_29_120000_add_search_key_to_players_table.php`, `app/Services/SearchService.php`, `app/Livewire/GlobalSearch.php`, `resources/views/livewire/global-search.blade.php`, `app/Http/Controllers/SearchController.php`, `resources/views/search/index.blade.php`
- Modify: `app/Models/Player.php` (remplissage de `search_key` à l'enregistrement), `routes/web.php`
- Test: `tests/Feature/SearchTest.php`

**Interfaces:**
- Produces:
  - colonne `players.search_key` (string 200, indexée) = `Venue::normalizeName("{first_name} {last_name} {nickname}")` ; remplie par un hook `saving` du modèle et pour l'existant dans la migration.
  - `SearchService::search(string $query, int $perGroup = 5): array{players: Collection<Player>, matches: Collection<RugbyMatch>, opponents: Collection<Country>, venues: Collection<Venue>, clubs: Collection<Club>}` : requête normalisée par `Venue::normalizeName()` ; moins de 2 caractères → groupes vides. Joueurs : chaque mot de la requête (hors année) dans `search_key`, Français d'abord puis par nombre de sélections. Matches : une année à 4 chiffres + un nom de pays (« galles 1999 », « france-galles 1999 ») → matches contre ce pays cette année-là. Adversaires : nom ou code. Stades : nom, ville, anciens noms (`venue_names`). Clubs : nom.
  - Composant Livewire `GlobalSearch` (propriété `query`, `wire:model.live.debounce.250ms`), résultats groupés sous la barre, chaque groupe avec « voir tout » vers la liste existante (`/joueurs?search=…`, `/matches?search=…`, `/adversaires`, `/stades`, `/clubs`) ; navigable au clavier.
  - Route `GET /recherche?q=…` nommée `search`, `SearchController` + vue : mêmes groupes, 20 par groupe ; le formulaire du composant y envoie sans JS. `<meta name="robots" content="noindex">` sur cette page.

- [ ] **Step 1: Write the failing tests** : `test_player_found_without_accents` (« ibanez » → Raphaël Ibañez), `test_match_found_by_country_and_year` (« galles 1999 »), `test_venue_found_by_former_name`, `test_short_query_returns_empty_groups` (« a »), `test_search_page_renders_without_js` (`get('/recherche?q=galles')` → 200 et nom du pays), `test_component_shows_grouped_results` (Livewire).
- [ ] **Step 2: Run** `php artisan test --filter=SearchTest` → FAIL.
- [ ] **Step 3: Implement** migration, hook, service, composant, contrôleur, vues, route.
- [ ] **Step 4: Run** `php artisan test` → PASS.
- [ ] **Step 5: Commit** `feat: recherche unique (joueurs, matches, adversaires, stades, clubs)`

### Task 8: Ce jour-là

**Files:**
- Create: `app/Services/Home/OnThisDay.php`
- Test: `tests/Feature/Home/OnThisDayTest.php`

**Interfaces:**
- Produces: `OnThisDay::for(Carbon $day): ?array{main: RugbyMatch, exact: bool, image: ?string, imageIsMatch: bool, captain: ?Player, scorers: array<string, array<string, int>>, portraits: Collection<int, array{player: Player, url: string, captain: bool}>, others: Collection<RugbyMatch>}` :
  - candidats : matches d'une année < `$day->year` dont l'écart (en jours, sur l'année de `$day`) est ≤ 3 ; écart calculé **sans** `->year()` sur un 29/02 (comparer mois/jour ; un 29/02 d'une année non bissextile compte comme le 28/02) ;
  - tri : écart croissant, puis match **avec photo** (`photos`) d'abord, puis le plus récent ;
  - `image` = première photo du match, sinon `venue->photo_path`, sinon `null` ;
  - `scorers` : clé = valeur de `EventType` (`essai`, `transformation`, `penalite`, `drop`), valeur = `[nom => nombre]`, joueurs français seulement ;
  - `portraits` : joueurs français du match (`played()`) ayant un `photo_path`, capitaine d'abord, puis marqueurs, 4 au plus ;
  - `others` : les autres candidats, 3 au plus ;
  - `null` si aucun candidat.

- [ ] **Step 1: Write the failing tests** : `test_exact_day_preferred_over_nearby`, `test_older_match_with_photo_preferred_on_same_day`, `test_falls_back_to_venue_photo`, `test_portraits_captain_then_scorers_limited_to_four`, `test_returns_null_without_match_within_three_days`, `test_february_29_does_not_crash` (`for(Carbon::parse('2027-02-28'))` avec un match un 29/02/2000, et `for(Carbon::parse('2028-02-29'))`).
- [ ] **Step 2: Run** `php artisan test --filter=OnThisDayTest` → FAIL.
- [ ] **Step 3: Implement** `for()`.
- [ ] **Step 4: Run** → PASS.
- [ ] **Step 5: Commit** `feat: service Ce jour-là`

### Task 9: Page d'accueil et page des actus

**Files:**
- Modify: `app/Http/Controllers/HomeController.php`, `resources/views/home/index.blade.php`, `routes/web.php`, `app/Http/Controllers/SitemapController.php`
- Create: `resources/views/home/partials/{hero,stats,moment,approaching,news,recent,on-this-day,eras}.blade.php`, `app/Support/Eras.php`, `app/Http/Controllers/NewsController.php`, `resources/views/news/index.blade.php`
- Delete: `app/Http/Controllers/SpikeHomeController.php`, `resources/views/spike/accueil.blade.php`, la route `/maquette-accueil`
- Test: `tests/Feature/PublicPagesTest.php`, `tests/Feature/HomePageTest.php`

**Interfaces:**
- Consumes: `MatchOfTheMoment::get()` (Task 3), `ApproachingRecords::get()` (Task 4), `NewsItem::latestFirst()` (Task 5), `GlobalSearch` (Task 7), `OnThisDay::for(now())` (Task 8), filtre `de`/`a` (Task 1).
- Produces:
  - `App\Support\Eras::all(): array<int, array{name: string, from: int, to: ?int, pitch: string, image: ?string}>` avec les cinq époques et accroches **exactes** du tableau de la spec (images : `/images/matches/1911-01-28-eng-france.webp`, `/images/stades/stade-olympique-yves-du-manoir.webp`, `/images/stades/parc-des-princes.webp`, `/images/stades/stade-de-france.webp`, `null`) ; `to = null` pour l'ère Galthié (année en cours). Chaque panneau : bilan calculé de la période et lien `route('matches.index', ['de' => from, 'a' => to])`.
  - Route `GET /actus` nommée `news.index` : `NewsController@index`, 30 par page, filtre `?sorte=base|presse`, ajoutée à la liste fixe du sitemap.
  - Accueil, dans l'ordre de la spec : hero (recherche), stats (bilan + 5 chiffres cliquables), match du moment + records en approche, actus (8 au plus, lien « Toutes les actus ») + 10 derniers résultats, Ce jour-là, époques. Compte à rebours en Alpine à partir de `kickoff` (ISO 8601) ; % de victoires face à l'adversaire à droite du bouton « Tout le face-à-face », le % sur sa ligne et « de victoires face à … » dessous, vert si ≥ 50 %, rouge sinon. Chaque bloc gère son état vide (spec, « Anti-objectifs »).
  - JSON-LD `WebSite` conservé.

- [ ] **Step 1: Write the failing tests** (`HomePageTest`) : `test_home_shows_all_sections` (textes « Tout le XV de France », « Bilan depuis 1906 », « Records en approche », « Actus », « Derniers résultats », « dans l'histoire », « cinq époques »), `test_home_shows_upcoming_match_and_head_to_head_percentage`, `test_home_shows_latest_match_without_upcoming`, `test_home_renders_on_empty_database_sections` (aucune actu, aucun match à venir, aucun record en vue → 200), `test_era_panels_link_to_period_filter` (lien `/matches?de=1968&a=1995`), `test_news_page_paginates_and_filters`, `test_sitemap_lists_news_page` ; adapter `PublicPagesTest` si des textes de l'ancien accueil y sont vérifiés.
- [ ] **Step 2: Run** `php artisan test --filter='HomePageTest|PublicPagesTest'` → FAIL.
- [ ] **Step 3: Implement** contrôleurs, `Eras`, partiels (reprendre le balisage de la maquette en retirant les mentions « fictif » et le bandeau jaune), route `/actus`, sitemap ; supprimer la maquette.
- [ ] **Step 4: Run** `npm run build && php artisan test` → PASS ; ouvrir `https://xvfrance.test/` sur ordinateur et en largeur téléphone, comparer à la maquette (qui reste visible dans l'historique git).
- [ ] **Step 5: Commit** `feat: nouvelle page d'accueil et page des actus`

### Task 10: Documentation et reprise

**Files:**
- Modify: `CLAUDE.md` (routes `/actus`, `/recherche` ; tables `upcoming_matches`, `news_items`), `docs/specs/pistes-de-reprise.md` (accueil fait ; chantiers 2 portraits Commons et 3 pages d'époque ; tenir `prochains_matches.csv` à jour à chaque séance ; tâche cron à créer par l'utilisateur), `.claude/skills/feuille-de-match/SKILL.md` (après l'import : retirer le match de `prochains_matches.csv` et y ajouter les prochains matches connus)

- [ ] **Step 1:** mettre à jour les trois documents.
- [ ] **Step 2: Run** `php artisan test` → PASS.
- [ ] **Step 3: Commit** `docs: nouvelle page d'accueil`
