<?php

use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [ForceJsonResponse::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($isApi);

        // 401 : jeton absent, invalide ou révoqué.
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $isApi($request)
            ? response()->json(['message' => 'Non authentifié.'], 401)
            : null);

        // Erreurs HTTP (403, 404, 405, 429…) : message court, jamais de trace.
        // Une tâche invisible et une tâche inexistante donnent exactement le même 404.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            $status = $e->getStatusCode();
            $message = match ($status) {
                403 => $e->getMessage() && $e->getMessage() !== 'This action is unauthorized.'
                    ? $e->getMessage()
                    : 'Action non autorisée.',
                404 => 'Ressource introuvable.',
                405 => 'Méthode non autorisée.',
                429 => 'Trop de tentatives. Réessayez dans un instant.',
                default => $e->getMessage() ?: 'Erreur.',
            };

            return response()->json(['message' => $message], $status, $e->getHeaders());
        });

        // Toute autre erreur côté API : 500 générique. Le détail part dans les logs, pas dans la réponse.
        $exceptions->render(function (Throwable $e, Request $request) use ($isApi) {
            if (! $isApi($request) || $e instanceof ValidationException || $e instanceof AuthenticationException) {
                return null;
            }

            return response()->json(['message' => 'Erreur interne du serveur.'], 500);
        });
    })->create();
