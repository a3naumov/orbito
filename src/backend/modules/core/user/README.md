# User

## Purpose

`orbito/core-user` registers users, manages their password hashes, and exposes their UUID and email through the backend API.

## Capabilities

- Register a user with a UUIDv7, a unique lowercase email, and a password at `POST /api/v1/users/register`.
- Read the current user's information at `GET /api/v1/users/me` with a valid access token.
- Look up active users and verify passwords through the application use cases. Integration packages access these capabilities through [`orbito/integration-user`](../../integration/user/README.md).

## Setup

1. Run `composer require orbito/core-user` from the backend root. Laravel discovers `UserServiceProvider` automatically.
2. Run `php bin/artisan migrate` to create the `users` table. The `password` column stores the password hash. In a disposable development database that already ran the original migration, run `php bin/artisan migrate:fresh` to rebuild the schema. This command drops every table in that database.
3. Follow [Auth setup](../auth/README.md) to use the current-user endpoint.

## Usage

Register a user with an email address and a password. The password must contain at least 8 characters and no more than 72 bytes, with no null bytes.

```sh
curl http://localhost/api/v1/users/register \
    --json '{"email":"alice@example.com","password":"a local example password"}'
```

The API returns `201 Created` with `data.id` and `data.email`. Invalid input returns `422 Unprocessable Entity`, and a duplicate normalized email returns `409 Conflict`. After registration, use the [Auth API](../auth/README.md) to sign in and get a token for `GET /api/v1/users/me`.
