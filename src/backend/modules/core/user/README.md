# User

## Purpose

`orbito/core-user` registers users, manages their password hashes, and exposes their UUID and email through the backend API.

## Capabilities

- Register a user with a UUIDv7, a unique lowercase email, and a password at `POST /api/users/register`.
- Read the current user's information at `GET /api/users/me` with a valid access token. User looks up the account using the identity supplied by [Auth Integration](../../integration/auth/README.md).
- Set the current user's first and last names at `PATCH /api/users/me` with the same access token.
- Look up users and verify passwords through the application use cases. Integration packages access these capabilities through [`orbito/integration-user`](../../integration/user/README.md).

## Setup

1. Run `composer require orbito/core-user` from the backend root. Laravel discovers `UserServiceProvider` automatically.
2. Run `php bin/artisan migrate` to create the `users` table. The `password` column stores the password hash. In a disposable development database that already ran the original migration, run `php bin/artisan migrate:fresh` to rebuild the schema. This command drops every table in that database.
3. Follow [Auth setup](../auth/README.md) to use the current-user endpoint.

## Usage

Register a user with an email address and a password. The default policy requires at least 8 characters. Spaces and Unicode are allowed within the bcrypt limit of 72 bytes. Null bytes are rejected.

```sh
curl http://localhost/api/users/register \
    --json '{"email":"alice@example.com","password":"amber lanterns along the harbour"}'
```

The API returns `201 Created` with `data.id`, `data.email`, `data.first_name`, and `data.last_name`. Both names start as `null`. Invalid input returns `422 Unprocessable Entity`, and a duplicate normalized email returns `409 Conflict`. After registration, use the [Auth API](../auth/README.md) to sign in and get a token for `GET /api/users/me`.

Send both `first_name` and `last_name` to `PATCH /api/users/me`. Each name must contain 1 to 100 characters after trimming. The API returns the saved user in the same format as `GET /api/users/me`.

The registration use case enforces the password policy before hashing and saving the password. Change the policy in [config/user.php](config/user.php) under `user.password`. To add a strength rule, implement `PasswordRule` and register it with the container tag `user.password.rules.strength`. `PasswordRulesBuilder` assembles the tagged rules into groups. The policy reports all failures in the first group that fails.

| Setting | Default | Purpose |
| --- | --- | --- |
| `min_length` | `8` | Minimum number of characters. |
| `mixed_case` | `false` | Require uppercase and lowercase letters. |
| `numbers` | `false` | Require a numeric character. |
| `symbols` | `false` | Require a Unicode separator, symbol or punctuation character. |
| `uncompromised` | `true` | Reject passwords found in Have I Been Pwned. |

The breach check sends the first five characters of the password's SHA-1 hash to Have I Been Pwned. If the service times out after two seconds or returns an HTTP error, registration can proceed after the local checks pass. The policy applies when creating an account. [Pwned Passwords API](https://haveibeenpwned.com/API/v3#SearchingPwnedPasswordsByRange)
