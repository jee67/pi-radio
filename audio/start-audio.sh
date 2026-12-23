#!/bin/bash
set -eu
mkdir -p /run/pipewire/pulse
chmod 0777 /run/pipewire /run/pipewire/pulse
export XDG_RUNTIME_DIR=/run/pipewire PIPEWIRE_RUNTIME_DIR=/run/pipewire PULSE_RUNTIME_PATH=/run/pipewire
pipewire --system --no-daemon &
PIPEWIRE_PID=$!
pipewire-pulse --system --no-daemon &
PULSE_PID=$!
cleanup(){ kill "$WIREPLUMBER_PID" "$PULSE_PID" "$PIPEWIRE_PID" 2>/dev/null || true; }
trap cleanup EXIT INT TERM
i=0
until pactl info >/dev/null 2>&1; do
  i=$((i+1)); [ "$i" -lt 60 ] || { echo "PipeWire Pulse socket did not become ready" >&2; exit 1; }
  sleep 1
done
# Separate virtual sinks keep the two players independent. Loopbacks feed the
# selected sink to the physical default ALSA sink; the inactive sink is muted.
pactl load-module module-null-sink sink_name=radio_sink sink_properties=device.description=PiRadio_Radio
pactl load-module module-null-sink sink_name=airplay_sink sink_properties=device.description=PiRadio_AirPlay
pactl load-module module-loopback source=radio_sink.monitor sink=@DEFAULT_SINK@ latency_msec=40
pactl load-module module-loopback source=airplay_sink.monitor sink=@DEFAULT_SINK@ latency_msec=40
pactl set-sink-mute radio_sink 0
pactl set-sink-mute airplay_sink 1
wait -n "$PIPEWIRE_PID" "$PULSE_PID" "$WIREPLUMBER_PID"
