# Example module — reference blueprint

A **fully working** reference module that demonstrates every convention used in this
project. Copy it when starting a new module, or read it to recall how the pieces fit.
It is wired into the app and passes `make check` (Pint + PHPStan + Deptrac), so it
stays correct over time.

Domain used here: a trivial **Note** (title + body) — deliberately boring, so the
*structure* is what stands out, not the business logic.

---

## Directory map

```text
Example/
├── Domain/                         # business model
│   ├── Entity/Note.php              #   Doctrine entity (attributes); VOs at its API, named ctor + rename()
│   ├── ValueObject/NoteId.php       #   identity VO (generates + validates its own format)
│   ├── ValueObject/NoteTitle.php    #   VO guarding an invariant (1..120 chars)
│   └── Repository/
│       └── NoteRepositoryInterface.php   # WRITE port (owned by the domain)
│
├── Application/                    # use-cases / orchestration (no I/O, no SQL)
│   ├── Command/CreateNote/          #   WRITE side
│   │   ├── CreateNoteCommand.php     #     internal intent (private to the module)
│   │   └── CreateNoteHandler.php     #     build aggregate → save → dispatch event
│   ├── Query/                       #   READ side (CQRS)
│   │   ├── NoteReadRepositoryInterface.php  # READ port (a query concern, not a domain rule)
│   │   └── ListNotes/
│   │       ├── ListNotesQuery.php
│   │       └── ListNotesHandler.php  #     returns flat NoteView, no aggregates
│   ├── ExampleFacadeHandler.php      #   implements Contract\ExampleFacade (write)
│   └── NoteFinderHandler.php         #   implements Contract\NoteFinder (read)
│
├── Infrastructure/                 # adapters + framework glue (the outer ring)
│   ├── Persistence/
│   │   ├── InMemory/InMemoryNoteStore.php  # implements BOTH ports (demo); swap for Doctrine/SQL
│   │   └── Migrations/              #   this module's own migrations live here
│   └── Symfony/                     #   composition root: DI + routing config (auto-discovered)
│       ├── services.yaml            #     port→adapter + facade→impl bindings
│       └── routes.yaml              #     routes under /api/example
│
├── Presentation/                   # entry points
│   ├── Controller/NoteController.php       # HTTP: POST create, GET list
│   └── MessageHandler/WhenNoteCreated.php  # async: reacts to the NoteCreated event
│
└── Contract/                       # the ONLY thing other modules may import
    ├── ExampleFacade.php            #   public WRITE surface
    ├── NoteFinder.php               #   public READ surface (separate from write — CQRS)
    ├── DTO/CreateNoteInput.php       #   write input (primitives)
    ├── DTO/NoteView.php              #   read output (primitives/stdlib)
    └── Event/NoteCreated.php         #   public event for async subscribers
```

---

## The rules this module embodies

### 1. Dependency direction (DDD layers)

```text
Presentation ─┐
              ├─→ Application ─→ Domain ←─ Infrastructure
Contract  ────┘
```

Everything points inward, so the domain stays unit-testable without a network or HTTP.

> **The entity is a *pragmatic* Doctrine entity.** Mapping lives in attributes on `Note`
> itself (the only framework dependency in `Domain`) — no XML-in-Infrastructure ceremony.
> **Value Objects are kept** (`NoteId`, `NoteTitle`) because they earn their place: they
> validate once and make invalid state unrepresentable. They live at the entity's *API*
> (`create()`/`rename()` take VOs, getters return them) while the DB columns stay plain
> scalars — so we get VO safety without custom DBAL types or embeddables. Named constructor +
> `rename()` (no public setters) keep it from going anemic.

### 2. Where interfaces vs implementations live

- **Interface (port)** lives with whoever *needs* it:
  - write port `NoteRepositoryInterface` → **Domain** (persisting the aggregate is a domain need)
  - read port `NoteReadRepositoryInterface` → **Application** (reads bypass the domain; a query concern)
- **Implementation (adapter)** lives by what it *does*:
  - `InMemoryNoteStore` touches storage → **Infrastructure**
  - `ExampleFacadeHandler` / `NoteFinderHandler` are pure orchestration → **Application**

> Rule of thumb: *touches DB/queue/files/HTTP → Infrastructure; pure orchestration → Application.*

### 3. CQRS-lite (reads and writes are separate paths)

| | Write | Read |
|---|---|---|
| Entry | `CreateNoteCommand` → `CreateNoteHandler` | `ListNotesQuery` → `ListNotesHandler` |
| Goes through | the **aggregate** + write port (invariants) | a **read port**, straight to view DTOs |
| Model | `Note` entity | `NoteView` (flat) |
| Returns | new id | `list<NoteView>` |

The two never share a model. Handlers are invoked **directly** here (no command/query
bus) — that is CQRS-lite. Introduce separate buses later only if you need them.

### 4. The module talks to the outside only through `Contract/`

Other modules must import **only** from `Example\Contract\*` — never `Domain`,
`Application`, or `Infrastructure`. `make deptrac` fails the build otherwise.

---

## How another module talks to Example

```php
// SYNC write — inject the facade:
public function __construct(private ExampleFacade $example) {}
$id = $this->example->create(new CreateNoteInput('Title', 'Body'));

// SYNC read — inject the finder:
public function __construct(private NoteFinder $notes) {}
$recent = $this->notes->recent(10);          // list<NoteView>

// ASYNC react — a message handler in the OTHER module:
#[AsMessageHandler]
final class OnNoteCreated {
    public function __invoke(NoteCreated $event): void { /* ... */ }
}
```

Pick by need: **need an answer now → facade/finder; just reacting to a fact → event.**

---

## Migrations

This module owns its migrations under `Infrastructure/Persistence/Migrations/`
(registered per-module in `config/packages/doctrine_migrations.yaml`).

```bash
make migration m=Example        # empty migration into THIS module
make migration-diff m=Example   # diff from this module's ORM mapping
make migrate                    # apply all modules' migrations together
```

> `Note` is already a Doctrine entity (attributes), but persistence here is still the
> in-memory adapter. To make it real: enable this module's ORM mapping in
> `config/packages/doctrine.yaml`, replace `InMemoryNoteStore` with a Doctrine repository,
> then `make migration-diff m=Example` to generate the table migration.

---

## Try it

```bash
make up
curl -ksX POST https://localhost/api/example/notes \
     -H 'Content-Type: application/json' -d '{"title":"Hello","body":"World"}'
curl -ks https://localhost/api/example/notes | jq
```

(In-memory storage resets between requests — fine for a reference; a real adapter persists.)

---

## Submodules (when a module grows)

A big module may split its **own domain** into submodules — e.g. `Catalog/{Brand,Category,Product}`
sharing one `Catalog/Infrastructure`. Those are parts of **one** bounded context, so:

- they communicate with **direct domain calls**, *not* through `Contract/` (that ceremony
  is for crossing *module* boundaries, not internal ones);
- keep **dependency direction acyclic** (e.g. `Product → Category/Brand`, never the reverse) —
  optionally enforced with a softer Deptrac ruleset;
- reference each other by **id / value object**, not by reaching into another submodule's persistence.

`Contract/` stays the single public gate of the whole module — not an internal fence.
When a submodule grows its own lifecycle / consumers / release cadence, promote it to a
top-level `src/Modules/<Name>/` with its own Contract.

---

## Using this as a template

1. Copy `Example/` to `src/Modules/<YourModule>/`.
2. Replace `Example`/`Note` names (namespaces, classes, route prefix in `routes.yaml`).
3. Add a Deptrac layer pair (`<Module>Internal` / `<Module>Contract`) in `deptrac.yaml`.
4. `make check` — services and routes are auto-discovered via glob; no global edits needed.

To remove this reference module: delete the folder and its two `deptrac.yaml` layers.
