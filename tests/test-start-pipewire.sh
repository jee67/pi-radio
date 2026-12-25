#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
HELPER="${ROOT_DIR}/scripts/start-pipewire.sh"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "${TMP_DIR}"' EXIT

mkdir -p "${TMP_DIR}/bin"
export DOCKER_LOG="${TMP_DIR}/docker.log"
export DOCKER_VOLUME_MARKER="${TMP_DIR}/volume-created"
export DOCKER_FAIL_INFO=0

cat > "${TMP_DIR}/bin/docker" <<'MOCK'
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
chmod +x "${TMP_DIR}/bin/docker"

cat > "${TMP_DIR}/bin/getent" <<'MOCK'
#!/usr/bin/env bash
set -euo pipefail
[[ "$*" == "group audio" ]] || exit 2
printf '%s\n' 'audio:x:29:'
MOCK
chmod +x "${TMP_DIR}/bin/getent"

export PATH="${TMP_DIR}/bin:/usr/bin:/bin"

# First run provisions the external volume before Compose starts.
bash "${HELPER}"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
grep -q '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build --wait --wait-timeout 120 audio mpd app

# Repeated run reuses the volume and does not recreate or reset it.
bash "${HELPER}"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build --wait --wait-timeout 120 audio mpd app

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "${HELPER}" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

echo "PipeWire setup tests passed: syntax, first-time volume creation, idempotent rerun, and Docker failure handling."
 "$DOCKER_LOG"
grep -q '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build --wait --wait-timeout 120 airplay

# Repeated run reuses the volume and does not recreate or reset it.
bash "${HELPER}"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "${HELPER}" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

echo "PipeWire setup tests passed: syntax, first-time volume creation, idempotent rerun, and Docker failure handling."
 "$DOCKER_LOG"

# Repeated run reuses the volume and does not recreate or reset it.
bash "${HELPER}"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "${HELPER}" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

echo "PipeWire setup tests passed: syntax, first-time volume creation, idempotent rerun, and Docker failure handling."
 "$DOCKER_LOG")" == 2 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build --wait --wait-timeout 120 airplay

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "${HELPER}" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

echo "PipeWire setup tests passed: syntax, first-time volume creation, idempotent rerun, and Docker failure handling."
 "$DOCKER_LOG"
grep -q '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build --wait --wait-timeout 120 airplay

# Repeated run reuses the volume and does not recreate or reset it.
bash "${HELPER}"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "${HELPER}" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

echo "PipeWire setup tests passed: syntax, first-time volume creation, idempotent rerun, and Docker failure handling."
 "$DOCKER_LOG"

# Repeated run reuses the volume and does not recreate or reset it.
bash "${HELPER}"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "${HELPER}" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

echo "PipeWire setup tests passed: syntax, first-time volume creation, idempotent rerun, and Docker failure handling."
 "$DOCKER_LOG")" == 2 ]]

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "${HELPER}" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

echo "PipeWire setup tests passed: syntax, first-time volume creation, idempotent rerun, and Docker failure handling."
 "$DOCKER_LOG"
grep -q '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build --wait --wait-timeout 120 airplay

# Repeated run reuses the volume and does not recreate or reset it.
bash "${HELPER}"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "${HELPER}" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

echo "PipeWire setup tests passed: syntax, first-time volume creation, idempotent rerun, and Docker failure handling."
 "$DOCKER_LOG"

# Repeated run reuses the volume and does not recreate or reset it.
bash "${HELPER}"
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

# Docker daemon failure must stop before volume provisioning or Compose startup.
export DOCKER_FAIL_INFO=1
if bash "${HELPER}" >/dev/null 2>&1; then
  echo "Expected startup helper to fail when Docker daemon is unavailable" >&2
  exit 1
fi
[[ "$(grep -c '^volume create jee-pi-radio-pipewire-state$' "$DOCKER_LOG")" == 1 ]]
[[ "$(grep -c '^compose -f compose.yaml -f compose.pipewire.yaml up -d --build$' "$DOCKER_LOG")" == 2 ]]

echo "PipeWire setup tests passed: syntax, first-time volume creation, idempotent rerun, and Docker failure handling."
