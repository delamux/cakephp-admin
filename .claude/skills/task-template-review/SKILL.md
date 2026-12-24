---
name: task-template-review
description: "Review templates, elements, cells and helpers against view patterns and fix issues found. Triggers: 'review templates', 'check views'."
argument-hint: "[git range]"
context: fork
agent: template-reviewer
allowed-tools: Read, Glob, Grep, Bash, Edit, Write
---

# Template Review

Launch a subagent to review changed files against `.claude/skills/guidelines/template-patterns/SKILL.md`.

## Scope

If a git range is provided (e.g., `abc1234...HEAD`), review only files in that range:
```bash
git diff --name-only --diff-filter=d <range> -- 'templates/**' 'src/View/**'
```

If no git range is provided, review the changes on the current branch plus uncommitted and untracked work. Read `default_branch:` under `## Git` in `CLAUDE.md` (fall back to `git symbolic-ref refs/remotes/origin/HEAD`):
```bash
git diff --name-only --diff-filter=d $(git merge-base HEAD <default_branch>)...HEAD -- 'templates/**' 'src/View/**'
git diff --name-only --diff-filter=d HEAD -- 'templates/**' 'src/View/**'
git ls-files --others --exclude-standard -- 'templates/**' 'src/View/**'
```
Merge the lists, remove duplicates and skip paths that no longer exist.

## What the Agent Does

1. Determine the file list from the scope
2. Read each changed template, element, cell and helper
3. Check thin templates (no queries or business logic), escaping with `h()` but not inside Helper arguments, Form helper usage, `postLink` with confirmation for destructive actions, `__()` for visible text, DRY views (repeated markup → Element, repeated formatting → Helper method, self-loading fragment → Cell, form wrappers → FormHelper templates; extract on the second copy), `unlockField` for dynamic fields
4. Fix all issues found
5. Run the tests to verify fixes don't break anything

## Output

A table of issues found and fixes applied per file.
