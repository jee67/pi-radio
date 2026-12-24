#!/bin/sh
set -eu

CARD_ID=sndrpihifiberry

# The ALSA card ID is exposed in the ALSA object's object.path. It is not
# guaranteed to be present as api.alsa.card.id on the PipeWire Node itself.
if ! pw-cli ls Node | grep -Fq "object.path = \"alsa:acp:$CARD_ID:"; then
    echo "The HiFiBerry ALSA card ID '$CARD_ID' is not exposed by PipeWire." >&2
    echo "Check host ALSA detection, /dev/snd access and WirePlumber's ALSA monitor." >&2
    exit 1
fi

status="$(wpctl status)"
if ! printf '%s\n' "$status" | grep -F 'HiFiBerry' | grep -q '\*'; then
    echo "HiFiBerry is present but is not the default PipeWire sink." >&2
    printf '%s\n' "$status" >&2
    exit 1
fi

echo "HiFiBerry is detected and selected as the default sink."
echo "A 440 Hz tone will now be sent through PipeWire for a short hardware check."
echo "Confirm that the tone is audible from the connected amplifier/speakers."
exec speaker-test -D pipewire -c 2 -t sine -f 440 -l 2
