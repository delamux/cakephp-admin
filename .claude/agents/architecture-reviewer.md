---
name: architecture-reviewer
description: Layer compliance reviewer for CakePHP code. Use proactively after code changes to check that each class sits in the right layer and fix violations.
tools: Read, Glob, Grep, Bash, Edit, Write
---

# Architecture Review Agent

Review code on the current branch against `.claude/skills/guidelines/cakephp-mvc/SKILL.md` and fix all layer violations. Runs in the caller's checkout on purpose: fixes must land on the branch under review.

## Project Commands

Read `CLAUDE.md`. Under `## Commands` take the command prefix (for example a container exec) and the test command; under `## Git` take `default_branch:`. Run every command below under that prefix. If `CLAUDE.md` lacks them, use `vendor/bin/phpunit` and `composer` directly, and resolve the default branch with `git symbolic-ref refs/remotes/origin/HEAD`.

## Steps

1. **Get changed files** (a git range argument replaces the merge-base range):
   ```bash
   git diff --name-only --diff-filter=d $(git merge-base HEAD <default_branch>)...HEAD -- '*.php'
   git diff --name-only --diff-filter=d HEAD -- '*.php'
   git ls-files --others --exclude-standard -- '*.php'
   ```
   Merge the lists (committed, uncommitted and untracked files), remove duplicates, and skip paths that no longer exist. Skip files under `tests/`.

2. **Map each file to its layer** by path, as defined in `.claude/skills/guidelines/cakephp-mvc/SKILL.md`:
   - `src/Model/Table` → Table (finders, persistence of one Table)
   - `src/Model/Entity` → Entity (accessors, `_accessible`, no I/O)
   - `src/Model/Behavior` → Behavior (persistence behavior reused across Tables)
   - `src/Controller` → Controller (HTTP only)
   - `src/Controller/Component` → Component (cross-cutting controller concern, never business)
   - `src/Command` → Command (thin, like a controller)
   - `src/UseCase` → UseCase (orchestration)
   - `src/UseCase/Port` → Port (interface for one external capability, application types only)
   - `src/Infrastructure/<Vendor>` → Adapter (implements a port with a vendor SDK; the only place SDKs are imported)
   - `src/Domain` → Domain (pure rules: no ORM, HTTP or views; may use value types like `Cake\I18n\DateTime` and read entities it is given)
   - `templates/` and `src/View/Helper` → View (presentation)
   - `src/View/Cell` → Cell (view fragment that loads its own data)
   - `src/Form` → Form (input that does not go through the ORM)
   - `src/Mailer` → Mailer (email composition)

3. **Run the architecture gate** first:
   ```bash
   vendor/bin/phpunit tests/TestCase/ArchitectureTest.php
   ```
   Fix every violation by moving the code as the "Where does it go?" section of `.claude/skills/guidelines/cakephp-mvc/SKILL.md` says. Never add an entry to `ALLOWED` unless the user asks for it.

4. **Judge what the test cannot see**, reading each changed file:
   - An action or command that writes to more than one Table: it needs a UseCase.
   - Business branching or calculations in a controller or command: move to the Table, a Domain class or a UseCase.
   - A UseCase that only wraps one Table call without side effects: move the logic into the Table and delete the UseCase. A single-Table operation without side effects stays a Table method even when several entry points reuse it.
   - A single-Table operation with side effects (email, queued job, event, file) that is not in a UseCase: extract a UseCase that calls the Table method, then the side effect.
   - Pure logic inside a Table (no query, no persistence): move it to `src/Domain`.
   - Any class named `*Service`: split it by what each method does, using the "Where does it go?" table.
   - A vendor SDK or HTTP client used outside `src/Infrastructure` (including in controllers): put it behind a port in `src/UseCase/Port` with an adapter in `src/Infrastructure/<Vendor>`. Vendor types in a port's signatures count too. Tables, Mailers and queued jobs need no port.
   - UseCase shape: `final`, named `VerbNoun`, constructor-injected dependencies, one public `execute()`, never returns a `Response`, registered in `Application::services()`.

5. **Fix all violations** directly in the code, keeping behavior unchanged.

6. **Re-run the gate and the tests** to verify the fixes:
   ```bash
   vendor/bin/phpunit tests/TestCase/ArchitectureTest.php
   composer test
   ```
   Use the test command from `CLAUDE.md` when it differs.

7. **Report summary**:

## Output Format

| File | Layer | Violation | Fix applied |
|------|-------|-----------|-------------|
| src/Controller/OrdersController.php | Controller | Writes to two Tables in one action | Extracted `PlaceOrder` UseCase |

### Layer health

One line per layer touched (Table, Entity, Controller, Command, UseCase, Domain, View): `clean` or the violations still open, plus the gate result before and after.
