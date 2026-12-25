#!/bin/sh
set -eu

umask 0007
: "${XDG_RUNTIME_DIR:=/run/pipewire}"
export XDG_RUNTIME_DIR
export PIPEWIRE_RUNTIME_DIR="${PIPEWIRE_RUNTIME_DIR:-$XDG_RUNTIME_DIR}"
export PIPEWIRE_REMOTE="${PIPEWIRE_REMOTE:-pipewire-0}"
export PULSE_RUNTIME_PATH="${PULSE_RUNTIME_PATH:-$XDG_RUNTIME_DIR/pulse}"
export PULSE_SERVER="${PULSE_SERVER:-unix:$PULSE_RUNTIME_PATH/native}"

if [ ! -d "$XDG_RUNTIME_DIR" ] || [ ! -w "$XDG_RUNTIME_DIR" ]; then
    echo "PipeWire runtime directory is missing or not writable: $XDG_RUNTIME_DIR" >&2
    exit 1
fi
# The runtime path is a Docker named-volume mount. Its directory ownership
# is established when the volume is created; an unprivileged process may be
# allowed to write through group permissions without being allowed to chmod it.
# Do not chmod either mount point here: doing so makes the container restart-loop
# when the volume is owned by root or another UID.
mkdir -p "$PULSE_RUNTIME_PATH"
rm -f "$XDG_RUNTIME_DIR/pipewire.pid" "$XDG_RUNTIME_DIR/wireplumber.pid"

PIPEWIRE_PID=
WIREPLUMBER_PID=
PULSE_PID=

stop_children() {
    trap - EXIT TERM INT HUP
    for pid in "$PULSE_PID" "$WIREPLUMBER_PID" "$PIPEWIRE_PID"; do
        [ -n "$pid" ] && kill "$pid" 2>/dev/null || true
    done
    for pid in "$PULSE_PID" "$WIREPLUMBER_PID" "$PIPEWIRE_PID"; do
        [ -n "$pid" ] && wait "$pid" 2>/dev/null || true
    done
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
        if [ "$attempt" -ge 60 ]; then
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

sink_exists() {
    pactl list short sinks | awk -v wanted="$1" '$2 == wanted { found=1 } END { exit !found }'
}

pipewire &
PIPEWIRE_PID=$!
printf '%s\n' "$PIPEWIRE_PID" > "$XDG_RUNTIME_DIR/pipewire.pid"
wait_for "PipeWire server socket" pw-cli info 0

wireplumber --profile=main-embedded &
WIREPLUMBER_PID=$!
printf '%s\n' "$WIREPLUMBER_PID" > "$XDG_RUNTIME_DIR/wireplumber.pid"
wait_for "WirePlumber session" /usr/local/bin/pipewire-ready.sh --sink

pipewire-pulse &
PULSE_PID=$!
wait_for "PipeWire PulseAudio protocol socket" pactl info

# Capture the physical default selected by WirePlumber before creating
# virtual sinks; never allow a virtual sink to become the DAC target.
PHYSICAL_SINK="$(pactl get-default-sink)"
case "$PHYSICAL_SINK" in
    ""|radio_sink|airplay_sink)
        echo "WirePlumber did not expose a physical default audio sink; refusing to route." >&2
        exit 1
        ;;
esac

# Create independent sources. MPD and Shairport Sync never write directly
# to the physical DAC; only the selected source is looped back to that sink.
if ! sink_exists radio_sink; then
    pactl load-module module-null-sink sink_name=radio_sink sink_properties=device.description=PiRadio_Radio rate=44100 channels=2 >/dev/null
fi
if ! sink_exists airplay_sink; then
    pactl load-module module-null-sink sink_name=airplay_sink sink_properties=device.description=PiRadio_AirPlay format=s32le rate=48000 channels=2 >/dev/null
fi

# pipewire-alsa resolves PIPEWIRE_NODE against the PipeWire node.name.
pipewire_node_exists() {
    pw-cli ls Node | grep -F "node.name = \"$1\"" >/dev/null
}
wait_for "PipeWire radio_sink node for MPD/pipewire-alsa" pipewire_node_exists radio_sink
wait_for "PipeWire airplay_sink node for Shairport Sync" pipewire_node_exists airplay_sink

ROUTE_ID="$(pactl load-module module-loopback source=radio_sink.monitor sink="$PHYSICAL_SINK" latency_msec=40)"
case "$ROUTE_ID" in
    ''|*[!0-9]*) echo "PipeWire returned an invalid initial route ID." >&2; exit 1 ;;
esac
printf '%s\n' "$ROUTE_ID" > "$XDG_RUNTIME_DIR/route-module-id"
printf '%s\n' "$PHYSICAL_SINK" > "$XDG_RUNTIME_DIR/physical-sink"
printf '%s\n' radio > "$XDG_RUNTIME_DIR/active-source"
chmod 0660 "$XDG_RUNTIME_DIR/route-module-id" "$XDG_RUNTIME_DIR/physical-sink" "$XDG_RUNTIME_DIR/active-source"

echo "PipeWire, PulseAudio compatibility and radio-to-DAC route are ready."
while process_running "$PIPEWIRE_PID" && process_running "$WIREPLUMBER_PID" && process_running "$PULSE_PID"; do
    sleep 1
done
echo "PipeWire, WirePlumber or PipeWire-Pulse exited unexpectedly." >&2
exit 1
