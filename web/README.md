# Interface web — Vue 3

Vue 3 (Composition API, TypeScript), Pinia, Vue Router, Axios, Tailwind CSS 4.

## Lancer

```bash
cd web
npm install
cp .env.example .env     # sous Windows PowerShell : copy .env.example .env
npm run dev              # http://localhost:5173
```

L'API doit tourner (`php artisan serve` dans `backend/`) et autoriser l'origine
`http://localhost:5173` (`FRONTEND_URL` dans `backend/.env`, valeur par défaut).

| Variable (`web/.env`) | Rôle | Valeur par défaut |
|---|---|---|
| `VITE_API_URL` | adresse de l'API | `http://localhost:8000/api` |

| Commande | Rôle |
|---|---|
| `npm run dev` | serveur de développement (port 5173 fixe, attendu par le CORS de l'API) |
| `npm run build` | vérification des types puis build de production dans `dist/` |
| `npm run type-check` | vérification des types seule (`vue-tsc`) |
| `npm run lint` | oxlint puis ESLint |
| `npm run format` | Prettier |

Les comptes de test sont dans le [README principal](../README.md#comptes-de-test).

## Fonctionnalités

- **Connexion / déconnexion**, déconnexion confirmée. Session expirée ou jeton révoqué (401) : retour à l'écran de connexion avec un message, puis retour à la page demandée après reconnexion.
- **Liste** paginée par 15 : recherche dans le titre, onglets de statut, filtres priorité et catégorie, tri. Les filtres sont dans l'URL (on peut recharger ou partager la page).
- **Changement de statut rapide** depuis la liste ou le détail.
- **Création et modification** dans un panneau latéral : catégorie et assigné choisis dans des listes, erreurs de validation de l'API (422) affichées sous chaque champ.
- **Suppression** après confirmation, depuis la liste ou le détail.
- **Détail** d'une tâche avec ses commentaires et l'ajout d'un commentaire.
- **États visibles** : squelettes pendant le chargement, message d'erreur avec « Réessayer », liste vide, tâche introuvable, notifications après chaque action.
- **Mise en page** : mobile (cartes), tablette en portrait (cartes sur deux colonnes, barre latérale réduite), tablette en paysage et ordinateur (tableau).

## Droits

Les boutons Modifier, Supprimer, le menu de statut et le formulaire de commentaire
ne s'affichent que si l'API l'autorise : chaque tâche renvoyée contient un bloc
`can` (`update`, `delete`, `change_status`, `comment`) calculé par la Policy Laravel.
Le web ne recalcule pas les droits ; l'API reste seule juge et répond 403 ou 404
si une action est tentée quand même. Dans ce cas le web affiche le message
et recharge les données.

## Organisation du code

```
src/
  api/          client Axios unique (client.ts), erreurs normalisées, appels par ressource
  stores/       Pinia : session (auth), liste des tâches, catégories et utilisateurs, notifications
  router/       routes et garde de navigation (pages protégées, invités)
  layouts/      AppLayout : barre latérale, barre du haut sur mobile
  views/        pages : connexion, liste, détail
  components/
    ui/         composants génériques (boutons, champs, panneau latéral, dialogue, popover…)
    tasks/      composants métier (tableau, filtres, menu de statut, formulaire, commentaires…)
  constants/    statuts et priorités (libellés, couleurs)
  utils/        formatage des dates
  types/        types des réponses de l'API
```

- **Un seul client HTTP** (`api/client.ts`) : adresse de l'API, en-tête `Accept: application/json`, jeton, et un intercepteur unique pour les 401.
- **Pinia là où l'état est partagé** : la session (lue par le routeur, la mise en page, les pages), la liste (mise à jour par le panneau de formulaire, le détail et la liste), les données de référence (chargées une fois). L'état propre à une page (détail, formulaires) reste local.
- **Requêtes concurrentes** : une recherche tapée vite annule la requête précédente (`AbortController`), seule la dernière réponse s'affiche.

## Stockage du jeton

Le jeton Sanctum est gardé dans `localStorage` pour survivre à un rechargement de page.

- **Risque** : un script injecté (XSS) pourrait le lire. Vue échappe tout le texte affiché, et le code n'utilise ni `v-html` ni `innerHTML`, ce qui limite ce risque.
- **Atténuations** : le jeton expire après 24 h et il est révoqué côté serveur à la déconnexion.
- **Alternative écartée** : le mode cookie de session de Sanctum (*SPA authentication*) évite d'exposer le jeton au JavaScript. Il impose en revanche un même domaine pour l'API et le web, ainsi qu'une protection CSRF. Le sujet demande des jetons, partagés avec l'application mobile : on garde donc une seule méthode d'authentification.
