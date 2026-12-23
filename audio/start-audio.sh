#!/bin/bash
set -euo pipefail
umask 0000
: "${HIFIBERRY_CARD_NAME:=sndrpihifiberry}"

mkdir -p /run/pipewire/pulse
chmod 0777 /run/pipewire /run/pipewire/pulse
export XDG_RUNTIME_DIR=/run/pipewire
export PIPEWIRE_RUNTIME_DIR=/run/pipewire
export PULSE_RUNTIME_PATH=/run/pipewire/pulse
export PULSE_SERVER=unix:/run/pipewire/pulse/native

# PipeWire 1.4.x and WirePlumber 0.5.x do not support --system/--no-daemon.
pipewire &
PIPEWIRE_PID=$!
PULSE_PID=""
WIREPLUMBER_PID=""
cleanup() {
  [ -z "$WIREPLUMBER_PID" ] || kill "$WIREPLUMBER_PID" 2>/dev/null || true
  [ -z "$PULSE_PID" ] || kill "$PULSE_PID" 2>/dev/null || true
  kill "$PIPEWIRE_PID" 2>/dev/null || true
  wait "$PIPEWIRE_PID" 2>/dev/null || true
  [ -z "$PULSE_PID" ] || wait "$PULSE_PID" 2>/dev/null || true
  [ -z "$WIREPLUMBER_PID" ] || wait "$WIREPLUMBER_PID" 2>/dev/null || true
}
trap cleanup EXIT INT TERM

for _ in $(seq 1 30); do
  kill -0 "$PIPEWIRE_PID" 2>/dev/null || { echo "PipeWire exited during startup." >&2; exit 1; }
  [ -S /run/pipewire/pipewire-0 ] && break
  sleep 1
done
if [ ! -S /run/pipewire/pipewire-0 ]; then
  echo "PipeWire core socket did not appear." >&2
  exit 1
fi

pipewire-pulse &
PULSE_PID=$!
# This container runs WirePlumber as a system-wide service, not a user session.
wireplumber --profile=main-systemwide &
WIREPLUMBER_PID=$!

for _ in $(seq 1 60); do
  kill -0 "$PIPEWIRE_PID" "$PULSE_PID" "$WIREPLUMBER_PID" 2>/dev/null || {
    echo "A PipeWire component exited during startup." >&2
    exit 1
  }
  if [ -S /run/pipewire/pulse/native ]; then break; fi
  sleep 1
done
if [ ! -S /run/pipewire/pulse/native ]; then
  echo "PipeWire Pulse socket did not appear at /run/pipewire/pulse/native." >&2
  exit 1
fi
pactl info >/dev/null
chmod 0666 /run/pipewire/pulse/native

HIFIBERRY_SINK=""
for _ in $(seq 1 60); do
  HIFIBERRY_SINK="$(pactl list sinks | awk -v card="$HIFIBERRY_CARD_NAME" '
    /^Sink #[0-9]+/ { sink="" }
    /^[[:space:]]*Name: / { sink=$2 }
    /alsa.card_name = / && index($0, card) { print sink; exit }
  ')"
  [ -n "$HIFIBERRY_SINK" ] && break
  sleep 1
done
if [ -z "$HIFIBERRY_SINK" ]; then
  echo "HiFiBerry ALSA card '$HIFIBERRY_CARD_NAME' was not exposed to PipeWire." >&2
  echo "Diagnostic: /dev/snd entries:" >&2
  ls -la /dev/snd >&2 || true
  echo "Diagnostic: ALSA cards visible in this container:" >&2
  cat /proc/asound/cards >&2 || true
  echo "Diagnostic: ALSA playback devices visible in this container:" >&2
  aplay -l >&2 || true
  echo "Diagnostic: udev database mount:" >&2
  ls -ld /run/udev /run/udev/data >&2 || true
  echo "Diagnostic: PipeWire sinks:" >&2
  pactl list short sinks >&2 || true
  echo "Check that the host has loaded the HiFiBerry ALSA driver and that /dev/snd and /run/udev are mounted into this container." >&2
  exit 1
fi

pactl load-module module-null-sink sink_name=radio_sink sink_properties=device.description=PiRadio_Radio rate=44100 channels=2
pactl load-module module-null-sink sink_name=airplay_sink sink_properties=device.description=PiRadio_AirPlay rate=44100 channels=2
ROUTE_MODULE_ID="$(pactl load-module module-loopback source=radio_sink.monitor sink="$HIFIBERRY_SINK" latency_msec=40)"
printf '%s\n' "$ROUTE_MODULE_ID" > /run/pipewire/route-module-id
printf '%s\n' "$HIFIBERRY_SINK" > /run/pipewire/physical-sink
printf '%s\n' "radio" > /run/pipewire/active-source
chmod 0666 /run/pipewire/route-module-id /run/pipewire/physical-sink /run/pipewire/active-source

echo "PipeWire ready; radio_sink routed to HiFiBerry sink $HIFIBERRY_SINK ($HIFIBERRY_CARD_NAME)."
wait -n "$PIPEWIRE_PID" "$PULSE_PID" "$WIREPLUMBER_PID"
