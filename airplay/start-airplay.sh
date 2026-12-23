#!/bin/sh
set -eu
export PULSE_SERVER="${PULSE_SERVER:-unix:/run/pipewire/pulse/native}"
mkdir -p /run/dbus
dbus-daemon --system --fork
avahi-daemon --no-chroot --daemonize
nqptp &
NQPTP_PID=$!
shairport-sync -a "${AIRPLAY_NAME:-Pi Radio}" -o pa &
SHAIRPORT_PID=$!
cleanup() {
  kill "$SHAIRPORT_PID" "$NQPTP_PID" 2>/dev/null || true
  wait "$SHAIRPORT_PID" "$NQPTP_PID" 2>/dev/null || true
}
trap cleanup EXIT INT TERM
wait -n "$NQPTP_PID" "$SHAIRPORT_PID"
