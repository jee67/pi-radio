FROM php:8.3-apache

# Apache drops privileges to www-data and rebuilds supplementary groups
# from /etc/group. Add that account to the shared PipeWire runtime group;
# Compose group_add alone is not retained by Apache's privilege drop.
ARG PIPEWIRE_GID=10001
RUN groupadd --gid "${PIPEWIRE_GID}" pipewire-runtime \
    && usermod --append --groups pipewire-runtime www-data
RUN apt-get update && apt-get install -y --no-install-recommends libsqlite3-dev libcurl4-openssl-dev pulseaudio-utils ffmpeg \
    && docker-php-ext-install pdo_sqlite sockets curl \
    && rm -rf /var/lib/apt/lists/*
RUN a2enmod headers
COPY . /var/www/html/
RUN mkdir -p /var/www/html/data && chown -R www-data:www-data /var/www/html/data
EXPOSE 80
