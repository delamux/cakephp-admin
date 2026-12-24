---
name: testing-standards
description: This skill should be used when writing tests, reviewing test code, or working with test structure, naming, fixtures, mocks, integration tests, or when files match tests/TestCase/**/*Test.php or tests/Fixture/*Fixture.php. Triggers - "PHPUnit", "fixture", "IntegrationTestTrait", "EmailTrait", "mock", "test naming", "AAA".
---

# Testing Standards

Standards for writing clear, maintainable PHPUnit tests across all layers of a CakePHP 5 application.

## FIRST Principles

- **Fast**: Tests must run quickly. Slow tests break the feedback loop
- **Isolated**: Each test is independent. No shared state, no execution order dependency
- **Repeatable**: Same result every time, in any environment
- **Self-validating**: Clear pass/fail result. No manual inspection needed
- **Timely**: Written at the right time (before code in TDD)

## Test Pyramid

- **Many unit tests**: Domain and Entity, no database, cover all edge cases
- **Some integration tests**: Tables and UseCases against the real test database
- **Few HTTP and console tests**: Controllers and Commands, the critical paths only

## Naming

- Test methods are camelCase with the `test` prefix, in English, and state a business rule: `testAppliesFreeShippingWhenSubtotalReachesThreshold`
- The pattern is `testDoesXWhenY`
- Use domain language ("applies", "rejects", "publishes", "allows"); avoid technical verbs ("returns", "calls", "throws")
- One test class per class under test, named `<Class>Test`

## Structure: AAA (Arrange-Act-Assert)

- **Arrange**: Prepare context and necessary data
- **Act**: Execute the action to test
- **Assert**: Verify the expected result
- Separate the three sections with blank lines. `// Arrange` comments are optional noise

## Mocks Policy

- Never mock Tables or the ORM. Use fixtures and the real test database
- Stub only external ports: HTTP clients, third-party APIs
- Emails are never mocked: use `Cake\TestSuite\EmailTrait`, which swaps the transport for `TestEmailTransport`
- Ask the user before any other mock

## Test Strategy by Layer

| Layer | Test type | Tooling |
|-------|-----------|---------|
| Domain | Pure unit | `PHPUnit\Framework\TestCase`, no fixtures |
| Entity | Unit | `Cake\TestSuite\TestCase`, in-memory entities |
| Table (finders, methods, validation, rules) | Integration with the test database | `Cake\TestSuite\TestCase` + fixtures |
| UseCase | Integration with real Tables | fixtures; emails with `EmailTrait`; stub only external ports |
| Controller | HTTP integration | `IntegrationTestTrait`: status, redirect, view vars, Flash; `enableCsrfToken()` / `enableSecurityToken()` |
| Command | Console integration | `ConsoleIntegrationTestTrait` |
| Templates | No direct test | Covered by controller response assertions and by `/task-qa` |

## Test Location

Files mirror `src/` under `tests/TestCase/`; fixtures live in `tests/Fixture/`:

```
tests/
├── bootstrap.php
├── Fixture/ArticlesFixture.php
└── TestCase/
    ├── Domain/Orders/ShippingCostTest.php
    ├── Model/Entity/ArticleTest.php
    ├── Model/Table/ArticlesTableTest.php
    ├── UseCase/Orders/PlaceOrderTest.php
    ├── Controller/ArticlesControllerTest.php
    └── Command/ImportOrdersCommandTest.php
```

The test schema is built from the project's own migrations through `Migrations\TestSuite\Migrator` in `tests/bootstrap.php`, never a hand-written `CREATE TABLE`.

## One Gate

Run the project's gate command before declaring work done: `composer check` (or the command listed under `## Commands` in the project `CLAUDE.md`, with its command prefix). It runs tests, code style and static analysis together. While iterating, run only the test file you are working on:

```bash
vendor/bin/phpunit tests/TestCase/Model/Table/ArticlesTableTest.php
```

For fixtures, controller, UseCase and console examples, and the test-schema setup, see `references/testing-detail.md`. For the TDD cycle, see `.claude/skills/guidelines/xp-tdd-practices/SKILL.md`. For layer rules, see `.claude/skills/guidelines/cakephp-mvc/SKILL.md`.

## Non-Negotiable Rules

- Never delete an existing test; fix the implementation instead
- Never modify a test to make the implementation pass
- Never mock Tables or the ORM; use fixtures
- Stub only external ports (HTTP clients, third-party APIs); test emails with `EmailTrait`; ask the user before any other mock
- Never hand-write test schema; build it from migrations
- Always use AAA structure with blank lines between sections
- Always name tests as business rules (`testDoesXWhenY`), not technical assertions
- Always call `enableCsrfToken()` and `enableSecurityToken()` in controller tests that POST
- Always run the gate (`composer check`) before finishing
