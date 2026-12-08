# Loup-Garou

<p align="center">
  <img src="public/images/logo.svg" alt="Logo Loup-Garou" width="180">
</p>

<p align="center">
  <strong>Une plateforme web complète pour organiser et jouer aux Loups-Garous de Thiercelieux, avec ou sans maître du jeu.</strong>
</p>

**Loup-Garou** est une application Laravel qui centralise la création des parties, la distribution des rôles, le déroulement des nuits et des journées, les votes, les pouvoirs et les statistiques. Chaque joueur utilise son propre appareil tandis que l'application gère les informations, les tours et les transitions.

> Projet developpe en francais pour un usage a table, en salon ou a distance.

## Sommaire

- [Fonctionnalites](#fonctionnalites)
- [Modes de jeu](#modes-de-jeu)
- [Une partie, de bout en bout](#une-partie-de-bout-en-bout)
- [Rôles disponibles](#roles-disponibles)
- [Technologies](#technologies)
- [Architecture](#architecture)
- [Installation avec Docker](#installation-avec-docker)
- [Installation locale sur Windows](#installation-locale-sur-windows)
- [Configuration](#configuration)
- [Tests](#tests)
- [Commandes utiles](#commandes-utiles)
- [Deploiement](#deploiement)
- [Structure du projet](#structure-du-projet)
- [Contribuer](#contribuer)
- [Licence](#licence)

## Fonctionnalites

- Création de compte, connexion, déconnexion et gestion du profil.
- Avatar personnalise avec optimisation automatique en WebP/JPEG.
- Création de parties avec inscription des joueurs en attente.
- Configuration de la composition de la partie avec validation des regles.
- Attribution aleatoire des roles lors du lancement.
- Interface distincte pour les joueurs, le maitre du jeu et les hôtes.
- Cycle jour/nuit, debat, elections, votes, egalites et tour de chasse.
- Gestion des morts, des amoureux, des infectes, des roles solos et des pouvoirs.
- Historique des evenements visibles selon les droits du joueur.
- Relance d'une partie avec la meme composition et les memes joueurs.
- Ecran de recapitulatif et statistiques personnelles par role et camp.
- Pseudonymes et avatars de partie configurables par le maitre du jeu.
- Tableau d'administration pour gerer les utilisateurs et les droits.

## Modes de jeu

### Maitre du jeu humain

Une personne choisit le maitre de la partie. Elle controle l'avancement des phases, peut intervenir sur les transitions importantes et gere les situations qui necessitent une decision humaine.

Ce mode convient particulierement aux parties autour d'une table ou aux animations avec un animateur.

### Maitre du jeu automatique

L'application prend en charge l'ensemble du deroulement :

- introduction et premiere nuit;
- appel des roles jouables;
- delais d'action;
- transitions jour/nuit;
- debat, election du maire, vote du village;
- egalites resolues par pierre-feuille-ciseaux;
- avancement meme si certains joueurs ne repondent pas.

Le createur peut etre joueur et hote sans voir les secrets reserves au maitre. Les roles faisant appel a des elements physiques ou vocaux ne sont pas compatibles avec ce mode.

### Mode Table

Le mode Table est reserve a une partie avec un maitre humain. L'ecran est adapte aux groupes reunis physiquement :

- ecrans sombres pendant la nuit;
- mini-jeux visuels pour les joueurs dormant;
- informations de classements ou de jeux par toucher silencieux;
- revelation temporaire des informations sensibles;
- aucun appel necessitant des notifications ou vibrations.

## Une partie, de bout en bout

1. Un joueur cree son compte et rejoint une partie.
2. Le createur choisit le nombre de places, le maitre du jeu et les options.
3. Les joueurs rejoignent la partie et prennent place dans la grille numerotee.
4. Le maitre configure la composition et les pseudos eventuels.
5. Au lancement, les roles sont melanges et attribues.
6. L'application appelle les pouvoirs selon les phases et les roles vivants.
7. Les joueurs agissent depuis leur appareil ou attendent leur tour.
8. Les morts, les protections, les transformations et les amoureux sont actualises.
9. Le vote du village peut eliminer un joueur ou provoquer une egalite.
10. La partie se termine quand les conditions de victoire d'un camp sont remplies.
11. Un recapitulatif presente les evenements, les roles et le camp vainqueur.

## Roles disponibles

La configuration centrale contient les roles classiques du jeu ainsi que de nombreuses extensions.

**Camp des loups-garous**

- Loup-garou
- Grand Mechant Loup
- Infect Pere des Loups
- Loup Blanc

**Camp du village**

- Villageois
- Voyante
- Sorciere
- Chasseur
- Cupidon
- Petite Fille
- Salvateur
- Ancien
- Bouc Emissaire
- Idiot du Village
- Corbeau
- Montreur d'Ours
- Renard
- Servante Devouee
- Juge Begue
- Chevalier a l'Epee Rouillee

**Roles complémentaires**

- Comedien
- Enfant Sauvage
- Chien-Loup
- Freres
- Soeurs
- Joueur de Flute
- Ange
- Bouffon
- Eventuellement, les variantes de couples et de camps definies dans `config/loupgarou.php`.

Les roles, limites, descriptions, illustrations et durees sont centralises dans [config/loupgarou.php](config/loupgarou.php). Les illustrations SVG sont disponibles dans [public/images/roles/](public/images/roles/).

## Technologies

| Couche | Technologie |
| --- | --- |
| Backend | Laravel 13, PHP 8.3+ |
| Base de donnees | PostgreSQL 17 en Docker |
| Frontend | Blade, Tailwind CSS 4, JavaScript, Vite 8 |
| Temps reel | Rafraîchissement des écrans via les routes d'état |
| Conteneurs | Docker Compose, PHP-FPM, Nginx |
| Tunnel optionnel | Cloudflare Quick Tunnel |
| Tests | PHPUnit 12 |
| Qualite PHP | Laravel Pint |

## Architecture

- **Controllers** : traitement des requetes HTTP, validation, authentification et administration.
- **Requests** : validation des inscriptions, profils, compositions et actions de partie.
- **Models** : utilisateurs, parties, joueurs, roles, actions et evenements.
- **Services** : moteur du jeu, composition, lancement, vues, maitre automatique, statistiques, avatars et notifications.
- **Routes** : acces joueur, maitre du jeu et administration centralises dans `routes/web.php`.
- **Views** : interfaces Blade pour l'attente, la partie live, les profils et l'administration.
- **Configuration** : regles des roles, durees automatiques, paliers de victoire et compositions autorisees.
- **Tests** : couverture fonctionnelle des parties, du maitre automatique, des roles et des modes Table.

Le moteur principal se trouve dans [app/Services/GameEngine.php](app/Services/GameEngine.php). Les différentes vues de partie sont construites par [app/Services/GameView.php](app/Services/GameView.php).

## Installation avec Docker

Docker Compose est le moyen le plus simple de lancer l'application complete.

### Prérequis

- Docker Desktop
- Docker Compose

### Demarrage

```powershell
Copy-Item .env.example .env
docker compose up -d --build
docker compose logs -f cloudflared
```

Avant un usage public, remplacez au minimum :

```dotenv
APP_URL=http://localhost:8000
DB_PASSWORD=un-mot-de-passe-unique
```

Au premier demarrage, Docker Compose :

- construit les assets frontend;
- installe les dependances PHP de production;
- demarre Laravel via PHP-FPM;
- demarre PostgreSQL;
- execute les migrations;
- genere ou utilise la cle Laravel;
- expose l'application en local sur `http://localhost:8000`;
- cree un lien Cloudflare Quick Tunnel temporaire.

Le lien Cloudflare est visible dans les logs du service `cloudflared`. Il peut changer lors d'un redemarrage.

```powershell
docker compose down
```

Cette commande conserve les donnees PostgreSQL et les fichiers du stockage Laravel dans les volumes Docker. Pour les supprimer explicitement :

```powershell
docker compose down -v
```

> Ne supprimez pas les volumes si vous souhaitez conserver les comptes, parties et statistiques.

## Installation locale sur Windows

### Prérequis

- PHP 8.3 ou plus recent
- Composer
- Node.js 22 et npm
- PostgreSQL
- Extensions PHP requises par Laravel (`mbstring`, `pdo_pgsql`, `gd`, `exif`)

### Demarrage

```powershell
composer install
npm install
Copy-Item .env.example .env
```

Configurez PostgreSQL dans `.env` :

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=loupgarou
DB_USERNAME=votre-utilisateur
DB_PASSWORD=votre-mot-de-passe
```

Puis initialisez l'application :

```powershell
php artisan key:generate
php artisan migrate
php artisan storage:link
npm run build
```

Démarrez l'application :

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

L'interface est disponible sur `http://127.0.0.1:8000`.

Pour lancer simultanément Laravel, Vite et les processus de développement :

```powershell
composer run dev
```

Le fichier [start.bat](start.bat) propose egalement l'optimisation des avatars et l'exposition du serveur via Tailscale Funnel. Tailscale doit être installe et configure sur la machine.

## Configuration

Les options principales se configurent dans `.env` :

| Variable | Usage |
| --- | --- |
| `APP_NAME` | Nom affiche de l'application |
| `APP_URL` | URL publique ou locale |
| `APP_ENV` | Environnement Laravel |
| `APP_DEBUG` | Affichage detaille des erreurs |
| `DB_*` | Connexion PostgreSQL |
| `SESSION_DRIVER` | Stockage des sessions |
| `CACHE_STORE` | Stockage du cache |
| `QUEUE_CONNECTION` | Stockage des files |
| `VITE_APP_NAME` | Nom expose aux assets frontend |

Les regles du jeu sont definies dans [config/loupgarou.php](config/loupgarou.php) : nombre de joueurs, roles, limites, durees automatiques, phases et cartes disponibles.

## Tests

La suite PHPUnit couvre notamment l'authentification, les profils, les avatars, la composition, les flux de partie, les modes automatique et Table, les roles, les elections et les outils du maitre du jeu.

```powershell
php artisan test
```

Pour une classe ou un test precis :

```powershell
php artisan test --filter=AutoMasterTest
php artisan test tests/Feature/TableModeTest.php
```

Le formatage du code PHP utilise Pint :

```powershell
vendor/bin/pint --dirty
```

## Commandes utiles

```powershell
# Optimiser les avatars existants
php artisan avatars:optimize

# Creer un administrateur
php artisan make:admin adresse@example.com

# Inspector les routes
php artisan route:list

# Construire les assets
npm run build

# Relancer les migrations dans un environnement local
php artisan migrate:fresh
```

> `migrate:fresh` supprime toutes les donnees locales. Ne jamais l'utiliser sur une base de production.

## Deploiement

Deux chemins sont documentes dans le depot :

- **Docker Compose** : PHP-FPM, Nginx, PostgreSQL et Quick Tunnel Cloudflare.
- **Script Windows** : serveur Laravel local expose via Tailscale Funnel.

En production, configurez obligatoirement une `APP_KEY`, une `APP_URL` correcte, des identifiants PostgreSQL uniques et `APP_DEBUG=false`. Utilisez HTTPS, sauvegardez le volume PostgreSQL et le dossier `storage`, puis configurez les permissions serveur sur `storage` et `bootstrap/cache`.

## Structure du projet

```text
app/
  Console/          Commandes Artisan
  Http/             Controleurs, middleware et validations
  Models/           Modeles Eloquent
  Services/         Moteur, vues, lancement et statistiques
config/
  loupgarou.php     Configuration centralisee des roles et durees
database/
  migrations/       Structure PostgreSQL
  seeders/          Donnees initiales
docker/             Configuration Nginx et demarrage
public/
  images/           Logo et illustrations des roles
resources/
  css/              Styles Tailwind
  js/               Interactions frontend
  views/            Interfaces Blade
routes/
  web.php           Routes web de l'application
tests/
  Feature/          Tests fonctionnels
```

## Contribuer

Les contributions sont les bienvenues :

1. Creer une branche depuis `main`.
2. Installer les dependances avec `composer install` et `npm install`.
3. Respecter les conventions Laravel, Blade et PHPUnit deja presentes.
4. Ajouter ou mettre a jour les tests pour toute modification comportementale.
5. Executer les tests ciblés et Laravel Pint.
6. Soumettre une pull request avec une description claire du probleme, de la solution et des impacts.

Les modifications de roles doivent en general etre faites dans [config/loupgarou.php](config/loupgarou.php), puis accompagnees des regles dans le moteur de jeu et des tests associes.

## Licence

Ce projet est distribue sous licence MIT. Laravel reste soumis aux conditions de sa propre licence MIT.
