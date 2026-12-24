#!/usr/bin/env bash
# Stop: keep the turn open while ArchitectureTest fails on changed code.
set -u
# shellcheck source=lib.sh
. "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

# Claude Code always sends the boolean on Stop; anything but "false" (true,
# or unreadable because no JSON tool exists) must not block, to avoid loops.
[ "$(json_get stop_hook_active)" = "false" ] || exit 0

root="${CLAUDE_PROJECT_DIR:-.}"
cd "$root" || exit 0
git rev-parse --is-inside-work-tree >/dev/null 2>&1 || exit 0
[ -f tests/TestCase/ArchitectureTest.php ] || exit 0
[ -x vendor/bin/phpunit ] || exit 0
[ -n "$(git status --porcelain -- src templates 2>/dev/null)" ] || exit 0

load_kit_env
# CMD_PREFIX is intentionally unquoted: it holds a whole command line and must word-split.
# shellcheck disable=SC2086
output="$($CMD_PREFIX vendor/bin/phpunit tests/TestCase/ArchitectureTest.php 2>&1)"
status=$?
if [ "$status" -eq 126 ] || [ "$status" -eq 127 ]; then
  echo "architecture-gate: could not run phpunit (exit $status); check CMD_PREFIX in .claude/hooks/kit.env. Skipping." >&2
  exit 0
fi
if [ "$status" -ne 0 ]; then
  {
    echo "ArchitectureTest failed — fix the layer violations before finishing:"
    printf '%s\n' "$output" | tail -n 40
  } >&2
  exit 2
fi
exit 0
