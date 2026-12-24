#!/usr/bin/env bash
set -euo pipefail

cd /opt/jee-pi-radio

git pull --ff-only

docker compose up -d --build --remove-orphans
