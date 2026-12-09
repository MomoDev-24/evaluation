# Gestion de tâches — API Laravel, web Vue 3, mobile React Native

Une entreprise crée des tâches, les affecte à ses collaborateurs et suit leur avancement depuis un navigateur ou un téléphone.

| Dossier | Application | Technologies |
|---|---|---|
| [`backend/`](backend) | API REST JSON | Laravel 13, Sanctum (jetons), MySQL |
| [`web/`](web) | Interface web | Vue 3 (Composition API, TypeScript), Pinia, Vue Router, Tailwind CSS |
| `mobile/` | Application mobile | React Native avec Expo — *à venir* |
| [`docs/`](docs) | Conception | Architecture, base de données, endpoints, organisation du code |

## Prérequis

- PHP 8.3 ou plus récent avec les extensions `pdo_mysql` (ou `pdo_sqlite`), `mbstring`, `openssl`
- Composer 2
- MySQL 8 (XAMPP, WAMP, Docker…) — ou SQLite pour un essai rapide
- Node.js 20+ et npm (web et mobile)

## Lancer l'API (`backend/`)

```bash
cd backend
composer install
cp .env.example .env          # sous Windows PowerShell : copy .env.example .env
php artisan key:generate
```

Créer la base `gestion_taches` dans MySQL, ajuster `DB_*` dans `.env` si besoin, puis :

```bash
php artisan migrate --seed
php artisan serve             # http://localhost:8000/api
```

Pour un essai sans serveur MySQL, mettre `DB_CONNECTION=sqlite` dans `.env` et supprimer les autres lignes `DB_*` : le fichier `database/database.sqlite` est utilisé.

Pour repartir de données propres : `php artisan migrate:fresh --seed`.

## Lancer l'interface web (`web/`)

Avec l'API lancée :

```bash
cd web
npm install
cp .env.example .env          # VITE_API_URL=http://localhost:8000/api
npm run dev                   # http://localhost:5173
```

Détails (fonctionnalités, organisation, stockage du jeton) dans [web/README.md](web/README.md).

## Lancer les tests

Une seule commande, sur une base SQLite en mémoire (aucune configuration de base nécessaire) :

```bash
cd backend
php artisan test
```

52 tests couvrent l'authentification, chaque endpoint, le tableau des droits (admin, créateur, assigné, membre étranger), le choix 403 / 404, les validations, la pagination, les filtres et les seeders.

## Comptes de test

Créés par `php artisan migrate --seed`. Mot de passe commun : **`password`**.

| Rôle | Nom | E-mail |
|---|---|---|
| Admin | Admin Principal | `admin@example.com` |
| Membre | Awa Dossou | `awa@example.com` |
| Membre | Koffi Mensah | `koffi@example.com` |
| Membre | Inès Adjovi | `ines@example.com` |

Les seeders créent aussi 4 catégories (Développement, Design, Marketing, Support), 20 tâches réparties entre ces comptes et quelques commentaires.

## Essayer l'API

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"awa@example.com","password":"password","device_name":"curl"}'

curl http://localhost:8000/api/tasks?status=todo -H "Authorization: Bearer <jeton>"
```

La liste complète des endpoints, avec les rôles autorisés et les codes de réponse, est dans [docs/03-endpoints.md](docs/03-endpoints.md).

## Configurer l'adresse de l'API pour le mobile

*(sera détaillé avec l'application mobile)* — l'URL de l'API se règle dans `mobile/.env` via `EXPO_PUBLIC_API_URL` :

| Cible | Valeur | Côté API |
|---|---|---|
| Émulateur Android | `http://10.0.2.2:8000/api` | `php artisan serve` |
| Simulateur iOS | `http://localhost:8000/api` | `php artisan serve` |
| Vrai téléphone (même Wi-Fi) | `http://<IP du PC>:8000/api` (ex. `192.168.1.20`) | `php artisan serve --host=0.0.0.0` et autoriser le port 8000 dans le pare-feu |

## Hypothèses et choix

- **403 ou 404.** Une tâche que l'utilisateur ne peut pas voir renvoie **404**, exactement comme une tâche inexistante : un membre ne peut pas découvrir les tâches des autres en essayant des identifiants. Une action interdite sur une tâche qu'il voit (l'assigné qui tente de la modifier) renvoie **403**. Détail dans [docs/03-endpoints.md](docs/03-endpoints.md#403-ou-404--choix-retenu).
- **Les droits passent avant la validation.** Un membre qui envoie des données invalides sur une tâche invisible reçoit 404 et non 422, sinon la différence révélerait l'existence de la tâche.
- **Date limite dans le passé.** Interdite à la création, comme le demande le sujet. En modification, une tâche déjà en retard reste modifiable sans toucher sa date ; seule une *nouvelle* date doit être aujourd'hui ou plus tard.
- **Recherche** : `search` cherche dans le titre uniquement, comme indiqué dans le sujet.
- **Filtres et tri en plus** (bonus) : `category_id`, `assignee_id` (dont `me`), `sort` (`title`, `due_date`, `priority`, `status`, `created_at`, `updated_at`, préfixe `-` pour décroissant).
- **`GET /api/users`** renvoie uniquement id, nom et e-mail. Le rôle n'est exposé que pour l'utilisateur connecté (`/api/me`, `/api/login`).
- **Membre et création** : un membre peut assigner une tâche à n'importe quel utilisateur, y compris un admin.
- **Jetons** : un jeton par appareil (`device_name`), révoqué à la déconnexion, expiré après 24 h (`SANCTUM_TOKEN_EXPIRATION`), ce qui permet de tester la session expirée côté clients.
- **Statuts et priorités** stockés en anglais (`todo`, `in_progress`, `done` ; `low`, `normal`, `high`) et renvoyés avec leur libellé français.

## Sécurité

- Aucun secret dans le dépôt : les `.env` sont ignorés par Git, seuls les `.env.example` sans valeurs réelles sont versionnés.
- Mots de passe hachés (bcrypt, cast `hashed` du modèle `User`).
- Jetons Sanctum stockés hachés en base et révocables (`POST /api/logout`).
- `POST /api/login` limité à 5 tentatives par minute, avec le même message que l'e-mail existe ou non.
- Erreurs toujours en JSON, sans page HTML ni trace (401, 403, 404, 405, 422, 429, 500).
- CORS limité à l'origine de l'application web (`FRONTEND_URL`).

## État d'avancement

| Partie | État |
|---|---|
| A. Conception (`docs/`) | Fait : architecture, schéma de données, endpoints et droits, organisation du code |
| B. API Laravel | Fait : tous les endpoints du sujet, Form Requests, API Resources, Policy, pagination par 15, filtres, seeders |
| C. Interface web Vue | Fait : connexion et déconnexion confirmée, session expirée, liste paginée avec recherche, filtres et tri, statut rapide, création, modification, suppression confirmée, détail et commentaires, droits suivis depuis l'API, mise en page mobile, tablette et ordinateur |
| D. Application mobile | En cours : projet Expo créé (client API, jeton dans SecureStore), écrans à faire |
| E. Qualité et tests | Tests de l'API faits (52) ; documentation des endpoints en Markdown ; web vérifié par lint (oxlint, ESLint), Prettier et types (`vue-tsc`), sans tests automatisés |
| F. Git et livraison | Dépôt initialisé, README et `.env.example` documentés |
| Bonus | Filtres et tris supplémentaires faits ; CI et Docker à faire |

### Limites connues

- Pas d'inscription ni de gestion des utilisateurs et catégories (hors sujet) : les données viennent des seeders.
- Pas de suppression ou de modification des commentaires (non demandé).
- Web : le jeton est gardé dans `localStorage` (choix et risques expliqués dans [web/README.md](web/README.md#stockage-du-jeton)).
- Les tests tournent sur SQLite ; l'application cible MySQL. Les requêtes n'utilisent pas de fonction propre à un moteur.
