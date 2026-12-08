<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiDocumentation\Infrastructure\Documentation\Adapter\Scramble\OperationTransformer;

use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Routing\Router;

final readonly class NormalizeApiOperations implements OperationTransformer
{
    private const array REMOVE_INFERRED_OK_FOR = [
        'api.auth.logout',
        'api.users.register',
        'api.projects.store',
        'api.projects.project.destroy',
        'api.tasks.store',
        'api.tasks.task.destroy',
    ];

    public function __construct(
        private Router $router,
    ) {
    }

    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $routeName = $routeInfo->route->getName();
        $middleware = $this->router->gatherRouteMiddleware($routeInfo->route);
        $usesJwt = in_array('auth:jwt', $middleware, true) || in_array(Authenticate::class.':jwt', $middleware, true);

        if (!$usesJwt) {
            $operation->security = [];
            $this->removeStatus(operation: $operation, status: 401);
        }

        if (in_array($routeName, self::REMOVE_INFERRED_OK_FOR, true)) {
            $this->removeStatus(operation: $operation, status: 200);
        }

        if ('api.search' === $routeName && $operation->requestBodyObject instanceof RequestBodyObject) {
            $operation->requestBodyObject->required();
        }
    }

    private function removeStatus(Operation $operation, int $status): void
    {
        $operation->responses = array_values(array_filter(
            $operation->responses ?? [],
            static function (Response|Reference $response) use ($status): bool {
                if ($response instanceof Reference && str_starts_with($response->getUri(), '#/components/responses/')) {
                    $response = $response->resolve();
                }

                return !$response instanceof Response || $response->code !== $status;
            },
        ));
    }
}
