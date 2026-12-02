# api-logger/core-bundle

The product itself, packaged so it can be installed with `composer require`. The repository
root stays an ordinary Symfony application — it is the dev stand that boots this package.

## Why a package

A module under `src/Modules` is found by globs in `config/services.yaml`, `config/routes.yaml`
and `src/Kernel.php`. None of those globs reach `vendor/`, so anything meant to be distributed
has to carry its own wiring. That is exactly what a bundle is:

| Concern | Application module | This package |
|---|---|---|
| Services | glob in `config/services.yaml` | `config/services.yaml`, imported by `loadExtension()` |
| Config of other bundles | edit `config/packages/*` | `prependExtension()` |
| Autoload | `App\` → `src/` | own `composer.json`, `ApiLogger\Core\` → `src/` |
| Install | already there | `composer require` + one line in `bundles.php` |

## Layout

```text
src/ApiLogger/CoreBundle/
├── composer.json                 # api-logger/core-bundle
├── config/
│   ├── services.yaml             # wiring; imported by the bundle class
│   └── routes.yaml               # routes of every module here; imported by the app
└── src/
    ├── ApiLoggerCoreBundle.php   # composition root — the only class outside a module
    ├── Shared/                   # cross-cutting module; depends on nothing (see its README)
    └── Auth/                     # a module: Domain / Application / Contract / Infrastructure / Presentation
```

Every class belongs to a module — CLI commands included, as entry points under
`<Module>/Presentation/Console/`. Modules keep the structure documented in [MODULAR-ARCHITECTURE.md](../../../MODULAR-ARCHITECTURE.md);
they are directories inside one package, not packages of their own. Split a module out only when
it is installed selectively, versioned separately, or written by someone else — that is what the
future plugin packages are for.

## Local development

The root `composer.json` declares a path repository, so the package is symlinked into
`vendor/api-logger/core-bundle`. Edits under `src/ApiLogger/` take effect immediately; no publishing
step is involved.

Smoke test that the wiring is alive:

```bash
make console c=api-logger:user:list
```

## Adding a module

1. Create `src/<Module>/` with the usual layers — `src/Auth/` is the reference.
2. Services: the PSR-4 block in `config/services.yaml` covers them, and the glob above it
   picks up the module's own `Infrastructure/Symfony/services.yaml`.
3. Routes: HTTP API operations are API Platform resources in `Presentation/Api/Resource`
   (found automatically). A plain controller (e.g. SDK ingest) goes with
   `Infrastructure/Symfony/routes.yaml` in the module; `config/routes.yaml` globs it. A bundle cannot register routes on its own, so the application imports that one
   file via `@ApiLoggerCoreBundle/config/routes.yaml` — a single line, once.
4. ORM mapping and migration path: add them in `prependExtension()`, next to Auth's.
   Generate migrations with `make migration m=<Module>`.
