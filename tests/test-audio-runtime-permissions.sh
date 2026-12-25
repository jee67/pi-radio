#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
ENTRYPOINT="$ROOT_DIR/audio/entrypoint.sh"
if grep -Eq 'chmod[[:space:]].*\$XDG_RUNTIME_DIR|chmod[[:space:]].*\$PULSE_RUNTIME_PATH' "$ENTRYPOINT"; then
  echo "entrypoint must not chmod Docker runtime-volume directories" >&2
  exit 1
fi
grep -Fq '[ ! -w "$XDG_RUNTIME_DIR" ]' "$ENTRYPOINT"
grep -Fq 'mkdir -p "$PULSE_RUNTIME_PATH"' "$ENTRYPOINT"
echo "Audio runtime-volume permission regression test passed."
