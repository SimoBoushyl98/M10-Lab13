<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Schémas et réponses réutilisables de la spécification OpenAPI (components).
 *
 * Ils reflètent les API Resources (ProductResource, OrderResource…) et les Form Requests :
 * les contrôleurs y font référence avec `ref: '#/components/schemas/…'`.
 */
// ── Entités renvoyées par l'API ────────────────────────────────────
#[OA\Schema(schema: 'Category', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 3),
    new OA\Property(property: 'name', type: 'string', example: 'Audio'),
    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Casques, écouteurs et enceintes'),
    new OA\Property(property: 'products_count', type: 'integer', description: 'Présent sur la liste et le détail'),
])]
#[OA\Schema(schema: 'Product', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'name', type: 'string', example: 'Ordinateur portable Lenovo'),
    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Intel Core i7, 16 Go RAM, SSD 512 Go'),
    new OA\Property(property: 'price', type: 'string', description: 'Décimal exact sous forme de chaîne', example: '8500.00'),
    new OA\Property(property: 'quantity', type: 'integer', description: 'Stock disponible', example: 10),
    new OA\Property(property: 'category_id', type: 'integer', nullable: true, example: 1),
    new OA\Property(property: 'category', description: 'Catégorie (id, name, description) si chargée', type: 'object', nullable: true),
    new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
])]
#[OA\Schema(schema: 'Client', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'first_name', type: 'string', example: 'Yasmine'),
    new OA\Property(property: 'last_name', type: 'string', example: 'El Amrani'),
    new OA\Property(property: 'full_name', type: 'string', example: 'Yasmine El Amrani'),
    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'yasmine.elamrani@example.com'),
    new OA\Property(property: 'phone', type: 'string', nullable: true, example: '0661234501'),
    new OA\Property(property: 'address', type: 'string', nullable: true, example: '12 rue Ibn Battouta, Tanger'),
    new OA\Property(property: 'orders_count', type: 'integer'),
    new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
])]
#[OA\Schema(schema: 'OrderItem', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 4),
    new OA\Property(property: 'product_id', type: 'integer', example: 9),
    new OA\Property(property: 'product_name', type: 'string', example: 'Samsung Galaxy S24'),
    new OA\Property(property: 'quantity', type: 'integer', example: 1),
    new OA\Property(property: 'unit_price', type: 'string', description: 'Prix figé au moment de la commande', example: '9800.00'),
    new OA\Property(property: 'subtotal', type: 'string', example: '9800.00'),
])]
#[OA\Schema(schema: 'Order', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 3),
    new OA\Property(property: 'status', type: 'string', enum: ['pending', 'paid', 'shipped', 'cancelled'], example: 'paid'),
    new OA\Property(property: 'total_amount', type: 'string', example: '10580.00'),
    new OA\Property(property: 'client_id', type: 'integer', example: 2),
    new OA\Property(property: 'client', ref: '#/components/schemas/Client'),
    new OA\Property(property: 'items_count', type: 'integer', example: 2),
    new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/OrderItem')),
    new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
])]
#[OA\Schema(schema: 'User', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 4),
    new OA\Property(property: 'name', type: 'string', example: 'Alice Martin'),
    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'alice@example.com'),
    new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string', enum: ['ADMIN', 'USER']), example: ['USER']),
    new OA\Property(property: 'client_id', type: 'integer', nullable: true, example: 9),
    new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
])]
#[OA\Schema(schema: 'AuthToken', properties: [
    new OA\Property(property: 'access_token', type: 'string', example: '7|kQ2c…'),
    new OA\Property(property: 'token_type', type: 'string', example: 'Bearer'),
    new OA\Property(property: 'abilities', type: 'array', items: new OA\Items(type: 'string'), example: ['order:create', 'order:view']),
    new OA\Property(property: 'expires_at', type: 'string', format: 'date-time', nullable: true),
    new OA\Property(property: 'user', ref: '#/components/schemas/User'),
])]
#[OA\Schema(schema: 'PaginationMeta', properties: [
    new OA\Property(property: 'current_page', type: 'integer', example: 1),
    new OA\Property(property: 'last_page', type: 'integer', example: 3),
    new OA\Property(property: 'per_page', type: 'integer', example: 10),
    new OA\Property(property: 'total', type: 'integer', example: 24),
])]
// ── Corps des requêtes (Form Requests) ─────────────────────────────
#[OA\Schema(schema: 'ProductInput', required: ['name', 'price', 'quantity'], properties: [
    new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Clavier mécanique'),
    new OA\Property(property: 'description', type: 'string', nullable: true),
    new OA\Property(property: 'price', type: 'number', minimum: 0, example: 79.99),
    new OA\Property(property: 'quantity', type: 'integer', minimum: 0, example: 10),
    new OA\Property(property: 'category_id', type: 'integer', nullable: true, example: 4),
])]
#[OA\Schema(schema: 'CategoryInput', required: ['name'], properties: [
    new OA\Property(property: 'name', type: 'string', maxLength: 255, description: 'Unique', example: 'Gaming'),
    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Consoles et jeux'),
])]
#[OA\Schema(schema: 'ClientInput', required: ['first_name', 'last_name', 'email'], properties: [
    new OA\Property(property: 'first_name', type: 'string', maxLength: 100, example: 'Omar'),
    new OA\Property(property: 'last_name', type: 'string', maxLength: 100, example: 'Tazi'),
    new OA\Property(property: 'email', type: 'string', format: 'email', description: 'Unique', example: 'omar.tazi@example.com'),
    new OA\Property(property: 'phone', type: 'string', nullable: true, maxLength: 30),
    new OA\Property(property: 'address', type: 'string', nullable: true, maxLength: 500),
])]
#[OA\Schema(schema: 'OrderInput', required: ['items'], properties: [
    new OA\Property(property: 'client_id', type: 'integer', description: 'Obligatoire pour un ADMIN ; un USER commande pour sa propre fiche', example: 3),
    new OA\Property(property: 'items', type: 'array', minItems: 1, items: new OA\Items(required: ['product_id', 'quantity'], properties: [
        new OA\Property(property: 'product_id', type: 'integer', example: 5),
        new OA\Property(property: 'quantity', type: 'integer', minimum: 1, example: 2),
    ])),
])]
#[OA\Schema(schema: 'Message', properties: [
    new OA\Property(property: 'message', type: 'string', example: 'Ressource introuvable.'),
])]
#[OA\Schema(schema: 'ValidationError', properties: [
    new OA\Property(property: 'message', type: 'string', example: 'The name field is required.'),
    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')),
        example: ['name' => ['The name field is required.']]),
])]
// ── Réponses d'erreur communes ─────────────────────────────────────
#[OA\Response(response: 'Unauthenticated', description: 'Token absent, invalide, révoqué ou expiré',
    content: new OA\JsonContent(ref: '#/components/schemas/Message', example: ['message' => 'Non authentifié : token absent, invalide ou expiré.']))]
#[OA\Response(response: 'Forbidden', description: 'Rôle, Policy ou capacité de token insuffisant',
    content: new OA\JsonContent(ref: '#/components/schemas/Message', example: ['message' => 'Accès refusé.']))]
#[OA\Response(response: 'NotFound', description: 'Ressource introuvable',
    content: new OA\JsonContent(ref: '#/components/schemas/Message', example: ['message' => 'Ressource introuvable.']))]
#[OA\Response(response: 'ValidationError', description: 'Données invalides (Form Request)',
    content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'))]
#[OA\Response(response: 'Conflict', description: 'Suppression impossible : ressource référencée par une commande',
    content: new OA\JsonContent(ref: '#/components/schemas/Message'))]
class Schemas {}
