#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "$BASH_SOURCE")/.." && pwd)"
HELPER="$ROOT_DIR/scripts/start-pipewire.sh"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

mkdir -p "$TMP_DIR/bin"
export DOCKER_LOG="$TMP_DIR/docker.log"
export DOCKER_VOLUME_MARKER="$TMP_DIR/volume-created"
export DOCKER_FAIL_INFO=0

cat > "$TMP_DIR/bin/docker" <<'MOCK'
#!/usr/bin/env bash
set -euo pipefail
printf '%s\n' "$*" >> "$DOCKER_LOG"
case "$*" in
  info)
    [[ "$DOCKER_FAIL_INFO" == 0 ]]
    ;;
  "compose version")
    exit 0
    ;;
  "volume inspect jee-pi-radio-pipewire-state")
    [[ -f "$DOCKER_VOLUME_MARKER" ]]
    ;;
  "volume create jee-pi-radio-pipewire-state")
    touch "$DOCKER_VOLUME_MARKER"
    printf '%s\n' jee-pi-radio-pipewire-state
    ;;
  "compose -f compose.yaml -f compose.pipewire.yaml up -d --build"*)
    exit 0
    ;;
  *)
    echo "Unexpected docker invocation: $*" >&2
    exit 90
    ;;
esac
MOCK
chmod +x "$TMP_DIR/bin/docker"

cat > "$TMP_DIR/bin/getent" <<'MOCK'
#!/usr/bin/env bash
set -euo pipefail
[[ "$*" == "group audio" ]] || exit 2
printf '%s\n' 'audio:x:29:'
MOCK
chmod +x "$TMP_DIR/bin/getent"

export PATH="$TMP_DIR/bin:/usr/bin:/bin"

assert_start_sequence() {
  local expected_runs="$1"
  local core='compose -f compose.yaml -f compose.pipewire.yaml up -d --build --wait --wait-timeout 120 audio mpd app'
  local airplay='compose -f compose.yaml -f compose.pipewire.yaml up -d --build --wait --wait-timeout 120 airplay'
  [[ "$(grep -c "^$core$" "$DOCKER_LOG")" == "$expected_runs" ]]
  [[ "$(grep -c "^$airplay$" "$DOCKER_LOG")" == "$expected_runs" ]]
  [[ "$(grep '^compose -f compose.yaml -f compose.pipewire.yaml up ' "$DOCKER_LOG" | tail -n 2)" == "$(printf '%s\n%s' "$core" "$airplay")" ]]
}

# First run provisions the persistent volume and starts core services before AirPlay.
bash "$HELPER"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
assert_start_sequence 1

# Repeated run reuses the volume and preserves the same two-phase startup sequence.
bash "$HELPER"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
assert_start_sequence 2

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "$HELPER" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
assert_start_sequence 2

echo "PipeWire setup tests passed: syntax, volume provisioning, idempotent rerun, staged core/AirPlay startup, and Docker failure handling."
