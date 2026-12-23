<?php

/*
 * Routes de l'API e-commerce sécurisée (LAB 10). Laravel ajoute le préfixe /api.
 *
 * Lecture du catalogue : publique. Tout le reste exige un token Sanctum
 * (en-tête Authorization: Bearer <token>), puis une Gate, une Policy ou une capacité.
 */

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

// ── Authentification (étapes 8 à 11) ──────────────────────────────
Route::prefix('auth')->name('auth.')->group(function () {
    // 5 tentatives par minute et par e-mail + IP (rate limiter `auth`, AppServiceProvider)
    Route::middleware('throttle:auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');
    });
});

// ── Catalogue public : lecture sans authentification ──────────────
Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::apiResource('products', ProductController::class)->only(['index', 'show']);

// ── Routes protégées par token ─────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {
    // Étape 15 : écriture des produits contrôlée par ProductPolicy via le middleware `can`
    Route::apiResource('products', ProductController::class)->except(['index', 'show'])
        ->middlewareFor('store', 'can:create,'.Product::class)
        ->middlewareFor('update', 'can:update,product')
        ->middlewareFor('destroy', 'can:delete,product');

    // Étape 13 : catégories (écriture) et fiches clients réservées à la Gate admin-only
    Route::middleware('can:admin-only')->group(function () {
        Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
        Route::apiResource('clients', ClientController::class);
    });

    // Étapes 16 et 17 : capacité du token (abilities) puis OrderPolicy (propriétaire ou admin)
    Route::apiResource('orders', OrderController::class)->except('destroy')
        ->middlewareFor('index', ['abilities:order:view', 'can:viewAny,'.Order::class])
        ->middlewareFor('show', ['abilities:order:view', 'can:view,order'])
        ->middlewareFor('store', ['abilities:order:create'])
        ->middlewareFor('update', ['can:update,order']);
});
