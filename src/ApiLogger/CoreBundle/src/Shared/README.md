# Shared module

The bottom of the stack: things that genuinely belong to no single business capability, yet
every capability needs. It follows the same layer rules as any other module — there is no
"misc" folder in this project, and nothing lives directly under the package's `src/`.

```text
Shared/
└── Contract/
    └── Exception/   # DomainError → ValidationFailed | NotFound | Conflict | AuthenticationFailed
                     # | RateLimited: base of every expected failure; extend a kind, never
                     # PHP's \DomainException / \InvalidArgumentException
```

Other layers (`Domain/`, `Application/`, `Infrastructure/`, `Presentation/`) appear here only
when two modules genuinely need the same thing — see below.

## The one rule that keeps it from turning into a junk drawer

**Shared may not depend on any other module.** Deptrac enforces it: every module is allowed to
reach `SharedContract`, while `SharedInternal` is allowed to reach nothing but its own contract.
The moment something here needs `Auth`, it is not shared — it belongs to that module.

Before adding anything, ask whether at least two modules would genuinely use it. If the answer
is "not yet", put it in the module that needs it now and move it here when the second one shows
up. A premature Shared is how modular projects quietly become a single tangled one.
