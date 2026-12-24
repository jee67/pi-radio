#!/bin/sh
set -eu

for service in pipewire wireplumber; do
    pid_file="$XDG_RUNTIME_DIR/$service.pid"
    [ -s "$pid_file" ] || exit 1
    pid="$(cat "$pid_file")"
    case "$pid" in
        ''|*[!0-9]*) exit 1 ;;
    esac
    [ -r "/proc/$pid/stat" ] || exit 1
    state="$(sed 's/^.*) //' "/proc/$pid/stat" | cut -d' ' -f1)"
    [ -n "$state" ] && [ "$state" != Z ] && [ "$state" != X ] || exit 1
done

# Healthy means both daemons answer and WirePlumber has exposed a playback sink.
exec /usr/local/bin/pipewire-ready.sh --sink
