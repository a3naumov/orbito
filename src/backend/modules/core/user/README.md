# User

## Purpose

`orbito/core-user` creates users and returns the current user's UUID and email through the backend API.

## Capabilities

- Create a user with a UUIDv7 and a unique, lowercase email at `POST /api/v1/users`.
- Read the current user's information at `GET /api/v1/users/me` using the UUID supplied by User State.
- Look up active users by UUID through the `GetUser` application use case. Integration packages can use the public port from [`orbito/integration-user`](../../integration/user/README.md).

## Setup

1. Run `composer require orbito/core-user` from the backend root. Laravel discovers `UserServiceProvider` automatically.
2. Run `php bin/artisan migrate` to create the `users` table.
3. Set `id_header` in the backend application's `config/user.php` to change the default `X-User-Id` header.

## Usage

Create a user by passing an email address.

```sh
curl --request POST http://localhost/api/v1/users \
    --header 'Content-Type: application/json' \
    --data '{"email":"alice@example.com"}'
```

The API returns `201 Created` with `data.id` and `data.email`. Send the returned UUID in the `X-User-Id` header on `GET /api/v1/users/me`. The header is the temporary source for User State. Creating another user with the same normalized email returns `409 Conflict`.
