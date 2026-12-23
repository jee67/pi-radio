#!/bin/bash
set -euo pipefail
umask 0000
: "${HIFIBERRY_CARD_NAME:=snd_rpi_hifiberry_dacplus}"
mkdir -p /run/pipewire/pulse
chmod 0777 /run/pipewire /run/pipewire/pulse
export XDG_RUNTIME_DIR=/run/pipewire PIPEWIRE_RUNTIME_DIR=/run/pipewire PULSE_RUNTIME_PATH=/run/pipewire
pipewire --system --no-daemon &
PIPEWIRE_PID=$!
pipewire-pulse --system --no-daemon &
PULSE_PID=$!
wireplumber --system --no-daemon &
WIREPLUMBER_PID=$!
cleanup() { kill "$WIREPLUMBER_PID" "$PULSE_PID" "$PIPEWIRE_PID" 2>/dev/null || true; }
trap cleanup EXIT INT TERM
for _ in $(seq 1 60); do
  if pactl info >/dev/null 2>&1; then break; fi
  sleep 1
done
pactl info >/dev/null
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
  echo "HiFiBerry ALSA card '$HIFIBERRY_CARD_NAME' not found; refusing to route audio to another device." >&2
  pactl list short sinks >&2 || true
  exit 1
fi
pactl load-module module-null-sink sink_name=radio_sink sink_properties=device.description=PiRadio_Radio rate=44100 channels=2
pactl load-module module-null-sink sink_name=airplay_sink sink_properties=device.description=PiRadio_AirPlay rate=44100 channels=2
pactl load-module module-loopback source=radio_sink.monitor sink="$HIFIBERRY_SINK" latency_msec=40
pactl load-module module-loopback source=airplay_sink.monitor sink="$HIFIBERRY_SINK" latency_msec=40
pactl set-sink-mute radio_sink 0
pactl set-sink-mute airplay_sink 1
echo "PipeWire ready; physical output is $HIFIBERRY_SINK ($HIFIBERRY_CARD_NAME)."
wait -n "$PIPEWIRE_PID" "$PULSE_PID" "$WIREPLUMBER_PID"
