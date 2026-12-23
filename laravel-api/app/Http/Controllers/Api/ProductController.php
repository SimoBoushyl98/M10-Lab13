<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

/**
 * Contrôleur REST des produits, branché par Route::apiResource('products', ...).
 *
 * Les produits sont résolus par Route Model Binding : un {product} inexistant
 * produit automatiquement une réponse 404 avant d'entrer dans la méthode.
 */
class ProductController extends Controller
{
    /**
     * Colonnes acceptées par le paramètre `sort` (liste blanche anti-injection SQL).
     *
     * @var list<string>
     */
    private const ALLOWED_SORTS = ['id', 'name', 'price', 'quantity', 'created_at'];

    /**
     * Nombre de produits renvoyés par page quand per_page est absent.
     */
    private const PER_PAGE = 10;

    /**
     * GET /api/products — liste paginée, filtrable et triable.
     *
     * Paramètres : q (recherche nom/description, LAB 9), name, price_min, price_max,
     * sort (ex. "price,quantity"), direction (asc|desc), per_page (1-100), page.
     */
    #[OA\Get(
        path: '/api/products',
        tags: ['Produits'],
        summary: 'Lister les produits (paginé, filtrable, triable)',
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', required: false, description: 'Recherche dans le nom ou la description', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'name', in: 'query', required: false, description: 'Nom contenant', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'price_min', in: 'query', required: false, description: 'Prix minimum', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'price_max', in: 'query', required: false, description: 'Prix maximum', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'sort', in: 'query', required: false, description: 'Colonnes séparées par des virgules (id, name, price, quantity, created_at)', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'direction', in: 'query', required: false, description: 'asc ou desc', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'])),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, description: 'Taille de page (1-100)', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Numéro de page', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Liste paginée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product')), new OA\Property(property: 'links', type: 'object'), new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta')])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        // `nullable` tolère les paramètres vides (?name=) envoyés par certains clients
        $validated = $request->validate([
            'q' => 'sometimes|nullable|string|max:255',
            'name' => 'sometimes|nullable|string|max:255',
            'price_min' => 'sometimes|nullable|numeric|min:0',
            'price_max' => [
                'sometimes', 'nullable', 'numeric', 'min:0',
                // Comparer à price_min uniquement s'il est fourni, sinon price_max seul serait refusé
                Rule::when($request->filled('price_min'), ['gte:price_min']),
            ],
            'sort' => 'sometimes|nullable|string',
            'direction' => 'sometimes|nullable|in:asc,desc',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'page' => 'sometimes|integer|min:1',
        ]);

        // Charger la catégorie en une seule requête pour toute la page (pas de N+1)
        $query = Product::query()->with('category');

        // ── Filtres ───────────────────────────────────────────
        // Scope Product::scopeSearch() de l'étape 17 (nom OU description)
        $query->search($validated['q'] ?? null);

        if (! empty($validated['name'])) {
            $query->where('name', 'like', '%'.$validated['name'].'%');
        }

        if (isset($validated['price_min'])) {
            $query->where('price', '>=', $validated['price_min']);
        }

        if (isset($validated['price_max'])) {
            $query->where('price', '<=', $validated['price_max']);
        }

        // ── Tri multi-colonnes ────────────────────────────────
        // Le premier champ est le critère principal, les suivants départagent les égalités.
        // Les colonnes hors liste blanche et les doublons sont ignorés silencieusement.
        $direction = $validated['direction'] ?? 'asc';
        $sortFields = array_unique(array_map('trim', explode(',', $validated['sort'] ?? 'id')));
        $appliedSorts = array_values(array_intersect($sortFields, self::ALLOWED_SORTS));

        foreach ($appliedSorts as $field) {
            $query->orderBy($field, $direction);
        }

        // Toujours finir par l'id pour un ordre stable d'une page à l'autre
        if (! in_array('id', $appliedSorts, true)) {
            $query->orderBy('id', 'asc');
        }

        // withQueryString() conserve filtres et tri dans les liens links.next / links.prev
        $products = $query->paginate($validated['per_page'] ?? self::PER_PAGE)->withQueryString();

        return ProductResource::collection($products)->response();
    }

    /**
     * POST /api/products — crée un produit à partir des données validées.
     *
     * Renvoie 201 Created avec le produit et l'en-tête Location vers sa ressource.
     */
    #[OA\Post(
        path: '/api/products',
        tags: ['Produits'],
        summary: 'Créer un produit (ADMIN)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductInput')),
        responses: [
            new OA\Response(response: 201, description: 'Produit créé', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Product')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function store(ProductStoreRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

        return (new ProductResource($product->load('category')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED)
            ->header('Location', route('products.show', $product));
    }

    /**
     * GET /api/products/{product} — détail d'un produit avec sa catégorie.
     */
    #[OA\Get(
        path: '/api/products/{product}',
        tags: ['Produits'],
        summary: 'Détail d\'un produit',
        parameters: [
            new OA\Parameter(name: 'product', in: 'path', required: true, description: 'Id du produit', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Produit', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Product')])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function show(Product $product): JsonResponse
    {
        return (new ProductResource($product->load('category')))->response();
    }

    /**
     * PUT/PATCH /api/products/{product} — mise à jour totale ou partielle.
     *
     * Seuls les champs présents dans la requête sont modifiés.
     */
    #[OA\Patch(
        path: '/api/products/{product}',
        tags: ['Produits'],
        summary: 'Modifier un produit (ADMIN, PUT accepté)',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'product', in: 'path', required: true, description: 'Id du produit', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductInput')),
        responses: [
            new OA\Response(response: 200, description: 'Produit modifié', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Product')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function update(ProductUpdateRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());

        // fresh() relit la ligne en base pour renvoyer l'état réellement enregistré
        return (new ProductResource($product->fresh('category')))->response();
    }

    /**
     * DELETE /api/products/{product} — supprime le produit et renvoie 204 sans corps.
     *
     * Un produit présent dans une commande est protégé (clé étrangère restrict) : 409 Conflict
     * avec un message clair plutôt qu'une erreur SQL 500.
     */
    #[OA\Delete(
        path: '/api/products/{product}',
        tags: ['Produits'],
        summary: 'Supprimer un produit (ADMIN)',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'product', in: 'path', required: true, description: 'Id du produit', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Supprimé'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, ref: '#/components/responses/Conflict'),
        ],
    )]
    public function destroy(Product $product): JsonResponse|Response
    {
        if ($product->orderItems()->exists()) {
            return response()->json([
                'message' => 'Ce produit figure dans au moins une commande et ne peut pas être supprimé.',
            ], Response::HTTP_CONFLICT);
        }

        $product->delete();

        return response()->noContent();
    }
}
