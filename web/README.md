# Interface web — Vue 3

Vue 3 (Composition API, TypeScript), Pinia, Vue Router, Axios, Tailwind CSS.

```bash
cd web
npm install
cp .env.example .env     # VITE_API_URL=http://localhost:8000/api
npm run dev              # http://localhost:5173
```

L'API doit tourner (`php artisan serve` dans `backend/`) et autoriser l'origine
`http://localhost:5173` (`FRONTEND_URL` dans `backend/.env`).

| Commande | Rôle |
|---|---|
| `npm run dev` | serveur de développement |
| `npm run build` | vérification des types + build de production |
| `npm run lint` | oxlint + ESLint |
| `npm run format` | Prettier |
