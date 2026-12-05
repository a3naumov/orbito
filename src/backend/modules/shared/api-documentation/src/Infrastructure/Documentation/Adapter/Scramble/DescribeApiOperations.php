<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiDocumentation\Infrastructure\Documentation\Adapter\Scramble;

use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Header;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Config\Repository;
use Illuminate\Routing\Router;

final readonly class DescribeApiOperations implements OperationTransformer
{
    public function __construct(
        private Router $router,
        private Repository $config,
    ) {
    }

    /**
     * @throws \InvalidArgumentException if API configuration has an unexpected type
     */
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $routeName = $routeInfo->route->getName() ?? '';
        $middleware = $this->router->gatherRouteMiddleware($routeInfo->route);
        $usesJwt = in_array('auth:jwt', $middleware, true) || in_array(Authenticate::class.':jwt', $middleware, true);

        if (!$usesJwt) {
            $operation->security = [];
            $this->removeInferredResponse(operation: $operation, status: 401);
        }

        if (in_array($routeName, [
            'api.auth.logout',
            'api.users.register',
            'api.projects.store',
            'api.projects.project.destroy',
            'api.tasks.store',
            'api.tasks.task.destroy',
        ], true)) {
            $this->removeInferredResponse(operation: $operation, status: 200);
        }

        if (str_starts_with($routeName, 'api.auth.')) {
            $this->describeAuth(operation: $operation, routeName: $routeName);

            return;
        }

        $header = match ($routeName) {
            'api.projects.store' => $this->config->string('project.user_header'),
            'api.tasks.store' => $this->config->string('task.project_header'),
            default => null,
        };

        if (null !== $header) {
            $operation->addParameters([
                $this->parameter(name: $header, location: 'header', type: new StringType()->format('uuid'), required: true),
            ]);
        }
    }

    /**
     * @throws \InvalidArgumentException if Auth configuration has an unexpected type
     */
    private function describeAuth(Operation $operation, string $routeName): void
    {
        $operation->setTags(['Auth']);
        $operation->addResponse($this->authError(status: 403, description: 'Untrusted request origin.'));
        $operation->addParameters([
            $this->parameter(
                name: 'Origin',
                location: 'header',
                type: new StringType()->format('uri'),
                required: true,
                description: 'The origin of the local API. The browser sends this header automatically.',
            ),
        ]);

        $cookie = $this->config->string('jwt-auth.refresh.cookie.name');

        if ('api.auth.login' === $routeName) {
            $identifier = $this->config->string('jwt-auth.credentials.identifier_field');
            $password = $this->config->string('jwt-auth.credentials.password_field');
            $credentials = new ObjectType();
            $credentials->addProperty($identifier, new StringType()->format('email'));
            $credentials->addProperty($password, new StringType()->format('password'));
            $credentials->setRequired([$identifier, $password]);

            $body = new RequestBodyObject();
            $body->required();
            $body->setContent('application/json', $this->schema(type: $credentials));
            $operation->addRequestBodyObject($body);
            $operation->addResponse($this->authError(status: 401, description: 'Invalid credentials.'));
            $operation->addResponse($this->authError(status: 422, description: 'Invalid login payload.', validationErrors: true));
        } else {
            $operation->addParameters([
                $this->parameter(
                    name: $cookie,
                    location: 'cookie',
                    type: new StringType(),
                    required: 'api.auth.refresh' === $routeName,
                    description: 'HttpOnly refresh cookie issued at login or refresh.',
                ),
            ]);

            if ('api.auth.refresh' === $routeName) {
                $operation->addResponse($this->authError(status: 401, description: 'Invalid refresh token.'));
            }
        }

        $response = 'api.auth.logout' === $routeName
            ? Response::make(204)->setDescription('Refresh session revoked and cookie cleared.')
            : $this->tokenResponse();
        $operation->addResponse($response->addHeader('Set-Cookie', new Header()
            ->setDescription('The '.$cookie.' HttpOnly refresh cookie.')
            ->setSchema($this->schema(type: new StringType()))));
    }

    private function removeInferredResponse(Operation $operation, int $status): void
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

    private function authError(int $status, string $description, bool $validationErrors = false): Response
    {
        $body = new ObjectType();
        $body->addProperty('message', new StringType()->example($description));
        $body->setRequired(['message']);

        if ($validationErrors) {
            $messages = new ArrayType();
            $messages->setItems(new StringType());
            $body->addProperty('errors', new ObjectType()->additionalProperties($messages));
            $body->setRequired(['message', 'errors']);
        }

        return Response::make($status)->setDescription($description)->setContent('application/json', $this->schema(type: $body));
    }

    /**
     * @throws \InvalidArgumentException if Auth configuration has an unexpected type
     */
    private function tokenResponse(): Response
    {
        $fields = [
            $this->config->string('jwt-auth.response.access_token') => new StringType(),
            $this->config->string('jwt-auth.response.token_type') => new StringType()->enum(['Bearer']),
            $this->config->string('jwt-auth.response.expires_in') => new IntegerType()->setDescription('Access token lifetime in seconds.'),
            $this->config->string('jwt-auth.response.refresh_expires_in') => new IntegerType()->setDescription('Refresh token lifetime in seconds.'),
        ];
        $body = new ObjectType();
        $body->setRequired(array_keys($fields));

        foreach ($fields as $field => $type) {
            $body->addProperty($field, $type);
        }

        return Response::make(200)
            ->setDescription('Access token issued with a refresh cookie.')
            ->setContent('application/json', $this->schema(type: $body));
    }

    private function parameter(string $name, string $location, Type $type, bool $required, string $description = ''): Parameter
    {
        $parameter = new Parameter($name, $location);
        $parameter->required($required);
        $parameter->description($description);
        $parameter->setSchema($this->schema(type: $type));

        return $parameter;
    }

    private function schema(Type $type): Schema
    {
        $schema = new Schema();
        $schema->type = $type;

        return $schema;
    }
}
