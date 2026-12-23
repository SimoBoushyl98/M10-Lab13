<?php

namespace Tests\Feature\Documentation;

use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Spécification OpenAPI générée par L5-Swagger (LAB 11 – étapes 10 et 11).
 *
 * Garantit que la documentation suit le code : toute route /api ajoutée sans attribut #[OA\…] fait échouer le test.
 */
class OpenApiSpecTest extends TestCase
{
    /**
     * Régénère la spécification et la renvoie décodée.
     *
     * @return array<string, mixed>
     */
    private function generatedSpec(): array
    {
        $this->artisan('l5-swagger:generate')->assertSuccessful();

        return json_decode(file_get_contents(storage_path('api-docs/api-docs.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_every_api_route_is_documented(): void
    {
        $paths = $this->generatedSpec()['paths'];

        // Les deux routes d'outillage de Swagger UI (interface et callback OAuth2) ne font pas partie de l'API
        $toolingRoutes = ['api/documentation', 'api/oauth2-callback'];
        $apiRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteDefinition $route): bool => str_starts_with($route->uri(), 'api/') && ! in_array($route->uri(), $toolingRoutes, true));

        foreach ($apiRoutes as $route) {
            $path = '/'.$route->uri();
            $this->assertArrayHasKey($path, $paths, "Route non documentée : {$path}");

            // PUT|PATCH est documenté par PATCH ; HEAD suit GET
            $methods = array_diff(array_map('strtolower', $route->methods()), ['head']);
            $this->assertNotEmpty(array_intersect($methods, array_keys($paths[$path])), "Méthode non documentée : {$path}");
        }
    }

    public function test_write_operations_require_the_sanctum_bearer_scheme(): void
    {
        $spec = $this->generatedSpec();

        $this->assertSame('bearer', $spec['components']['securitySchemes']['sanctum']['scheme']);
        $this->assertSame([['sanctum' => []]], $spec['paths']['/api/products']['post']['security']);
        $this->assertArrayNotHasKey('security', $spec['paths']['/api/products']['get']);
    }

    public function test_swagger_ui_and_json_spec_are_served(): void
    {
        $this->generatedSpec();

        $this->get('/api/documentation')->assertOk()->assertSee('swagger-ui', false);
        $this->get('/docs')->assertOk()->assertJsonPath('info.title', 'Ecommerce API – Laravel');
    }
}
