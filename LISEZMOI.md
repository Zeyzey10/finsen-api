# FinSen API (Laravel 12 + JWT + MySQL)

API REST de l'application mobile FinSen. Elle gère les comptes utilisateurs, la saisie des opérations, les soldes par provenance, les budgets, les notifications, la simulation de prêt et l'espace administrateur.

## Installation (une seule fois)

Ouvre un terminal dans le dossier où tu veux créer le projet, puis :

```bash
composer create-project laravel/laravel:^12.0 finsen-api
cd finsen-api
composer require tymon/jwt-auth
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
php artisan jwt:secret
```

Copie ensuite **tout le contenu** du dossier `finsen-api-fichiers` (le zip) dans `finsen-api`, en acceptant de **remplacer** les fichiers existants (`bootstrap/app.php`, `config/auth.php`, `app/Models/User.php`, la migration `0001_01_01_000000_create_users_table.php`, `database/seeders/DatabaseSeeder.php`, `app/Http/Controllers/Controller.php`).

Pour avoir les messages d'erreur de validation en français (facultatif) :

```bash
composer require laravel-lang/common --dev
php artisan lang:add fr
```

puis mets `APP_LOCALE=fr` dans `.env`.

## Base de données MySQL

1. Démarre MySQL (XAMPP, WAMP ou Laragon) et crée une base vide `finsen`.
2. Dans le fichier `.env`, remplace les lignes `DB_...` par :

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=finsen
DB_USERNAME=root
DB_PASSWORD=
```

3. Crée les tables et les données de démonstration :

```bash
php artisan migrate:fresh --seed
```

## Lancer l'API

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

- Depuis le PC : http://127.0.0.1:8000/api
- Depuis l'émulateur Android : http://10.0.2.2:8000/api
- Depuis un vrai téléphone sur le même Wi-Fi : http://ADRESSE-IP-DU-PC:8000/api

## Lancer les tests

```bash
php artisan test
```

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Cliente (données des maquettes) | aminata.fall@gmail.com | Finsen2026 |
| Administrateur | admin@finsen.sn | Admin2026 |
| Client suspendu | m.ndiaye@mail.sn | Finsen2026 |

## Points d'accès (routes)

Toutes les routes protégées attendent l'en-tête `Authorization: Bearer <jeton>`.

| Méthode | Route | Rôle |
|---|---|---|
| POST | /api/auth/register | Inscription d'un client |
| POST | /api/auth/login | Connexion, renvoie le jeton JWT |
| GET | /api/auth/me | Profil connecté |
| POST | /api/auth/refresh | Nouveau jeton (aussi après la biométrie) |
| POST | /api/auth/logout | Déconnexion |
| POST | /api/auth/fcm-token | Jeton du téléphone pour les notifications push |
| PUT | /api/profil | Modifier le profil |
| PUT | /api/profil/mot-de-passe | Changer le mot de passe |
| PUT | /api/profil/preferences | Langue, biométrie |
| DELETE | /api/profil | Supprimer son compte |
| GET | /api/tableau-de-bord | Solde global, soldes, dernières opérations |
| GET | /api/soldes | Solde par provenance |
| GET | /api/statistiques?mois=&annee= | Entrées, sorties, dépenses par catégorie |
| GET | /api/transactions | Historique filtré (du, au, sens, nature, provenance, categorie, recherche) |
| POST | /api/transactions | Enregistrer une opération |
| GET | /api/transactions/{id} | Détail |
| PUT | /api/transactions/{id} | Corriger catégorie, description, bénéficiaire |
| POST | /api/transactions/{id}/annuler | Annuler une opération |
| POST | /api/virements | Virement entre deux comptes du client |
| GET, POST | /api/budgets | Lister, créer un budget mensuel |
| PUT, DELETE | /api/budgets/{id} | Modifier, supprimer |
| GET | /api/notifications | Notifications (filtre type) |
| PUT | /api/notifications/{id}/lu | Marquer comme lue |
| PUT | /api/notifications/tout-lu | Tout marquer comme lu |
| POST | /api/prets/simuler | Simulation de prêt et amortissement |
| GET | /api/prets | Simulations enregistrées |
| GET | /api/prets/{id}/amortissement | Tableau d'amortissement |
| GET | /api/admin/supervision | Chiffres clés (admin) |
| GET | /api/admin/utilisateurs | Comptes clients (admin) |
| PUT | /api/admin/utilisateurs/{id}/statut | Activer ou suspendre (admin) |
| DELETE | /api/admin/utilisateurs/{id} | Supprimer un compte (admin) |
| GET | /api/admin/transactions | Toutes les opérations (admin) |

## Notifications push (facultatif)

Les notifications sont toujours enregistrées en base et visibles dans l'application. Pour les recevoir aussi en push :

1. Dans la console Firebase, va dans Paramètres du projet > Comptes de service > Générer une nouvelle clé privée.
2. Place le fichier JSON dans `storage/app/firebase.json`.
3. Ajoute ces lignes dans `.env` :

```
FCM_PROJECT_ID=identifiant-du-projet-firebase
FCM_CREDENTIALS=storage/app/firebase.json
```

## Écarts avec le dictionnaire de données

- Les noms de colonnes suivent la convention Laravel (`date_naissance` pour `dateNaissance`, etc.).
- La colonne `users.type` indique la classe fille (client ou admin).
- La colonne `users.fcm_token` stocke le jeton du téléphone pour les notifications push.
- La colonne `transactions.reference_virement` relie les deux lignes d'un virement, ce qui permet de les annuler ensemble.
- La provenance « autre » couvre les autres opérateurs (onglet « Autre » des maquettes).
- Le montant dépensé d'un budget n'est pas stocké : il est calculé à chaque lecture.
