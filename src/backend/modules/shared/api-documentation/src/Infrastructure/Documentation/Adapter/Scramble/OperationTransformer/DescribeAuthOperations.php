<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiDocumentation\Infrastructure\Documentation\Adapter\Scramble\OperationTransformer;

use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Header;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Config\Repository;

final readonly class DescribeAuthOperations implements OperationTransformer
{
    public function __construct(
        private Repository $config,
    ) {
    }

    /**
     * @throws \InvalidArgumentException if Auth configuration has an unexpected type
     */
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $routeName = $routeInfo->route->getName() ?? '';

        if (!str_starts_with($routeName, 'api.auth.')) {
            return;
        }

        $operation->setTags(['Auth']);
        $operation->addResponse($this->authError(status: 403, description: 'Untrusted request origin.'));
        $operation->addParameters([
            Parameter::make('Origin', 'header')
                ->required(true)
                ->description('The origin of the local API. The browser sends this header automatically.')
                ->setSchema(Schema::fromType(new StringType()->format('uri'))),
        ]);

        $cookie = $this->config->string('jwt-auth.refresh.cookie.name');

        if ('api.auth.login' === $routeName) {
            $this->describeLogin(operation: $operation);
        } else {
            $this->describeRefreshCookie(operation: $operation, cookie: $cookie, required: 'api.auth.refresh' === $routeName);
        }

        $response = 'api.auth.logout' === $routeName
            ? $this->logoutResponse()
            : $this->tokenResponse();
        $operation->addResponse($response->addHeader('Set-Cookie', new Header()
            ->setDescription('The '.$cookie.' HttpOnly refresh cookie.')
            ->setSchema(Schema::fromType(new StringType()))));
    }

    /**
     * @throws \InvalidArgumentException if Auth configuration has an unexpected type
     */
    private function describeLogin(Operation $operation): void
    {
        $identifier = $this->config->string('jwt-auth.credentials.identifier_field');
        $password = $this->config->string('jwt-auth.credentials.password_field');

        $credentials = new ObjectType();
        $credentials->addProperty($identifier, new StringType()->format('email'));
        $credentials->addProperty($password, new StringType()->format('password'));
        $credentials->setRequired([$identifier, $password]);

        $body = new RequestBodyObject();
        $body->required();
        $body->setContent('application/json', Schema::fromType($credentials));
        $operation->addRequestBodyObject($body);
        $operation->addResponse($this->authError(status: 401, description: 'Invalid credentials.'));
        $operation->addResponse($this->authError(status: 422, description: 'Invalid login payload.', validationErrors: true));
    }

    private function describeRefreshCookie(Operation $operation, string $cookie, bool $required): void
    {
        $operation->addParameters([
            Parameter::make($cookie, 'cookie')
                ->required($required)
                ->description('HttpOnly refresh cookie issued at login or refresh.')
                ->setSchema(Schema::fromType(new StringType())),
        ]);

        if ($required) {
            $operation->addResponse($this->authError(status: 401, description: 'Invalid refresh token.'));
        }
    }

    private function logoutResponse(): Response
    {
        return Response::make(204)->setDescription('Refresh session revoked and cookie cleared.');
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
            ->setContent('application/json', Schema::fromType($body));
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

        return Response::make($status)
            ->setDescription($description)
            ->setContent('application/json', Schema::fromType($body));
    }
}
