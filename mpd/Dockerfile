FROM debian:trixie-slim
RUN apt-get update && apt-get install -y --no-install-recommends mpd alsa-utils ca-certificates \
    && mpd --version | grep -qi pulse \\\n    && rm -rf /var/lib/apt/lists/* \
    && mkdir -p /var/lib/mpd/playlists
COPY mpd.conf /etc/mpd.conf
EXPOSE 6600
CMD ["mpd", "--no-daemon", "/etc/mpd.conf"]
