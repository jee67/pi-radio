#!/bin/sh
set -eu
export XDG_RUNTIME_DIR=/run/pipewire
export PULSE_RUNTIME_PATH=/run/pipewire/pulse
export PULSE_SERVER=unix:/run/pipewire/pulse/native
pactl info >/dev/null
test -S /run/pipewire/pulse/native
test -s /run/pipewire/hifiberry-sink
SINK="$(cat /run/pipewire/hifiberry-sink)"
test "$SINK" = hifiberry_dacplus
pactl list short sinks | awk -v sink="$SINK" '$2 == sink {found=1} END {exit !found}'
pactl get-default-sink | grep -Fx "$SINK" >/dev/null
