#!/bin/sh
set -eu
export PULSE_RUNTIME_PATH="${PULSE_RUNTIME_PATH:-/run/pipewire/pulse}"
export PULSE_SERVER="${PULSE_SERVER:-unix:$PULSE_RUNTIME_PATH/native}"
for service in pipewire wireplumber pipewire-pulse; do
    pid_file="/run/pipewire/$service.pid"
    if [ "$service" = pipewire-pulse ]; then
        pid_file="/run/pipewire/pipewire-pulse.pid"
    fi
    [ -r "$pid_file" ] || {
        # PipeWire-Pulse may not create a pid file; pactl is its authoritative check.
        [ "$service" = pipewire-pulse ] && continue
        exit 1
    }
    pid="$(cat "$pid_file")"
    case "$pid" in ''|*[!0-9]*) exit 1 ;; esac
    [ -r "/proc/$pid/stat" ] || exit 1
    state="$(sed 's/^.*) //' "/proc/$pid/stat" | cut -d' ' -f1)"
    [ -n "$state" ] && [ "$state" != Z ] && [ "$state" != X ] || exit 1
done
pactl info >/dev/null
pactl list short sinks | awk '$2=="radio_sink"{r=1} $2=="airplay_sink"{a=1} END{exit !(r&&a)}'
pw-cli ls Node | grep -F 'node.name = "radio_sink"' >/dev/null
pw-cli ls Node | grep -F 'node.name = "airplay_sink"' >/dev/null
test -s /run/pipewire/route-module-id
test -s /run/pipewire/physical-sink
test -s /run/pipewire/active-source
/usr/local/bin/pipewire-ready.sh --sink
