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
}
