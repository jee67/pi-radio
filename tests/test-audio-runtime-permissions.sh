#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
ENTRYPOINT="$ROOT_DIR/audio/entrypoint.sh"

# Inspect executable lines only; explanatory comments may mention chmod.
if sed '/^[[:space:]]*#/d' "$ENTRYPOINT" |
    grep -Eq '^[[:space:]]*chmod[[:space:]].*["]\\$(XDG_RUNTIME_DIR|PULSE_RUNTIME_PATH)["]([[:space:]]|$)'; then
  echo "entrypoint must not chmod Docker runtime-volume directories" >&2
  exit 1
fi

grep -Fq '[ ! -w "$XDG_RUNTIME_DIR" ]' "$ENTRYPOINT"
grep -Fq 'mkdir -p "$PULSE_RUNTIME_PATH"' "$ENTRYPOINT"
echo "Audio runtime-volume permission regression test passed."
