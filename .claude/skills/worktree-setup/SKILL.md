---
name: worktree-setup
description: "Wire up a freshly created git worktree so the project is runnable there. Symlinks the gitignored config files, installs dependencies, and warns about the shared test database. Triggers: 'set up worktree', 'new worktree', after creating any git worktree (EnterWorktree)."
allowed-tools: Bash, Read
---

# Worktree setup

A git worktree is a clean checkout of tracked files only. Gitignored files, such as the real `config/app_local.php`, do **not** come along. Until they are wired in, the worktree is unrunnable.

**Run this every time a worktree is created** (manually, or via `EnterWorktree`).

## Where it lives

Create worktrees inside the main checkout, at `.claude/worktrees/<short-name>`. That folder is not gitignored by default: if you use it, add `/.claude/worktrees/` to `.gitignore` first.

Branch from the default branch: `default_branch:` under `## Git` in `CLAUDE.md`, or ask git when it is not set:

```bash
BASE="$(git symbolic-ref --short refs/remotes/origin/HEAD)"   # e.g. origin/main; or the default_branch from CLAUDE.md
git worktree add .claude/worktrees/article-edit -b feat/article-edit "$BASE"
```

## Find the main checkout

The first entry of `git worktree list` is the main checkout, and the source of truth for ignored files:

```bash
MAIN="$(git worktree list --porcelain | sed -n 's/^worktree //p' | head -n 1)"
```

## What to do

From inside the new worktree:

1. **Symlink the gitignored config files** from `$MAIN` when they exist there and are missing here:

   ```bash
   for f in config/app_local.php config/.env .env; do
     [ -e "$MAIN/$f" ] && [ ! -e "$f" ] && ln -s "$MAIN/$f" "$f"
   done
   ```

   Symlink, never copy: a secret rotated in the main checkout stays in sync, and no secret ever lands in a tracked file. Never overwrite a file that already exists, and never `git add` a symlinked file.
2. **Install dependencies**: `composer install`. Use the prefix from the `## Commands` section of `CLAUDE.md` if it defines one (for example a container wrapper).
3. **Mind the test database.** The test connection (`Datasources.test` in `config/app_local.php`) is shared with the main checkout, because the symlinked file points to the same database. Two test runs at once, one per checkout, can collide: truncated fixtures, failing assertions that pass alone. Run tests in one place at a time, or configure a separate test database for the worktree (replace the symlink with a real `config/app_local.php` of its own).
4. **Smoke test**: run `vendor/bin/phpunit` (or the test command from `CLAUDE.md`) and confirm it is green before starting work.

## Notes

- The steps are idempotent: re-running them skips what is already linked and never deletes anything.
- `vendor/` is installed per worktree, not symlinked, so autoloading resolves to the worktree's own code.
- Remove a worktree with `git worktree remove .claude/worktrees/<short-name>`.
