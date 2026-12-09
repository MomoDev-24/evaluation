# 4. Organisation du code Laravel

Principe : **chaque responsabilité a un seul endroit**. Les contrôleurs restent minces ; ils enchaînent droits → validation → opération métier → mise en forme JSON, sans contenir ces règles eux-mêmes.

## Trajet d'une requête

```mermaid
flowchart LR
    R["Requête HTTP<br/>PATCH /api/tasks/7/status"] --> MW["routes/api.php<br/>ForceJsonResponse<br/>auth:sanctum"]
    MW --> B["Route model binding<br/>tâche inexistante → 404"]
    B --> FR["FormRequest<br/>1. authorize() → <b>TaskPolicy</b><br/>2. rules() → <b>validation</b>"]
    FR --> C["TaskStatusController<br/>(mince)"]
    C --> S["TaskService<br/><b>logique métier</b>"]
    S --> DB[("MySQL")]
    S --> RS["TaskResource<br/><b>format JSON</b>"]
    RS --> OUT["Réponse JSON"]
```

## Arborescence

```text
backend/
├── app/
│   ├── Enums/                          listes fermées + libellés français
│   │   ├── UserRole.php                admin | member
│   │   ├── TaskStatus.php              todo | in_progress | done
│   │   └── TaskPriority.php            low | normal | high (+ rang pour le tri)
│   ├── Http/
│   │   ├── Controllers/Api/            contrôleurs minces
│   │   │   ├── AuthController.php            login, logout, me
│   │   │   ├── TaskController.php            index, store, show, update, destroy
│   │   │   ├── TaskStatusController.php      update  (PATCH /tasks/{task}/status)
│   │   │   ├── TaskCommentController.php     index, store
│   │   │   ├── CategoryController.php        index
│   │   │   └── UserController.php            index
│   │   ├── Middleware/
│   │   │   └── ForceJsonResponse.php   toute requête /api attend du JSON
│   │   ├── Requests/                   ← VALIDATION (+ appel de la policy dans authorize())
│   │   │   ├── Concerns/HasTaskMessages.php  messages d'erreur en français partagés
│   │   │   ├── LoginRequest.php
│   │   │   ├── IndexTaskRequest.php          filtres, recherche, tri, page
│   │   │   ├── StoreTaskRequest.php
│   │   │   ├── UpdateTaskRequest.php
│   │   │   ├── UpdateTaskStatusRequest.php
│   │   │   └── StoreTaskCommentRequest.php
│   │   └── Resources/                  ← FORMAT DES RÉPONSES
│   │       ├── TaskResource.php              + bloc "can" (droits de l'utilisateur)
│   │       ├── TaskCommentResource.php
│   │       ├── CategoryResource.php
│   │       ├── UserResource.php              id, nom, e-mail uniquement
│   │       └── CurrentUserResource.php       + rôle, pour /me et /login
│   ├── Models/                         ← LOGIQUE MÉTIER (données)
│   │   ├── User.php                    HasApiTokens, isAdmin(), createdTasks(), assignedTasks()
│   │   ├── Task.php                    casts enums, relations, scopes visibleTo() et filter()
│   │   ├── Category.php
│   │   └── TaskComment.php             relation author()
│   ├── Policies/                       ← DROITS D'ACCÈS
│   │   └── TaskPolicy.php              view, create, update, delete, changeStatus, comment
│   └── Services/                       ← LOGIQUE MÉTIER (opérations)
│       └── TaskService.php             create(), update(), changeStatus(), addComment()
├── bootstrap/app.php                   middleware API, rendu JSON des erreurs (401/403/404/405/429/500)
├── config/cors.php                     origines autorisées = FRONTEND_URL
├── config/sanctum.php                  expiration des jetons = SANCTUM_TOKEN_EXPIRATION
├── database/
│   ├── factories/                      User (état admin), Category, Task, TaskComment
│   ├── migrations/                     users (+ role), categories, tasks, task_comments, jetons Sanctum
│   └── seeders/                        User, Category, Task, TaskComment
├── lang/fr.json                        traduction du suffixe « (et N autres erreurs) »
├── routes/api.php
└── tests/Feature/
    ├── AuthTest.php                    connexion, limitation, 401, déconnexion, mots de passe hachés
    ├── TaskAccessTest.php              tableau des droits, 403 vs 404
    ├── TaskCrudTest.php                création, valeurs par défaut, validations, détail, suppression
    ├── TaskListTest.php                visibilité, pagination par 15, filtres, recherche, tri
    ├── CommentAndReferenceDataTest.php commentaires, /users, /categories, erreurs JSON
    └── SeederTest.php                  données de départ et comptes du README
```

## Où se trouve la validation ?

Dans les **Form Requests** (`app/Http/Requests`). Le contrôleur ne reçoit que `$request->validated()` : un champ non déclaré (par ex. `creator_id` envoyé par un client) est ignoré. Les messages d'erreur sont rédigés en français dans les requêtes elles-mêmes (`messages()`), ceux des tâches étant partagés par le trait `HasTaskMessages`.

| Champ | `StoreTaskRequest` (création) | `UpdateTaskRequest` (modification) |
|---|---|---|
| `title` | `required`, `string`, `max:255` | `sometimes`, `required`, `string`, `max:255` |
| `description` | `nullable`, `string` | idem |
| `due_date` | `nullable`, `date`, **`after_or_equal:today`** | `nullable`, `date` (*) |
| `priority` | `sometimes`, `Rule::enum(TaskPriority::class)` | idem |
| `status` | `sometimes`, `Rule::enum(TaskStatus::class)` | idem |
| `category_id` | `required`, `exists:categories,id` | `sometimes`, `required`, `exists:categories,id` |
| `assignee_id` | `nullable`, `exists:users,id` | idem |
| `creator_id` | non accepté : fixé par `TaskService` à l'utilisateur connecté | non modifiable (absent de `$fillable`) |

(*) La règle « pas dans le passé » ne vaut qu'**à la création**, comme le dit le sujet. En modification, une tâche en retard reste modifiable sans changer sa date ; si une **nouvelle** date est envoyée, elle doit être aujourd'hui ou plus tard.

Les valeurs par défaut (`status = todo`, `priority = normal`) sont définies dans la migration et dans le modèle (`$attributes`), pour s'appliquer même si le client omet le champ.

## Où se trouvent les droits d'accès ?

À trois niveaux, du plus large au plus fin :

1. **Authentification** — `routes/api.php` : toutes les routes sauf `login` sont dans un groupe `auth:sanctum`. `login` a en plus `throttle:5,1` contre les essais de mots de passe en série.
2. **Autorisation par tâche** — `app/Policies/TaskPolicy.php`, qui code le tableau du sujet :

   ```php
   public function before(User $user, string $ability): ?bool
   {
       return $user->isAdmin() ? true : null;   // l'admin peut tout
   }

   public function view(User $user, Task $task): Response
   {
       return $task->isCreatedBy($user) || $task->isAssignedTo($user)
           ? Response::allow()
           : Response::denyAsNotFound(self::NOT_FOUND_MESSAGE);   // 404
   }

   public function update(User $user, Task $task): Response
   {
       return $this->creatorOnly($user, $task, 'Seul le créateur de la tâche peut la modifier.');
   }
   // creatorOnly() : 404 si la tâche est invisible, 403 si visible mais pas créée par lui.
   // delete() : comme update() ; changeStatus() et comment() : comme view().
   ```

   La policy est appelée à deux endroits, selon que la route reçoit des données ou non :
   - routes **avec corps** (modification, statut, commentaire) : dans `authorize()` de la Form Request, via `Gate::inspect(...)`. Laravel l'exécute **avant** `rules()`, donc un membre reçoit 404 sur une tâche invisible même si ses données sont invalides ;
   - routes **sans corps** (détail, suppression, liste des commentaires) et création : `Gate::authorize(...)` en première ligne du contrôleur.
3. **Filtrage des listes** — `Task::scopeVisibleTo(User $user)` : `GET /api/tasks` ne remonte jamais une tâche que l'utilisateur n'a pas le droit de voir. Le scope reprend la règle de `TaskPolicy::view()`.

Les clients web et mobile ne décident rien : ils lisent le bloc `can` de `TaskResource` pour afficher ou masquer les boutons.

## Où se trouve la logique métier ?

- **Modèles** (`app/Models`) : ce qui décrit les données — relations, casts vers les enums, valeurs par défaut, `isCreatedBy()` / `isAssignedTo()`, scopes `visibleTo()` et `filter()` (statut, priorité, recherche dans le titre, catégorie, assigné, tri).
- **Service** (`app/Services/TaskService.php`) : ce qui décrit les opérations — créer une tâche en fixant le créateur, appliquer une modification, changer le statut, ajouter un commentaire en fixant l'auteur. Les contrôleurs l'appellent, ce qui les garde courts et permet de réutiliser ces opérations.
- **Enums** (`app/Enums`) : statuts, priorités et rôles avec leur libellé français, utilisés par la validation (`Rule::enum`), les modèles (casts) et les ressources (`label`).

## Format des réponses et des erreurs

- **API Resources** (`app/Http/Resources`) : seules les colonnes prévues sortent de l'API ; les relations sont chargées d'avance (`with('category', 'creator', 'assignee')`, `withCount('comments')`) pour éviter les requêtes N+1. Les listes paginées renvoient `data`, `links` et `meta`.
- **`ForceJsonResponse`** : toute requête `/api/*` est traitée comme attendant du JSON, même sans en-tête `Accept`. Un client sans jeton reçoit 401, jamais une redirection vers une page de connexion.
- **`bootstrap/app.php`** : rendu de toutes les erreurs en JSON `{ "message": … }` — 401 « Non authentifié. », 403 avec la raison, 404 « Ressource introuvable. », 405, 422 avec `errors`, 429, et 500 générique. Aucune trace n'est jamais renvoyée ; le détail d'une erreur 500 part dans les logs.
