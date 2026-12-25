#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$root"

grep -Fq "airplay_sink.monitor" app/airplay-stream.php
grep -Fq "libmp3lame" app/airplay-stream.php
grep -Fq "ffmpeg" app/Dockerfile
grep -Fq "airplay-stream.php" app/index.php
grep -Fq "jee-audio-source-change" app/index.php
grep -Fq "jee-audio-source-change" app/audio-source.js
grep -Fq "define('APP_VERSION', '2.0.2')" app/version.php

echo "AirPlay browser-stream integration contract: OK"
