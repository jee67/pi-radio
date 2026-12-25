FROM debian:trixie-slim

ARG PIPEWIRE_VERSION=1.6.9-2~bpo13+1
ARG WIREPLUMBER_VERSION=0.5.12-1~bpo13+1

RUN printf '%s\n' \
      'Types: deb' \
      'URIs: http://deb.debian.org/debian' \
      'Suites: trixie-backports' \
      'Components: main' \
      'Signed-By: /usr/share/keyrings/debian-archive-keyring.gpg' \
      > /etc/apt/sources.list.d/trixie-backports.sources \
    && apt-get update \
    && apt-get install -y --no-install-recommends -t trixie-backports \
      pipewire="${PIPEWIRE_VERSION}" \
      pipewire-bin="${PIPEWIRE_VERSION}" \
      pipewire-alsa="${PIPEWIRE_VERSION}" \
      pipewire-pulse="${PIPEWIRE_VERSION}" \
      wireplumber="${WIREPLUMBER_VERSION}" \
      alsa-utils pulseaudio-utils ca-certificates \
    && rm -rf /var/lib/apt/lists/*

RUN groupadd --gid 10001 radio \
    && useradd --uid 10001 --gid radio --create-home --shell /usr/sbin/nologin radio \
    && install -d -o radio -g radio -m 0770 /run/pipewire \
    && install -d -o radio -g radio -m 0770 /run/pipewire/pulse \
    && install -d -o radio -g radio -m 0750 /home/radio/.local/state \
    && install -d -o radio -g radio -m 0750 /home/radio/.config/wireplumber/wireplumber.conf.d

ENV HOME=/home/radio \
    XDG_CONFIG_HOME=/home/radio/.config \
    XDG_STATE_HOME=/home/radio/.local/state \
    XDG_RUNTIME_DIR=/run/pipewire \
    PIPEWIRE_RUNTIME_DIR=/run/pipewire \
    PIPEWIRE_REMOTE=pipewire-0 \
    PULSE_RUNTIME_PATH=/run/pipewire/pulse \
    PULSE_SERVER=unix:/run/pipewire/pulse/native \
    PIPEWIRE_LOG_SYSTEMD=false

COPY --chown=radio:radio wireplumber/wireplumber.conf.d/60-hifiberry.conf \
    /home/radio/.config/wireplumber/wireplumber.conf.d/60-hifiberry.conf
COPY --chmod=0755 entrypoint.sh /usr/local/bin/entrypoint.sh
COPY --chmod=0755 pipewire-ready.sh /usr/local/bin/pipewire-ready.sh
COPY --chmod=0755 healthcheck.sh /usr/local/bin/healthcheck.sh
COPY --chmod=0755 smoke-test.sh /usr/local/bin/pipewire-smoke-test.sh
COPY --chmod=0755 hardware-test.sh /usr/local/bin/pipewire-hardware-test.sh

USER radio:radio

HEALTHCHECK --interval=5s --timeout=3s --start-period=20s --retries=12 \
    CMD ["/usr/local/bin/healthcheck.sh"]

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
