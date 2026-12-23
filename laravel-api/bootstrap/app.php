<?php

/*
 * Point d'entrée de la configuration Laravel : routes, middlewares et gestion des exceptions.
 */

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Charge routes/api.php avec le préfixe /api
        api: __DIR__.'/../routes/api.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // LAB 10 – étape 17 : vérification des capacités des tokens Sanctum dans les routes
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Les erreurs des routes /api/* sont toujours rendues en JSON, même sans en-tête Accept
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Produit ou route inexistant : message JSON court, sans trace de pile (même en APP_DEBUG)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Ressource introuvable.'], 404);
            }
        });

        // LAB 10 – étape 18 : 401 = token absent, invalide, révoqué ou expiré
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Non authentifié : token absent, invalide ou expiré.'], 401);
            }
        });

        // LAB 10 – étape 18 : 403 = token valide mais droits insuffisants (Gate, Policy ou capacité)
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            // Laravel transforme AuthorizationException en AccessDeniedHttpException : l'original est dans getPrevious()
            $message = match (true) {
                $e->getPrevious() instanceof MissingAbilityException => 'Permission manquante : ce token n\'a pas la capacité requise.',
                in_array($e->getMessage(), ['', 'This action is unauthorized.'], true) => 'Accès refusé.',
                // Message précis d'une Policy (Response::deny('…'))
                default => $e->getMessage(),
            };

            return response()->json(['message' => $message], 403);
        });
    })->create();
