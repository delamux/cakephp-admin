---
name: task-qa
description: "Functional QA of the running app against a change's OpenSpec scenarios with Playwright, plus a controller integration test coverage audit. Triggers: 'QA', 'test the flow', 'manual testing'."
argument-hint: "<change-name | url path(s)>"
context: fork
agent: qa-tester
allowed-tools: Read, Glob, Grep, Bash, mcp__playwright__browser_navigate, mcp__playwright__browser_snapshot, mcp__playwright__browser_take_screenshot, mcp__playwright__browser_click, mcp__playwright__browser_type, mcp__playwright__browser_fill_form, mcp__playwright__browser_select_option, mcp__playwright__browser_press_key, mcp__playwright__browser_handle_dialog, mcp__playwright__browser_wait_for, mcp__playwright__browser_resize, mcp__playwright__browser_tabs, mcp__playwright__browser_console_messages, mcp__playwright__browser_network_requests, mcp__playwright__browser_evaluate
---

# QA Testing

Test the running application against the scenarios of an OpenSpec change and audit controller integration test coverage.

## Usage

```
/task-qa add-order-cancel          → Scenarios from openspec/changes/add-order-cancel/specs/
/task-qa /orders /orders/add       → Focus on these URL paths
```

## Scope

- **Change name**: read `openspec/changes/<change>/specs/**/spec.md` (or `openspec/specs/<capability>/spec.md` for an archived capability). Each Requirement and Scenario (WHEN / THEN) becomes a manual check in the browser.
- **URL paths**: test those screens and look for the specs that describe them.

## Environment

The base URL comes from `## App URL` in `CLAUDE.md`. If the section is missing, the agent stops and asks for the URL instead of guessing. The app must already be running.

## What the Agent Does

1. Builds a test plan from the scenarios and runs it in the browser, recording console errors and failed network requests
2. Audits which scenarios have a controller integration test (`tests/TestCase/Controller/**`) and lists the gaps; it does not write tests
3. Never edits code

## Output

Manual test results table, console and network errors, a coverage matrix (`Scenario | Browser result | Integration test`) and a summary.
