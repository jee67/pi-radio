#!/bin/bash
set -Eeuo pipefail
umask 0000

RUNTIME_DIR=/run/pipewire
PULSE_DIR="$RUNTIME_DIR/pulse"
PULSE_SOCKET="$PULSE_DIR/native"
HIFIBERRY_CARD_NAME="${HIFIBERRY_CARD_NAME:-sndrpihifiberry}"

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

pipewire --config-file=/etc/pipewire/pipewire.conf &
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

HIFIBERRY_SINK=""
for _ in $(seq 1 45); do
  HIFIBERRY_SINK="$(pactl list sinks | awk -v card="$HIFIBERRY_CARD_NAME" '
    /^Sink #[0-9]+/ { sink="" }
    /^[[:space:]]*Name: / { sink=$2 }
    /alsa.card_name = / && index($0, card) { print sink; exit }
  ')"
  [ -n "$HIFIBERRY_SINK" ] && break
  sleep 1
done

if [ -z "$HIFIBERRY_SINK" ]; then
  echo "HiFiBerry ALSA card '$HIFIBERRY_CARD_NAME' not discovered by PipeWire." >&2
  echo "--- /dev/snd ---" >&2
  ls -la /dev/snd >&2 || true
  echo "--- /proc/asound/cards ---" >&2
  cat /proc/asound/cards >&2 || true
  echo "--- aplay -l ---" >&2
  aplay -l >&2 || true
  echo "--- /run/udev ---" >&2
  ls -la /run/udev /run/udev/data >&2 || true
  echo "--- PipeWire sinks ---" >&2
  pactl list short sinks >&2 || true
  exit 1
fi

pactl set-default-sink "$HIFIBERRY_SINK"
printf '%s\n' "$HIFIBERRY_SINK" > "$RUNTIME_DIR/hifiberry-sink"
chmod 0666 "$RUNTIME_DIR/hifiberry-sink"
echo "PipeWire ready; default output is HiFiBerry sink: $HIFIBERRY_SINK ($HIFIBERRY_CARD_NAME)"
wait -n "$PIPEWIRE_PID" "$PULSE_PID" "$WIREPLUMBER_PID"
