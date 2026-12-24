---
name: task-architecture-review
description: "Review layer compliance: runs ArchitectureTest, then checks each class sits in the right layer. Triggers: 'review architecture', 'check layers'."
argument-hint: "[git range]"
context: fork
agent: architecture-reviewer
allowed-tools: Read, Glob, Grep, Bash, Edit, Write
---

# Architecture Review

Launch a subagent to review changed files against `.claude/skills/guidelines/cakephp-mvc/SKILL.md`.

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
2. Map each file to its layer (Table, Entity, Controller, Command, UseCase, Domain, View, Cell, Form, Mailer)
3. Run `vendor/bin/phpunit tests/TestCase/ArchitectureTest.php` and fix every violation by moving code per "Where does it go?"
4. Judge what the test cannot see: multi-Table writes, business logic in controllers, unnecessary UseCases, pure logic in Tables, any `*Service` class
5. Re-run the gate and the tests

## Output

A table of violations found and fixes applied (file, layer, violation, fix), plus a layer health summary.
