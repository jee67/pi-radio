#!/bin/sh
set -eu

pw-cli info 0 >/dev/null
wpctl status >/dev/null

pw-cli create-node adapter '{
    factory.name=support.null-audio-sink
    node.name=Pi-Radio-CI-Null-Sink
    node.description="Pi Radio CI Null Sink"
    media.class=Audio/Sink
    object.linger=true
    audio.position=[FL FR]
}' >/dev/null

attempt=0
until wpctl status | grep -q 'Pi Radio CI Null Sink'; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 20 ]; then
        echo "WirePlumber did not expose the CI null sink" >&2
        wpctl status >&2
        exit 1
    fi
    sleep 0.25
done

# Open an ALSA client stream through pipewire-alsa, without physical hardware.
aplay -D pipewire -t raw -f S16_LE -c 2 -r 48000 -d 1 /dev/zero
