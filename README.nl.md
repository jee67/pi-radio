# Pi Radio

Zelfstandige internetradio voor Raspberry Pi en andere Linux-computers, met een lichte webinterface en audio via ALSA.

![Pi Radio-webinterface](docs/images/pi-radio-preview.jpg)

*De Pi Radio-webinterface met de huidige zender, afspeelbediening, volumeregeling en opgeslagen zenders.*

## Ondersteunde hardware en platforms

- **Raspberry Pi:** Raspberry Pi 3, 4 en 5.
- **Andere Linux-computers:** x86-64/AMD64- en ARM64-systemen kunnen geschikt zijn, bijvoorbeeld een mini-pc of een single-board computer, mits Docker, Compose en ALSA beschikbaar zijn.
- **Besturingssysteem:** een actuele 64-bits Linux-distributie met Docker Engine en de Docker Compose-plugin wordt aanbevolen.
- **Audio:** de host moet een ALSA-audioapparaat beschikbaar stellen via `/dev/snd`. Op Raspberry Pi kan dat bijvoorbeeld de onboard audio of een HiFiBerry DAC zijn; op andere computers kan een geschikte interne of USB-geluidskaart worden gebruikt.

De genoemde platformen zijn compatibiliteitsrichtlijnen, geen verklaring dat ieder model afzonderlijk is getest. De daadwerkelijke werking hangt af van de CPU-architectuur, de beschikbare Docker-images, de Linux-kernel en de audiostuurprogramma's.

## Vastgestelde uitgangspunten

- Ontwikkeld en in gebruik genomen op een Raspberry Pi 3B; andere geschikte Raspberry Pi- en Linux-platformen zijn mogelijk. Stel het lokale netwerkadres in volgens de eigen netwerkomgeving.
- Besturingssysteem: Raspberry Pi OS Lite 64-bit (te verifiëren op het apparaat).
- Deployment: Docker Compose.
- Audio-engine: MPD.
- Backend: PHP 8.3.
- Opslag: SQLite.
- Audio-uitgang: standaard HiFiBerry DAC+ RCA; onboard analoge 3,5mm-uitgang blijft als alternatief configureerbaar.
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

## Audio-uitgang configureren

MPD gebruikt ALSA en selecteert de uitgang op basis van de ALSA-kaart-ID, niet op basis van een numeriek kaartnummer. Daardoor blijft de selectie stabiel als de volgorde van ALSA-kaarten verandert.

Standaard staat `mpd/mpd.conf` ingesteld op:

```ini
audio_output {
    type "alsa"
    name "HiFiBerry DAC+ RCA"
    device "hw:CARD=sndrpihifiberry,DEV=0"
    mixer_type "software"
}
```

De HiFiBerry DAC+ RCA moet op de Raspberry Pi geactiveerd zijn met de passende device-tree-overlay in `/boot/firmware/config.txt`:

```ini
dtoverlay=hifiberry-dacplus
```

Na een wijziging aan de overlay moet de Raspberry Pi opnieuw worden opgestart. Controleer daarna op de host met:

```bash
aplay -l
aplay -L
```

De lijst moet een kaart met ID `sndrpihifiberry` tonen. De MPD-container krijgt via Compose toegang tot `/dev/snd`.

Voor een Raspberry Pi zonder HiFiBerry kan de ingebouwde 3,5mm-uitgang worden gebruikt door in `mpd/mpd.conf` de device-regel te wijzigen naar de ALSA-kaart-ID die op dat apparaat door `aplay -L` wordt getoond. Op Raspberry Pi OS is dat doorgaans `hw:CARD=Headphones,DEV=0`. Pas ook de naam in `audio_output` aan. Gebruik bij voorkeur altijd de kaart-ID en niet `hw:0,0` of `hw:1,0`.

Na een wijziging aan `mpd/mpd.conf`:

```bash
docker compose restart mpd
docker compose logs --tail=50 mpd
```

## Taalinstelling

De webinterface ondersteunt Nederlands en Engels. De taalkeuze staat rechtsboven onder het wereldbolpictogram en wordt lokaal in de browser bewaard. Alleen vaste teksten van Pi Radio worden vertaald; namen, metadata en directorygegevens van radiostations blijven ongewijzigd. Vertalingen staan centraal in `app/i18n.js`, zodat extra talen later kunnen worden toegevoegd.

## Beveiliging en netwerktoegang

De webinterface en API hebben momenteel geen ingebouwde gebruikersauthenticatie. Gebruik Pi Radio daarom uitsluitend op een vertrouwd, afgeschermd lokaal netwerk. Stel de applicatie niet rechtstreeks bloot aan het internet. Voor toegang van buiten het eigen netwerk is een VPN of een reverse proxy met sterke authenticatie en HTTPS vereist. Beperk daarnaast de netwerktoegang tot vertrouwde apparaten.

De API controleert de HTTP-methode per actie. Het ophalen van externe stationlogo's is beperkt tot publiek bereikbare IPv4-doelen en valideert redirects opnieuw om misbruik als server-side request forgery (SSRF) tegen te gaan. Interne foutdetails worden niet als API-foutmelding aan de client teruggegeven.

## Technische aandachtspunten

- MPD moet in Docker toegang krijgen tot de ALSA-audioapparatuur van de Pi.
- De geselecteerde ALSA-uitgang moet op het doelapparaat aanwezig zijn.
- Architectuur en container-images moeten compatibel zijn met de daadwerkelijke OS- en CPU-architectuur.
- Audio-uitvoer en softwarevolume worden pas definitief vastgesteld na hardwarecontrole.

## Projectstructuur

```
/opt/pi-radio/
├── compose.yaml
├── .env
├── app/
├── mpd/
├── data/
└── README.md
```

## Releasebeleid

- **1.0.0** markeert de eerste stabiele basisrelease.
- **1.1.0** voegt onafhankelijke browserweergave van de geselecteerde zender toe en bewaart de Radio Browser-filter- en sorteerinstellingen lokaal per browser.
- **1.1.2** stelt de HiFiBerry DAC+ RCA in als standaard audio-uitgang en gebruikt daarvoor een stabiele ALSA-kaart-ID.
- **1.2.0** introduceert een taalkeuze voor de webinterface met Nederlands als standaardtaal en Engels als tweede taal. De taalkeuze wordt per browser bewaard; zendernamen, streammetadata en gegevens uit Radio Browser blijven in de oorspronkelijke taal.
- **1.2.1** verbetert de API-beveiliging: acties controleren de toegestane HTTP-methode, het ophalen van logo's valideert publieke netwerkbestemmingen en redirects, en API-foutmeldingen geven geen interne foutdetails meer prijs.

Software wordt handmatig beheerd via Linux op de Raspberry Pi. De versienummers in deze documentatie beschrijven de applicatieversies; een officiële GitHub-release wordt afzonderlijk gepubliceerd.

## Status

Project in actief gebruik.

## Softwarebeheer via Linux

Updates worden uitsluitend handmatig op de Raspberry Pi uitgevoerd. De webinterface bevat geen updatefunctie en de applicatie heeft geen updatercontainers of toegang tot de Docker-socket nodig.

Voer op de Raspberry Pi uit:

```bash
cd /opt/pi-radio
git pull --ff-only
docker compose up -d --build --remove-orphans
```

De optie `--remove-orphans` verwijdert ook de bestaande updater- en updater-supervisorcontainers uit eerdere installaties. Verwijder daarna de niet meer gebruikte updaterstatus en logs:

```bash
rm -rf data/updater
```

Controleer daarna de containerstatus met `docker compose ps` en open de webinterface opnieuw. De Git-toegang tot de private repository wordt door de Linux-gebruiker geregeld; er is geen Git-credentialbestand in de Docker-configuratie nodig.


## AirPlay 2 als tweede audiobron (testversie 1.7.0)

Deze testversie voegt Shairport Sync met AirPlay 2 en NQPTP toe. MPD en Shairport Sync blijven beschikbaar; PipeWire verzorgt twee afzonderlijke virtuele PulseAudio-ingangen en routeert de geselecteerde bron naar de ALSA-uitgang. De afspeelpagina bevat de knoppen **Internetradio** en **AirPlay 2**.

De AirPlay-ontvanger wordt automatisch gestart en adverteert standaard als **Pi Radio**. iPhone, iPad en Mac moeten zich op hetzelfde lokale netwerk bevinden. De AirPlay-container gebruikt host networking voor Bonjour/mDNS en de AirPlay 2 timingpoorten.

De standaard PipeWire-audio-uitgang wordt door WirePlumber gekozen uit de beschikbare ALSA-apparaten. De testopstelling is bedoeld voor de HiFiBerry DAC+ en moet op de Pi worden gecontroleerd; controleer na starten in de logs of de HiFiBerry als fysieke PipeWire-uitgang is geselecteerd.

Bijwerken op de Pi:

```bash
cd /opt/jee-pi-radio
git pull --ff-only
docker compose up -d --build --remove-orphans
docker compose ps
docker compose logs --tail=100 audio airplay mpd
```

Open daarna Pi Radio en kies **AirPlay 2**. Selecteer op het Apple-apparaat **Pi Radio** als AirPlay-uitgang. Kies **Internetradio** om terug te schakelen.

De browserpreview blijft een afzonderlijke browserfunctie en wordt niet via de HiFiBerry-uitgang gerouteerd. Deze eerste testversie wijzigt de MPD-uitvoer van ALSA naar PipeWire PulseAudio. Als PipeWire of AirPlay niet beschikbaar is, kan MPD daardoor niet zelfstandig terugvallen op directe ALSA-uitvoer.
