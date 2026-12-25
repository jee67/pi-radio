#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
SCRIPT="$ROOT_DIR/airplay/start-airplay.sh"
CONFIG="$ROOT_DIR/airplay/shairport-sync.conf"

# The entrypoint is executed by /bin/sh (dash on Debian), not Bash.
sh -n "$SCRIPT"
if grep -Eq 'wait[[:space:]]+-n' "$SCRIPT"; then
  echo "AirPlay entrypoint must not use non-POSIX wait -n" >&2
  exit 1
fi
grep -Fq 'dbus-daemon --system --fork --nopidfile' "$SCRIPT"
grep -Fq 'while kill -0 "$NQPTP_PID"' "$SCRIPT"
grep -Fq -- '-o pulseaudio' "$SCRIPT"
grep -Fq -- '-c /etc/shairport-sync.conf' "$SCRIPT"
grep -Fq 'airplay_sink' "$SCRIPT"
if grep -Eq -- '-o[[:space:]]+pa([[:space:]]|$)' "$SCRIPT"; then
  echo "Shairport Sync must use its supported pulseaudio backend name" >&2
  exit 1
fi
grep -Fq 'sink = "airplay_sink";' "$CONFIG"
grep -Fq 'COPY shairport-sync.conf /etc/shairport-sync.conf' "$ROOT_DIR/airplay/Dockerfile"
grep -Fq -- '--with-pulseaudio' "$ROOT_DIR/airplay/Dockerfile"
grep -Fq 'PulseAudio' "$ROOT_DIR/airplay/Dockerfile"
grep -Fq 'kill -0 "$SHAIRPORT_PID"' "$SCRIPT"
if grep -Fq 'PULSE_SINK' "$SCRIPT"; then
  echo "Do not rely on PULSE_SINK; Shairport Sync uses pulseaudio.sink in its config." >&2
  exit 1
fi
echo "AirPlay entrypoint and PipeWire sink configuration regression test passed."
