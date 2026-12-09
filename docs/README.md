# Conception — Application de gestion de tâches

Dossier de la **Partie A (Conception)**. Les schémas sont écrits en [Mermaid](https://mermaid.js.org/) : GitHub et GitLab les affichent directement comme des images dans ces fichiers Markdown.

| # | Document | Contenu |
|---|---|---|
| 1 | [Schéma d'architecture](01-architecture.md) | Les trois applications (API Laravel, web Vue 3, mobile React Native), leurs échanges avec l'API, le parcours d'authentification par jeton et la CI |
| 2 | [Schéma de la base de données](02-base-de-donnees.md) | Tables, colonnes, relations et règles de suppression, index, seeders |
| 3 | [Liste des endpoints](03-endpoints.md) | Chaque route, les rôles autorisés à l'appeler, les codes de réponse et le choix 403 / 404 |
| 4 | [Organisation du code Laravel](04-organisation-laravel.md) | Où se trouvent la validation, les droits d'accès et la logique métier |

## Résumé des choix

- **Un seul dépôt** contenant `backend/` (API Laravel), `web/` (Vue 3 + Pinia), `mobile/` (Expo) et `docs/`.
- **Authentification** par jeton Laravel Sanctum, un jeton par appareil, révoqué à la déconnexion.
- **Droits appliqués par l'API** dans `TaskPolicy` et le scope `Task::visibleTo()` ; les interfaces ne font que masquer les boutons d'après le bloc `can` renvoyé avec chaque tâche.
- **404 pour une tâche invisible, 403 pour une action interdite sur une tâche visible** : un membre ne peut pas découvrir l'existence des tâches des autres, mais sait pourquoi une action lui est refusée ([détail](03-endpoints.md#403-ou-404--choix-retenu)).
- **Aucune entité ajoutée** hors de la table `personal_access_tokens` de Sanctum ; statuts, priorités et rôles sont des enums PHP.
- **Liste des tâches** : 15 par page, filtres `status`, `priority`, `search` (titre) du sujet, plus `category_id`, `assignee_id` et `sort` en bonus.
