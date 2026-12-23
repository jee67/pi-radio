#!/bin/sh
set -eu
export PULSE_SERVER=unix:/run/pipewire/pulse/native
pactl info >/dev/null
pactl list short sinks | awk '$2=="radio_sink"{r=1} $2=="airplay_sink"{a=1} END{exit !(r&&a)}'
test -s /run/pipewire/route-module-id
test -s /run/pipewire/physical-sink
test -s /run/pipewire/active-source
