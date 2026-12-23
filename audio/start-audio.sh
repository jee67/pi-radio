#!/bin/bash
set -Eeuo pipefail
umask 0000

RUNTIME_DIR=/run/pipewire
PULSE_DIR="$RUNTIME_DIR/pulse"
PULSE_SOCKET="$PULSE_DIR/native"
HIFIBERRY_SINK=hifiberry_dacplus
ALSA_DEVICE='hw:CARD=sndrpihifiberry,DEV=0'

mkdir -p "$PULSE_DIR"
chmod 0777 "$RUNTIME_DIR" "$PULSE_DIR"
export XDG_RUNTIME_DIR="$RUNTIME_DIR"
export PIPEWIRE_RUNTIME_DIR="$RUNTIME_DIR"
export PULSE_RUNTIME_PATH="$PULSE_DIR"
export PULSE_SERVER="unix:$PULSE_SOCKET"

PIPEWIRE_PID=""
PULSE_PID=""
WIREPLUMBER_PID=""
cleanup() {
  for pid in "$WIREPLUMBER_PID" "$PULSE_PID" "$PIPEWIRE_PID"; do
    [ -z "$pid" ] || kill "$pid" 2>/dev/null || true
  done
  wait || true
}
trap cleanup EXIT INT TERM

# Start PipeWire first so its core socket exists before clients connect.
pipewire &
PIPEWIRE_PID=$!
for _ in $(seq 1 30); do
  kill -0 "$PIPEWIRE_PID" 2>/dev/null || { echo "PipeWire exited during startup" >&2; exit 1; }
  [ -S "$RUNTIME_DIR/pipewire-0" ] && break
  sleep 1
done
[ -S "$RUNTIME_DIR/pipewire-0" ] || { echo "PipeWire core socket did not appear" >&2; exit 1; }

pipewire-pulse &
PULSE_PID=$!
wireplumber --profile=main-systemwide &
WIREPLUMBER_PID=$!

for _ in $(seq 1 45); do
  kill -0 "$PIPEWIRE_PID" "$PULSE_PID" "$WIREPLUMBER_PID" 2>/dev/null || {
    echo "PipeWire, pipewire-pulse or WirePlumber exited during startup" >&2
    exit 1
  }
  [ -S "$PULSE_SOCKET" ] && break
  sleep 1
done
[ -S "$PULSE_SOCKET" ] || { echo "Pulse socket did not appear: $PULSE_SOCKET" >&2; exit 1; }
pactl info >/dev/null

# The HiFiBerry is explicitly declared in 20-hifiberry.conf using the
# verified ALSA card ID from this Raspberry Pi 3B.
HIFIBERRY_FOUND=""
for _ in $(seq 1 60); do
  HIFIBERRY_FOUND="$(pactl list short sinks | awk -v sink="$HIFIBERRY_SINK" '$2 == sink { print $2; exit }')"
  [ -n "$HIFIBERRY_FOUND" ] && break
  kill -0 "$PIPEWIRE_PID" "$PULSE_PID" "$WIREPLUMBER_PID" 2>/dev/null || {
    echo "An audio service exited while waiting for the explicit HiFiBerry sink" >&2
    exit 1
  }
  sleep 1
done

if [ -z "$HIFIBERRY_FOUND" ]; then
  echo "Explicit PipeWire sink '$HIFIBERRY_SINK' was not created for $ALSA_DEVICE." >&2
  echo "--- ALSA devices ---" >&2
  aplay -l >&2 || true
  echo "--- PipeWire devices ---" >&2
  pw-cli ls Device >&2 || true
  echo "--- PipeWire sinks ---" >&2
  pactl list short sinks >&2 || true
  echo "--- PipeWire configuration ---" >&2
  ls -l /etc/pipewire/pipewire.conf.d/ >&2 || true
  exit 1
fi

pactl set-default-sink "$HIFIBERRY_SINK"
printf '%s\n' "$HIFIBERRY_SINK" > "$RUNTIME_DIR/hifiberry-sink"
chmod 0666 "$RUNTIME_DIR/hifiberry-sink"
echo "PipeWire ready; default output is $HIFIBERRY_SINK ($ALSA_DEVICE)"
wait -n "$PIPEWIRE_PID" "$PULSE_PID" "$WIREPLUMBER_PID"
