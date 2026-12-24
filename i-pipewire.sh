#!/usr/bin/env bash
set -Eeuo pipefail

cd /opt/jee-pi-radio

git pull --ff-only origin main

# Use the same provisioning path as a first-time PipeWire start. It creates
# the external WirePlumber state volume before Compose validates the project.
exec bash scripts/start-pipewire.sh --remove-orphans
