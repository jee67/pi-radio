#!/usr/bin/env bash
set -euo pipefail

cd /opt/jee-pi-radio

git pull --ff-only origin main

export AUDIO_GID="$(getent group audio | cut -d: -f3)"
export PIPEWIRE_GID=10001

docker compose -f compose.yaml -f compose.pipewire.yaml up -d --build --remove-orphans
