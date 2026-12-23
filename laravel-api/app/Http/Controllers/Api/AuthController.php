<?php

namespace App\Http\Controllers\Api;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

/**
 * Authentification par tokens Laravel Sanctum (LAB 10 – étapes 7 à 11 et 17).
 *
 * Chaque token est une ligne de personal_access_tokens : il peut être restreint
 * (capacités), expirer et être révoqué individuellement.
 */
class AuthController extends Controller
{
    /**
     * POST /api/auth/register — crée un compte USER, sa fiche client et un premier token.
     */
    #[OA\Post(
        path: '/api/auth/register',
        tags: ['Auth'],
        summary: 'Créer un compte USER et recevoir un token',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name', 'email', 'password', 'password_confirmation'], properties: [new OA\Property(property: 'name', type: 'string', example: 'Alice Martin'), new OA\Property(property: 'email', type: 'string', format: 'email', example: 'alice@example.com'), new OA\Property(property: 'password', type: 'string', minLength: 8, example: 'Secret123!'), new OA\Property(property: 'password_confirmation', type: 'string', example: 'Secret123!')])),
        responses: [
            new OA\Response(response: 201, description: 'Compte créé', content: new OA\JsonContent(ref: '#/components/schemas/AuthToken')),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ],
    )]
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Compte, rôle et fiche client sont créés ensemble ou pas du tout
        $user = DB::transaction(function () use ($data): User {
            $user = User::create($data);
            $user->assignRole(RoleName::User);

            // Reprend la fiche créée par un admin avec le même e-mail, sinon en crée une
            $client = Client::query()->where('email', $data['email'])->whereNull('user_id')->first()
                ?? new Client([
                    'email' => $data['email'],
                    'first_name' => Str::before($data['name'], ' '),
                    'last_name' => Str::contains($data['name'], ' ') ? Str::after($data['name'], ' ') : '',
                ]);
            $client->user()->associate($user)->save();

            return $user;
        });

        return $this->tokenResponse($user, 'register', $user->allowedTokenAbilities(), Response::HTTP_CREATED);
    }

    /**
     * POST /api/auth/login — vérifie les identifiants et délivre un token nommé d'après l'appareil.
     *
     * Le champ facultatif `abilities` restreint le token (ex. lecture seule) ; il ne peut
     * jamais dépasser les capacités accordées par les rôles du compte.
     */
    #[OA\Post(
        path: '/api/auth/login',
        tags: ['Auth'],
        summary: 'Se connecter et obtenir un token Sanctum',
        description: 'Le champ facultatif abilities restreint le token, par exemple ["order:view"].',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email', 'password', 'device_name'], properties: [new OA\Property(property: 'email', type: 'string', format: 'email', example: 'admin@lab10.test'), new OA\Property(property: 'password', type: 'string', example: 'Admin1234!'), new OA\Property(property: 'device_name', type: 'string', example: 'postman'), new OA\Property(property: 'abilities', type: 'array', items: new OA\Items(type: 'string'), example: ['order:view'])])),
        responses: [
            new OA\Response(response: 200, description: 'Token créé', content: new OA\JsonContent(ref: '#/components/schemas/AuthToken')),
            new OA\Response(response: 401, description: 'Identifiants invalides', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 429, description: 'Plus de 5 tentatives par minute', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        ],
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        // Même réponse que l'e-mail soit inconnu ou le mot de passe faux : on ne révèle pas quels comptes existent
        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json(['message' => 'Identifiants invalides.'], Response::HTTP_UNAUTHORIZED);
        }

        $allowed = $user->allowedTokenAbilities();
        $requested = $request->validated('abilities') ?? $allowed;
        $refused = $allowed === ['*'] ? [] : array_values(array_diff($requested, $allowed));

        if ($refused !== []) {
            throw ValidationException::withMessages([
                'abilities' => 'Capacités non autorisées pour ce compte : '.implode(', ', $refused).'.',
            ]);
        }

        // Un seul token actif par appareil : se reconnecter depuis « postman » remplace l'ancien token
        $user->tokens()->where('name', $request->validated('device_name'))->delete();

        return $this->tokenResponse($user, $request->validated('device_name'), $requested);
    }

    /**
     * GET /api/auth/me — profil de l'utilisateur authentifié et capacités du token utilisé.
     */
    #[OA\Get(
        path: '/api/auth/me',
        tags: ['Auth'],
        summary: 'Profil de l\'utilisateur connecté',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Profil, rôles et capacités du token', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/User'), new OA\Property(property: 'token', type: 'object')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        ],
    )]
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles', 'client']);

        return (new UserResource($user))
            ->additional(['token' => ['abilities' => $user->currentAccessToken()->abilities]])
            ->response();
    }

    /**
     * POST /api/auth/logout — révoque uniquement le token qui a servi à cette requête.
     */
    #[OA\Post(
        path: '/api/auth/logout',
        tags: ['Auth'],
        summary: 'Révoquer le token courant',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Déconnecté', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        ],
    )]
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }

    /**
     * POST /api/auth/logout-all — révoque tous les tokens du compte (tous les appareils).
     */
    #[OA\Post(
        path: '/api/auth/logout-all',
        tags: ['Auth'],
        summary: 'Révoquer tous les tokens du compte',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Tous les tokens révoqués', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        ],
    )]
    public function logoutAll(Request $request): JsonResponse
    {
        $revoked = $request->user()->tokens()->delete();

        return response()->json(['message' => "Déconnecté de tous les appareils ({$revoked} token(s) révoqué(s))."]);
    }

    /**
     * Crée le token et construit la réponse commune à register et login.
     *
     * Le token en clair n'est renvoyé qu'une fois : la base n'en garde que l'empreinte SHA-256.
     *
     * @param  list<string>  $abilities
     */
    private function tokenResponse(User $user, string $deviceName, array $abilities, int $status = Response::HTTP_OK): JsonResponse
    {
        $lifetime = config('sanctum.expiration');
        $expiresAt = $lifetime ? now()->addMinutes((int) $lifetime) : null;
        $newToken = $user->createToken($deviceName, $abilities, $expiresAt);

        return response()->json([
            'access_token' => $newToken->plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => $abilities,
            'expires_at' => $expiresAt?->toIso8601String(),
            'user' => new UserResource($user->load(['roles', 'client'])),
        ], $status);
    }
}
