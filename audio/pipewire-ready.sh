#!/bin/sh
set -eu

pw-cli info 0 >/dev/null 2>&1
wpctl status >/dev/null 2>&1

if [ "${1:-}" = "--sink" ]; then
    if ! wpctl status | awk '
        /Sinks:/ { in_sinks = 1; next }
        /Sources:/ { in_sinks = 0 }
        in_sinks && /\*/ { found = 1 }
        END { exit !found }
    '; then
        echo "WirePlumber has not selected a default playback sink" >&2
        exit 1
    fi
fi
