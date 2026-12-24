---
name: task-testing-review
description: "Review test quality and coverage for changed code, fix issues and create missing tests. Triggers: 'review tests', 'check coverage'."
argument-hint: "[git range]"
context: fork
agent: tests-reviewer
allowed-tools: Read, Glob, Grep, Bash, Edit, Write
---

# Testing Review

Launch a subagent to review changed files against `.claude/skills/guidelines/testing-standards/SKILL.md` and `.claude/skills/guidelines/xp-tdd-practices/SKILL.md`.

## Scope

If a git range is provided (e.g., `abc1234...HEAD`), review only files in that range:
```bash
git diff --name-only --diff-filter=d <range> -- '*.php'
```

If no git range is provided, review the changes on the current branch plus uncommitted and untracked work. Read `default_branch:` under `## Git` in `CLAUDE.md` (fall back to `git symbolic-ref refs/remotes/origin/HEAD`):
```bash
git diff --name-only --diff-filter=d $(git merge-base HEAD <default_branch>)...HEAD -- '*.php'
git diff --name-only --diff-filter=d HEAD -- '*.php'
git ls-files --others --exclude-standard -- '*.php'
```
Merge the lists, remove duplicates and skip paths that no longer exist.

## What the Agent Does

1. Determine the file list from the scope and map changed `src/` files to their tests
2. Review each test: FIRST, naming (`testDoesXWhenY`), AAA, fixtures instead of mocks for Tables, CSRF and FormProtection tokens in controller tests
3. Check the test type matches the layer
4. Analyze coverage gaps for each changed production file
5. Fix quality issues and create missing tests
6. Run the tests to verify everything passes

## Output

Tables of quality fixes, coverage analysis and tests created.
