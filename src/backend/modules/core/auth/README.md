# Auth

## Purpose

`orbito/core-auth` authenticates users with `a3naumov/laravel-jwt`. Its account entity is linked to User by UUID. [Auth Integration](../../integration/auth/README.md) delegates password verification and active-user lookups to User.

## Capabilities

- `POST /api/v1/auth/login` verifies the user's credentials, returns a Bearer access token, and sets the `jwt_refresh` cookie.
- `POST /api/v1/auth/refresh` returns an access token and rotates the refresh cookie.
- `POST /api/v1/auth/logout` revokes the refresh session, clears the cookie, and returns `204`. Issued access tokens expire on their own.
- The JWT guard resolves the active user for requests to `/api` and routes under `/api/`. Registration, login, refresh, and logout are public endpoints.

## Setup

1. Run `composer install` from the backend root. Composer installs the JWT package from Packagist at the version recorded in `composer.lock`.
2. Run `php bin/artisan jwt-auth:generate-keypair` in the local backend container. RS256 uses the generated PEM files in `storage/app/private/jwt`, which is ignored by Git.
3. Set `APP_URL` to the browser-facing Caddy URL. Run `php bin/artisan migrate` in the backend environment to apply the User and refresh-session migrations.
4. The provider loads [the JWT guard](config/auth.php) and [JWT settings](config/jwt-auth.php) from this module. The refresh cookie is HttpOnly, SameSite=Lax and scoped to `/api/v1/auth`. It is Secure by default. The Docker development profile disables Secure for local HTTP.

For deployment, mount a persistent RSA key pair at paths readable by the backend process and set `JWT_AUTH_PRIVATE_KEY` and `JWT_AUTH_PUBLIC_KEY` to those paths inside the container. Set `JWT_AUTH_KEY_PASSPHRASE` if the private key is encrypted.

## Usage

Register through [User](../user/README.md), then log in using the same email and password.

```sh
origin=http://localhost

curl "$origin/api/v1/auth/login" \
    --header "Origin: $origin" \
    --json '{"email":"alice@example.com","password":"a local example password"}'
```

Read `access_token` from the JSON response and send it as `Authorization: Bearer <access_token>` on `GET /api/v1/users/me`. Login, refresh, and logout require an `Origin` matching `APP_URL`. Use the same site for browser requests or send the header explicitly with tools like curl. Send the latest cookie with each refresh or logout request.

Run the feature tests in the backend environment with `composer test -- modules/core/auth/tests/Feature`. They use the same PostgreSQL test setup as the rest of the backend suite.

To make a specific API route public, add `->withoutMiddleware('auth:jwt')` to its route definition. Laravel preserves the exclusion when you cache the routes.
