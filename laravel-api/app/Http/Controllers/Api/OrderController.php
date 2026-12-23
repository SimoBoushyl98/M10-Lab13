<?php

namespace App\Http\Controllers\Api;

use App\Actions\ChangeOrderStatus;
use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderStoreRequest;
use App\Http\Requests\OrderUpdateRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

/**
 * Contrôleur REST des commandes (LAB 9 – étapes 15 et 16).
 *
 * Pas de route DELETE : une commande ne disparaît pas, elle est annulée (status = cancelled).
 * LAB 10 : un USER ne voit que ses commandes ; l'accès à une commande précise est vérifié
 * par OrderPolicy (middleware can:view,order dans routes/api.php).
 */
class OrderController extends Controller
{
    /**
     * Nombre de commandes par page quand per_page est absent.
     */
    private const PER_PAGE = 10;

    /**
     * Relations chargées avec chaque commande renvoyée (eager loading, étape 16).
     *
     * @var list<string>
     */
    private const RELATIONS = ['client', 'items.product'];

    /**
     * GET /api/orders — commandes paginées, les plus récentes d'abord.
     *
     * Paramètres : status, client_id (admin), per_page (1-100), page. Le nombre de requêtes SQL
     * reste constant quelle que soit la taille de la page grâce à with().
     */
    #[OA\Get(
        path: '/api/orders',
        tags: ['Commandes'],
        summary: 'Lister les commandes (USER : les siennes)',
        description: 'Capacité de token requise : order:view.',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', required: false, description: 'Filtre de statut', schema: new OA\Schema(type: 'string', enum: ['pending', 'paid', 'shipped', 'cancelled'])),
            new OA\Parameter(name: 'client_id', in: 'query', required: false, description: 'Filtre client (ADMIN)', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, description: 'Taille de page (1-100)', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Numéro de page', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Liste paginée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Order')), new OA\Property(property: 'links', type: 'object'), new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::enum(OrderStatus::class)],
            'client_id' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'page' => 'sometimes|integer|min:1',
        ]);

        $user = $request->user();

        $orders = Order::query()
            // Un USER ne voit que les commandes de sa fiche client (aucune s'il n'en a pas)
            ->when(! $user->isAdmin(), fn ($query) => $query->where('client_id', $user->client?->id ?? 0))
            ->with(self::RELATIONS)
            ->withCount('items')
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($validated['client_id'] ?? null, fn ($query, $clientId) => $query->where('client_id', $clientId))
            ->latest('id')
            ->paginate($validated['per_page'] ?? self::PER_PAGE)
            ->withQueryString();

        return OrderResource::collection($orders)->response();
    }

    /**
     * POST /api/orders — crée la commande et ses lignes dans une transaction (PlaceOrder).
     *
     * Renvoie 201 avec la commande complète et le message attendu par les tests Postman de l'énoncé.
     */
    #[OA\Post(
        path: '/api/orders',
        tags: ['Commandes'],
        summary: 'Passer une commande (transaction, stock vérifié)',
        description: 'Capacité de token requise : order:create. Stock insuffisant : 422 et aucune écriture.',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OrderInput')),
        responses: [
            new OA\Response(response: 201, description: 'Commande créée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Order'), new OA\Property(property: 'message', type: 'string', example: 'Order created successfully')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function store(OrderStoreRequest $request, PlaceOrder $placeOrder): JsonResponse
    {
        // Admin : client_id du corps ; USER : sa propre fiche (vérifié par OrderStoreRequest::authorize)
        $clientId = $request->user()->isAdmin() ? $request->integer('client_id') : $request->user()->client->id;
        $order = $placeOrder->handle($clientId, $request->validated('items'));

        return (new OrderResource($order->load(self::RELATIONS)))
            ->additional(['message' => 'Order created successfully'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED)
            ->header('Location', route('orders.show', $order));
    }

    /**
     * GET /api/orders/{order} — détail : client, lignes et nom des produits.
     */
    #[OA\Get(
        path: '/api/orders/{order}',
        tags: ['Commandes'],
        summary: 'Détail d\'une commande (propriétaire ou ADMIN)',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'order', in: 'path', required: true, description: 'Id de la commande', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Commande', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Order')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function show(Order $order): JsonResponse
    {
        return (new OrderResource($order->load(self::RELATIONS)))->response();
    }

    /**
     * PUT/PATCH /api/orders/{order} — fait avancer le statut (ou annule la commande).
     */
    #[OA\Patch(
        path: '/api/orders/{order}',
        tags: ['Commandes'],
        summary: 'Changer le statut (ADMIN)',
        description: 'Transitions : pending → paid → shipped ; pending ou paid → cancelled (stock rendu).',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'order', in: 'path', required: true, description: 'Id de la commande', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['status'], properties: [new OA\Property(property: 'status', type: 'string', enum: ['pending', 'paid', 'shipped', 'cancelled'], example: 'paid')])),
        responses: [
            new OA\Response(response: 200, description: 'Commande modifiée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Order')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function update(OrderUpdateRequest $request, Order $order, ChangeOrderStatus $changeStatus): JsonResponse
    {
        $order = $changeStatus->handle($order, OrderStatus::from($request->validated('status')));

        return (new OrderResource($order->load(self::RELATIONS)))->response();
    }
}
