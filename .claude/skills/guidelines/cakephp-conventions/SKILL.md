---
name: cakephp-conventions
description: This skill should be used when writing, reviewing or fixing idiomatic CakePHP 5 code outside the layer rules, "naming conventions", "migrations" (BaseMigration, change, up, down), Table setup (initialize, associations, behaviors, validationDefault, buildRules), Entity _accessible and accessors, Form and Mailer classes, routes and middleware order, PHPStan level 8 docblocks, or "deprecated APIs" in 5.x (FrozenTime, Query, group, newExpr), or when files match config/Migrations/**, config/routes.php, src/Application.php, src/Form/**, src/Mailer/**, phpstan.neon.
---

# CakePHP 5 Conventions

How to write idiomatic CakePHP 5 code: the names the framework expects, how a migration, a Table, an Entity, a Form, a Mailer and a route are shaped, what PHPStan level 8 asks of docblocks, and which APIs are deprecated. It covers everything except where code lives. For that, read `.claude/skills/guidelines/cakephp-mvc/SKILL.md` first: queries only in Table finders, thin controllers, a UseCase only for reused orchestration or side effects, pure `src/Domain`, never `*Service`. Nothing here overrides it.

Every rule applies to CakePHP 5.x and PHP 8.2+.

## Before Writing Any Code

1. **Read `composer.json`.** Confirm `cakephp/cakephp` is 5.x and note the minor version and the PHP floor. Some APIs below need 5.2 or 5.3 (`patch()`, `process()`, `TableContainer`). If `composer.json` is missing, ask.
2. **Look up signatures instead of guessing.** For any method, option key or behavior setting you are not sure of, query Context7: `/cakephp/docs` for the framework and `/cakephp/migrations` for migrations. Prefer it over fetching web pages.
3. **Read a file before editing it**, and note antipatterns (wrong base class, raw SQL, deprecated calls) before changing anything. Report them, then proceed.
4. **Use the project's command prefix** from `CLAUDE.md` (for example a container prefix) for `bin/cake`, `composer` and `phpunit`.

## Naming

CakePHP finds classes, tables and templates by convention. Follow it and no configuration is needed.

| Element | Convention | Example |
|---|---|---|
| Table class / DB table | `PascalCase` plural + `Table` / `snake_case` plural | `CustomersTable` / `customers` |
| Entity | `PascalCase` singular | `Customer` |
| Controller | `PascalCase` plural + `Controller` | `CustomersController` |
| Template | `templates/<Controller>/<action>.php` | `templates/Customers/index.php` |
| Foreign key | singular table + `_id` | `customer_id` |
| Join table | both plural, alphabetical | `articles_tags` |
| Finder | `find` + `PascalCase` | `findOwnedBy()`, called `find('ownedBy', userId: 5)` |

Use `Cake\Utility\Inflector` for any dynamic string conversion; do not hand-roll plural or case rules. Full table, including behaviors, components, helpers and `Inflector` calls: `references/naming.md`.

## Migrations

```php
<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateOrders extends BaseMigration
{
    public function change(): void
    {
        $this->table('orders')
            ->addColumn('customer_id', 'integer', ['null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'new'])
            ->addIndex(['customer_id'])
            ->addForeignKey('customer_id', 'customers', 'id', ['delete' => 'RESTRICT'])
            ->create();
    }
}
```

- Extend `Migrations\BaseMigration`, never `AbstractMigration`.
- Use `change()` when every operation is reversible; use `up()` and `down()` when it is not (data changes, drops, type changes).
- In `change()` finish with `create()` or `update()`, never `save()`.
- Set `'null' => false` explicitly unless null is intended.

Details, reversibility, indexes and foreign key names: `references/migrations.md`.

## Tables and Entities

A Table declares its table, associations, behaviors, validation and application rules; an Entity declares what can be mass-assigned and how fields read and write.

```php
<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Customer extends Entity
{
    /** @var array<string, bool> */
    protected array $_accessible = [
        'name' => true,
        'email' => true,
        '*' => false,
    ];
}
```

- `_accessible` is always explicit. Never `'*' => true`.
- Validation lives in `validationDefault()`; rules that need the database (unique, exists) live in `buildRules()`.
- Finders take typed named parameters, never `array $options`.
- Where a query or a business method goes is decided by `.claude/skills/guidelines/cakephp-mvc/SKILL.md`; this guideline covers only the shape of the class.

Initialize, associations, validators, rules, accessors, virtual fields and `DateTime` types: `references/tables-and-entities.md`.

## Forms and Mailers

Use `src/Form` for input that does not go through the ORM (contact, search, settings) and `src/Mailer` for every email. A Form validates like a Table (`validationDefault()`), does its work in `process()` (5.3+; `_execute()` before that) and delegates sending to a Mailer. Never build an email inline in a Form or a controller. See `references/forms-and-mailers.md`.

## Routes and Middleware

- End every scope with `$builder->fallbacks(DashedRoute::class)`.
- Put each prefix in its own `prefix()` block.
- Middleware order matters: error handler, assets, routing, body parser, CSRF, then your authentication middleware, if any.

See `references/routing-and-middleware.md`.

## PHPStan Level 8

Target level 8 with zero errors. Type arrays (`array<string, mixed>`), cast `get()` and nullable `first()` results with `@var`, declare `@property` for associations and `@mixin` for behaviors on the Table. Adding the CakePHP extension and a `composer check` entry is a recommendation the project applies; the kit installer never edits `composer.json`. See `references/phpstan.md`.

## Deprecated APIs

Never write the deprecated form: `FrozenTime` is `DateTime`, `FrozenDate` is `Date`, `Query` is `SelectQuery`, `order()` is `orderBy()`, `group()` is `groupBy()`, `newExpr()` is `expr()`, a multi-field `set([...])` is `patch([...])`, `isEmpty()` is `hasValue()`. The full table with the version each change landed in: `references/deprecated-apis.md`.

## Detailed Patterns

- **Naming**: `references/naming.md`
- **Migrations**: `references/migrations.md`
- **Model classes**: `references/tables-and-entities.md`
- **Forms and email**: `references/forms-and-mailers.md`
- **Routing and middleware**: `references/routing-and-middleware.md`
- **Static analysis**: `references/phpstan.md`
- **Deprecations**: `references/deprecated-apis.md`

## Non-Negotiable Rules

- Never extend `AbstractMigration`; extend `Migrations\BaseMigration`
- Never use `save()` inside `change()`; use `create()` or `update()`
- Never leave a column nullable by accident; state `'null'` explicitly
- Never set `'*' => true` in `_accessible`
- Never declare a finder with `array $options`; use typed named parameters
- Never pass an options array to `find()` or `get()`; use named arguments (`get($id, contain: [...])`)
- Never use `FrozenTime`, `FrozenDate`, `Query` as a finder type, `group()`, `order()` or `newExpr()`
- Never build or send an email outside a Mailer
- Never guess a signature; check Context7 or the docs for the installed version
- Never contradict `.claude/skills/guidelines/cakephp-mvc/SKILL.md`: queries, transactions and business rules stay in their layers
- Always read `composer.json` and a file's current content before changing it
- Always finish a change with the project's tests and, when installed, PHPStan

Parts adapted from cpierce/cakephp-claude-skill (MIT, Copyright (c) 2026 Chris Pierce).
