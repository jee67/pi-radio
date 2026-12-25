#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
SCRIPT="$ROOT_DIR/airplay/start-airplay.sh"

# The entrypoint is executed by /bin/sh (dash on Debian), not Bash.
sh -n "$SCRIPT"
if grep -Eq 'wait[[:space:]]+-n' "$SCRIPT"; then
  echo "AirPlay entrypoint must not use non-POSIX wait -n" >&2
  exit 1
fi
grep -Fq 'dbus-daemon --system --fork --nopidfile' "$SCRIPT"
grep -Fq 'while kill -0 "$NQPTP_PID"' "$SCRIPT"
grep -Fq 'kill -0 "$SHAIRPORT_PID"' "$SCRIPT"
echo "AirPlay POSIX supervision regression test passed."
