# Changelog

## 2.0.2 — 2026-12-25

- Make the browser HTML5 player follow the selected audio source: internet radio continues to use the selected station preview, while AirPlay 2 uses a dedicated read-only MP3 stream from `airplay_sink.monitor`.
- Add an isolated PHP streaming endpoint and FFmpeg encoding in the app container. The endpoint only reads the existing PipeWire monitor and is available only while AirPlay is selected; it does not change PipeWire routing, Shairport Sync, MPD or the physical DAC path.
- Preserve the standard direct-ALSA deployment. Browser streaming through the AirPlay monitor requires the optional PipeWire deployment and still requires end-to-end browser validation on the target Raspberry Pi.

## 2.0.1 — 2026-12-25

- Configure the dedicated AirPlay PipeWire-Pulse sink as 48 kHz, 32-bit little-endian stereo, matching Shairport Sync's explicit PulseAudio output format. The radio sink and direct-ALSA deployment remain unchanged.
- Pin Shairport Sync's PulseAudio output to 48 kHz, `S32_LE` and two channels so AirPlay 2 does not negotiate an unspecified output format against the fixed virtual sink.
- This is a controlled format/compatibility change for the AirPlay route; audible improvement and absence of clipping still require playback validation on the target Raspberry Pi.

## 2.0.0 — 2026-12-25

- Promote the optional PipeWire deployment with its always-on AirPlay 2 receiver to the 2.0.0 stable release after end-to-end operation and source switching were confirmed on the Raspberry Pi.
- Provide independent radio and AirPlay virtual sinks, exclusive routing to the physical DAC, validated source switching and rollback while preserving the default direct-ALSA deployment and MPD playback configuration.
- Align the application version, startup banner and documentation on 2.0.0; retain the detailed 1.8.x implementation history below.

## 1.8.8 — 2026-12-25

- Fix PipeWire source switching when `pactl` emits a non-fatal PulseAudio cookie warning on stderr. Capture stdout and stderr separately so warning text cannot be mistaken for the numeric module ID returned by `load-module`.
- Include stderr details when a PipeWire command actually exits unsuccessfully, while retaining successful stdout output for module-ID validation.

## 1.8.7 — 2026-12-25

- Reconcile stale PipeWire loopback module IDs when exactly one active route reaches the physical DAC and its source matches the selected source.
- Preserve the original source-switch failure and the rollback failure separately in server logs and the API response, rather than masking both behind a generic recovery message.
- Verify the restored route and persist its actual runtime-generated module ID.

## 1.8.6 — 2026-12-25

- Make DAC source selection exclusive: remove every existing loopback to the physical DAC before creating the selected source route, rather than unloading only the last recorded module ID.
- Validate that exactly one loopback reaches the physical DAC and that its source and module ID match the selected source; surface duplicate or mismatched routes as an explicit status error.
- Verify the newly created route before reporting a successful switch and retain rollback to the previous source on failure.

## 1.8.5 — 2026-12-25

- Fix PHP access to PipeWire runtime state and control socket by adding Apache's `www-data` account to the configurable shared runtime group inside the app image; Compose `group_add` alone is not sufficient after Apache drops privileges.
- Pass `PIPEWIRE_GID` as an app-image build argument so the image group matches the audio container's runtime group.
- Report missing and unreadable audio state files as distinct diagnostics instead of conflating permission failures with missing files.
- Add CI coverage for the Apache runtime user's effective group membership and read/write access to group-owned runtime state files.


## 1.8.4 — 2026-12-25

- Keep the radio/AirPlay source selector visible when the backend status request fails; show the diagnostic in the live status area so users can recover or retry instead of losing the controls.
- Preserve the backend's strict route validation and rollback behavior; this UI change does not bypass PipeWire safety checks. Backend selection failures remain visible to the user.


## 1.8.3 — 2026-12-25

- Fix AirPlay startup by selecting Shairport Sync's actual `pulseaudio` backend name; the previous `pa` value is not a supported backend.
- Explicitly configure Shairport Sync's PulseAudio sink as `airplay_sink`; `PULSE_SINK` is not consumed by this Shairport Sync backend and therefore did not guarantee the intended PipeWire route.
- Wait for the shared PipeWire PulseAudio socket and the dedicated `airplay_sink` before starting Shairport Sync, and pass the dedicated configuration file with `-c`.
- Extend regression validation to enforce the backend, config-file and virtual-sink contract. This validates configuration and startup logic; an actual AirPlay sender session and audible Raspberry Pi output still require hardware testing.

## 1.8.2 — 2026-12-25

- Fix AirPlay startup under Debian `/bin/sh`: replace unsupported `wait -n` with POSIX-compatible child-process supervision.
- Prevent stale D-Bus pidfiles in the persistent shared runtime volume by starting the system bus without a pidfile.

## 1.8.1 — 2026-12-25

- Fix PipeWire startup on existing Docker runtime volumes: do not attempt to chmod mounted runtime directories as the unprivileged `radio` user. Preserve provisioned ownership and rely on writable group permissions.

## 1.8.0 — 2026-12-25

- Make AirPlay 2 startup an explicit second phase in `scripts/start-pipewire.sh`.
- Start PipeWire/WirePlumber and wait for the audio backend to become healthy before starting MPD and the web interface.
- Start the AirPlay 2 service separately after the core services; wait for its Shairport Sync and NQPTP healthcheck before reporting success.
- Keep the existing MPD `pipewire-alsa` output, independent virtual sinks, source selector and direct-ALSA deployment unchanged.

## 1.7.3 — 2026-12-25

- Add an always-on AirPlay 2 receiver to the optional PipeWire deployment using Shairport Sync and NQPTP.
- Keep MPD on its existing pipewire-alsa output, targeting the dedicated radio_sink with PIPEWIRE_NODE; Shairport Sync uses the PulseAudio-compatible airplay_sink.
- Separate internet radio and AirPlay into independent virtual sinks.
- Route only the selected source to the physical DAC; keep MPD playback and AirPlay reception independent.
- Add a web-interface source selector with backend route validation and rollback on switch failure.
- Preserve the standard direct-ALSA deployment; AirPlay is enabled with the PipeWire startup helper.

## 1.7.2 — 2026-12-24

- Create the persistent external WirePlumber state volume automatically during PipeWire startup and updates.
- Route the PipeWire update procedure through the shared startup helper, preserving orphan-container cleanup.
- Separate fast installation/update-script validation from the full audio integration matrix.
- Retain the complete AMD64 and ARM64 integration tests for changes to PipeWire, MPD, Compose and audio images.
