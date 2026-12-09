# Application mobile — React Native (Expo)

React Native avec Expo (SDK 58), TypeScript, Expo Router, Axios, expo-secure-store.

## Lancer l'application

```bash
cd mobile
npm install
cp .env.example .env      # sous Windows PowerShell : copy .env.example .env
npx expo start
```

Puis, dans le terminal d'Expo :

- `a` : ouvrir sur un émulateur Android (Android Studio) ;
- scanner le QR code avec l'application **Expo Go** sur un vrai téléphone.

## Configurer l'adresse de l'API

L'URL de l'API se règle dans `mobile/.env` avec `EXPO_PUBLIC_API_URL`.
Après chaque modification du `.env`, relancer `npx expo start` (ajouter `-c` pour vider le cache).

| Appareil de test | `EXPO_PUBLIC_API_URL` | Lancer l'API avec |
|---|---|---|
| Émulateur Android | `http://10.0.2.2:8000/api` | `php artisan serve` |
| Simulateur iOS (Mac) | `http://localhost:8000/api` | `php artisan serve` |
| Vrai téléphone (même Wi-Fi que le PC) | `http://<IP du PC>:8000/api` | `php artisan serve --host=0.0.0.0` |

- `10.0.2.2` est l'adresse spéciale par laquelle l'émulateur Android joint le `localhost` du PC.
- Sur un vrai téléphone, `localhost` désigne le téléphone lui-même : il faut l'IP du PC
  (`ipconfig` sous Windows, ligne « Adresse IPv4 » de la carte Wi-Fi), et autoriser le port 8000
  dans le pare-feu Windows si la connexion échoue.
- L'application mobile n'est pas soumise au CORS : aucun réglage côté API n'est nécessaire.

## Organisation du code

```text
mobile/
├── src/app/              écrans (Expo Router : un fichier = une route)
│   └── _layout.tsx       navigation racine
├── src/api/              client Axios unique + normalisation des erreurs
├── src/lib/tokenStorage.ts  jeton dans le trousseau sécurisé (expo-secure-store)
├── src/types/api.ts      types des réponses de l'API
└── src/theme/            couleurs, espacements, rayons (mêmes que le web)
```

## Commandes

| Commande | Rôle |
|---|---|
| `npx expo start` | serveur de développement (QR code, émulateur) |
| `npm run typecheck` | vérification TypeScript |
| `npm run doctor` | vérifie que les versions des dépendances sont compatibles avec Expo |
