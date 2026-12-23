FROM debian:trixie-slim
RUN apt-get update && apt-get install -y --no-install-recommends pipewire pipewire-pulse wireplumber pulseaudio-utils alsa-utils tini ca-certificates && rm -rf /var/lib/apt/lists/*
COPY start-audio.sh /usr/local/bin/start-audio
COPY healthcheck.sh /usr/local/bin/healthcheck-audio
RUN chmod +x /usr/local/bin/start-audio /usr/local/bin/healthcheck-audio
ENV XDG_RUNTIME_DIR=/run/pipewire PIPEWIRE_RUNTIME_DIR=/run/pipewire PULSE_RUNTIME_PATH=/run/pipewire/pulse
HEALTHCHECK --interval=10s --timeout=5s --start-period=90s --retries=3 CMD ["/usr/local/bin/healthcheck-audio"]
ENTRYPOINT ["/usr/bin/tini","--","/usr/local/bin/start-audio"]
