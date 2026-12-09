# API Laravel — Gestion de tâches

API REST JSON authentifiée par jetons Sanctum.

- Installation, comptes de test et lancement des tests : [README principal](../README.md)
- Endpoints et droits : [docs/03-endpoints.md](../docs/03-endpoints.md)
- Organisation du code : [docs/04-organisation-laravel.md](../docs/04-organisation-laravel.md)

```bash
composer install && cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve
php artisan test
```
