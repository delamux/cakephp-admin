# CLAUDE.md

## Product

Admin panel skeleton for kick-starting CakePHP projects. Developers clone it as the base of a new back office; its users are the administrators and staff who sign in to it.

Main areas: accounts (sign-in, sign-up, invitations, active sessions), database-backed roles and permissions (action × role matrix, change history), two-step verification and passkeys, account activity, background job queue, dashboard and reports, emails and PDF. Docs: `docs/en/`, plan and status: `ROADMAP.md`.

## Stack

- CakePHP 5.4, PHP >= 8.5
- PostgreSQL 18 (Docker); test database `cakephp_admin_test`
- Frontend: `delamux/cakephp-basecoat-theme` (Tailwind v4 + basecoat-css), htmx 2, Chart.js
- Authentication: `cakedc/users` (fork) with TOTP 2FA and WebAuthn passkeys; RBAC permissions stored in the database
- Queue: `dereuromark/cakephp-queue` (the `worker` container runs `bin/cake queue run`)
- Other plugins: `friendsofcake/search`, `friendsofcake/cakepdf` (dompdf), `josegonzalez/cakephp-upload`, `cakephp/migrations`
- Dev environment: Docker Compose (`compose.yaml`: nginx, PHP-FPM, worker, Postgres, Mailpit)

## Library documentation

Use Context7 for library documentation instead of memory:

- CakePHP: `/cakephp/docs`
- Migrations: `/cakephp/migrations`
- OpenSpec: `/fission-ai/openspec`
- CakeDC Users: `/cakedc/users`
- htmx: `/bigskysoftware/htmx`

## Commands

Agents read `## Commands`, hooks read `.claude/hooks/kit.env` and OpenSpec reads the `Commands` in `openspec/config.yaml`: keep the same prefix in all three. Keep this section accurate.

```
Prefix: docker compose exec -T app
Gate: composer check
Tests: vendor/bin/phpunit
Code style: vendor/bin/phpcs
Static analysis: vendor/bin/phpstan analyse
CS fix: vendor/bin/phpcbf
Console: bin/cake
```

PHP runs only in the `app` container (`docker compose up -d` first): prefix every command, e.g. `docker compose exec -T app composer check`. The host PHP is not usable.

## App URL

http://localhost:8080

## Git

- default_branch: main
- pr_flow: off

`pr_flow: on` lets the archive step push, open a pull request and merge. With `off`, work stays committed on the feature branch.

## Development Workflow

Follow the XP methodology in `guidelines/xp-tdd-practices`. Work happens through OpenSpec changes:

1. `/openspec-explore` (optional) to think the change through, then `/openspec-propose <change>` to draft proposal, specs, design and tasks.
2. `/openspec-apply-change` to implement the tasks with TDD, inside-out: Domain, Table, UseCase, Controller, Template.
3. Run the task reviews: `/task-code-review`, `/task-architecture-review`, `/task-testing-review`, `/task-template-review` (only when templates changed), plus `/task-qa` and `/task-ux-review` for UI changes.
4. `/task-validate` must be green: phpcs, PHPStan and the tests.
5. `/openspec-archive-change` to merge the specs and archive the change.

Newer OpenSpec releases may also expose these as `/opsx:<name>` commands; use whichever your installed version generated.

When working in a git worktree, run `/worktree-setup` right after creating it.

## Architecture Layers

- Domain: no ORM, HTTP or views; may use value types like `Cake\I18n\DateTime` and read entities it is given.
- Table: all queries, validation, rules, persistence.
- Entity: state and behaviour of one record (no queries).
- UseCase: only for (a) reused orchestration (several steps, several Tables, or side effects) or (b) several Tables with side effects (including a cross-Table transaction); a save followed by an email, queued job, event or file is a UseCase even on one Table. A single-Table operation without side effects stays a Table method, even when reused.
- Port: an interface for one external capability in `src/UseCase/Port/`, named `<Capability>Port` (`ImageUploadPort`), speaking the application's types, never the vendor's.
- Infrastructure: adapters in `src/Infrastructure/<Vendor>/`, named `<Vendor><Capability>Adapter` (`S3ImageUploadAdapter`), bound in `Application::services()`; the only place a vendor SDK is imported. Tables, Mailers and queued jobs get no port.
- Controller: thin, HTTP only. It may declare `contain` and a `limit:` on `find('list')`.
- Template: presentation only, and DRY: repeated markup is an element, repeated formatting a helper method, a self-loading fragment a cell.
- Never `*Service` classes. `ArchitectureTest` enforces the layers.

Full rules: `.claude/skills/guidelines/cakephp-mvc/SKILL.md`.

## Available Skills

### Guidelines

Project knowledge lives under `.claude/skills/guidelines/<name>/SKILL.md` (with `references/` beside it). They sit one level below the skill roots Claude Code scans, so they are not in the auto-loaded list. Read the file when a practice above points at it:

- `guidelines/cakephp-mvc` — Layers, finders, controllers, UseCases, Domain, where each piece goes
- `guidelines/cakephp-conventions` — Naming, migrations, tables and entities, forms and mailers, routing, PHPStan, deprecated APIs
- `guidelines/design-principles` — Naming, functions, classes, error handling
- `guidelines/testing-standards` — Test types per layer, naming, structure, mocks policy
- `guidelines/xp-tdd-practices` — TDD cycle, TPP, inside-out
- `guidelines/template-patterns` — Templates, elements, cells, helpers
- `guidelines/git-strategy` — Feature branching, conventional commits, TDD commit discipline

### UI / UX

- `/ui-ux-patterns` — Page anatomy, forms, tables, empty states. Load it before building or reshaping a screen.

### Actions (interactive practices)

- `/action-tdd` — Enforce the TDD cycle or TPP when it is being skipped
- `/action-refactor` — Refactor code, tests, templates or rename after a green test
- `/worktree-setup` — Wire up a freshly created git worktree

### Tasks (subagent reviews)

- `/task-validate` — Run the gate (agent `project-validator`)
- `/task-code-review` — Review code against design principles and CakePHP conventions (agent `code-reviewer`)
- `/task-architecture-review` — Review layer compliance (agent `architecture-reviewer`)
- `/task-testing-review` — Review test quality and coverage (agent `tests-reviewer`)
- `/task-template-review` — Review templates, elements, cells and helpers (agent `template-reviewer`)
- `/task-ux-review` — Visual UX review with Playwright (agent `ux-reviewer`)
- `/task-qa` — Functional QA against a spec with Playwright (agent `qa-tester`)

The agents live in `.claude/agents/`.

### OpenSpec

Generated by `openspec init --tools claude`: `openspec-propose`, `openspec-explore`, `openspec-apply-change`, `openspec-archive-change`, `openspec-sync-specs`, `openspec-update-change`, invoked as `/openspec-<name>`. They are not part of this kit; kit-specific behavior for apply and archive lives in `openspec/config.yaml`.

## Non-Negotiable Rules

- No `*Service` classes. Use the Table, or a UseCase when it earns its place.
- Queries only in Table finders and methods, never in controllers, templates or UseCases.
- Controllers stay thin.
- TDD: every behavior starts with a failing test.
- DRY: knowledge lives in one place. No copy-pasted template code; use elements, helpers and cells (`guidelines/template-patterns`).
- `/task-validate` green (phpcs, PHPStan, tests) before archiving or merging.
- `ArchitectureTest` is never weakened. Legacy exceptions go in `ALLOWED` with a written reason.
