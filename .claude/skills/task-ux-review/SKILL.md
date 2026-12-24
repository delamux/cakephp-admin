---
name: task-ux-review
description: "Visual UX evaluation of the running app against the UI/UX patterns guideline with Playwright screenshots. Triggers: 'UX review', 'review the UI', 'check the UI'."
argument-hint: "[<change-name> | url path(s)]"
context: fork
agent: ux-reviewer
allowed-tools: Read, Glob, Bash, mcp__playwright__browser_navigate, mcp__playwright__browser_snapshot, mcp__playwright__browser_take_screenshot, mcp__playwright__browser_click, mcp__playwright__browser_type, mcp__playwright__browser_handle_dialog, mcp__playwright__browser_wait_for, mcp__playwright__browser_resize, mcp__playwright__browser_tabs
---

# UX Review

Visual UX review of the running application using Playwright, judged against `.claude/skills/ui-ux-patterns/SKILL.md`.

## Usage

```
/task-ux-review /orders /orders/add   → Review these screens
/task-ux-review add-order-cancel      → Screens touched by this OpenSpec change
/task-ux-review                       → Discover the screens from the routes
```

## Scope

- **URL paths**: review those screens.
- **Change name**: read `openspec/changes/<change>/specs/**/spec.md` and review the screens it describes.
- **No argument**: discover the screens from `config/routes.php` and the app navigation.

## Environment

The base URL comes from `## App URL` in `CLAUDE.md`. If the section is missing, the agent stops and asks for the URL instead of guessing. The app must already be running.

## What the Agent Does

1. Captures each screen at desktop width and at 375px
2. Evaluates it against the sections of the UI/UX patterns guideline
3. Never edits code; it only reports

## Output

A summary table per screen (desktop and narrow), issues with severity, and a checklist.
