#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR/.."

# Use the host audio group when available; retain the Compose default otherwise.
AUDIO_GID="${AUDIO_GID:-$(getent group audio | cut -d: -f3 || true)}"
AUDIO_GID="${AUDIO_GID:-29}"
export AUDIO_GID

docker compose up -d --build --remove-orphans
