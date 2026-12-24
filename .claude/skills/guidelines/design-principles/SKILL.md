---
name: design-principles
description: This skill should be used when writing or reviewing PHP code, refactoring, or when the user asks about "naming", "functions", "classes", "comments", "error handling", "nullable return", "exceptions", "DRY", "duplication" or "code design".
---

# Design Principles

Code design standards for a CakePHP 5 application (PHP 8.2+): naming, functions, classes, comments and error handling. Where code belongs (Table, controller, UseCase, Domain) is decided in `.claude/skills/guidelines/cakephp-mvc/SKILL.md`; framework naming and PHPStan are in `.claude/skills/guidelines/cakephp-conventions/SKILL.md`. This guideline does not repeat them.

## Naming

- Pronounceable in English, no technical abbreviations
- Avoid redundant prefixes/suffixes (`Interface`, `Impl`, `Abstract`, `Base` unless Cake itself requires it)
- Concrete names; avoid catch-all words (helper, util, manager, handler, `*Service`). A View helper in `src/View/Helper` is named `*Helper` because CakePHP requires it; that is not a catch-all
- Name a class by what it does: `PlaceOrder`, `PaymentCalculator`, `InvoiceNumberGenerator`
- No type information in names; the IDE and PHPStan show it
- One concept, one name; no aliases or synonyms
- Combine well with grammar: `isPaidInvoice()`, `sumOfNumbersIn($expression)`
- Prefer "not" in the name over the negation operator
- Distinguish nouns (classes) from verbs (methods)
- Framework-mandated suffixes are always allowed: Controller, Component, Table, Entity, Behavior, Helper (View helpers), Cell, Form, Mailer, Command, Fixture, Test. Beyond those: Factory, Mapper and Calculator-style role nouns; never `Service`
- Constants and enum cases follow the project's PSR-12 style (`UPPER_SNAKE` constants, `PascalCase` cases)
- Never use an underscore prefix for private members (Cake's `_accessible` and `_getName()` accessors are framework hooks, not a style to copy)
- Prefer backed enums over magic strings for fixed sets of values

For full naming rules with examples, see `references/naming.md`.

## DRY

CakePHP is built on DRY: one piece of knowledge lives in one place, and the framework names the place. When the same knowledge shows up twice, move it to its home:

- A repeated query condition → a finder on the Table (`.claude/skills/guidelines/cakephp-mvc/SKILL.md`)
- Repeated validation or rules → the Table's `validationDefault()` and `buildRules()`
- Persistence behaviour shared by several Tables → a Behavior
- Repeated view code → an Element, a Helper method, a Cell or a FormHelper template (`.claude/skills/guidelines/template-patterns/SKILL.md`)

Code with no framework home waits for the Rule of Three before it gets a new abstraction (`.claude/skills/guidelines/xp-tdd-practices/SKILL.md`). DRY is about knowledge, not text: two lines that look alike but change for different reasons stay apart.

## Functions

1. **Single responsibility**: Each method does exactly what its name indicates
2. **Impeccable naming**: Method names are verbs describing the action
3. **Minimum arity**: 0-3 parameters; group in a value object if exceeded
4. **No boolean flags**: Prefer specific methods (`show()` / `hide()`)
5. **Guard clauses**: Exit early for edge cases; reduce indentation
6. **Separate control flow and logic**: Extract iterations/branches
7. **Declarative style**: Use `array_map`/`array_filter`/Cake Collections when it improves readability
8. **Pure functions**: Avoid side effects when possible
9. **CQS**: Commands mutate state (`void`), queries return values (no mutation). Don't mix them
10. **No docblocks that repeat the signature**: types live in the signature; use a docblock only for PHPStan generics (`@return list<Order>`)
11. **Immutable collections**: Prefer returning new arrays/`readonly` objects over `array_push`, `array_pop`, `array_splice` on shared state
12. **Constants close to usage**: Define inside the method that uses them
13. **Explicit nullable returns**: Absence is `?Order`, never a sentinel (`false`, `0`, `''`, `-1`); callers must check it, and PHPStan level 8 enforces that

For full function rules with code examples, see `references/functions.md`.

## Classes and Modules

1. **Minimum scope, maximum cohesion**: Keep things close to where they are used
2. **Simple constructors**: Move validation to named constructors (`fromString()`); keep `__construct` as assignment
3. **Class organization**: Constants, then constructors, then public API, then private methods
4. **Encapsulation by default**: `private` for methods and properties; `final` unless designed for extension
5. **Law of Demeter / Tell, Don't Ask**: Avoid long call chains
6. **Rich models**: Classes encapsulate behavior; no anemic models (except at boundaries)
7. **Complete objects at construction**: No partial initialization
8. **No magic getters/setters**: Use explicit methods (`calculateTotal()`); `readonly` promoted properties for plain data
9. **No underscore prefix**: Use `private`, not `$_name`
10. **No singletons**: Let the DI container (`Application::services()`) own shared instances
11. **Composition over inheritance**
12. **Domain-specific types**: Build value objects and enums with behavior

For full rules with code examples, see `references/classes-modules.md`.

## Comments and Formatting

- Code must be self-explanatory; comments indicate unclear code
- Only comment WHY, never WHAT
- No docblocks that restate types or parameters
- Delete commented-out code; version control exists
- Let the formatter handle formatting (`phpcs`/`phpcbf` with the project ruleset)
- Use blank lines only to separate logical steps (e.g. AAA in tests); don't pad

## Error Handling

Use the exceptions the framework already maps to HTTP, and domain exceptions next to their domain:

| Situation | Throw | HTTP |
|-----------|-------|------|
| Record required but missing | `Cake\Datasource\Exception\RecordNotFoundException` (from `firstOrFail()`/`get()`) | 404 |
| Route or resource does not exist | `Cake\Http\Exception\NotFoundException` | 404 |
| Malformed or invalid request | `Cake\Http\Exception\BadRequestException` | 400 |
| Authenticated but not allowed | `Cake\Http\Exception\ForbiddenException` | 403 |
| Business invariant broken | Domain exception in `src/Domain/<Area>/` | mapped by the caller |

- Throw for invariant violations, a required record that is missing, invalid state transitions
- Return a nullable type (`?Order`) for optional values; return an empty array for no results
- Never return error codes, `false` or magic values to signal failure
- Include relevant context in messages (IDs, values); never expose stack traces, table names or file paths
- Distinguish domain exceptions from technical ones; let technical exceptions bubble up to Cake's error handler

For the full pattern with code examples, see `references/error-handling.md`.

## Non-Negotiable Rules

- Never write production code without self-explanatory names
- Never use generic variable names (`$x`, `$data`, `$temp`, `$info`)
- Never name a class `*Service`, `*Manager` or `*Util`, nor a non-framework `*Helper` catch-all; name it by what it does. Framework-mandated suffixes (Controller, Component, Table, Entity, Behavior, Helper for View helpers, Cell, Form, Mailer, Command, Fixture, Test) are exempt
- Never use boolean flags that change method behavior
- Never expose internal collections directly
- Never use magic getters/setters or underscore prefixes for your own members
- Never return `false`, `-1` or error codes for failure
- Never expose stack traces or internal details in error messages
- Always declare a nullable return (`?T`) when absence is possible, and handle it at the call site
- Always follow CQS: commands mutate (`void`), queries return (no mutation)
- Always prefer composition over inheritance
