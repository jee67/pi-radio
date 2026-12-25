#!/bin/sh
set -eu
export PULSE_SERVER="${PULSE_SERVER:-unix:/run/pipewire/pulse/native}"
attempt=0
until pactl info >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 60 ]; then
        echo "Timed out waiting for the shared PipeWire PulseAudio socket." >&2
        exit 1
    fi
    sleep 1
done
# The PipeWire audio service creates this sink before the AirPlay service starts.
attempt=0
until pactl list short sinks | awk '$2 == "airplay_sink" { found=1 } END { exit !found }'; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
        echo "Timed out waiting for the dedicated airplay_sink." >&2
        exit 1
    fi
    sleep 1
done
mkdir -p /run/dbus
# The shared runtime volume persists across container recreation; avoid stale D-Bus pidfiles.
dbus-daemon --system --fork --nopidfile
avahi-daemon --no-chroot --daemonize
nqptp &
NQPTP_PID=$!
shairport-sync -c /etc/shairport-sync.conf -a "${AIRPLAY_NAME:-Pi Radio}" -o pulseaudio &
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
# Debian /bin/sh is dash; POSIX wait has no -n option.
while kill -0 "$NQPTP_PID" 2>/dev/null &&
      kill -0 "$SHAIRPORT_PID" 2>/dev/null; do
    sleep 1
done
echo "NQPTP or Shairport Sync exited unexpectedly." >&2
exit 1
