# Pi Radio

**Huidige versie: 2.0.2**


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

## Optionele PipeWire-audio-backend

De bestaande directe ALSA-configuratie blijft de standaard. Om MPD via PipeWire te laten afspelen, gebruik je het aanvullende Compose-bestand. Deze modus is optioneel en wijzigt de normale deployment met alleen `docker compose` niet.

Vereisten:
- Docker Compose v2.24.0 of hoger (de overlay gebruikt de `!reset`-mergetag).
- Een Linux-host die de geluidsapparaten beschikbaar stelt via `/dev/snd` en de udev-database via `/run/udev`.
- De groeps-ID van de hostgroep `audio`, ingesteld via `AUDIO_GID`. Vraag deze op met `getent group audio | cut -d: -f3`.
- `PIPEWIRE_GID` kan normaal op `10001` blijven staan; dit is de gedeelde socketgroep in de containers.

Start de PipeWire-modus vanuit de repositorymap:

```bash
bash scripts/start-pipewire.sh
```

Het startscript controleert Docker en Compose, maakt het persistente WirePlumber-statusvolume aan als dit nog niet bestaat en bepaalt de groeps-ID van de hostgroep voor audio. Vervolgens start het eerst de PipeWire-audiobackend en wacht het tot deze gezond is. Daarna start het MPD en de webinterface. AirPlay 2 wordt als afzonderlijke tweede stap gestart; het script wacht tot de healthcheck van Shairport Sync en NQPTP slaagt voordat het succes meldt. Als de hostgroep een andere naam heeft of niet automatisch kan worden gevonden, stel dan vóór uitvoering zelf `AUDIO_GID` in. `PIPEWIRE_GID` heeft standaard waarde `10001` en kan eveneens worden overschreven. Het script kan veilig opnieuw worden uitgevoerd: een bestaand statusvolume wordt niet opnieuw aangemaakt of gereset.

De audiocontainer draait PipeWire, PipeWire-Pulse en WirePlumber onder een niet-geprivilegieerde gebruiker. Alleen deze container krijgt toegang tot `/dev/snd`. MPD behoudt zijn `pipewire-alsa`-uitgang en richt deze via `PIPEWIRE_NODE` op de virtuele PipeWire-node `radio_sink`. Shairport Sync gebruikt de gedeelde PulseAudio-compatibele Unix-socket en schrijft naar `airplay_sink`; deze socket wordt niet via TCP gepubliceerd. De afzonderlijke AirPlay-sink en de PulseAudio-uitvoer van Shairport Sync zijn beide expliciet ingesteld op 48 kHz, 32-bit little-endian stereo. De onafhankelijke radio-sink blijft op 44,1 kHz stereo. Daarmee is het uitvoerformaat van de AirPlay-stream niet langer impliciet. De hoorbare kwaliteit moet nog op de doelhardware worden bevestigd. Alleen de geselecteerde virtuele sink wordt naar de fysieke DAC gerouteerd. De PipeWire-image gebruikt PipeWire 1.6.9 en WirePlumber 0.5.12 uit Debian Trixie Backports voor zowel AMD64 als ARM64.

WirePlumber geeft de voorkeur aan de HiFiBerry DAC+ wanneer de stabiele ALSA-kaart-ID (`sndrpihifiberry`) aanwezig is. De regel herkent deze ID in het ALSA-objectpad en is dus niet afhankelijk van een numeriek ALSA-kaartnummer of een tijdelijk PipeWire-node-ID. Op andere hardware wordt de HiFiBerry-regel niet toegepast en blijft het normale selectiebeleid van WirePlumber actief. Het standaardvolume van de uitgang is expliciet ingesteld op 100%; daarmee voorkomen we de ingebouwde standaardwaarde van 40% wanneer nog geen volume voor een uitgang is opgeslagen. De statusmap van WirePlumber is gekoppeld aan het externe Docker-volume `jee-pi-radio-pipewire-state`. Daardoor blijven de gekozen uitgang en volumewaarden behouden wanneer de audiocontainer opnieuw wordt aangemaakt. Het startscript maakt dit volume automatisch aan als het nog niet bestaat; handmatige inrichting van het Docker-volume is niet nodig.

Omdat het volume als `external` is gedeclareerd, beheert Compose de levenscyclus ervan niet. Ook `docker compose down -v` verwijdert dit volume dus niet. Het blijft beschikbaar bij het opnieuw aanmaken van containers en bij het afbreken van het Compose-project. Het volume kan nog wel expliciet worden verwijderd met `docker volume rm`. Ook een prune-opdracht die ongebruikte benoemde volumes meeneemt (bijvoorbeeld `docker volume prune --all`) kan het verwijderen wanneer geen container het gebruikt. Borg het daarom met de normale back-up- en volumebeheermaatregelen van de host.

Terugschakelen naar de oorspronkelijke directe ALSA-modus:

```bash
docker compose -f compose.yaml up -d --build --force-recreate --remove-orphans
```

Het PipeWire-runtimevolume blijft bestaan, maar wordt niet meer gebruikt. CI valideert het starten van de daemons, de ALSA-compatibiliteitsroute via een virtuele sink en de MPD-naar-PipeWire-stream voor AMD64 en ARM64. Deze tests bewijzen geen fysieke audio-uitvoer. Voer op de Raspberry Pi, uitsluitend wanneer de PipeWire-Compose-overlay actief is, deze test uit:

```bash
docker exec jee-pi-radio-audio /usr/local/bin/pipewire-hardware-test.sh
```

Het script controleert of de HiFiBerry-kaart-ID door PipeWire wordt herkend en als standaarduitgang is geselecteerd. Daarna speelt het een testtoon van 440 Hz af. Controleer zelf of de toon daadwerkelijk hoorbaar is; alleen een succesvolle opdracht bewijst niet dat versterker, bekabeling en luidsprekers functioneren.

## Taalinstelling

De webinterface ondersteunt Nederlands en Engels. De taalkeuze staat rechtsboven onder het wereldbolpictogram en wordt lokaal in de browser bewaard. Alleen vaste teksten van Pi Radio worden vertaald; namen, metadata en directorygegevens van radiostations blijven ongewijzigd. Vertalingen staan centraal in `app/i18n.js`, zodat extra talen later kunnen worden toegevoegd.

### AirPlay 2-ontvanger

De PipeWire-deployment start automatisch een AirPlay 2-ontvanger. Deze gebruikt Shairport Sync (gebouwd met AirPlay 2-ondersteuning) en NQPTP. De ontvanger wordt via Avahi/Bonjour aangeboden onder de naam uit `AIRPLAY_NAME` (standaard: `Pi Radio`). De AirPlay-container gebruikt host networking zodat mDNS-discovery en de AirPlay-netwerkpoorten op het LAN beschikbaar zijn.

De ontvanger blijft actief terwijl internetradio is geselecteerd. Gebruik de keuzeknoppen **Internetradio / AirPlay 2** in de speler om één bron naar de fysieke DAC te routeren. MPD en de AirPlay-ontvanger blijven onafhankelijk van elkaar actief; omschakelen stopt MPD niet en wijzigt de MPD-configuratie niet. De bronbeheer-API controleert de virtuele sinks, de actieve route en de fysieke DAC, voorkomt gelijktijdige omschakelingen en herstelt de vorige route als een omschakeling mislukt.

De knop **Browser aan** volgt eveneens de geselecteerde audiobron. Bij internetradio speelt de browser de geselecteerde zender af. Bij AirPlay 2 ontvangt de browser een afzonderlijke MP3-stream uit de monitorbron van `airplay_sink`. Deze stream leest alleen mee en verandert de routering naar de fysieke DAC niet. Deze functie is uitsluitend beschikbaar in de PipeWire-deployment; de standaarddeployment met directe ALSA blijft ongewijzigd.

De knop **Browser aan** volgt eveneens de geselecteerde audiobron. Bij internetradio speelt de browser de geselecteerde zender af. Bij AirPlay 2 ontvangt de browser een afzonderlijke MP3-stream uit de monitorbron van `airplay_sink`. Deze stream leest alleen mee en verandert de routering naar de fysieke DAC niet. Deze functie is uitsluitend beschikbaar in de PipeWire-deployment; de standaarddeployment met directe ALSA blijft ongewijzigd.

AirPlay 2 wordt door `bash scripts/start-pipewire.sh` expliciet gestart nadat de PipeWire-backend en de kernservices gezond zijn. De standaarddeployment met directe ALSA blijft ongewijzigd en start de ontvanger niet. Beperk AirPlay-discovery en afspelen tot het vertrouwde lokale netwerk.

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
/opt/jee-pi-radio/
├── compose.yaml
├── .env
├── app/
├── mpd/
├── data/
└── README.md
```

- **1.8.6** maakt de routering naar radio en AirPlay exclusief, ruimt achtergebleven dubbele loopbackverbindingen naar de DAC op en controleert dat uitsluitend de geselecteerde bron actief is.
- **1.8.5** herstelt de groepsrechten voor de Apache/PHP-gebruiker op de gedeelde PipeWire-runtimebestanden en -socket. De ingestelde `PIPEWIRE_GID` wordt ook tijdens het bouwen van de app-image gebruikt. Ontbrekende en onleesbare statusbestanden krijgen afzonderlijke foutmeldingen.
- **1.8.4** houdt de audiobronkeuze zichtbaar wanneer de backendstatus niet kan worden opgehaald en toont de foutmelding, zonder de server-side routevalidatie te omzeilen.

## Releasebeleid

- **2.0.2** laat de browser HTML5-speler de geselecteerde audiobron volgen. Bij AirPlay 2 wordt een afzonderlijke MP3-stream van `airplay_sink.monitor` aangeboden; de bestaande DAC-routering, MPD en Shairport Sync blijven ongewijzigd. De standaarddeployment met directe ALSA blijft ongewijzigd. De browserstream vereist nog praktijktests op de doelhardware.

- **2.0.1** stelt de AirPlay-virtuele sink en de PulseAudio-uitvoer van Shairport Sync expliciet in op 48 kHz, 32-bit stereo. De radio-sink en de standaarddeployment met directe ALSA blijven ongewijzigd. De hoorbare werking moet nog op de doelhardware worden gevalideerd.

- **2.0.0** is de stabiele release van de optionele PipeWire-deployment met permanent actieve AirPlay 2-ontvanger. Internetradio en AirPlay gebruiken afzonderlijke virtuele sinks; de bronkeuze in de webinterface routeert uitsluitend de geselecteerde bron naar de fysieke DAC, met routevalidatie en herstel bij fouten. De standaarddeployment met directe ALSA en de MPD-afspeelconfiguratie blijven ongewijzigd. De volledige bronwisseling is op de Raspberry Pi bevestigd.

- **1.8.3** herstelt het starten en routeren van AirPlay: Shairport Sync gebruikt de ondersteunde backendnaam `pulseaudio` en krijgt expliciet de virtuele PipeWire-sink `airplay_sink` toegewezen. De ontvanger wacht op de gedeelde PulseAudio-socket en deze sink voordat hij start. De omgevingsvariabele `PULSE_SINK` vervangt de eigen sinkconfiguratie van Shairport Sync niet.

- **1.8.2** herstelt het starten van AirPlay onder Debian `/bin/sh`: de niet-POSIX-optie `wait -n` is vervangen door POSIX-compatibele procesbewaking en D-Bus wordt zonder persistent pidbestand gestart.

- **1.8.1** herstelt PipeWire-start op bestaande Docker-runtimevolumes: het startproces probeert de rechten van gekoppelde runtime-directories niet langer te wijzigen.

- **1.0.0** markeert de eerste stabiele basisrelease.
- **1.1.0** voegt onafhankelijke browserweergave van de geselecteerde zender toe en bewaart de Radio Browser-filter- en sorteerinstellingen lokaal per browser.
- **1.1.2** stelt de HiFiBerry DAC+ RCA in als standaard audio-uitgang en gebruikt daarvoor een stabiele ALSA-kaart-ID.
- **1.2.0** introduceert een taalkeuze voor de webinterface met Nederlands als standaardtaal en Engels als tweede taal. De taalkeuze wordt per browser bewaard; zendernamen, streammetadata en gegevens uit Radio Browser blijven in de oorspronkelijke taal.
- **1.2.1** verbetert de API-beveiliging: acties controleren de toegestane HTTP-methode, het ophalen van logo's valideert publieke netwerkbestemmingen en redirects, en API-foutmeldingen geven geen interne foutdetails meer prijs.
- **1.6.0** introduceert categorieën voor radiozenders. Gebruikers kunnen categorieën aanmaken, hernoemen en verwijderen, en iedere opgeslagen zender aan maximaal één categorie toewijzen. De zenderlijst kan op categorie worden gefilterd. Bij het verwijderen van een categorie blijven de zenders behouden en vervallen alleen hun categorietoewijzingen. De database wordt automatisch uitgebreid; bestaande zenders, logo's en zendervolgorde blijven behouden.
- **1.6.1** verbetert browserafspelen bij het wisselen van zender. Dubbele startpogingen worden voorkomen, browserafspelen blijft actief tijdens zenderwissels en verouderde afspeelresultaten en verwachte afbreekfouten door een bewuste bronwisseling worden genegeerd. Echte mediafouten blijven zichtbaar.
- **1.7.0** introduceert de optionele PipeWire-audiobackend voor MPD, met een afzonderlijke PipeWire/WirePlumber-audiocontainer en integratie via een gedeelde Unix-socket. Directe ALSA blijft de standaard. CI bouwt en test de backend voor AMD64 en ARM64; fysieke weergave via de HiFiBerry moet nog op de betreffende Raspberry Pi worden gevalideerd.
- **1.7.1** maakt de optionele PipeWire-afspeelketen robuuster met expliciete readiness-controles voor de daemons en standaarduitgang, verbeterde opruiming van processen, een CI-integratietest met virtuele sink voor ALSA en MPD op AMD64 en ARM64, en een afzonderlijk hardwarescript voor de HiFiBerry. De standaarddeployment met directe ALSA en de bijbehorende configuratie blijven ongewijzigd.

- **1.7.2** maakt het persistente externe WirePlumber-statusvolume automatisch aan bij zowel de installatie als updates van PipeWire. Een afzonderlijke snelle setupworkflow test de volume-aanmaak, herhaalde uitvoering en foutafhandeling bij een niet-beschikbare Docker-daemon. De volledige AMD64- en ARM64-integratiematrix blijft gereserveerd voor wijzigingen aan de audiostack.
- **1.7.3** voegt een permanent beschikbare AirPlay 2-ontvanger toe aan de PipeWire-deployment. MPD behoudt pipewire-alsa en schrijft naar radio_sink; Shairport Sync schrijft via PipeWire-Pulse naar airplay_sink. De speler bepaalt welke bron naar de fysieke DAC wordt gerouteerd. De directe ALSA-deployment blijft ongewijzigd.
- **1.8.2** maakt het starten van AirPlay 2 een expliciete tweede stap: eerst moeten PipeWire en de kernservices gezond zijn. Het startscript wacht op de healthcheck van de ontvanger voordat het succes meldt.

Software wordt handmatig beheerd via Linux op de Raspberry Pi. De huidige applicatieversie is **2.0.2** (centraal vastgelegd in `app/version.php` en beschikbaar via de `version`-API-actie). De versienummers in deze documentatie beschrijven de applicatieversies; een officiële GitHub-release wordt afzonderlijk gepubliceerd.
- **1.8.8** scheidt stdout en stderr van `pactl`, zodat niet-fatale PulseAudio-cookiewaarschuwingen de numerieke module-ID's bij het omschakelen niet vervuilen.
- **1.8.7** synchroniseert verouderde PipeWire-route-ID's en registreert de oorspronkelijke omschakelfout afzonderlijk van een eventuele herstelstoring.

## Status

Project in actief gebruik.

## Softwarebeheer via Linux

Updates worden uitsluitend handmatig op de Raspberry Pi uitgevoerd. De webinterface bevat geen updatefunctie en de applicatie heeft geen updatercontainers of toegang tot de Docker-socket nodig.

Voer op de Raspberry Pi uit:

```bash
cd /opt/pi-radio
git pull --ff-only
docker compose up -d --build --force-recreate --remove-orphans
```

De optie `--remove-orphans` verwijdert ook de bestaande updater- en updater-supervisorcontainers uit eerdere installaties. Verwijder daarna de niet meer gebruikte updaterstatus en logs:

```bash
rm -rf data/updater
```

Controleer daarna de containerstatus met `docker compose ps` en verifieer de versie die de draaiende webcontainer daadwerkelijk serveert (vervang `8080` als `APP_PORT` anders is ingesteld):

```bash
curl -fsS "http://127.0.0.1:${APP_PORT:-8080}/api.php?action=version"
```

De response moet `{"version":"2.0.2"}` bevatten. Hiermee controleer je de versie vanuit de actieve webcontainer, niet alleen de versie in de werkmap of buildcache. Open daarna de webinterface opnieuw. De Git-toegang tot de private repository wordt door de Linux-gebruiker geregeld; er is geen Git-credentialbestand in de Docker-configuratie nodig.
