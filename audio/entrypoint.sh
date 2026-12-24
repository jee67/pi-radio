#!/bin/sh
set -eu

umask 0007

: "${XDG_RUNTIME_DIR:=/run/pipewire}"
export XDG_RUNTIME_DIR
export PIPEWIRE_RUNTIME_DIR="${PIPEWIRE_RUNTIME_DIR:-$XDG_RUNTIME_DIR}"
export PIPEWIRE_REMOTE="${PIPEWIRE_REMOTE:-pipewire-0}"

if [ ! -d "$XDG_RUNTIME_DIR" ] || [ ! -w "$XDG_RUNTIME_DIR" ]; then
    echo "PipeWire runtime directory is missing or not writable: $XDG_RUNTIME_DIR" >&2
    exit 1
fi

rm -f "$XDG_RUNTIME_DIR/pipewire.pid" "$XDG_RUNTIME_DIR/wireplumber.pid"

PIPEWIRE_PID=
WIREPLUMBER_PID=

stop_children() {
    trap - EXIT TERM INT HUP
    if [ -n "$WIREPLUMBER_PID" ]; then
        kill "$WIREPLUMBER_PID" 2>/dev/null || true
    fi
    if [ -n "$PIPEWIRE_PID" ]; then
        kill "$PIPEWIRE_PID" 2>/dev/null || true
    fi
    if [ -n "$WIREPLUMBER_PID" ]; then
        wait "$WIREPLUMBER_PID" 2>/dev/null || true
    fi
    if [ -n "$PIPEWIRE_PID" ]; then
        wait "$PIPEWIRE_PID" 2>/dev/null || true
    fi
    rm -f "$XDG_RUNTIME_DIR/pipewire.pid" "$XDG_RUNTIME_DIR/wireplumber.pid"
}

trap stop_children EXIT
trap 'exit 0' TERM INT HUP

wait_for() {
    description=$1
    shift
    attempt=0
    until "$@" >/dev/null 2>&1; do
        attempt=$((attempt + 1))
        if [ "$attempt" -ge 30 ]; then
            echo "Timed out waiting for $description" >&2
            return 1
        fi
        sleep 1
    done
}

process_running() {
    pid=$1
    [ -r "/proc/$pid/stat" ] || return 1
    state="$(sed 's/^.*) //' "/proc/$pid/stat" | cut -d' ' -f1)"
    [ -n "$state" ] && [ "$state" != Z ] && [ "$state" != X ]
}

pipewire &
PIPEWIRE_PID=$!
printf '%s\n' "$PIPEWIRE_PID" > "$XDG_RUNTIME_DIR/pipewire.pid"

wait_for "PipeWire server socket" pw-cli info 0

wireplumber --profile=main-embedded &
WIREPLUMBER_PID=$!
printf '%s\n' "$WIREPLUMBER_PID" > "$XDG_RUNTIME_DIR/wireplumber.pid"

wait_for "WirePlumber session" /usr/local/bin/pipewire-ready.sh

while process_running "$PIPEWIRE_PID" && process_running "$WIREPLUMBER_PID"; do
    sleep 1
done

echo "PipeWire or WirePlumber exited unexpectedly" >&2
exit 1
