---
name: task-code-review
description: "Review current branch changes against design principles and CakePHP conventions and fix issues found. Triggers: 'review code', 'code review'."
argument-hint: "[git range]"
context: fork
agent: code-reviewer
allowed-tools: Read, Glob, Grep, Bash, Edit, Write
---

# Code Review

Launch a subagent to review changed files against `.claude/skills/guidelines/design-principles/SKILL.md` and `.claude/skills/guidelines/cakephp-conventions/SKILL.md`.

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

1. Determine the file list from the scope
2. Read each changed file
3. Evaluate against design principles: naming, functions, classes, error handling
4. Evaluate against CakePHP conventions: deprecated 5.x APIs, explicit `_accessible`, finders with typed named parameters (never `array $options`), migrations extending `Migrations\BaseMigration`, types and PHPStan level 8, naming
5. Fix all issues found
6. Run the project gate (`composer check`) to verify fixes don't break anything

## Output

A table of issues found and fixes applied per file.
