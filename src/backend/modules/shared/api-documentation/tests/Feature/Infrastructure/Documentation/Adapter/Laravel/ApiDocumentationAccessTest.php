<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiDocumentation\Tests\Feature\Infrastructure\Documentation\Adapter\Laravel;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Gate;

final class ApiDocumentationAccessTest extends TestCase
{
    public function testGuestsCanReadTheReferenceAndSpecificationInLocalEnvironment(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');

        $this->get('/docs/api')
            ->assertOk()
            ->assertSee('Orbito API')
            ->assertSee('Scalar.createApiReference')
            ->assertHeaderMissing('Set-Cookie');
        $this->get('/docs/api.json')
            ->assertOk()
            ->assertHeaderMissing('Set-Cookie')
            ->assertJsonPath('info.title', 'Orbito API')
            ->assertJsonPath('components.securitySchemes.bearerAuth.scheme', 'bearer')
            ->assertJsonPath('components.securitySchemes.bearerAuth.bearerFormat', 'JWT')
            ->assertJsonPath('security.0.bearerAuth', [])
            ->assertJsonPath('paths./auth/login.post.security', [])
            ->assertJsonPath('paths./users/register.post.security', [])
            ->assertJsonStructure(['paths' => ['/projects' => ['post' => ['requestBody']]]])
            ->assertJsonMissingPath('paths./projects.post.parameters')
            ->assertJsonPath('paths./tasks.post.parameters.0.name', 'X-Project-Id');
    }

    public function testDocumentationIsHiddenOutsideLocalEvenWhenTheScrambleGateAllowsAccess(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'production');
        Gate::define('viewApiDocs', static fn (mixed $user = null): bool => true);

        $this->get('/docs/api')->assertNotFound();
        $this->get('/docs/api.json')->assertNotFound();
    }

    public function testProjectListDocumentsSortingAndPagination(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');

        $parameters = $this->get('/docs/api.json')->assertOk()
            ->assertJsonPath('components.schemas.ProjectResource.properties.id.type', 'string')
            ->assertJsonMissingPath('components.schemas.ProjectResource.properties.user_id')
            ->json('paths./projects.get.parameters');
        self::assertIsArray($parameters);
        self::assertEqualsCanonicalizing(['page', 'per_page', 'sort'], array_column($parameters, 'name'));

        $sort = array_column($parameters, null, 'name')['sort'];
        self::assertSame('query', $sort['in']);
        self::assertSame('string', $sort['schema']['type']);
        self::assertFalse($sort['required'] ?? false);
        self::assertSame('name,-key', $sort['example']);
    }

    public function testSearchDocumentsARequiredJsonBodyWithOptionalFields(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');

        $this->get('/docs/api.json')->assertOk()
            ->assertJsonPath('openapi', '3.2.1')
            ->assertJsonPath('paths./search/{resource}.query.parameters.0.name', 'resource')
            ->assertJsonPath('paths./search/{resource}.query.parameters.0.in', 'path')
            ->assertJsonPath('paths./search/{resource}.query.requestBody.required', true)
            ->assertJsonPath('paths./search/{resource}.query.responses.200.content.application/json.schema.properties.data.items.type', 'string')
            ->assertJsonPath('paths./search/{resource}.query.responses.200.content.application/json.schema.properties.meta.properties.total.type', 'integer')
            ->assertJsonStructure(['paths' => ['/search/{resource}' => ['query' => [
                'requestBody' => ['content' => ['application/json' => ['schema']]],
                'responses' => ['200', '404', '500'],
            ]]]])
            ->assertJsonStructure(['components' => ['schemas' => ['SearchRequest' => ['properties' => [
                'query', 'page', 'per_page', 'sort',
            ]]]]])
            ->assertJsonMissingPath('paths./search/{resource}.query.responses.501')
            ->assertJsonMissingPath('components.schemas.SearchRequest.required');
    }
}
