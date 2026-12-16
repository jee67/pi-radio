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

## Functionele basis 1.1.0

- Internetradiozenders afspelen.
- Zenders toevoegen, wijzigen en verwijderen.
- Favorieten beheren.
- Play, pause en stop.
- Vorige en volgende zender.
- Volume 0–100% en mute.
- Weergave van huidige zender en afspeelstatus.
- Laatst beluisterde zender en volume persistent bewaren.
- Optioneel dezelfde geselecteerde zender rechtstreeks in de browser afspelen, onafhankelijk van MPD; browserafspelen is met een aparte knop in- en uit te schakelen.
- Radio Browser-zoekfilters en sorteerinstellingen lokaal in de browser bewaren en na herladen herstellen.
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

Release 1.0.0 markeert de eerste stabiele basisrelease. Release 1.1.0 voegt onafhankelijke browserweergave van de geselecteerde zender toe en bewaart de Radio Browser-filter- en sorteerinstellingen lokaal per browser. De software wordt handmatig beheerd via Linux op de Raspberry Pi.

## Status

Project gestart. Hardware-inventarisatie en implementatie volgen.


## Softwarebeheer via Linux

Updates worden uitsluitend handmatig op de Raspberry Pi uitgevoerd. De webinterface bevat geen updatefunctie en de applicatie heeft geen updatercontainers of toegang tot de Docker-socket nodig.

Voer op de Raspberry Pi uit:

```bash
cd /opt/jee-pi-radio
git pull --ff-only
docker compose up -d --build --remove-orphans
```

De optie `--remove-orphans` verwijdert ook de bestaande updater- en updater-supervisorcontainers uit eerdere installaties. Verwijder daarna de niet meer gebruikte updaterstatus en logs:

```bash
rm -rf data/updater
```

Controleer daarna de containerstatus met `docker compose ps` en open de webinterface opnieuw. De Git-toegang tot de private repository wordt door de Linux-gebruiker geregeld; er is geen Git-credentialbestand in de Docker-configuratie nodig.
