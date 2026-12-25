#!/usr/bin/env bash
# Start Pi Radio with the optional PipeWire backend.
set -Eeuo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(cd -- "${SCRIPT_DIR}/.." && pwd)"
cd "${PROJECT_DIR}"

command -v docker >/dev/null 2>&1 || {
  echo "ERROR: Docker CLI is not installed or not in PATH." >&2
  exit 1
}
docker info >/dev/null 2>&1 || {
  echo "ERROR: Docker daemon is unavailable or the current user lacks permission." >&2
  exit 1
}
docker compose version >/dev/null 2>&1 || {
  echo "ERROR: Docker Compose plugin is unavailable." >&2
  exit 1
}

STATE_VOLUME="jee-pi-radio-pipewire-state"
if ! docker volume inspect "${STATE_VOLUME}" >/dev/null 2>&1; then
  echo "Creating persistent WirePlumber state volume: ${STATE_VOLUME}"
  docker volume create "${STATE_VOLUME}" >/dev/null
fi

if [[ -z "${AUDIO_GID:-}" ]]; then
  AUDIO_GID="$(getent group audio | cut -d: -f3 || true)"
fi
if [[ ! "${AUDIO_GID}" =~ ^[0-9]+$ ]]; then
  echo "ERROR: AUDIO_GID must be a numeric host audio-group ID; set it explicitly if the group is not named 'audio'." >&2
  exit 1
fi
export AUDIO_GID
export PIPEWIRE_GID="${PIPEWIRE_GID:-10001}"

echo "Starting Pi Radio core services with PipeWire (AUDIO_GID=${AUDIO_GID}, PIPEWIRE_GID=${PIPEWIRE_GID})."
COMPOSE=(docker compose -f compose.yaml -f compose.pipewire.yaml)

# Bring up PipeWire/WirePlumber first and wait until the audio service is healthy.
# MPD and the web app are started only after the audio backend is ready.
"${COMPOSE[@]}" up -d --build --wait --wait-timeout 120 "$@" audio mpd app

# Start the AirPlay 2 receiver as an explicit second phase. Its Compose
# dependency requires the healthy PipeWire audio service; --wait also checks
# the Shairport Sync and NQPTP process healthcheck before returning.
echo "Starting AirPlay 2 receiver (Shairport Sync + NQPTP)."
"${COMPOSE[@]}" up -d --build --wait --wait-timeout 120 "$@" airplay

echo "Pi Radio 1.8.0 is running. AirPlay 2 receiver is healthy."
