# xvfrance.fr

Site de référence francophone sur l'histoire du XV de France de rugby depuis 1906 :
tous les matches, compositions complètes (France et adversaires), marqueurs,
sélectionneurs et compétitions.

## Stack

- Laravel 13 · PHP 8.4 · MySQL / MariaDB
- Blade + Livewire · Tailwind CSS v4 (Vite)
- Admin : Filament 4 (`/admin`)

## Installation

```bash
composer install
npm install && npm run build   # compile le CSS dans public/build
cp .env.example .env
php artisan key:generate
# Renseigner DB_* dans .env
php artisan migrate --seed
php artisan serve
```

## Données

```
database/data/
├── sources/results.csv                 # Résultats 1950 → 2026 (source de xv:import-csv)
├── sources/equipe_france_matches.csv   # Relevé d'equipe-france.fr (compétition, journée, lieu)
├── sources/excluded_matches.csv        # Matches sans sélection officielle, ignorés
├── sources/venue_names.csv             # Anciens noms et variantes des stades
├── sources/venue_home_grounds.csv      # Stades de repli (domicile hors frontières)
├── sources/venue_coordinates.csv       # Coordonnées des stades (précision « stade » ou « ville »)
└── matches/{année}/*.json              # Feuilles de match (compos, events, remplacements)
```

Sources et référence des matches officiels (liste Wikipédia, 839 matches au 05/10/2026, contrôle par
`scripts/wikipedia/liste_matchs.py`) : voir `docs/sources.md`.

Format des JSON : voir `docs/specs/import-match-data.md`. Méthode de saisie et de correction (scripts Wikipédia dans `scripts/wikipedia/`) : voir `docs/specs/feuilles-de-match-suite.md`.

## Commandes Artisan

Toutes les commandes du projet sont préfixées `xv:` (`php artisan list xv`).

| Commande | Rôle |
|---|---|
| `xv:import-csv {file}` | Importe les matches depuis le CSV de résultats (`--sync-venues` : corrige seulement le stade des matches déjà en base) |
| `xv:import-historical` | Importe les matches 1906-1949 depuis equipe-france.fr |
| `xv:clean-feminine` | Supprime les matches féminins importés par erreur |
| `xv:remove-excluded-matches` | Retire les matches sans sélection officielle de `excluded_matches.csv` (ignorés aussi par les imports). Lancé par `deploy.sh` |
| `xv:fix-venues` | Corrige les stades mal attribués |
| `xv:geocode-venues` | Complète le CSV des coordonnées via OpenStreetMap (ne touche pas la base) |
| `xv:import-venue-names` | Applique `venue_names.csv` : nom actuel, anciens noms datés, variantes (sponsors, graphies), fusion des doublons. Lancé par `deploy.sh` |
| `xv:fetch-equipe-france` | Relève les matches sur equipe-france.fr (compétition, journée ou phase, lieu avec `--venues`) dans `equipe_france_matches.csv`, pages en cache dans `storage/app/equipe-france` (ne touche pas la base) |
| `xv:apply-equipe-france` | Complète phase, numéro de journée et stade des matches d'après ce relevé (champs vides seulement) ; liste les matches du site absents de la base |
| `xv:compute-venue-flags` | Déduit domicile, extérieur et terrain neutre du pays du stade de chaque match, ou du pays qui y reçoit pour un stade de repli (`venue_home_grounds.csv`, ex. Galles à Wembley en 1998). Lancé par `deploy.sh` |
| `xv:import-venue-coordinates` | Applique le CSV des coordonnées aux stades |
| `xv:seed-1906` | Feuille de match complète du premier match (1906) |
| `xv:generate-slugs` | Génère les slugs manquants (matches, joueurs) |
| `xv:validate-match-data {path}` | Valide des JSON de feuilles de match (dont points = score selon le barème de l'époque, cohérence des remplacements, noms proches d'un joueur existant) |
| `xv:import-match-data {path}` | Importe des JSON de feuilles de match (`--changed` : seulement ceux modifiés depuis le dernier import, utilisé par `deploy.sh`) |
| `xv:import-internationaux` | Numéro d'international et date de naissance des Français d'après `internationaux_encyclo.csv` (liste arrêtée en 2016, `--report` : non rapprochés et noms différents) |
| `xv:fetch-equipe-france-players` | Relève l'identité des internationaux sur leur fiche equipe-france.fr (naissance, décès, taille, poids, club) dans `equipe_france_players.csv`, fiches trouvées dans les compositions des pages de match en cache (ne touche pas la base) |
| `xv:import-equipe-france-players` | Complète ville et pays de naissance, décès, taille, poids (et la date de naissance absente de la liste) d'après ce relevé, champs vides seulement ; écarte les fiches d'homonymes (`--report` : dates de naissance différentes). Lancé par `deploy.sh` |
| `xv:apply-name-corrections` | Renomme les joueurs français d'après les écarts de nom vérifiés (`noms_ecarts.csv`, par numéro d'international) |
| `xv:import-player-photos` | Associe les portraits d'avant 1930 (`public/images/joueurs`, `player_photos.csv`) aux fiches |
| `xv:compute-primary-positions` | Déduit le poste principal de chaque joueur du poste le plus joué dans ses compositions |
| `xv:fetch-press-news` | Titres de presse sur le XV de France (flux RSS de `config/news.php`, filtrés par mots-clés) pour les actus de l'accueil ; garde 90 jours. Planifiée toutes les trois heures (voir « Tâche planifiée ») |

Les feuilles historiques (1906 → 2023) sont générées par `python3 scripts/equipe_france/feuilles.py` à partir des
pages equipe-france.fr en cache (voir `docs/specs/feuilles-historiques-equipe-france.md`). Après avoir validé des
lignes de `noms_ecarts.csv`, `python3 scripts/equipe_france/renommer.py` reporte les noms dans les feuilles JSON et
dans les exceptions du générateur.

### Reconstruire la base de zéro

Ordre indicatif, à exécuter après `php artisan migrate:fresh --seed` :

```bash
php artisan xv:import-venue-names
php artisan xv:import-csv database/data/sources/results.csv
php artisan xv:import-historical
php artisan xv:clean-feminine
php artisan xv:remove-excluded-matches
php artisan xv:fix-venues
php artisan xv:apply-equipe-france
php artisan xv:compute-venue-flags
php artisan xv:import-venue-coordinates
php artisan xv:seed-1906
php artisan xv:generate-slugs
php artisan xv:import-match-data database/data/matches
php artisan xv:compute-primary-positions
php artisan xv:import-internationaux
php artisan xv:import-equipe-france-players
php artisan xv:apply-name-corrections
php artisan xv:import-player-photos
```

Les commandes `import-historical`, `clean-feminine` et `fix-venues` interrogent
equipe-france.fr, et `geocode-venues` interroge OpenStreetMap (option `--delay` entre les requêtes).
Les lignes de précision « ville » du CSV des coordonnées sont à affiner à la main. Les commandes d'import et de
nettoyage acceptent `--dry-run`.

## Déploiement (O2switch)

Le déploiement se lance depuis la machine locale, depuis n'importe quel réseau : O2switch
n'ouvre SSH qu'aux IP en liste blanche, et le script y ajoute l'IP courante via l'API cPanel
(jeton dans `.deploy.env`) le temps du déploiement, puis la retire, même en cas d'échec.
Le CSS est compilé localement : `public/build` reste hors de git.

```bash
cp .deploy.env.example .deploy.env   # une seule fois : accès SSH et dossier sur le serveur
./deploy.sh --dry-run                # liste des fichiers qui seraient envoyés
./deploy.sh                          # tests, build, envoi, composer, migrations, caches
```

Seul le contenu **commité** est déployé (le script refuse si des modifications sont en cours).
Sur le serveur, `.env`, `vendor/`, `storage/` et `bootstrap/cache/` ne sont jamais écrasés.
Si une étape échoue côté serveur, le site reste en maintenance : corriger, puis relancer.

Premier déploiement : créer le `.env` de production sur le serveur (`APP_ENV=production`,
`APP_DEBUG=false`, accès MySQL, `APP_KEY` via `php artisan key:generate`) et faire pointer la
racine web du domaine sur le dossier `public/` de l'application.

## Tâche planifiée

Le planificateur de Laravel (`routes/console.php`) lance `xv:fetch-press-news` toutes les trois heures
(actus de la presse de l'accueil, flux listés dans `config/news.php`). Il ne tourne que si le serveur
appelle `schedule:run` chaque minute : tâche à créer une fois dans le cPanel d'O2switch, rubrique
**Tâches Cron**, réglage « Une fois par minute » (`* * * * *`), commande :

```bash
cd ~/xvfrance && php artisan schedule:run >> /dev/null 2>&1
```

`~/xvfrance` correspond au `DEPLOY_PATH` de `.deploy.env` (`/home/identifiant/xvfrance`) et `php` à son
`DEPLOY_PHP` (le PHP par défaut du compte, celui qu'utilise `./deploy.sh`) : les adapter s'ils diffèrent.
Vérification en SSH : `php artisan schedule:list` (prochaine exécution). Lancement à la main :
`php artisan xv:fetch-press-news`.

## Documentation

- `CLAUDE.md` — schéma BDD, conventions, routes
- `docs/specs/` — spécifications en vigueur
- `docs/archive/` — specs des phases terminées
