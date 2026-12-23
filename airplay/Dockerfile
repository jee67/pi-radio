FROM debian:trixie-slim AS build
ARG NQPTP_VERSION=1.2.9
RUN apt-get update && apt-get install -y --no-install-recommends autoconf automake build-essential ca-certificates git libtool pkg-config libpulse-dev libssl-dev libconfig-dev libasound2-dev libsoxr-dev libavahi-client-dev \
 && rm -rf /var/lib/apt/lists/*
RUN git clone --depth 1 --branch "${NQPTP_VERSION}" https://github.com/mikebrady/nqptp.git /tmp/nqptp \
 && cd /tmp/nqptp && autoreconf -fi && ./configure --prefix=/usr/local && make -j"$(nproc)" && make install
RUN git clone --depth 1 https://github.com/mikebrady/shairport-sync.git /tmp/shairport-sync \
 && cd /tmp/shairport-sync && autoreconf -fi \
 && ./configure --prefix=/usr/local --with-pa --with-airplay-2 --with-avahi --with-ssl=openssl --with-soxr \
 && make -j"$(nproc)" && make install DESTDIR=/out
FROM debian:trixie-slim
RUN apt-get update && apt-get install -y --no-install-recommends libpulse0 libssl3 libconfig9 libsoxr0 libavahi-client3 avahi-daemon dbus tini ca-certificates \
 && rm -rf /var/lib/apt/lists/*
COPY --from=build /usr/local/bin/nqptp /usr/local/bin/nqptp
COPY --from=build /out/usr/local/ /usr/local/
COPY start-airplay.sh /usr/local/bin/start-airplay
RUN chmod +x /usr/local/bin/start-airplay
ENV PULSE_SERVER=unix:/run/pipewire/pulse/native
ENTRYPOINT ["/usr/bin/tini","--","/usr/local/bin/start-airplay"]
