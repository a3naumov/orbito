<?php

declare(strict_types=1);

namespace Orbito\Core\User\Presentation\User\Http\V1\Controller;

use Illuminate\Http\Request;
use Orbito\Core\User\Application\User\UseCase\GetCurrentUser\GetCurrentUserHandler;
use Orbito\Core\User\Application\User\UseCase\GetCurrentUser\GetCurrentUserQuery;
use Orbito\Core\User\Application\User\UseCase\RegisterUser\RegisterUserHandler;
use Orbito\Core\User\Presentation\User\Http\V1\Request\RegisterUserRequest;
use Orbito\Core\User\Presentation\User\Http\V1\Resource\UserResource;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiExceptionResponder;
use Symfony\Component\HttpFoundation\Response;

final readonly class UserController
{
    public function __construct(
        private ApiExceptionResponder $errors,
    ) {
    }

    public function register(RegisterUserRequest $request, RegisterUserHandler $handler): Response
    {
        try {
            $user = $handler->handle(command: $request->command());

            return new UserResource($user)->response($request)->setStatusCode(Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function me(Request $request, GetCurrentUserHandler $handler): Response
    {
        try {
            $user = $handler->handle(query: new GetCurrentUserQuery());

            return new UserResource($user)->response($request);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }
}
