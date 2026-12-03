# Auth Integration

## Purpose

`orbito/integration-auth` connects Core Auth to Core User through the public ports in `orbito/integration-user`.

## Capabilities

- Verify a user's credentials and return the authenticated UUID to Auth.
- Check whether a user is still active when Auth resolves an existing token.

## Setup

Run `composer install` from the backend root. Laravel discovers the provider and binds `Orbito\Core\Auth\Application\User\Contract\UserAuthenticator` to the integration adapter.

## Usage

Depend on `UserAuthenticator` from Auth. The adapter uses `UserCredentialVerifier` for login and `UserLookup` to check the user when resolving an access or refresh token. See the [Auth API](../../core/auth/README.md) for application setup and requests.
