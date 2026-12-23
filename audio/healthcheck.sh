#!/bin/sh
set -eu
export PULSE_SERVER=unix:/run/pipewire/pulse/native
pactl info >/dev/null
pactl list short sinks | grep -q '^.*[[:space:]]radio_sink[[:space:]]'
pactl list short sinks | grep -q '^.*[[:space:]]airplay_sink[[:space:]]'
