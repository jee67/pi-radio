#!/bin/sh
set -eu

export PULSE_SERVER="${PULSE_SERVER:-unix:/run/pipewire/pulse/native}"
export PULSE_SINK="${PULSE_SINK:-airplay_sink}"

attempt=0
until pactl info >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 60 ]; then
        echo "Timed out waiting for the shared PipeWire PulseAudio socket." >&2
        exit 1
    fi
    sleep 1
done

mkdir -p /run/dbus
dbus-daemon --system --fork
avahi-daemon --no-chroot --daemonize

nqptp &
NQPTP_PID=$!
shairport-sync -a "${AIRPLAY_NAME:-Pi Radio}" -o pa &
SHAIRPORT_PID=$!
printf '%s\n' "$NQPTP_PID" > /run/pipewire/nqptp.pid
printf '%s\n' "$SHAIRPORT_PID" > /run/pipewire/shairport-sync.pid
chmod 0666 /run/pipewire/nqptp.pid /run/pipewire/shairport-sync.pid

cleanup() {
    trap - EXIT TERM INT HUP
    kill "$SHAIRPORT_PID" "$NQPTP_PID" 2>/dev/null || true
    wait "$SHAIRPORT_PID" "$NQPTP_PID" 2>/dev/null || true
    rm -f /run/pipewire/nqptp.pid /run/pipewire/shairport-sync.pid
}
trap cleanup EXIT
trap 'exit 0' TERM INT HUP

wait -n "$NQPTP_PID" "$SHAIRPORT_PID"
echo "NQPTP or Shairport Sync exited unexpectedly." >&2
exit 1
