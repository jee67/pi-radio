#!/bin/sh
set -eu

echo "[smoke] checking PipeWire core"
pw-cli info 0 >/dev/null
echo "[smoke] checking WirePlumber"
wpctl status >/dev/null

# Ensure a fresh device route starts at full output level instead of
# WirePlumber's built-in 40% default.
echo "[smoke] checking default sink volume setting"
sink_volume_setting="$(wpctl settings device.routes.default-sink-volume)"
if ! printf '%s\n' "$sink_volume_setting" | grep -Eq 'Value: 1(\.0+)?([[:space:]]|$)'; then
    echo "Expected device.routes.default-sink-volume to be 1.0 (100%)." >&2
    printf '%s\n' "$sink_volume_setting" >&2
    exit 1
fi

echo "[smoke] creating CI null sink"
pw-cli create-node adapter '{
    factory.name=support.null-audio-sink
    node.name=Pi-Radio-CI-Null-Sink
    node.description="Pi Radio CI Null Sink"
    media.class=Audio/Sink
    object.linger=true
    audio.position=[FL FR]
}' >/dev/null

attempt=0
sink_id=
while [ -z "$sink_id" ]; do
    sink_id="$(wpctl status | awk '
        /Pi Radio CI Null Sink/ {
            for (i = 1; i <= NF; i++) {
                if ($i ~ /^[0-9]+\.$/) {
                    sub(/\.$/, "", $i)
                    print $i
                    exit
                }
            }
        }')"
    if [ -n "$sink_id" ]; then
        break
    fi
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
        echo "WirePlumber did not expose the CI null sink" >&2
        wpctl status >&2
        exit 1
    fi
    sleep 0.25
done

# Make the test target explicit; CI has no physical audio device.
echo "[smoke] selecting CI null sink $sink_id"
wpctl set-default "$sink_id"
wpctl status | grep -F 'Pi Radio CI Null Sink' >/dev/null

# Exercise the ALSA compatibility PCM and send real PCM frames to the null sink.
echo "[smoke] playing PCM through ALSA pipewire plugin"
aplay -D pipewire -t raw -f S16_LE -c 2 -r 48000 -d 2 /dev/zero
