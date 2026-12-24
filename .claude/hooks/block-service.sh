#!/usr/bin/env bash
# PreToolUse (Write|Edit|MultiEdit): refuse Service classes under src/.
# Same rule as ArchitectureTest `no-service`.
set -u
# shellcheck source=lib.sh
. "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

file="$(json_get tool_input.file_path)"
[ -n "$file" ] || exit 0
rel="$(rel_path "$file")" || exit 0

case "$rel" in
  src/*) ;;
  *) exit 0 ;;
esac

# Only creating a new file is blocked; existing (legacy) files are governed by
# ArchitectureTest and its ALLOWED list.
[ -e "$file" ] && exit 0

base="${rel##*/}"
blocked=0
case "$rel" in
  src/Service/*) blocked=1 ;;
esac
case "$base" in
  ?*Service.php) blocked=1 ;;
esac
[ "$blocked" -eq 1 ] || exit 0

cat >&2 <<MSG
Creating a *Service class is not allowed: $rel. This kit has no Service layer (src/Service/ or *Service.php).
Put the code where it belongs:
- a query or a single-Table operation without side effects: a finder or method on its Table (src/Model/Table)
- a pure rule or calculator with no ORM or HTTP: src/Domain/<Area>/
- reused orchestration, several Tables with side effects, or a save followed by an email, queued job,
  event or file: src/UseCase/<Area>/<VerbNoun>.php
See "Where does it go?" in .claude/skills/guidelines/cakephp-mvc/SKILL.md.
MSG
exit 2
