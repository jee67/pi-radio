## AirPlay 2 as a second audio source (test version 1.7.0)

Shairport Sync with AirPlay 2 and NQPTP starts automatically. PipeWire exposes two virtual PulseAudio inputs: `radio_sink` for MPD and `airplay_sink` for AirPlay. The audio service identifies the physical HiFiBerry DAC+ by ALSA card name `snd_rpi_hifiberry_dacplus`; if the card is not found, the audio matrix fails closed instead of routing to HDMI or another output.

The source selector switches the single active PipeWire loopback between the selected virtual input and the fixed HiFiBerry output. The AirPlay receiver remains active while internet radio is selected.

GitHub Actions validates configuration and syntax and builds all four Docker images explicitly for `linux/arm64`. This validates image builds, not the physical DAC or network discovery on the Pi.

The ALSA card name can optionally be changed through `HIFIBERRY_CARD_NAME` in `.env` if the kernel reports a different name.
