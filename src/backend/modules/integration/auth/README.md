# Auth Integration

## Purpose

`orbito/integration-auth` connects Core Auth to Core User for credential verification and authenticated identity.

## Capabilities

- Verify a user's credentials and return the authenticated UUID to Auth.
- Check whether a user still exists when Auth resolves an existing token.
- Supply the authenticated UUID to User through its `AuthenticatedUser` port.

## Setup

Run `composer install` from the backend root. Laravel discovers the provider and registers adapters for `UserAuthenticator` and `AuthenticatedUser`.

## Usage

Core Auth uses `UserAuthenticator` to verify credentials through `UserCredentialVerifier` and check the user through `UserLookup` when resolving an access or refresh token. See the [Auth API](../../core/auth/README.md) for application setup and requests.

The `AuthenticatedUser` adapter returns the UUID of the user authenticated by the JWT guard, or `null` when no user is authenticated. Modules looking up the current user consume the [User Integration port](../user/README.md).
