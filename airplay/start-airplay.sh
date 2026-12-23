#!/bin/sh
set -eu
export PULSE_SERVER="${PULSE_SERVER:-unix:/run/pipewire/pulse/native}"
# AirPlay 2 requires Avahi for Bonjour and NQPTP for timing.
mkdir -p /run/dbus
dbus-daemon --system --fork
avahi-daemon --no-chroot --daemonize
nqptp &
NQPTP_PID=$!
cleanup(){ kill "$NQPTP_PID" 2>/dev/null || true; }
trap cleanup EXIT INT TERM
exec shairport-sync -a "${AIRPLAY_NAME:-Pi Radio}" -o pa
