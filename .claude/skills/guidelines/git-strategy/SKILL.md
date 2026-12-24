---
name: git-strategy
description: This skill should be used when working with git, creating commits, branching, or finishing work. Covers feature branches from the default branch, conventional commits, TDD commit discipline and the optional pull-request flow. Triggers - "git", "commit", "branch", "feature branch", "conventional commits", "pull request", "push".
---

# Git Strategy

Feature branches from the default branch, conventional commits and TDD-driven commit discipline. Every green test produces a commit. Pushing and pull requests happen only when the project opts in.

## Branching Model

All work happens on a feature branch created from the project's default branch. Nobody commits to the default branch directly.

### Find the default branch

1. `default_branch:` in the `## Git` section of the project `CLAUDE.md`, if present
2. Otherwise `git symbolic-ref --short refs/remotes/origin/HEAD` (prints `origin/main`, `origin/master`...)
3. Otherwise ask; do not guess

```
<default branch>
 └── feat/add-order-confirmation
 └── fix/login-validation-error
 └── refactor/extract-payment-calculator
```

### Branch Naming

Format: `<type>/<short-kebab-description>`

| Type | Use case |
|------|----------|
| `feat` | New feature |
| `fix` | Bug fix |
| `refactor` | Code restructuring without behavior change |
| `chore` | Tooling, config, dependencies |
| `docs` | Documentation only |
| `test` | Adding or fixing tests only |

Rules:
- Lowercase, hyphens only (no underscores, no camelCase)
- Max 50 characters for the description part
- Descriptive but concise: `feat/user-login`, not `feat/add-the-new-login-feature-for-users`

### Branch Lifecycle

1. Create the branch from the default branch: `git switch -c feat/<name> <default branch>`
2. Develop with TDD commits (see below)
3. Finish according to `pr_flow` (next section)

## The `pr_flow` setting

The project `CLAUDE.md` `## Git` section may declare:

```
## Git
default_branch: main
pr_flow: off
```

| `pr_flow` | Work ends with |
|-----------|----------------|
| `off` (default when absent) | Local commits on the feature branch. Do not push, do not open a PR, do not merge |
| `on` | Push the feature branch, open a pull request against the default branch with your forge's tool, merge only through that PR |

Whatever the value:
- Never commit directly to the default branch
- Never force-push a shared branch (the default branch, or any branch others have pulled); a rewrite of your own unpushed feature branch is fine
- Check the PR base is the default branch before opening and before merging

## Conventional Commits

Every commit message follows the [Conventional Commits](https://www.conventionalcommits.org/) specification.

### Format

```
<type>(<scope>): <description>
```

- **type**: Required. See table below.
- **scope**: Optional. Business area or component affected (`order`, `auth`, `migration`).
- **description**: Required. Imperative, lowercase, no period. Max 50 characters.

### Types

| Type | When to use |
|------|-------------|
| `feat` | New functionality visible to the user |
| `fix` | Bug fix |
| `refactor` | Code change that neither fixes a bug nor adds a feature |
| `test` | Adding or correcting tests |
| `chore` | Build, config, tooling, dependency changes |
| `docs` | Documentation changes |
| `style` | Formatting, whitespace (no logic change) |

### Conciseness Rules

- Max 50 characters in description
- No articles ("a", "the") unless necessary for clarity
- No filler words ("also", "just", "simply")
- Start with an imperative verb: `add`, `fix`, `remove`, `extract`, `rename`
- Describe the what, not the how

### Examples

```
feat(order): add confirm action
fix(auth): validate token expiry
refactor(payment): extract discount calculator
test(order): add empty cart case
chore(deps): update cakephp to 5.2
feat(migration): add orders.confirmed_at
```

### Bad Examples (avoid)

```
feat: Added the new order confirmation feature   # past tense, too long
fix: fixing a bug in the login                   # gerund, vague
update code                                      # no type, vague
refactor(payment): refactor payment module       # redundant with type
```

## TDD Commit Discipline

Commit on every green test. This creates a fine-grained, reversible history.

### Commit Flow During TDD

```
RED      → write failing test   → no commit
GREEN    → make test pass       → COMMIT
REFACTOR → improve code         → COMMIT (if changes made)
```

### TDD Commit Types

| TDD Phase | Commit type | Example |
|-----------|-------------|---------|
| GREEN (first test) | `feat` or `fix` | `feat(order): add quantity validation` |
| GREEN (additional case) | `test` | `test(order): add zero quantity case` |
| REFACTOR | `refactor` | `refactor(order): extract price calculator` |

### Decision Guide for Type

- First green test that introduces new behavior → `feat`
- Subsequent test cases for the same behavior → `test`
- Green test that fixes a bug → `fix`
- Refactoring after green → `refactor`
- Adding test infrastructure, fixtures or helpers → `test`

### Workflow Example

```
1. feat(order): add place order finder          # first green
2. refactor(order): extract price calculator    # refactor
3. test(order): add discount case               # second green
4. test(order): add zero quantity case          # third green
5. refactor(order): simplify discount logic     # refactor
```

## Non-Negotiable Rules

- Never commit on red (failing tests)
- Never skip commits after green — every passing test gets a commit
- Never write long commit messages — 50 chars max in description
- Never use past tense or gerunds in commit descriptions
- Never commit directly to the default branch
- Never force-push a shared branch
- Never push, open a PR or merge unless `pr_flow: on`
- Always use conventional commit format
- Always create feature branches from the default branch, named `<type>/<short-kebab-description>`
- Always use imperative mood in commit descriptions
- Always include type; include scope when the change is scoped to a module
