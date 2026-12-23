<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Configuration globale chargée au démarrage : garde-fous Eloquent, Gates, rate limiting, HTTPS.
 *
 * Laravel 11+ n'a plus d'AuthServiceProvider : Gates et policies se configurent ici.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Hors production, un chargement paresseux sur une collection lève une exception (N+1 détecté)
        Model::preventLazyLoading(! $this->app->isProduction());

        // Étape 13 : Gate globale utilisée par le middleware can:admin-only
        Gate::define('admin-only', fn (User $user): Response => $user->isAdmin()
            ? Response::allow()
            : Response::deny('Action réservée aux administrateurs.'));

        // Étape 19 : limite les tentatives de connexion/inscription (force brute)
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('email')).'|'.$request->ip())
            ->response(fn (Request $request, array $headers) => response()->json(
                ['message' => 'Trop de tentatives. Réessayez dans une minute.'], 429, $headers,
            )));

        // Étape 19 : en production, toutes les URL générées (Location, pagination) sont en HTTPS
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
