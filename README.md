# JEE Pi Radio

Zelfstandige internetradio voor Raspberry Pi 3B, met een lichte webinterface en audio via de analoge 3,5mm-uitgang.

## Doel

JEE Pi Radio wordt een zelfstandig project en blijft gescheiden van JEE Internet Radio en Retuner.

## Vastgestelde uitgangspunten

- Doelplatform: Raspberry Pi 3B, adres tijdens voorbereiding: `10.0.0.186`.
- Besturingssysteem: Raspberry Pi OS Lite 64-bit (te verifiëren op het apparaat).
- Deployment: Docker Compose.
- Audio-engine: MPD.
- Backend: PHP 8.3.
- Opslag: SQLite.
- Audio-uitgang: onboard analoge 3,5mm-jack.
- Bediening: responsive webinterface, vormgeving geïnspireerd op de bestaande JEE/Pioneer-radio-interface.
- Softwarematig volume en mute vanuit de webinterface.

## Beoogde functionaliteit v0.1.0

- Internetradiozenders afspelen.
- Zenders toevoegen, wijzigen en verwijderen.
- Favorieten beheren.
- Play, pause en stop.
- Vorige en volgende zender.
- Volume 0–100% en mute.
- Weergave van huidige zender en afspeelstatus.
- Laatst beluisterde zender en volume persistent bewaren.
- Herstelgedrag na herstart en tijdelijke internetuitval.

## Technische aandachtspunten

- MPD moet in Docker toegang krijgen tot de ALSA-audioapparatuur van de Pi.
- De juiste ALSA-uitgang en mixerregeling moeten op de doel-Pi worden vastgesteld.
- Architectuur en container-images moeten compatibel zijn met de daadwerkelijke OS- en CPU-architectuur.
- Audio-uitvoer en softwarevolume worden pas definitief vastgesteld na hardwarecontrole.

## Projectstructuur

```
/opt/jee-pi-radio/
├── compose.yaml
├── .env
├── app/
├── mpd/
├── data/
└── README.md
```

## Releasebeleid

De eerste beoogde testrelease is v0.1.0. Deze wordt pas als testklaar aangemerkt nadat de installatie, audio-uitvoer en kernfuncties op de Raspberry Pi 3B zijn gecontroleerd.

## Status

Project gestart. Hardware-inventarisatie en implementatie volgen.


## Updates vanuit de webinterface

De webinterface biedt een knop om GitHub te controleren en een nieuwe versie te installeren. De updater draait als afzonderlijke container. Alleen deze container krijgt toegang tot de Docker-socket; de webapp zelf niet. De updater is uitsluitend intern bereikbaar via het Docker-netwerk.

Omdat deze repository privé is, moet de updater de bestaande HTTPS-PAT-credential van gebruiker `pi` kunnen lezen. Configureer in `.env` `GIT_CREDENTIALS_FILE` naar het bestaande Git credential-storebestand (standaard `/home/pi/.git-credentials`). Het bestand moet bestaan en de credential moet toegang hebben tot deze repository. Maak het bestand niet openbaar en commit het nooit.

Na het bijwerken van `.env` en `compose.yaml` is eenmalig een normale deployment nodig: `docker compose up -d --build`. Daarna kan controleren en installeren vanuit de browser. De updater weigert een update wanneer de lokale Git-werkboom niet schoon is.