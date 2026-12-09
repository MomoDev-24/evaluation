# 2. Schéma de la base de données

Quatre entités métier sont imposées : `User`, `Task`, `Category`, `TaskComment`. Une seule table technique s'ajoute : `personal_access_tokens`, créée par Laravel Sanctum pour stocker les jetons d'authentification (une ligne par appareil connecté). Aucune autre entité n'a été ajoutée : le sujet n'en demande pas et cela garde le modèle simple.

```mermaid
erDiagram
    USERS ||--o{ TASKS : "crée (creator_id)"
    USERS |o--o{ TASKS : "est assigné à (assignee_id)"
    CATEGORIES ||--o{ TASKS : "classe (category_id)"
    TASKS ||--o{ TASK_COMMENTS : "reçoit (task_id)"
    USERS ||--o{ TASK_COMMENTS : "écrit (user_id)"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "possède (tokenable)"

    USERS {
        bigint id PK
        varchar name "obligatoire"
        varchar email UK "obligatoire, unique"
        varchar password "hash bcrypt"
        enum role "admin | member, défaut member"
        timestamp email_verified_at "nullable"
        varchar remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        varchar name UK "obligatoire, unique"
        varchar color "nullable, ex. #3B82F6"
        timestamp created_at
        timestamp updated_at
    }

    TASKS {
        bigint id PK
        varchar title "obligatoire, 255 max"
        text description "nullable"
        date due_date "nullable, pas dans le passé à la création"
        enum priority "low | normal | high, défaut normal"
        enum status "todo | in_progress | done, défaut todo"
        bigint category_id FK "obligatoire"
        bigint creator_id FK "obligatoire, utilisateur connecté"
        bigint assignee_id FK "nullable"
        timestamp created_at
        timestamp updated_at
    }

    TASK_COMMENTS {
        bigint id PK
        bigint task_id FK "obligatoire"
        bigint user_id FK "auteur, obligatoire"
        text body "obligatoire"
        timestamp created_at "date du commentaire"
        timestamp updated_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        varchar tokenable_type "modèle User (polymorphe)"
        bigint tokenable_id "id de l'utilisateur"
        varchar name "device_name"
        varchar token UK "hash SHA-256"
        text abilities "nullable"
        timestamp last_used_at "nullable"
        timestamp expires_at "nullable"
        timestamp created_at
        timestamp updated_at
    }
```

## Relations

| Relation | Cardinalité | Clé étrangère | En cas de suppression du parent |
|---|---|---|---|
| Un utilisateur **crée** des tâches | 1 → 0..n | `tasks.creator_id → users.id` | `RESTRICT` : un créateur ne disparaît pas tant qu'il a des tâches |
| Une tâche **est assignée** à un utilisateur | 0..1 → 0..n | `tasks.assignee_id → users.id` (nullable) | `SET NULL` : la tâche redevient non assignée |
| Une catégorie **classe** des tâches | 1 → 0..n | `tasks.category_id → categories.id` | `RESTRICT` : la catégorie est obligatoire |
| Une tâche **reçoit** des commentaires | 1 → 0..n | `task_comments.task_id → tasks.id` | `CASCADE` : supprimer une tâche supprime ses commentaires |
| Un utilisateur **écrit** des commentaires | 1 → 0..n | `task_comments.user_id → users.id` | `CASCADE` |
| Un utilisateur **possède** des jetons | 1 → 0..n | `personal_access_tokens.tokenable_*` (polymorphe Sanctum) | supprimés avec l'utilisateur côté application |

`users` a donc **deux** relations distinctes vers `tasks` : `createdTasks()` (via `creator_id`) et `assignedTasks()` (via `assignee_id`). Dans le modèle `Task`, elles deviennent `creator()` et `assignee()`.

## Choix de conception

- **Valeurs stockées en anglais, affichées en français.** `status` vaut `todo`, `in_progress` ou `done` (« À faire », « En cours », « Terminée ») ; `priority` vaut `low`, `normal` ou `high` (« Basse », « Normale », « Haute »). Les codes stables évitent tout problème d'accents ou de traduction ; les libellés sont fournis par les enums PHP et renvoyés par l'API.
- **Enums PHP plutôt que tables de référence.** Les listes de statuts, priorités et rôles sont fermées et connues : des enums `TaskStatus`, `TaskPriority` et `UserRole` (castés dans les modèles) suffisent. Les colonnes sont des `string` en base, pour rester portables entre MySQL, PostgreSQL et SQLite (tests).
- **`due_date` en `date`**, pas en `datetime` : le sujet parle d'une date limite. La règle « pas dans le passé » ne s'applique qu'à la création (voir la validation dans [04-organisation-laravel.md](04-organisation-laravel.md)).
- **Le rôle est une colonne de `users`.** Il n'y a que deux rôles fixes, sans gestion de permissions fines : une table `roles` serait superflue.
- **`categories.color`** est un ajout facultatif, utilisé uniquement pour l'affichage (pastille de couleur).

## Index

| Table | Index | Utilité |
|---|---|---|
| `users` | `email` (unique) | connexion |
| `categories` | `name` (unique) | pas de doublon de catégorie |
| `tasks` | `creator_id`, `assignee_id` | filtre « tâches visibles » d'un membre |
| `tasks` | `status`, `category_id`, `due_date` | filtres et tri de la liste |
| `task_comments` | `task_id` | chargement des commentaires d'une tâche |

## Données de départ (seeders)

| Seeder | Contenu |
|---|---|
| `UserSeeder` | 1 administrateur, 3 membres (identifiants dans le README) |
| `CategorySeeder` | 4 catégories, par ex. Développement, Design, Marketing, Support |
| `TaskSeeder` | ~20 tâches réparties entre les créateurs et assignés, tous statuts et priorités, certaines sans assigné ou sans date limite |
| `TaskCommentSeeder` | quelques commentaires sur une partie des tâches |
