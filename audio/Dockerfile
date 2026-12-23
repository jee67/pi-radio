FROM debian:trixie-slim

RUN apt-get update && apt-get install -y --no-install-recommends \
    pipewire pipewire-pulse wireplumber pulseaudio-utils alsa-utils tini \
    ca-certificates dbus \
    && rm -rf /var/lib/apt/lists/*

COPY 20-hifiberry.conf /etc/pipewire/pipewire.conf.d/20-hifiberry.conf
COPY start-audio.sh /usr/local/bin/start-audio
COPY healthcheck.sh /usr/local/bin/healthcheck-audio
RUN chmod +x /usr/local/bin/start-audio /usr/local/bin/healthcheck-audio

ENV XDG_RUNTIME_DIR=/run/pipewire \
    PIPEWIRE_RUNTIME_DIR=/run/pipewire \
    PULSE_RUNTIME_PATH=/run/pipewire/pulse \
    PULSE_SERVER=unix:/run/pipewire/pulse/native

HEALTHCHECK --interval=10s --timeout=5s --start-period=45s --retries=3 \
    CMD ["/usr/local/bin/healthcheck-audio"]

ENTRYPOINT ["/usr/bin/tini","--","/usr/local/bin/start-audio"]
