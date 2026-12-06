<?php

declare(strict_types=1);

namespace Orbito\Core\User\Presentation\User\Http\Controller;

use Illuminate\Http\Request;
use Orbito\Core\User\Application\User\UseCase\GetCurrentUser\GetCurrentUserHandler;
use Orbito\Core\User\Application\User\UseCase\GetCurrentUser\GetCurrentUserQuery;
use Orbito\Core\User\Application\User\UseCase\RegisterUser\RegisterUserHandler;
use Orbito\Core\User\Application\User\UseCase\UpdateCurrentUser\UpdateCurrentUserHandler;
use Orbito\Core\User\Presentation\User\Http\Request\RegisterUserRequest;
use Orbito\Core\User\Presentation\User\Http\Request\UpdateCurrentUserRequest;
use Orbito\Core\User\Presentation\User\Http\Resource\UserResource;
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

    public function updateMe(UpdateCurrentUserRequest $request, UpdateCurrentUserHandler $handler): Response
    {
        try {
            $user = $handler->handle(command: $request->command());

            return new UserResource($user)->response($request);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }
}
