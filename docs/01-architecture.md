# 1. Schéma d'architecture

L'application est composée de **trois applications indépendantes** qui partagent une seule source de vérité : l'API REST Laravel. Le web et le mobile ne parlent jamais directement à la base de données ; ils n'échangent que du JSON avec l'API, authentifiés par un jeton Sanctum.

```mermaid
flowchart LR
    subgraph Clients
        direction TB
        WEB["<b>Application web</b><br/>Vue 3 · Composition API<br/>Pinia · Vue Router · Axios<br/><i>jeton en localStorage</i>"]
        MOB["<b>Application mobile</b><br/>React Native · Expo<br/>Axios<br/><i>jeton en SecureStore</i>"]
    end

    subgraph Serveur["Backend"]
        direction TB
        API["<b>API REST Laravel</b><br/>routes/api.php<br/>Sanctum · FormRequest · Policy<br/>Eloquent · API Resources"]
        DB[("<b>MySQL</b><br/>users · categories<br/>tasks · task_comments<br/>personal_access_tokens")]
    end

    WEB -- "HTTPS · JSON<br/>Authorization: Bearer &lt;jeton&gt;" --> API
    MOB -- "HTTPS · JSON<br/>Authorization: Bearer &lt;jeton&gt;" --> API
    API -- "Eloquent (SQL)" --> DB
```

## Rôle de chaque application

| Application | Dossier | Technologie | Responsabilité |
|---|---|---|---|
| API | `backend/` | Laravel 13 (API REST JSON), Sanctum | Authentification, validation, **contrôle des droits**, persistance. Seule à accéder à la base. |
| Web | `web/` | Vue 3 (Composition API), Pinia, Vue Router | Interface navigateur : liste filtrée, détail, création / modification, commentaires. |
| Mobile | `mobile/` | React Native avec Expo | Interface téléphone : mêmes parcours, adaptés au tactile. |
| Base de données | — | MySQL (tests : SQLite en mémoire) | Stockage des utilisateurs, catégories, tâches, commentaires et jetons. |

Les droits sont **appliqués par l'API** (policies Laravel). Les clients se contentent de masquer les boutons inutiles à partir des indicateurs `can` renvoyés avec chaque tâche ; un appel forcé à l'API reste refusé.

## Échanges avec l'API

### Connexion puis appel authentifié

```mermaid
sequenceDiagram
    autonumber
    actor U as Utilisateur
    participant C as Client (web ou mobile)
    participant A as API Laravel
    participant D as MySQL

    U->>C: e-mail + mot de passe
    C->>A: POST /api/login {email, password, device_name}
    A->>D: recherche de l'utilisateur, vérification du hash
    alt identifiants valides
        A->>D: création d'un personal_access_token
        A-->>C: 200 {token, user}
        C->>C: stocke le jeton (Pinia + localStorage / SecureStore)
    else identifiants invalides
        A-->>C: 422 {message, errors.email}
    end

    C->>A: GET /api/tasks?status=todo<br/>Authorization: Bearer <jeton>
    A->>A: auth:sanctum → utilisateur courant
    A->>D: SELECT … limité aux tâches visibles par l'utilisateur
    A-->>C: 200 {data: [...], meta, links}

    C->>A: POST /api/logout
    A->>D: suppression du jeton courant
    A-->>C: 204
```

### Règles communes aux deux clients

- **Format** : requêtes et réponses en JSON (`Accept: application/json`). Les ressources sont enveloppées dans `data` ; les listes paginées ajoutent `meta` et `links`.
- **Authentification** : jeton Sanctum dans l'en-tête `Authorization: Bearer …`. Un jeton par appareil (`device_name`), révoqué à la déconnexion.
- **Erreurs** : toujours en JSON, sans trace. `401` non authentifié ou jeton expiré (le client vide son jeton et renvoie vers la connexion), `403` action interdite, `404` tâche inexistante ou non visible, `422` erreurs de validation (`errors.<champ>` affichées sous chaque champ), `429` trop de tentatives de connexion.
- **Session** : un jeton expire après 24 h (configurable) ; il est révoqué par `POST /api/logout`.
- **CORS** : l'API autorise l'origine de l'application web (variable `FRONTEND_URL`). Le mobile n'est pas soumis au CORS.
- **Configuration** : chaque client lit l'URL de l'API dans son environnement (`VITE_API_URL` pour le web, `EXPO_PUBLIC_API_URL` pour le mobile).

## Intégration continue (bonus, prévue)

```mermaid
flowchart LR
    P["git push / pull request"] --> GA["GitHub Actions"]
    GA --> B["backend : composer install<br/>php artisan test (SQLite)"]
    GA --> W["web : npm ci · lint · build"]
    GA --> M["mobile : npm ci · lint / tsc"]
```
