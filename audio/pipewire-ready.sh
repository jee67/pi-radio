#!/bin/sh
set -eu

pw-cli info 0 >/dev/null 2>&1
wpctl status >/dev/null 2>&1

if [ "${1:-}" = "--sink" ]; then
    if ! pw-cli ls Node 2>/dev/null | grep -Fq 'media.class = "Audio/Sink"'; then
        echo "No PipeWire playback sink is available" >&2
        exit 1
    fi
fi
