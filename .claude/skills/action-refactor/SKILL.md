---
name: action-refactor
description: "Refactor code, tests, templates, or rename following design principles after a green test. Triggers: 'refactor', 'rename', 'clean up code'."
argument-hint: "[code | tests | templates | rename]"
allowed-tools: Read, Write, Edit, Glob, Grep, Bash
---

# Refactor

Apply design standards and refactoring rules to code.

## Rules for every mode

- Green → refactor → green. Run the project's test command (`## Commands` in `CLAUDE.md`, usually `composer test`) before the first change and after each one. Never refactor on red.
- One refactoring per commit, so each step can be reviewed and reverted on its own.
- Behavior stays identical. A change that needs a new or changed test is not a refactoring; stop and switch to `/action-tdd`.

## Usage

```
/action-refactor              → Refactor production code (default)
/action-refactor code         → Refactor production code
/action-refactor tests        → Refactor test files
/action-refactor templates    → Refactor templates, elements, cells and helpers
/action-refactor rename       → Rename the last artifact
```

## Mode: Code (default)

Apply `.claude/skills/guidelines/design-principles/SKILL.md`:
- Naming standards (pronounceable, concrete, self-explanatory)
- Function design (SRP, arity, guard clauses, CQS)
- Classes/modules design (encapsulation, composition, rich models)

Decide where each piece of logic belongs with the `## Where does it go?` section of `.claude/skills/guidelines/cakephp-mvc/SKILL.md`:
- Query logic in a controller, use case or template → a custom finder on the Table
- One Table without side effects, including its own transaction → a method on that Table, even when reused
- Writes to several Tables, or has side effects → a UseCase (reading from several Tables through finders in a controller is fine); a save followed by an email, queued job, event or file is a UseCase even on one Table. Criteria: "When a UseCase is justified" in `.claude/skills/guidelines/cakephp-mvc/SKILL.md`
- Pure rules with no ORM, HTTP or views → `src/Domain`
- Controllers only translate the request into a call to a finder, a Table method or a UseCase, and the result into a response
- Never introduce a `*Service` class; name the class after what it does

Steps:
1. Review the code against `.claude/skills/guidelines/design-principles/SKILL.md` and `.claude/skills/guidelines/cakephp-mvc/SKILL.md`
2. Apply one improvement
3. Run tests, commit, repeat

## Mode: Tests

Apply `.claude/skills/guidelines/testing-standards/SKILL.md`:
- Business-oriented test names (domain language, not technical verbs)
- AAA structure (Arrange-Act-Assert) with blank lines between sections
- Remove TODO lists after implementation is complete
- FIRST principles

Steps:
1. Review tests against `.claude/skills/guidelines/testing-standards/SKILL.md`
2. Apply one improvement
3. Run tests to verify nothing breaks, commit, repeat

## Mode: Templates

Apply `.claude/skills/guidelines/template-patterns/SKILL.md` to the current template, element, cell or helper:
- Thin templates: no queries, no business rules; move logic to a helper, cell or the controller's view variables
- Forms built with the FormHelper
- Every value escaped; raw output only where deliberate
- Destructive actions as POST links with confirmation
- DRY: view code repeated in a second place is extracted (markup → element, formatting → helper method, self-loading fragment → cell, form wrappers → FormHelper templates) and every copy replaced by the call
- Visible text translated

Steps:
1. Review the template against `.claude/skills/guidelines/template-patterns/SKILL.md`
2. Apply one improvement
3. Run tests (and the template check if the project has one), commit, repeat

## Mode: Rename

Rename the last artifact following naming standards from `.claude/skills/guidelines/design-principles/SKILL.md` and `.claude/skills/guidelines/cakephp-conventions/SKILL.md`:
- Self-explanatory, pronounceable, concrete, expresses the intention
- CakePHP naming stays consistent: `ArticlesTable` / `Article` entity / `ArticlesController` / `templates/Articles/` move together
- Rename the file and class together, then update namespaces, `use` statements, associations, routes, template directories, test classes and fixtures

Steps:
1. Identify the artifact to rename
2. Apply naming standards
3. Update all references (search for the old name across `src/`, `templates/`, `config/`, `tests/`)
4. Clear the cache with `bin/cake cache clear_all` if class or template lookups still resolve the old name
5. Run tests to verify nothing breaks
