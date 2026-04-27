---
name: module-new
description: Scaffold a new bounded-context module under Modules/ following the project's nwidart/laravel-modules conventions. Trigger when the user asks to "create a module", "add a new module", "scaffold Module X", or when MASTER_PLAN.md introduces a new module that hasn't been generated yet.
---

# Create a new module

This project uses `nwidart/laravel-modules` as a modular monolith. Each module owns its routes, controllers, services, models, migrations, factories, seeders, tests, and docs. Cross-module communication happens **only** via Events or explicit Service contracts — never direct model imports.

## Inputs you need

Before starting, confirm:
- **Module name** (PascalCase, singular, e.g. `Transaction`, `Forecast`)
- **One-line responsibility** (goes into module README + MASTER_PLAN.md)
- **Dependencies** (which other modules it consumes — Auth, Company, Transaction, etc.)
- **Public surface** (what Service contracts will it expose to other modules?)

If any of these are missing, ask the user before generating.

## Steps

### 1. Generate the module

```bash
make shell
php artisan module:make {ModuleName}
```

This creates `Modules/{ModuleName}/` with the standard scaffold. **Do not edit `module.json` to enable it manually** — the generator handles registration.

### 2. Enforce internal layout

The generator's default skeleton is too thin. Ensure every module has these directories — create them empty with a `.gitkeep` if missing:

```
Modules/{ModuleName}/
├── Config/
├── Console/
├── Database/{Migrations,Seeders,Factories}/
├── Entities/                  # Eloquent models live here, NOT in app/
├── Http/{Controllers,Requests,Resources,Middleware}/
├── Providers/
├── Routes/{api.php,web.php}
├── Services/                  # Business logic
│   └── Contracts/             # Public interfaces other modules may bind
├── Repositories/              # Optional, only if data access is non-trivial
├── Events/
├── Listeners/
├── Jobs/
├── Notifications/
├── Tests/{Feature,Unit}/
├── Resources/{lang/{uz,ru,en},views}/
└── module.json
```

### 3. Register the public Service contract

For every module that exposes behavior to other modules, create:

```php
// Modules/{ModuleName}/Services/Contracts/{ModuleName}Service.php
namespace Modules\{ModuleName}\Services\Contracts;

interface {ModuleName}Service
{
    // public methods other modules may call
}
```

And bind it in `Modules/{ModuleName}/Providers/{ModuleName}ServiceProvider.php`:

```php
public function register(): void
{
    parent::register();
    $this->app->bind(
        \Modules\{ModuleName}\Services\Contracts\{ModuleName}Service::class,
        \Modules\{ModuleName}\Services\{ModuleName}ServiceImpl::class,
    );
}
```

Other modules then **only** type-hint the contract — never the implementation, never the Eloquent model.

### 4. Add documentation

- Create `docs/modules/{ModuleName}.md` with sections: Purpose, Public Contracts, Events Emitted, Events Consumed, Database Tables, Key Decisions.
- Add a one-liner to the module table in `docs/MASTER_PLAN.md`.

### 5. Add a smoke test

Create `Modules/{ModuleName}/Tests/Feature/{ModuleName}SmokeTest.php` that asserts the module registered, the contract resolves from the container, and at least one route responds. This catches binding mistakes immediately.

### 6. Quality gate

Run before declaring done:

```bash
make stan       # PHPStan level 8 — must be clean
make pint       # formatting
make test       # full Pest suite — at minimum the smoke test must pass
```

## Gotchas

- **Models go in `Entities/`**, not `Models/` — `nwidart/laravel-modules` convention. Update factory `model` references accordingly.
- **Migrations are auto-discovered** from `Database/Migrations/` — do NOT also place them in `database/migrations/`.
- **Routes are not loaded automatically until the ServiceProvider's `boot()` calls `loadRoutesFrom`** — verify the generated provider does this.
- **Module names are case-sensitive** in URLs and namespaces. Stick to PascalCase singular.
- If two modules need the same data, the answer is **almost never** "share a model." It's "module B emits an Event, module A listens" or "module A exposes a Service contract."

## Don't do this

- Do NOT add a module by hand-creating folders. Use `php artisan module:make` so registration is correct.
- Do NOT import `\Modules\Foo\Entities\Bar` from inside `Modules\Baz\` — go through the contract.
- Do NOT create a "Shared" module as a dumping ground. Domain primitives that are truly cross-cutting (Money value object, currency formatter) belong in `app/Support/`, not in a module.
