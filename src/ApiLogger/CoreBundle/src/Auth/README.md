# Auth

Who can sign in to the api-logger UI. Users live in the `auth_users` table; the UI
authenticates with a JWT sent as `Authorization: Bearer <token>`.

> SDK / ingest traffic does **not** use these users — it will authenticate with project keys.

## Creating users

| How | When |
|---|---|
| `API_LOGGER_ADMIN_EMAIL` + `API_LOGGER_ADMIN_PASSWORD` | First start. The entrypoint runs `api-logger:user:bootstrap`, which creates this user **only while the table is empty**; afterwards the values are ignored, so a changed password is never reset on restart. |
| `bin/console api-logger:user:create <email>` | Any time. Asks for the password twice (hidden). In scripts: `echo "$PASS" \| bin/console api-logger:user:create a@b.c -n` |
| `bin/console api-logger:user:change-password <email>` | Forgotten password. Old tokens stay valid until they expire. |
| `bin/console api-logger:user:list` | Who exists. |

Through Docker: `make console c="api-logger:user:create admin@example.com"`.
Dev: put the `API_LOGGER_ADMIN_*` values into `.env.local`. Prod: pass them as env vars
(`compose.prod.yaml` forwards them).

Emails are stored lower-cased (at most 180 characters); passwords need at least 8 characters
and at most 4096 bytes (the password hasher's limit).

## HTTP

```http
POST /api/auth/login
Content-Type: application/json

{"email": "admin@example.com", "password": "…"}
```

→ `200 {"token": "<jwt>"}`. Login is plain JSON (like an OAuth token endpoint); send
`Accept: application/json` to get errors as Problem Details (`application/problem+json`):

- `401` "Invalid credentials." — wrong password, unknown or malformed email (one answer for all);
- `422` + `violations` per field — a field is missing, blank or not a string (the password
  policy is deliberately not checked here: a short password is just `401`);
- `400` — an unknown field, or the body is not JSON; `415` — not `application/json`;
- `429` + `Retry-After` — more than 5 attempts per email+IP within a sliding minute
  (rate limiter `auth_login`); a successful login resets the counter.

`LoginProcessor` → `LoginHandler` does it all: no `json_login`, the `login` firewall is
`security: false`. Outdated hashes are rehashed on a successful login. Every attempt is logged
to the `auth` channel (`Login succeeded.` / `Login failed.` with `reason`).

Everything else is JSON:API (`Accept`/`Content-Type: application/vnd.api+json`) and needs
`Authorization: Bearer <jwt>`:

| Request | Answer |
|---|---|
| `GET /api/auth/me` | `200` the current user |

Users are not managed over HTTP: they come from `API_LOGGER_ADMIN_*` or the console commands
above. `/api/auth/users/{id}` exists only as the canonical URI of a `User` (`NotExposed`, answers
`404`), so JSON:API documents get a proper `id`.

```json
{"data": {"id": "1", "type": "User", "links": {"self": "/api/auth/users/1"},
          "attributes": {"email": "admin@example.com", "createdAt": "2026-12-01T15:14:57+00:00"}}}
```

Errors are `{"errors": [{"status", "title", "detail"}]}`; a missing or bad token answers `401`
with `WWW-Authenticate: Bearer`. Live docs: `/api/docs` (Swagger UI), `/api/docs.jsonopenapi`.

There is no logout endpoint: the client forgets the token. The token lives
`JWT_TOKEN_TTL` seconds (8 h by default) — there is no refresh token yet.

## Keys

The entrypoint generates the signing keys on first start
(`lexik:jwt:generate-keypair --skip-if-exists`):

- dev: into `config/jwt/` (gitignored, bind-mounted);
- prod: into `/data/jwt/` on the persisted `caddy_data` volume (`compose.prod.yaml`
  points `JWT_SECRET_KEY`/`JWT_PUBLIC_KEY` there), so a redeploy keeps everyone signed in.
  `config/jwt/*.pem` is in `.dockerignore` — dev keys never ship in an image.

In production set your own `JWT_PASSPHRASE`. Losing the volume means new keys, which
signs everybody out.

## Layout

```
Contract/       UserView — the public read shape
Domain/         User entity (auto-increment id), Email value object, WRITE repository port
Application/    CreateUser, ChangePassword, BootstrapAdmin, Login use cases; ports: PasswordHasherInterface,
                LoginRateLimiterInterface, TokenIssuerInterface;
                Query/ — READ port + ListUsers, GetUser (display only, return UserView)
Infrastructure/ Doctrine: UserRepository (write), UserReadRepository (read), migration;
                Symfony Security adapters
                (SecurityUser, UserProvider, PasswordHasher, LoginRateLimiter, TokenIssuer);
                security/lexik/rate-limiter config
Presentation/   console commands; Api/ — API Platform: Resource/ (UserResource: GET me,
                AuthToken: POST login), Input/LoginInput, State/ (CurrentUserProvider,
                LoginProcessor), JwtFailureResponder (401 from the JWT firewall as JSON:API)
```
