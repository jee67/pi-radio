# Pi Radio

**Current version: 2.0.2**


Standalone internet radio for Raspberry Pi and other Linux computers, with a lightweight web interface and ALSA audio output.

Zie README.nl.md voor een Nederlandse toelichting.

![Pi Radio playback interface](docs/images/pi-radio-preview.jpg)

*Pi Radio web interface showing the currently playing station, playback controls, volume and saved stations.*

## Supported hardware and platforms

- **Raspberry Pi:** Raspberry Pi 3, 4 and 5.
- **Other Linux computers:** x86-64/AMD64 and ARM64 systems may be suitable, including mini PCs and other single-board computers, provided Docker, Compose and ALSA are available.
- **Operating system:** a current 64-bit Linux distribution with Docker Engine and the Docker Compose plugin is recommended.
- **Audio:** the host must expose an ALSA audio device through `/dev/snd`. On a Raspberry Pi this could be onboard audio or a HiFiBerry DAC; on other computers, a compatible internal or USB sound card can be used.

These platform references are compatibility guidelines, not a claim that every individual model has been tested. Actual operation depends on CPU architecture, available Docker images, the Linux kernel and audio drivers.

## Established design decisions

- Initially developed and brought into operation on a Raspberry Pi 3B; other compatible Raspberry Pi and Linux platforms may also be used. Configure the local network address for your own environment.
- Operating system: Raspberry Pi OS Lite 64-bit (to be verified on the device).
- Deployment: Docker Compose.
- Audio engine: MPD.
- Backend: PHP 8.3.
- Storage: SQLite.
- Audio output: HiFiBerry DAC+ RCA by default; the onboard analogue 3.5 mm output can also be configured.
- Controls: responsive web interface, with a design inspired by the existing JEE/Pioneer radio interface.
- Software volume control and mute from the web interface.

## Core functionality 1.1.0

- Play internet radio stations.
- Add, edit and remove stations.
- Manage favourites.
- Play, pause and stop.
- Previous and next station.
- Volume control from 0–100% and mute.
- Display the current station and playback status.
- Persist the last-played station and volume.
- Optionally play the selected station directly in the browser, independently of MPD; browser playback can be enabled or disabled with a separate button.
- Store Radio Browser search filters and sorting preferences locally in the browser and restore them after reload.
- Recovery behaviour after restart and temporary internet outages.

## Language selection

The web interface supports Dutch and English. Use the globe icon in the top-right corner to select a language. The selection is stored locally in the browser. Only fixed Pi Radio interface text is translated; station names, metadata and directory information remain in their original language. Translations are centralised in `app/i18n.js`, allowing additional languages to be added later.

## Configure the audio output

MPD uses ALSA and selects the output by ALSA card ID rather than by a numeric card number. This keeps the selection stable if the order of ALSA cards changes.

By default, `mpd/mpd.conf` is configured as follows:

```ini
audio_output {
    type "alsa"
    name "HiFiBerry DAC+ RCA"
    device "hw:CARD=sndrpihifiberry,DEV=0"
    mixer_type "software"
}
```

The HiFiBerry DAC+ RCA must be enabled on the Raspberry Pi with the appropriate device-tree overlay in `/boot/firmware/config.txt`:

```ini
dtoverlay=hifiberry-dacplus
```

After changing the overlay, reboot the Raspberry Pi. Then check on the host:

```bash
aplay -l
aplay -L
```

The list should show a card with ID `sndrpihifiberry`. The MPD container is given access to `/dev/snd` through Compose.

On a Raspberry Pi without a HiFiBerry, the onboard 3.5 mm output can be used by changing the device line in `mpd/mpd.conf` to the ALSA card ID reported on that device by `aplay -L`. On Raspberry Pi OS this is usually `hw:CARD=Headphones,DEV=0`. Also update the name in `audio_output`. Prefer the card ID rather than `hw:0,0` or `hw:1,0`.

After changing `mpd/mpd.conf`, run:

```bash
docker compose restart mpd
docker compose logs --tail=50 mpd
```

## Optional PipeWire audio backend

The existing direct ALSA configuration remains the default. To run MPD through PipeWire instead, use the additional Compose file. This mode is opt-in and does not change the standard `docker compose` deployment.

Requirements:
- Docker Compose v2.24.0 or newer (the overlay uses the `!reset` merge tag).
- A Linux host exposing its sound devices at `/dev/snd` and the udev database at `/run/udev`.
- The host audio group ID, supplied as `AUDIO_GID`. Find it with `getent group audio | cut -d: -f3`.
- `PIPEWIRE_GID` is normally left at `10001`; it identifies the shared socket and runtime-state group inside the containers. The app image adds Apache's `www-data` account to this group so PHP retains access after Apache drops privileges.

Start the PipeWire mode from the repository directory:

```bash
bash scripts/start-pipewire.sh
```

The startup helper checks Docker and Compose, creates the persistent WirePlumber state volume if it does not yet exist and determines the host audio-group ID. It then starts the PipeWire audio backend and waits for it to become healthy before starting MPD and the web interface. AirPlay 2 is started explicitly as a second phase; the helper waits until the Shairport Sync and NQPTP healthcheck passes before reporting success. If the host audio group has a different name or cannot be detected, set `AUDIO_GID` explicitly before running the script. `PIPEWIRE_GID` defaults to `10001` and can also be overridden. The helper is safe to run again; it does not recreate or reset an existing state volume.

The audio container runs PipeWire, PipeWire-Pulse and WirePlumber as an unprivileged user. It alone receives `/dev/snd`. MPD retains its `pipewire-alsa` output and targets the virtual PipeWire node `radio_sink` through `PIPEWIRE_NODE`. Shairport Sync uses the shared PulseAudio-compatible Unix socket and writes to `airplay_sink`; the socket is not exposed over TCP. The dedicated AirPlay sink and Shairport Sync PulseAudio output are both explicitly configured for 48 kHz, 32-bit little-endian stereo. The independent radio sink remains at 44.1 kHz stereo. This fixed AirPlay output format avoids leaving the PulseAudio stream format implicit; audible output quality must still be confirmed on the target hardware. Only the selected virtual sink is looped back to the physical DAC. The PipeWire image uses PipeWire 1.6.9 and WirePlumber 0.5.12 from Debian Trixie Backports on both AMD64 and ARM64.

WirePlumber prefers the HiFiBerry DAC+ when its stable ALSA card ID (`sndrpihifiberry`) is present. The rule matches that ID in the ALSA object path, not a numeric ALSA card index or a transient PipeWire node ID. On other hardware, the HiFiBerry rule simply does not match and WirePlumber's normal device-selection policy remains in effect. The default sink volume is explicitly configured to 100%; this avoids WirePlumber's built-in 40% default for a sink without a stored volume. WirePlumber's state directory is mounted on the external Docker volume `jee-pi-radio-pipewire-state`, retaining user-selected routes and volume levels when the audio container is recreated. The startup helper creates this volume automatically when it is missing; no manual Docker volume setup is required.

Because the volume is declared `external`, Compose does not own its lifecycle and `docker compose down -v` will not remove it. The volume remains available across container recreation and Compose project teardown. It can still be deleted explicitly with `docker volume rm`. A prune operation that includes unused named volumes (for example, `docker volume prune --all`) can also remove it when no container is using it. Protect it with normal host-level backup and volume-management controls.

To return to the original direct-ALSA mode, run the original Compose project without the overlay:

```bash
docker compose -f compose.yaml up -d --build --force-recreate --remove-orphans
```

The PipeWire runtime volume is retained but is no longer used. CI validates daemon startup, the virtual-sink ALSA compatibility path and MPD-to-PipeWire streaming on AMD64 and ARM64. These tests do not prove physical audio output. On the Raspberry Pi, run the following only while the PipeWire Compose overlay is active:

```bash
docker exec jee-pi-radio-audio /usr/local/bin/pipewire-hardware-test.sh
```

The script verifies that the HiFiBerry card ID is exposed and selected as the default sink, then plays a 440 Hz test tone. Confirm that the tone is physically audible; a successful command alone cannot verify the amplifier, cabling or speakers.

### AirPlay 2 receiver

The PipeWire deployment starts an AirPlay 2 receiver automatically. It uses Shairport Sync (built with AirPlay 2 support) and NQPTP. The receiver advertises the name configured by `AIRPLAY_NAME` (default: `Pi Radio`) through Avahi/Bonjour. The AirPlay container uses host networking so mDNS discovery and the AirPlay network ports are available on the LAN.

The receiver remains active while internet radio is selected. Use the **Internetradio / AirPlay 2** selector in the player to route one source to the physical DAC. MPD and the AirPlay receiver remain independent; switching sources does not stop or reconfigure MPD. The source-control endpoint verifies the virtual sinks, current route and physical DAC, serializes concurrent switches, and restores the previous route if a switch fails.

The **Browser audio on** control follows the selected audio source as well. For internet radio, the browser plays the selected station. For AirPlay 2, the browser receives a separate MP3 stream read from the `airplay_sink` monitor source. This is a read-only tap and does not change audio routing to the physical DAC. The feature is available only in the PipeWire deployment; the standard direct-ALSA deployment remains unchanged.

The **Browser audio on** control follows the selected audio source as well. For internet radio, the browser plays the selected station. For AirPlay 2, the browser receives a separate MP3 stream read from the `airplay_sink` monitor source. This is a read-only tap and does not change audio routing to the physical DAC. The feature is available only in the PipeWire deployment; the standard direct-ALSA deployment remains unchanged.

AirPlay 2 is started explicitly after the PipeWire backend and core services are healthy by `bash scripts/start-pipewire.sh`. The standard direct-ALSA deployment remains unchanged and does not start the receiver. Keep AirPlay discovery and playback restricted to the trusted local network.

## Security and network access

The web interface and API do not currently provide built-in user authentication. Use Pi Radio only on a trusted, protected local network. Do not expose the application directly to the internet. Remote access requires a VPN or a reverse proxy configured with strong authentication and HTTPS. Also restrict network access to trusted devices.

The API enforces the permitted HTTP method for each action. External station-logo fetching is restricted to publicly reachable IPv4 destinations and revalidates redirects to mitigate server-side request forgery (SSRF). Internal error details are not exposed in API error responses.

## Technical considerations

- MPD must have access to the Pi's ALSA audio devices inside Docker.
- The selected ALSA output must be present on the target device.
- The architecture and container images must be compatible with the actual operating-system and CPU architecture.
- Audio output and software volume are confirmed after hardware testing.

## Project structure

```
/opt/jee-pi-radio/
├── compose.yaml
├── .env
├── app/
├── mpd/
├── data/
└── README.md
```

- **1.8.6** makes radio/AirPlay routing exclusive, removes stale duplicate loopbacks to the DAC and verifies that the selected source is the only active DAC route. **1.8.5** grants the Apache/PHP runtime user membership of the shared PipeWire group, aligning it with the audio container's group-owned runtime files and sockets. `PIPEWIRE_GID` is passed to the app-image build; unreadable state files are diagnosed separately from missing files.
- **1.8.4** keeps the audio-source selector visible when backend status discovery fails and displays the diagnostic without bypassing server-side route validation.

## Release policy

- **2.0.2** makes the browser HTML5 player follow the selected audio source. AirPlay playback is exposed through a separate MP3 stream read from `airplay_sink.monitor`; existing DAC routing, MPD and Shairport Sync remain unchanged. The standard direct-ALSA deployment remains unchanged. Browser-stream behavior still requires end-to-end validation on target hardware.

- **2.0.1** explicitly configures the AirPlay virtual sink and Shairport Sync PulseAudio output for 48 kHz, 32-bit stereo. The radio sink and standard direct-ALSA deployment remain unchanged. Hardware playback validation is still required to confirm the audible result.

- **2.0.0** is the stable release of the optional PipeWire deployment with its always-on AirPlay 2 receiver. Radio and AirPlay use independent virtual sinks; the web selector routes the selected source exclusively to the physical DAC, with route validation and rollback. The standard direct-ALSA deployment and MPD playback configuration remain unchanged. End-to-end source switching has been confirmed on the target Raspberry Pi.

- **1.8.3** fixes AirPlay startup by selecting Shairport Sync's compiled `pulseaudio` backend and explicitly configuring its PulseAudio output to the dedicated PipeWire `airplay_sink`. The receiver waits for that sink and the shared PulseAudio socket before starting; the `PULSE_SINK` environment variable is not used as a substitute for Shairport Sync's own sink configuration.

- **1.8.2** fixes PipeWire startup on Docker runtime volumes whose directory ownership does not belong to the unprivileged audio user. Startup no longer attempts to change permissions on mounted runtime directories.

- **1.0.0** marks the first stable baseline.
- **1.1.0** adds independent browser playback of the selected station and stores Radio Browser filter and sorting preferences locally per browser.
- **1.1.2** sets the HiFiBerry DAC+ RCA as the default audio output and uses a stable ALSA card ID.
- **1.2.0** adds Dutch and English interface language selection. The language choice is stored per browser; station names, stream metadata and Radio Browser data remain in their original language.
- **1.2.1** hardens API security: actions enforce their permitted HTTP methods, logo fetching validates public network destinations and redirects, and API error responses no longer disclose internal error details.
- **1.6.0** adds radio station categories. Users can create, rename and delete categories, assign each saved station to at most one category, and filter the station list by category. Deleting a category preserves its stations and clears their category assignments. The database is extended automatically; existing stations, logos and station order are preserved.
- **1.6.1** improves browser playback when switching stations. It prevents duplicate stream-start attempts, keeps browser playback enabled during station changes, ignores stale playback results and expected abort errors caused by an intentional switch, while continuing to report genuine media errors.
- **1.7.0** introduces the optional PipeWire audio backend for MPD, including a dedicated PipeWire/WirePlumber audio container and shared Unix-socket integration. Direct ALSA remains the default. CI builds and exercises the backend on AMD64 and ARM64; physical HiFiBerry playback still requires validation on the target Raspberry Pi.
- **1.7.1** hardens the optional PipeWire playback chain with explicit daemon and default-sink readiness checks, improved process cleanup, a virtual-sink ALSA/MPD integration test in CI for AMD64 and ARM64, and a separate HiFiBerry hardware-test script. The default direct-ALSA deployment and its configuration remain unchanged.

- **1.7.2** provisions the persistent external WirePlumber state volume automatically during both PipeWire installation and updates. A dedicated fast setup workflow validates volume creation, idempotent reruns and Docker failure handling; the full AMD64 and ARM64 integration matrix remains reserved for audio-stack changes.
- **1.7.3** adds an always-on AirPlay 2 receiver to the PipeWire deployment. MPD keeps its pipewire-alsa output and targets radio_sink; Shairport Sync writes to airplay_sink through PipeWire-Pulse. The player selects which source is routed to the physical DAC. The direct-ALSA deployment remains unchanged.
- **1.8.2** makes AirPlay 2 startup an explicit second phase: PipeWire and the core services must become healthy before the receiver is started. The startup helper waits for the receiver healthcheck before reporting success.

Software is managed manually from Linux on the Raspberry Pi. The current application version is **2.0.2** (defined centrally in `app/version.php` and returned by the `version` API action). Version numbers in this document describe application versions; an official GitHub release is published separately.
- **1.8.8** separates `pactl` stdout and stderr so non-fatal PulseAudio cookie warnings cannot corrupt numeric module IDs during source switching.
- **1.8.7** reconciles stale PipeWire route IDs and reports the original switching error separately from any rollback failure.

## Status

Project in active use.

## Software maintenance on Linux

Updates are performed manually on the Raspberry Pi. The web interface does not include an update function, and the application does not require updater containers or access to the Docker socket.

Run on the Raspberry Pi:

```bash
cd /opt/pi-radio
git pull --ff-only
docker compose up -d --build --force-recreate --remove-orphans
```

The `--remove-orphans` option also removes existing updater and updater-supervisor containers from earlier installations. Then remove the no-longer-used updater state and logs:

```bash
rm -rf data/updater
```

Check the container status with `docker compose ps`, then verify the running application version through the API (replace `8080` if `APP_PORT` is configured differently):

```bash
curl -fsS "http://127.0.0.1:${APP_PORT:-8080}/api.php?action=version"
```

The response must contain `{"version":"2.0.2"}`. This confirms the version served by the running web container, not merely the version present in the working tree or build cache. Reopen the web interface afterwards. Git access to the private repository is managed by the Linux user; no Git credential file is required in the Docker configuration.
