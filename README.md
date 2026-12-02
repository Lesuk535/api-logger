# api-logger

A **modular-monolith** API built with **Symfony 8.1** running on **FrankenPHP/Caddy** inside Docker.
Each business capability lives in its own module under `src/Modules/`, with explicit boundaries
enforced by [Deptrac](https://github.com/deptrac/deptrac).

Everything — running the app, Composer, migrations, linters — goes through `docker compose`,
wrapped in a `Makefile`. You don't need PHP, Composer or a database installed on your host.

---

## Requirements

- [Docker](https://docs.docker.com/get-docker/) with Compose v2.10+
- `make`
- Git

That's it. No host-side PHP/Composer/Postgres.

---

## Quick start

```bash
# 1. Clone
git clone <repo-url> api-logger && cd api-logger

# 2. Build the images (first time, or after Dockerfile changes)
make build

# 3. Start the stack (FrankenPHP + Postgres)
make up

# 4. Apply database migrations
make migrate

# 5. Open the app
#    UI (Vite, hot reload): http://localhost:5173
#    API:                   https://localhost/api/docs  (accept the self-signed TLS certificate)
```

Stop everything with `make down`.

> **Note on file ownership.** The dev container runs as **your host user** (its UID/GID come from
> `UID`/`GID` in `.env`). Files created inside the container — by Composer, recipes, `make migration`, etc. —
> are owned by you, not `root`. No `sudo`, no permission dance.

### Port already in use?

By default the app binds host ports `80`/`443`. If they're taken, override them:

```bash
HTTP_PORT=8080 HTTPS_PORT=8443 HTTP3_PORT=8443 make up
# → https://localhost:8443

UI_PORT=5174 make up
# → http://localhost:5174
```

(Or set these in an uncommitted `.env.local`.)

---

## Make commands

Run `make` (or `make help`) to see them all.

| Command | What it does |
|---|---|
| `make up` | Start the stack (serves the app) |
| `make down` | Stop the stack |
| `make build` | Rebuild the Docker images |
| `make logs` | Follow the app logs (stderr; one Monolog channel per module, JSON in prod) |
| `make sh` | Interactive shell in the `php` container |
| `make cc` | Clear the Symfony cache |
| `make composer c="require foo/bar"` | Run Composer (files stay owned by you) |
| `make console c="debug:router"` | Run any `bin/console` command |
| `make npm c="install foo"` | Run npm in `frontend/` (the `frontend` container) |
| **Migrations** | — |
| `make migrate` | Apply all migrations (from every module) |
| `make migrate-status` | Show migration status |
| `make migration m=Logging` | Generate an **empty** migration into module `Logging` |
| `make migration-diff m=Logging` | Generate a **schema diff** migration into module `Logging` |
| **Quality** | — |
| `make lint` | Fix code style (Pint) |
| `make lint-test` | Check code style without changing files |
| `make analyse` | Static analysis (PHPStan) |
| `make deptrac` | Check module boundaries (Deptrac) |
| `make api-types` | UI: regenerate the API types from the OpenAPI docs |
| `make front-check` | UI: API types up to date, type-check, oxlint, Prettier |
| `make front-test` | UI: Vitest |
| `make check` | All checks together (lint-test + analyse + deptrac + front-check) |
| **Misc** | — |
| `make fix-perms` | Emergency `chown` for root files created outside this Makefile |

---

## Project layout

```text
src/Modules/<Module>/
├── Domain/          # pure business logic (no framework): entities, value objects, repository ports
├── Application/     # use-cases (commands/queries + handlers), facade implementations
├── Infrastructure/  # adapters (repository impls, Persistence/Migrations/) + Symfony/ DI & routing config
├── Presentation/    # entry points: HTTP controllers, message handlers
└── Contract/        # the ONLY public surface other modules may import (facades, DTOs, events)
```

### Module boundaries

- Modules talk to each other **only through `Contract/`** — a synchronous facade or an async event.
- Internal layers (`Domain`/`Application`/`Infrastructure`/`Presentation`) are private to the module.
- `make deptrac` fails the build if anything reaches across a boundary.

### Migrations live inside modules

Each module owns its migrations under `src/Modules/<Module>/Infrastructure/Persistence/Migrations/`
(configured in `config/packages/doctrine_migrations.yaml`). `make migrate` applies them all together;
`make migration*` puts new ones in the module you name.

### UI

`frontend/` is the admin UI: a React SPA (Vite, Tailwind CSS v4, TanStack Query) built from the
[TailAdmin](https://github.com/TailAdmin/free-react-tailwind-admin-dashboard) free template (MIT,
`frontend/LICENSE.tailadmin.md`). Conventions: `.claude/skills/frontend-conventions/SKILL.md`.

```text
frontend/src/
├── app/            # entry, routes, providers
├── features/<x>/   # UI modules (auth, …): api.ts, hooks.ts, pages/, index.ts
├── layouts/        # page frames
├── lib/api/        # openapi-fetch client + schema.d.ts generated from the OpenAPI docs
└── components/ui/  # TailAdmin components, unchanged
```

Like Deptrac on the backend, oxlint enforces the boundaries: a feature is imported only through its
`index.ts`, shared code never imports features.

- **Dev:** the `frontend` service runs Vite on `http://localhost:5173` (`UI_PORT`) and proxies `/api`
  to the `php` service, so the UI and the API share one origin (no CORS). `node_modules` lives in a
  Docker volume: run npm through `make npm c="…"`. For the IDE (PhpStorm resolves imports and types
  from `frontend/node_modules`) also run `npm ci` in `frontend/` on the host, Node 26; repeat it after
  `package-lock.json` changes. The two installs never mix: the container mounts its volume over it.
- **API types:** `make api-types` regenerates `src/lib/api/schema.d.ts` from the OpenAPI docs; run it
  in the same commit as an API change (`make front-check` fails while it is stale).
- **Prod:** the image builds the UI (`frontend_build` stage) into `public/`; Caddy serves it and
  answers every non-file path outside `/api` with `index.html` (see the `@ui` rewrite in
  `frankenphp/Caddyfile`).
- **Auth:** `POST /api/auth/login` → JWT; "Keep me logged in" keeps it in `localStorage`, otherwise
  in `sessionStorage`. A `401` for the stored token signs the user out.

---

## Typical workflow

```bash
make up                              # start
make composer c="require some/pkg"   # add a dependency
make migration-diff m=Logging        # create a migration after changing a module's entities
make migrate                         # apply it
make check                           # lint + static analysis + boundaries before committing
```

---

## Under the hood

This project is based on [dunglas/symfony-docker](https://github.com/dunglas/symfony-docker).
For deeper Docker/FrankenPHP topics (Xdebug, TLS, production build, workers, etc.) see the [`docs/`](docs/) folder.
