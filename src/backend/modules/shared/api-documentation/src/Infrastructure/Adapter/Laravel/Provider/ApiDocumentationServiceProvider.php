<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiDocumentation\Infrastructure\Adapter\Laravel\Provider;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Config\Repository;
use Orbito\Shared\ApiDocumentation\Infrastructure\Documentation\Adapter\Laravel\Middleware\LocalDocumentationOnly;
use Orbito\Shared\ApiDocumentation\Infrastructure\Documentation\Adapter\Scramble\OperationTransformer\DescribeAuthOperations;
use Orbito\Shared\ApiDocumentation\Infrastructure\Documentation\Adapter\Scramble\OperationTransformer\DescribeTaskProjectHeader;
use Orbito\Shared\ApiDocumentation\Infrastructure\Documentation\Adapter\Scramble\OperationTransformer\NormalizeApiOperations;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;

final class ApiDocumentationServiceProvider extends ModuleServiceProvider
{
    protected ?array $configs = ['config/api-documentation.php'];

    protected string|array|null $routes = null;

    protected ?string $migrations = null;

    /**
     * @throws ModuleConfigurationException
     */
    public function boot(): void
    {
        parent::boot();

        $config = $this->app->make(Repository::class);
        $scramble = array_replace(
            $config->array('scramble'),
            $config->array('api-documentation'),
            ['middleware' => [LocalDocumentationOnly::class]],
        );
        $config->set('scramble', $scramble);

        Scramble::configure()
            ->useConfig($scramble)
            ->withDocumentTransformers(static function (OpenApi $document): void {
                $document->info->title = 'Orbito API';
                $document->secure(
                    SecurityScheme::http('bearer', 'JWT')
                        ->as('bearerAuth')
                        ->setDescription('Get an `access_token` from `POST /api/auth/login`. Send it as `Authorization: Bearer <access_token>` on protected requests.'),
                );
            })
            ->withOperationTransformers([
                NormalizeApiOperations::class,
                DescribeAuthOperations::class,
                DescribeTaskProjectHeader::class,
            ]);
    }
}
