#!/usr/bin/env bash
# PostToolUse (Write|Edit|MultiEdit): fix and check code style of edited PHP files.
set -u
# shellcheck source=lib.sh
. "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

file="$(json_get tool_input.file_path)"
[ -n "$file" ] || exit 0
case "$file" in
  *.php) ;;
  *) exit 0 ;;
esac
rel="$(rel_path "$file")" || exit 0
[ -x "$CLAUDE_PROJECT_DIR/vendor/bin/phpcs" ] || exit 0

load_kit_env
cd "$CLAUDE_PROJECT_DIR" || exit 0

# CMD_PREFIX is intentionally unquoted: it holds a whole command line such as
# "docker compose exec -T app" and must split into separate words.
# The file path is quoted so spaces survive.
# shellcheck disable=SC2086
# phpcbf's exit code is ignored: PHPCS 4 returns a bitmask of what is left (1 fixable, 2 not
# fixable, 4 a fix failed); phpcs below is what decides.
$CMD_PREFIX vendor/bin/phpcbf "$rel" >/dev/null 2>&1
# shellcheck disable=SC2086
output="$($CMD_PREFIX vendor/bin/phpcs "$rel" 2>&1)"
status=$?
if [ "$status" -eq 126 ] || [ "$status" -eq 127 ]; then
  echo "php-style: could not run phpcs (exit $status); check CMD_PREFIX in .claude/hooks/kit.env. Skipping." >&2
  exit 0
fi
if [ "$status" -ne 0 ]; then
  printf 'phpcs found style errors in %s that phpcbf could not fix:\n%s\n' "$rel" "$output" >&2
  exit 2
fi
exit 0
