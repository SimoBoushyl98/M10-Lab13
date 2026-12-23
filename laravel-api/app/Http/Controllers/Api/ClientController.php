<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientStoreRequest;
use App\Http\Requests\ClientUpdateRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

/**
 * Contrôleur REST des clients (LAB 9 – étape 14), branché par Route::apiResource('clients', ...).
 */
class ClientController extends Controller
{
    /**
     * Nombre de clients par page quand per_page est absent.
     */
    private const PER_PAGE = 10;

    /**
     * GET /api/clients — liste paginée, triée par nom, avec le nombre de commandes de chaque client.
     *
     * Paramètres : search (nom, prénom ou e-mail), per_page (1-100), page.
     */
    #[OA\Get(
        path: '/api/clients',
        tags: ['Clients'],
        summary: 'Lister les clients (ADMIN)',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Prénom, nom ou e-mail', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, description: 'Taille de page (1-100)', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Numéro de page', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Liste paginée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Client')), new OA\Property(property: 'links', type: 'object'), new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => 'sometimes|nullable|string|max:255',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'page' => 'sometimes|integer|min:1',
        ]);

        $query = Client::query()->withCount('orders')->orderBy('last_name')->orderBy('id');

        // Recherche groupée entre parenthèses pour rester compatible avec d'autres filtres
        if (! empty($validated['search'])) {
            $term = '%'.$validated['search'].'%';
            $query->where(function ($query) use ($term) {
                $query->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        $clients = $query->paginate($validated['per_page'] ?? self::PER_PAGE)->withQueryString();

        return ClientResource::collection($clients)->response();
    }

    /**
     * POST /api/clients — crée un client et renvoie 201 + en-tête Location.
     */
    #[OA\Post(
        path: '/api/clients',
        tags: ['Clients'],
        summary: 'Créer une fiche client (ADMIN)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ClientInput')),
        responses: [
            new OA\Response(response: 201, description: 'Client créé', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Client')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function store(ClientStoreRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());

        return (new ClientResource($client))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED)
            ->header('Location', route('clients.show', $client));
    }

    /**
     * GET /api/clients/{client} — détail avec ses commandes, de la plus récente à la plus ancienne.
     */
    #[OA\Get(
        path: '/api/clients/{client}',
        tags: ['Clients'],
        summary: 'Détail d\'un client et de ses commandes (ADMIN)',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'client', in: 'path', required: true, description: 'Id du client', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Client', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Client')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function show(Client $client): JsonResponse
    {
        $client->load(['orders' => fn ($query) => $query->withCount('items')->latest('id')])
            ->loadCount('orders');

        return (new ClientResource($client))->response();
    }

    /**
     * PUT/PATCH /api/clients/{client} — mise à jour totale ou partielle.
     */
    #[OA\Patch(
        path: '/api/clients/{client}',
        tags: ['Clients'],
        summary: 'Modifier une fiche client (ADMIN, PUT accepté)',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'client', in: 'path', required: true, description: 'Id du client', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ClientInput')),
        responses: [
            new OA\Response(response: 200, description: 'Client modifié', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Client')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function update(ClientUpdateRequest $request, Client $client): JsonResponse
    {
        $client->update($request->validated());

        return (new ClientResource($client))->response();
    }

    /**
     * DELETE /api/clients/{client} — supprime le client ; ses commandes suivent (cascade).
     */
    #[OA\Delete(
        path: '/api/clients/{client}',
        tags: ['Clients'],
        summary: 'Supprimer un client et ses commandes (ADMIN)',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'client', in: 'path', required: true, description: 'Id du client', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Supprimé'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function destroy(Client $client): Response
    {
        $client->delete();

        return response()->noContent();
    }
}
