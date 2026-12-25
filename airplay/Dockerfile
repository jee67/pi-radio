FROM debian:trixie-slim AS build
ARG NQPTP_VERSION=1.2.9
ARG SHAIRPORT_SYNC_REF=43e54632377e80e9486aa09a9cadcc057bf50c3e

RUN apt-get update && apt-get install -y --no-install-recommends \
    autoconf automake build-essential ca-certificates git libtool pkg-config \
    libdaemon-dev libpopt-dev libconfig-dev libasound2-dev libpulse-dev libssl-dev \
    libsoxr-dev libavahi-client-dev libplist-dev libsodium-dev uuid-dev libgcrypt-dev \
    libavutil-dev libavcodec-dev libavformat-dev libswresample-dev xxd libplist-utils \
    libcap-dev && rm -rf /var/lib/apt/lists/*

RUN git clone --depth 1 --branch "${NQPTP_VERSION}" https://github.com/mikebrady/nqptp.git /tmp/nqptp \
    && cd /tmp/nqptp && autoreconf -fi && ./configure --prefix=/usr/local \
    && make -j"$(nproc)" && make install

RUN git clone https://github.com/mikebrady/shairport-sync.git /tmp/shairport-sync \
    && cd /tmp/shairport-sync && git checkout "${SHAIRPORT_SYNC_REF}" \
    && autoreconf -fi \
    && ./configure --prefix=/usr/local --with-airplay-2 --with-avahi --with-pulseaudio --with-ssl=openssl --with-soxr \
    && make -j"$(nproc)" \
    && shairport_version="$(/tmp/shairport-sync/shairport-sync -V 2>&1)" \
    && printf '%s\n' "$shairport_version" | grep -q "PulseAudio" \
    && make install DESTDIR=/out

FROM debian:trixie-slim
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpulse0 pulseaudio-utils libpopt0 libssl3 libconfig11 libsoxr0 libavahi-client3 avahi-daemon dbus \
    libplist-2.0-4 libsodium23 libgcrypt20 libuuid1 libavutil59 libavcodec61 \
    libavformat61 libswresample5 libcap2 tini ca-certificates \
    && rm -rf /var/lib/apt/lists/*

COPY --from=build /usr/local/bin/nqptp /usr/local/bin/nqptp
COPY --from=build /out/usr/local/ /usr/local/
COPY shairport-sync.conf /etc/shairport-sync.conf
COPY start-airplay.sh /usr/local/bin/start-airplay
RUN chmod 0644 /etc/shairport-sync.conf \
    && grep -Fq 'sink = "airplay_sink";' /etc/shairport-sync.conf \
    && chmod 0755 /usr/local/bin/start-airplay \
    && ldd /usr/local/bin/nqptp \
    && ! ldd /usr/local/bin/nqptp | grep -q 'not found' \
    && ldd /usr/local/bin/shairport-sync \
    && ! ldd /usr/local/bin/shairport-sync | grep -q 'not found'

ENV PULSE_SERVER=unix:/run/pipewire/pulse/native
HEALTHCHECK --interval=10s --timeout=3s --start-period=20s --retries=3 \
    CMD sh -c 'test -s /run/pipewire/nqptp.pid && test -s /run/pipewire/shairport-sync.pid && kill -0 "$(cat /run/pipewire/nqptp.pid)" && kill -0 "$(cat /run/pipewire/shairport-sync.pid)"'
ENTRYPOINT ["/usr/bin/tini","--","/usr/local/bin/start-airplay"]
