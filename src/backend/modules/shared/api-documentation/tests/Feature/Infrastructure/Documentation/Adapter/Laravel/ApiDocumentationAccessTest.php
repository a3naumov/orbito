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

        $this->get('/docs/api')->assertOk()->assertSee('Orbito API')->assertHeaderMissing('Set-Cookie');
        $this->get('/docs/api.json')
            ->assertOk()
            ->assertHeaderMissing('Set-Cookie')
            ->assertJsonPath('info.title', 'Orbito API')
            ->assertJsonPath('components.securitySchemes.bearerAuth.scheme', 'bearer')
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

    public function testSearchIsDocumentedAsQueryWithAJsonBody(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'local');

        $this->get('/docs/api.json')->assertOk()
            ->assertJsonPath('openapi', '3.2.1')
            ->assertJsonStructure(['paths' => ['/search' => ['query' => ['requestBody' => ['content' => ['application/json' => ['schema']]]]]]])
            ->assertJsonStructure(['paths' => ['/search' => ['query' => ['responses' => ['400', '415', '422', '503']]]]])
            ->assertJsonPath('components.schemas.SearchRequest.properties.type.type', 'string')
            ->assertJsonPath('paths./search.query.responses.415.headers.Accept-Query.example', 'application/json')
            ->assertJsonPath('paths./search.query.responses.422.content.application/json.schema.properties.error.properties.code.const', 'validation_failed')
            ->assertJsonPath('paths./search.query.responses.422.content.application/json.schema.properties.error.properties.details.additionalProperties.items.type', 'string')
            ->assertJsonMissingPath('paths./search.query.parameters')
            ->assertJsonMissingPath('paths./projects.query');
    }
}
