# 3. Liste des endpoints

Toutes les routes sont préfixées par `/api`, échangent du JSON et, sauf `POST /login`, exigent un jeton Sanctum (`Authorization: Bearer <jeton>`). Sans jeton valide, la réponse est **401**.

**Légende** — ✅ autorisé sans restriction · 🔸 autorisé avec la restriction indiquée · ❌ interdit

## Authentification

| Méthode | URL | Description | Admin | Membre | Réponses |
|---|---|---|---|---|---|
| `POST` | `/api/login` | Connexion. Corps : `email`, `password`, `device_name`. Renvoie `{ token, user }`. | public | public | 200, 422, 429 |
| `POST` | `/api/logout` | Révoque le jeton courant. | ✅ | ✅ | 204, 401 |
| `GET` | `/api/me` | Utilisateur connecté (id, nom, e-mail, rôle). | ✅ | ✅ | 200, 401 |

`device_name` est facultatif (défaut `api`). Un jeton expire après 24 h (`SANCTUM_TOKEN_EXPIRATION`) ; un jeton expiré ou révoqué renvoie 401.

## Données de référence

| Méthode | URL | Description | Admin | Membre | Réponses |
|---|---|---|---|---|---|
| `GET` | `/api/users` | Liste des utilisateurs pour l'assignation : `id`, `name`, `email` uniquement. | ✅ | ✅ | 200 |
| `GET` | `/api/categories` | Liste des catégories. | ✅ | ✅ | 200 |

Il n'y a ni inscription ni gestion des catégories (aucun `POST` / `PUT` / `DELETE` sur ces ressources) : ces données viennent des seeders. `GET /api/users` est ouvert aux membres car le sujet leur permet d'assigner une tâche à **n'importe quel** utilisateur ; il ne renvoie ni rôle, ni mot de passe, ni jeton. Le rôle n'est renvoyé que pour l'utilisateur connecté (`/me`, `/login`).

## Tâches

| Méthode | URL | Description | Admin | Membre | Réponses |
|---|---|---|---|---|---|
| `GET` | `/api/tasks` | Liste paginée (15 par page) et filtrable. | ✅ toutes | 🔸 celles qu'il a créées **ou** qui lui sont assignées | 200, 422 |
| `POST` | `/api/tasks` | Crée une tâche ; `creator_id` = utilisateur connecté. | ✅ | ✅ et peut l'assigner à n'importe quel utilisateur | 201, 422 |
| `GET` | `/api/tasks/{task}` | Détail avec ses commentaires (catégorie, créateur, assigné, commentaires, droits `can`). | ✅ toutes | 🔸 créées ou assignées | 200, 404 |
| `PUT` / `PATCH` | `/api/tasks/{task}` | Modifie titre, description, date limite, priorité, statut, catégorie, assigné. | ✅ toutes | 🔸 celles qu'il a créées | 200, 403, 404, 422 |
| `DELETE` | `/api/tasks/{task}` | Supprime la tâche et ses commentaires. | ✅ toutes | 🔸 celles qu'il a créées | 204, 403, 404 |
| `PATCH` | `/api/tasks/{task}/status` | Change uniquement le statut. Corps : `status`. | ✅ toutes | 🔸 créées ou assignées | 200, 403, 404, 422 |

### Paramètres de `GET /api/tasks`

| Paramètre | Exemple | Effet |
|---|---|---|
| `status` | `todo`, `in_progress`, `done` | filtre par statut |
| `priority` | `low`, `normal`, `high` | filtre par priorité |
| `category_id` | `2` | filtre par catégorie *(ajout)* |
| `assignee_id` | `3` ou `me` | filtre par assigné *(ajout)* |
| `search` | `facture` | recherche dans le titre |
| `sort` | `due_date`, `-created_at`, `-priority` | tri *(ajout)* sur `title`, `due_date`, `priority`, `status`, `created_at`, `updated_at` ; `-` = décroissant ; défaut `-created_at` |
| `page` | `2` | pagination, 15 tâches par page |

`status`, `priority` et `search` sont ceux du sujet ; les autres sont des ajouts. Une valeur inconnue renvoie 422. Les filtres s'appliquent **après** la restriction de visibilité : un membre qui passe `assignee_id=5` ne voit que les tâches de l'utilisateur 5 qu'il a lui-même créées.

## Commentaires

| Méthode | URL | Description | Admin | Membre | Réponses |
|---|---|---|---|---|---|
| `GET` | `/api/tasks/{task}/comments` | Commentaires de la tâche (texte, auteur, date), du plus ancien au plus récent. | ✅ toutes | 🔸 tâches qu'il peut voir | 200, 404 |
| `POST` | `/api/tasks/{task}/comments` | Ajoute un commentaire ; auteur = utilisateur connecté. Corps : `body`. | ✅ toutes | 🔸 tâches qu'il peut voir | 201, 404, 422 |

## Correspondance avec le tableau des droits du sujet

| Action du sujet | Endpoint | Méthode de `TaskPolicy` | Admin | Membre |
|---|---|---|---|---|
| Voir une tâche | `GET /tasks`, `GET /tasks/{task}` | `view` + scope `visibleTo()` | toutes | créées ou assignées |
| Créer une tâche | `POST /tasks` | `create` | oui | oui, assignation libre |
| Modifier une tâche | `PUT/PATCH /tasks/{task}` | `update` | toutes | créées |
| Supprimer une tâche | `DELETE /tasks/{task}` | `delete` | toutes | créées |
| Changer le statut | `PATCH /tasks/{task}/status` | `changeStatus` | toutes | créées ou assignées |
| Commenter | `GET`/`POST /tasks/{task}/comments` | `comment` (= `view`) | toutes | celles qu'il peut voir |

## 403 ou 404 : choix retenu

Le sujet impose 403 pour un accès non autorisé et autorise 404 pour ne pas révéler l'existence d'une tâche. Nous appliquons **les deux, selon ce que l'utilisateur a le droit de savoir** :

- **404 Not Found** quand l'utilisateur **ne peut pas voir** la tâche (un membre qui n'en est ni le créateur ni l'assigné). Lui répondre 403 confirmerait que l'identifiant existe ; en parcourant `/api/tasks/1`, `/2`, `/3`… il pourrait compter les tâches de l'entreprise et deviner son activité. Avec 404, une tâche invisible et une tâche inexistante sont indiscernables.
- **403 Forbidden** quand l'utilisateur **voit** la tâche mais n'a pas le droit d'effectuer l'action. Exemple : un membre assigné tente de modifier ou de supprimer une tâche créée par quelqu'un d'autre. L'existence de la tâche n'est pas un secret pour lui ; 403 lui dit clairement que c'est l'action qui est refusée.

Côté code, `TaskPolicy` renvoie `Response::denyAsNotFound()` lorsque `view` échoue, et `Response::deny()` (403) sinon. Une tâche invisible et une tâche inexistante produisent la même réponse : `404 {"message": "Ressource introuvable."}`.

Les droits sont vérifiés **avant** la validation (dans `authorize()` des Form Requests) : un membre qui envoie des données invalides sur une tâche invisible reçoit 404, pas 422 — sinon la différence trahirait l'existence de la tâche. La liste `GET /api/tasks` n'a pas de 403 : elle est simplement filtrée par le scope `Task::visibleTo($user)`.

## Exemples

### Créer une tâche

```http
POST /api/tasks
Authorization: Bearer 3|kL9…
Content-Type: application/json
Accept: application/json

{
  "title": "Préparer la démo client",
  "description": "Slides + environnement de test",
  "due_date": "2026-12-20",
  "priority": "high",
  "category_id": 2,
  "assignee_id": 3
}
```

```http
HTTP/1.1 201 Created

{
  "data": {
    "id": 21,
    "title": "Préparer la démo client",
    "description": "Slides + environnement de test",
    "due_date": "2026-12-20",
    "priority": { "value": "high", "label": "Haute" },
    "status": { "value": "todo", "label": "À faire" },
    "category": { "id": 2, "name": "Design", "color": "#EC4899" },
    "creator": { "id": 2, "name": "Awa Dossou" },
    "assignee": { "id": 3, "name": "Koffi Mensah" },
    "comments_count": 0,
    "can": { "update": true, "delete": true, "change_status": true, "comment": true },
    "created_at": "2026-12-09T10:15:00+00:00",
    "updated_at": "2026-12-09T10:15:00+00:00"
  }
}
```

### Erreur de validation

```http
HTTP/1.1 422 Unprocessable Content

{
  "message": "Le titre est obligatoire. (et 1 autre erreur)",
  "errors": {
    "title": ["Le titre est obligatoire."],
    "due_date": ["La date limite ne peut pas être dans le passé."]
  }
}
```
