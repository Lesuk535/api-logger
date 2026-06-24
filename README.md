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
#    https://localhost  (accept the self-signed TLS certificate)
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
| `make sh` | Interactive shell in the `php` container |
| `make cc` | Clear the Symfony cache |
| `make composer c="require foo/bar"` | Run Composer (files stay owned by you) |
| `make console c="debug:router"` | Run any `bin/console` command |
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
| `make check` | All checks together (lint-test + analyse + deptrac) |
| **Messaging** | — |
| `make worker` | Run the queue worker (for the Redis transport) |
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
