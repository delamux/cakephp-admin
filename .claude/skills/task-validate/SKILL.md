---
name: task-validate
description: "Validate the project: auto-fix code style, then always run phpcs, PHPStan and the tests. Triggers: 'validate', 'run checks', 'check project', 'run phpstan', 'run phpcs'."
context: fork
agent: project-validator
allowed-tools: Read, Glob, Bash, Edit
---

# Validate

Launch the validator subagent. It reads the command prefix from `## Commands` in `CLAUDE.md`, then runs every step, even after a failure:

1. Auto-fixes code style with `vendor/bin/phpcbf`
2. Code style: always runs `vendor/bin/phpcs`
3. Static analysis: always runs `vendor/bin/phpstan analyse`. PHPStan not installed is a failure, reported with the command that installs it; the agent never installs it on its own
4. Tests: `vendor/bin/phpunit`

Validation is green only when phpcs, PHPStan and the tests all pass. No mode argument. Failing tests are reported, never edited away, and no tool configuration is changed to silence a rule.

## Output

A summary table (formatting, code style, static analysis, tests with wall time) followed by the errors that could not be auto-fixed.
