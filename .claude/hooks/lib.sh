#!/usr/bin/env bash
# Shared helpers for the kit hooks. Source this file; do not execute it.
# Hooks must never exit with a code other than 0 or 2 by accident, so the
# scripts do not use `set -e`.

# The hook JSON arrives on stdin and can be read only once: cache it.
KIT_HOOK_JSON=""
KIT_HOOK_JSON_READ=0

read_hook_json() {
  if [ "$KIT_HOOK_JSON_READ" -eq 0 ]; then
    KIT_HOOK_JSON="$(cat)"
    KIT_HOOK_JSON_READ=1
  fi
}

# json_get <dot.path>: prints the value at the path, or nothing when it is
# missing or no JSON tool exists. Uses jq, else php. KIT_JSON_TOOL=php|jq|none
# forces a tool (used by tests).
json_get() {
  local path="$1" tool="${KIT_JSON_TOOL:-}"
  read_hook_json
  if [ -z "$tool" ]; then
    if command -v jq >/dev/null 2>&1; then
      tool=jq
    elif command -v php >/dev/null 2>&1; then
      tool=php
    else
      tool=none
    fi
  fi
  case "$tool" in
    jq)
      printf '%s' "$KIT_HOOK_JSON" | jq -r --arg p "$path" \
        'try (getpath($p | split(".")) | if . == null then "" else tostring end) catch ""' 2>/dev/null
      ;;
    php)
      # shellcheck disable=SC2016
      printf '%s' "$KIT_HOOK_JSON" | php -r '
        $d = json_decode(stream_get_contents(STDIN), true);
        foreach (explode(".", $argv[1]) as $k) {
          if (!is_array($d) || !array_key_exists($k, $d)) { exit(0); }
          $d = $d[$k];
        }
        if (is_bool($d)) { echo $d ? "true" : "false"; }
        elseif (is_scalar($d)) { echo $d; }
      ' -- "$path" 2>/dev/null
      ;;
    *) ;;
  esac
}

# phys_path <abs>: prints the path with symlinks resolved in the part that exists
# (the file itself may not exist yet). Portable: pwd -P works on macOS and Linux.
phys_path() {
  local p="$1" rest="" resolved
  case "$p" in
    /*) ;;
    *) return 1 ;;
  esac
  while [ -n "$p" ] && [ ! -d "$p" ]; do
    rest="/${p##*/}$rest"
    p="${p%/*}"
  done
  [ -n "$p" ] || p="/"
  resolved="$(CDPATH='' cd -- "$p" 2>/dev/null && pwd -P)" || return 1
  printf '%s' "${resolved%/}$rest"
}

# rel_path <abs>: prints the path relative to $CLAUDE_PROJECT_DIR; returns 1
# when the path is outside the project.
rel_path() {
  local abs="$1" root="${CLAUDE_PROJECT_DIR:-}" proot pabs
  root="${root%/}"
  [ -n "$root" ] || return 1
  case "$abs" in
    "$root"/*) printf '%s' "${abs#"$root"/}"; return 0 ;;
  esac
  # The same place can have two spellings (macOS: /tmp and /var are symlinks to
  # /private/...): compare the physical paths before deciding it is outside.
  proot="$(phys_path "$root")" || return 1
  pabs="$(phys_path "$abs")" || return 1
  case "$pabs" in
    "$proot"/*) printf '%s' "${pabs#"$proot"/}" ;;
    *) return 1 ;;
  esac
}

# load_kit_env: sources .claude/hooks/kit.env (project-editable settings).
load_kit_env() {
  # shellcheck disable=SC2034
  CMD_PREFIX=""
  local env_file="${CLAUDE_PROJECT_DIR:-.}/.claude/hooks/kit.env"
  if [ -f "$env_file" ]; then
    # shellcheck disable=SC1090
    . "$env_file"
  fi
}
