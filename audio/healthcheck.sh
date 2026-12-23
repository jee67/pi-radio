#!/bin/sh
set -eu

for service in pipewire wireplumber; do
    pid_file="$XDG_RUNTIME_DIR/$service.pid"
    [ -s "$pid_file" ] || exit 1
    pid="$(cat "$pid_file")"
    kill -0 "$pid" 2>/dev/null || exit 1
done

pw-cli info 0 >/dev/null 2>&1
