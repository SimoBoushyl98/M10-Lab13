<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryStoreRequest;
use App\Http\Requests\CategoryUpdateRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

/**
 * Contrôleur REST des catégories (LAB 9 – étape 13), branché par Route::apiResource('categories', ...).
 */
class CategoryController extends Controller
{
    /**
     * GET /api/categories — toutes les catégories avec leur nombre de produits.
     *
     * withCount() ajoute un sous-select COUNT : une seule requête, quel que soit le nombre de catégories.
     */
    #[OA\Get(
        path: '/api/categories',
        tags: ['Catégories'],
        summary: 'Lister les catégories et leur nombre de produits',
        responses: [
            new OA\Response(response: 200, description: 'Catégories', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Category'))])),
        ],
    )]
    public function index(): JsonResponse
    {
        $categories = Category::query()->withCount('products')->orderBy('name')->get();

        return CategoryResource::collection($categories)->response();
    }

    /**
     * POST /api/categories — crée une catégorie et renvoie 201 + en-tête Location.
     */
    #[OA\Post(
        path: '/api/categories',
        tags: ['Catégories'],
        summary: 'Créer une catégorie (ADMIN)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CategoryInput')),
        responses: [
            new OA\Response(response: 201, description: 'Catégorie créée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Category')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function store(CategoryStoreRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED)
            ->header('Location', route('categories.show', $category));
    }

    /**
     * GET /api/categories/{category} — détail avec ses produits, chargés en eager loading.
     */
    #[OA\Get(
        path: '/api/categories/{category}',
        tags: ['Catégories'],
        summary: 'Détail d\'une catégorie avec ses produits',
        parameters: [
            new OA\Parameter(name: 'category', in: 'path', required: true, description: 'Id de la catégorie', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Catégorie', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Category')])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function show(Category $category): JsonResponse
    {
        $category->load(['products' => fn ($query) => $query->orderBy('name')])->loadCount('products');

        return (new CategoryResource($category))->response();
    }

    /**
     * PUT/PATCH /api/categories/{category} — modification du nom et/ou de la description.
     */
    #[OA\Patch(
        path: '/api/categories/{category}',
        tags: ['Catégories'],
        summary: 'Modifier une catégorie (ADMIN, PUT accepté)',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'category', in: 'path', required: true, description: 'Id de la catégorie', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CategoryInput')),
        responses: [
            new OA\Response(response: 200, description: 'Catégorie modifiée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Category')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function update(CategoryUpdateRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        return (new CategoryResource($category))->response();
    }

    /**
     * DELETE /api/categories/{category} — supprime la catégorie et ses produits (cascade).
     *
     * Refusé (409) si l'un de ces produits a déjà été commandé : la suppression en cascade
     * échouerait sur la clé étrangère order_items.product_id (restrict).
     */
    #[OA\Delete(
        path: '/api/categories/{category}',
        tags: ['Catégories'],
        summary: 'Supprimer une catégorie et ses produits (ADMIN)',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'category', in: 'path', required: true, description: 'Id de la catégorie', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Supprimée'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, ref: '#/components/responses/Conflict'),
        ],
    )]
    public function destroy(Category $category): JsonResponse|Response
    {
        $hasOrderedProducts = OrderItem::query()
            ->whereIn('product_id', $category->products()->select('id'))
            ->exists();

        if ($hasOrderedProducts) {
            return response()->json([
                'message' => 'Des produits de cette catégorie figurent dans des commandes : suppression impossible.',
            ], Response::HTTP_CONFLICT);
        }

        $category->delete();

        return response()->noContent();
    }
}
