#!/bin/sh
set -eu
export PULSE_SERVER="${PULSE_SERVER:-unix:/run/pipewire/pulse/native}"
# NQPTP supplies AirPlay 2 timing. Shairport Sync remains running regardless
# of the selected source; PipeWire performs source selection.
nqptp -v &
NQPTP_PID=$!
cleanup(){ kill "$NQPTP_PID" 2>/dev/null || true; }
trap cleanup EXIT INT TERM
exec shairport-sync -a "${AIRPLAY_NAME:-Pi Radio}" -o pa
