#!/usr/bin/env bash
set -euo pipefail

cd /opt/jee-pi-radio

git pull --ff-only

docker compose -f compose.yaml -f compose.pipewire.yaml up -d --build --remove-orphans
