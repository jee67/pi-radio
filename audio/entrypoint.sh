#!/bin/sh
set -eu

umask 0007

if [ ! -d "$XDG_RUNTIME_DIR" ] || [ ! -w "$XDG_RUNTIME_DIR" ]; then
    echo "PipeWire runtime directory is missing or not writable: $XDG_RUNTIME_DIR" >&2
    exit 1
fi

pipewire &
PIPEWIRE_PID=$!

wireplumber --profile=main-embedded &
WIREPLUMBER_PID=$!

printf '%s\n' "$PIPEWIRE_PID" > "$XDG_RUNTIME_DIR/pipewire.pid"
printf '%s\n' "$WIREPLUMBER_PID" > "$XDG_RUNTIME_DIR/wireplumber.pid"

stop_children() {
    kill "$WIREPLUMBER_PID" "$PIPEWIRE_PID" 2>/dev/null || true
    wait "$WIREPLUMBER_PID" 2>/dev/null || true
    wait "$PIPEWIRE_PID" 2>/dev/null || true
    rm -f "$XDG_RUNTIME_DIR/pipewire.pid" "$XDG_RUNTIME_DIR/wireplumber.pid"
}
trap stop_children TERM INT

while kill -0 "$PIPEWIRE_PID" 2>/dev/null \
   && kill -0 "$WIREPLUMBER_PID" 2>/dev/null; do
    sleep 1
done

echo "PipeWire or WirePlumber exited unexpectedly" >&2
stop_children
exit 1
