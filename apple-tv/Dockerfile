FROM debian:trixie-slim AS nqptp-build
ARG NQPTP_VERSION=1.2.9
RUN apt-get update && apt-get install -y --no-install-recommends \
    autoconf automake build-essential ca-certificates git libtool pkg-config \
    && rm -rf /var/lib/apt/lists/*
RUN git clone --depth 1 --branch "${NQPTP_VERSION}" https://github.com/mikebrady/nqptp.git /tmp/nqptp \
    && cd /tmp/nqptp \
    && autoreconf -fi \
    && ./configure --prefix=/usr/local \
    && make -j"$(nproc)" \
    && make install DESTDIR=/out

FROM python:3.12-slim-trixie
RUN apt-get update && apt-get install -y --no-install-recommends shairport-sync alsa-utils \
    && rm -rf /var/lib/apt/lists/*
COPY --from=nqptp-build /out/usr/local/bin/nqptp /usr/local/bin/nqptp
WORKDIR /srv
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt
COPY server.py .
ENV PYTHONUNBUFFERED=1
CMD ["sh","-c","nqptp -v & exec uvicorn server:app --host 0.0.0.0 --port 8090"]
