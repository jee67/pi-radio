# Pi Radio

Standalone internet radio for Raspberry Pi and other Linux computers, with a lightweight web interface and ALSA audio output.

## Supported hardware and platforms

Pi Radio is not limited to the Raspberry Pi 3B. In principle, it can run on Raspberry Pi models and other Linux computers that support Docker Engine and Docker Compose, provided that the CPU architecture is supported by the Docker base images used by this project and the host can expose ALSA audio devices to the MPD container.

- **Raspberry Pi:** Raspberry Pi 3, 4 and 5 are suitable starting points. Other models may work if their processor architecture and operating system are compatible. Older ARMv6 models, such as Raspberry Pi 1 and Zero/Zero W, are generally not suitable for the modern container images used by this project.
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

## Security and network access

The web interface and API do not currently provide built-in user authentication. Use Pi Radio only on a trusted, protected local network. Do not expose the application directly to the internet. Remote access requires a VPN or a reverse proxy configured with strong authentication and HTTPS. Also restrict network access to trusted devices.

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

## Release policy

Release 1.0.0 marks the first stable baseline. Release 1.1.0 adds independent browser playback of the selected station and stores Radio Browser filter and sorting preferences locally per browser. Release 1.1.2 sets the HiFiBerry DAC+ RCA as the default audio output and uses a stable ALSA card ID. Release 1.2.0 adds Dutch and English interface language selection. The language choice is stored per browser; station names, stream metadata and Radio Browser data remain in their original language. Software is managed manually from Linux on the Raspberry Pi.

## Status

Project in active use.

## Software maintenance on Linux

Updates are performed manually on the Raspberry Pi. The web interface does not include an update function, and the application does not require updater containers or access to the Docker socket.

Run on the Raspberry Pi:

```bash
cd /opt/jee-pi-radio
git pull --ff-only
docker compose up -d --build --remove-orphans
```

The `--remove-orphans` option also removes existing updater and updater-supervisor containers from earlier installations. Then remove the no-longer-used updater state and logs:

```bash
rm -rf data/updater
```

Check the container status with `docker compose ps` and reopen the web interface. Git access to the private repository is managed by the Linux user; no Git credential file is required in the Docker configuration.
