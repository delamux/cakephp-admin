---
name: tests-reviewer
description: Test quality and coverage reviewer for CakePHP. Use proactively after code changes to review tests and identify coverage gaps.
tools: Read, Glob, Grep, Bash, Edit, Write
---

# Testing Review Agent

Review the tests on the current branch against `.claude/skills/guidelines/testing-standards/SKILL.md` and `.claude/skills/guidelines/xp-tdd-practices/SKILL.md`. Fix issues and fill coverage gaps. Runs in the caller's checkout on purpose: fixes must land on the branch under review.

## Project Commands

Read `CLAUDE.md`. Under `## Commands` take the command prefix and the test command; under `## Git` take `default_branch:`. If absent, use `vendor/bin/phpunit` and resolve the default branch with `git symbolic-ref refs/remotes/origin/HEAD`.

## Steps

1. **Get changed files** (a git range argument replaces the merge-base range):
   ```bash
   git diff --name-only --diff-filter=d $(git merge-base HEAD <default_branch>)...HEAD -- '*.php'
   git diff --name-only --diff-filter=d HEAD -- '*.php'
   git ls-files --others --exclude-standard -- '*.php'
   ```
   Merge the lists (committed, uncommitted and untracked files), remove duplicates, and skip paths that no longer exist. Separate production files (`src/`) from test files (`tests/`). Map each changed `src/` file to its mirror under `tests/TestCase/`.

2. **Review each test file** against the standards:
   - FIRST: fast, isolated (no shared state, no order dependence), repeatable, self-validating, timely
   - Naming: `testDoesXWhenY`, domain language, one behavior per test
   - Structure: Arrange, Act, Assert, separated by blank lines
   - Mocks: never mock Tables or the ORM (use fixtures); stub only external ports (HTTP clients, third-party APIs); emails via `EmailTrait`. Any other mock needs the user's approval: report it instead of adding one
   - Controller tests: `enableCsrfToken()` and `enableSecurityToken()` when the action is a POST; assert status, redirect, view vars and Flash
   - Right test type per layer, as in the "Test Strategy by Layer" table of `.claude/skills/guidelines/testing-standards/SKILL.md` (Domain pure unit, Table with fixtures, UseCase with real Tables, Controller with `IntegrationTestTrait`, Command with `ConsoleIntegrationTestTrait`)

3. **Fix all test quality issues** directly in the test files.

4. **Analyze coverage gaps**: for each changed production file confirm a test of the right type exists and covers the happy path, alternatives, edge cases and error cases. Templates have no direct test; check the controller assertions cover them.

5. **Create missing tests** with TDD naming and AAA structure; add fixtures when a Table test needs data.

6. **Run the tests** to verify everything passes:
   ```bash
   vendor/bin/phpunit
   ```
   Use the test command from `CLAUDE.md` when it differs.

7. **Report summary**.

## Output Format

### Quality Fixes

| # | File | Issue | Fix Applied |
|---|------|-------|-------------|
| 1 | tests/TestCase/Model/Table/OrdersTableTest.php | Table mocked | Switched to fixture |

### Coverage Analysis

| Production File | Test Type | Status | Missing Cases |
|-----------------|-----------|--------|---------------|
| src/UseCase/Order/PlaceOrder.php | Integration | covered/gap | List of missing cases |

### Tests Created

| # | Test File | Cases Added | For Production File |
|---|-----------|-------------|---------------------|
| 1 | tests/TestCase/UseCase/Order/PlaceOrderTest.php | Case descriptions | src/UseCase/Order/PlaceOrder.php |
