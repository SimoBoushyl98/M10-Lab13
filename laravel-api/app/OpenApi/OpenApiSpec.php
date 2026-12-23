<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * En-tête de la spécification OpenAPI de l'API Laravel (LAB 11 – étapes 10 et 11).
 *
 * Cette classe ne contient aucun code : elle porte les attributs globaux lus par
 * `php artisan l5-swagger:generate` (informations, serveur, schéma de sécurité, tags).
 */
#[OA\Info(
    version: '1.0',
    title: 'Ecommerce API – Laravel',
    description: "API REST e-commerce des LABs 8 à 10 : catalogue, clients, commandes et authentification Sanctum.\n\n"
        .'Lecture du catalogue publique ; les autres routes exigent `Authorization: Bearer <token>` obtenu via /api/auth/login.',
)]
#[OA\Server(url: L5_SWAGGER_CONST_HOST, description: 'Serveur courant (L5_SWAGGER_CONST_HOST)')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum',
    description: 'Token personnel Laravel Sanctum renvoyé par /api/auth/login ou /api/auth/register.',
)]
#[OA\Tag(name: 'Auth', description: 'Inscription, connexion et révocation des tokens')]
#[OA\Tag(name: 'Produits', description: 'Catalogue : lecture publique, écriture ADMIN (ProductPolicy)')]
#[OA\Tag(name: 'Catégories', description: 'Lecture publique, écriture ADMIN (Gate admin-only)')]
#[OA\Tag(name: 'Clients', description: 'Fiches clients, réservées à l\'ADMIN (Gate admin-only)')]
#[OA\Tag(name: 'Commandes', description: 'Création transactionnelle ; un USER ne voit que ses commandes (OrderPolicy)')]
class OpenApiSpec {}
