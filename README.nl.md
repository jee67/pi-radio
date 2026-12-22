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
- **1.7.1** herstelt de Apple TV/AirPlay-build op Debian Trixie door NQPTP 1.2.9 vanuit de upstream-broncode te compileren; het pakket is niet beschikbaar in de standaardpakketbronnen van Trixie.
- **1.7.2** herstelt de JavaScript-initialisatie van de radioplayer en verplaatst de Apple TV-bediening naar een afzonderlijk derde hoofdscherm.
- **1.7.3** herstelt de Apple TV API-acties: de HTTP-methodecontrole wees deze acties ten onrechte af.
- **1.7.4** start NQPTP op de achtergrond zodat de Apple TV-controller ook daadwerkelijk op TCP-poort 8090 start.
- **1.7.5** herstelt het starten van de Apple TV-controller: pyatv FileStorage wordt met de actieve asyncio-eventloop geïnitialiseerd en bij het starten geladen.
- **1.7.6** herstelt de Apple TV API-proxy: GET-aanroepen worden expliciet als GET verzonden; lege POST-data wordt niet meer meegestuurd.
- **1.7.9** bepaalt de Apple TV-bediening op basis van de door pyatv gerapporteerde apparaatmogelijkheden. Niet-ondersteunde app- en afstandsbedieningsfuncties worden niet aangeboden; ontbrekende app-metadata blokkeert de statusweergave niet.
- **1.7.10** toont een Apple TV-functie alleen als pyatv de status expliciet als `Available` rapporteert. Onbekende en tijdelijk niet-beschikbare functies worden niet als bruikbaar gepresenteerd.
- **1.7.11** verbindt de controller uitsluitend met het apparaat waarvoor Companion-credentials zijn opgeslagen. Bij meerdere Companion-gekoppelde apparaten wordt een ambiguïteit expliciet gemeld in plaats van willekeurig een apparaat te kiezen.
- **1.7.12** houdt de Apple TV-status beschikbaar wanneer het gekoppelde Companion-protocol geen playback-metadata ondersteunt; de verbinding wordt dan als actief met status `Idle` gerapporteerd.
- **1.7.13** behandelt een door de Apple TV geweigerde Companion-applijst als niet beschikbaar in plaats van als API-fout. De overige afstandsbediening blijft bruikbaar.
- **1.7.14** maakt het mogelijk een Apple TV-app rechtstreeks met de bundle-ID te starten wanneer Companion geen applijst kan leveren maar `LaunchApp` wel ondersteunt.
- **1.7.16** vervangt de technische bundle-ID-invoer door een ingebouwde appbibliotheek met herkenbare appnamen. Als tvOS de Companion-applijst weigert, toont Pi Radio een vaste selectie van Apple-apps en enkele gangbare apps; de identifiers blijven intern. De interface meldt expliciet dat een app alleen start als deze op de Apple TV is geïnstalleerd.
- **1.7.15** verifieert Companion-applijstondersteuning met de daadwerkelijke Apple TV-aanroep. Bij een geweigerde applijst schakelt de interface blijvend over op rechtstreeks starten met bundle-ID; de runtime-capability wordt niet langer ten onrechte als beschikbaar getoond.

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

## Optionele Apple TV-audio (AirPlay 2)

Pi Radio kan optioneel een AirPlay 2-audio-ontvanger aanbieden. Een Apple TV 4K op hetzelfde lokale netwerk kan **Pi Radio AirPlay** als audio-uitgang selecteren. Het geluid wordt dan naar de ALSA-uitgang van de Raspberry Pi gestuurd (standaard de HiFiBerry DAC+ RCA). Het beeld blijft op de televisie; deze functie transporteert uitsluitend audio.

Deze component is optioneel. De normale MPD-internetradio blijft onderdeel van de standaardinstallatie.

### Apple TV / AirPlay-audio inschakelen

1. Kopieer `.env.example` naar `.env` als dat nog niet is gebeurd.
2. Stel in `.env` `COMPOSE_PROFILES=apple-tv` in.
3. Controleer `AIRPLAY_ALSA_DEVICE`. Standaard is dit `hw:CARD=sndrpihifiberry,DEV=0`; wijzig dit in de ALSA-device-ID die `aplay -L` toont als jouw DAC een andere ID gebruikt.
4. Start of bouw de services opnieuw op:

   ~~~bash
   docker compose up -d --build
   docker compose ps
   ~~~

5. Open op de Apple TV Instellingen → Video en audio → Audio-uitvoer en selecteer **Pi Radio AirPlay** (de menutekst kan per tvOS-versie verschillen). Beide apparaten moeten elkaar op het lokale netwerk kunnen ontdekken; multicast/Bonjour mag niet worden geblokkeerd tussen VLAN's of door Wi-Fi-clientisolatie.

### Apple TV / AirPlay-audio uitschakelen

Verwijder `apple-tv` uit `COMPOSE_PROFILES` (laat de waarde leeg voor alleen radio) en voer daarna uit:

~~~bash
docker compose up -d --remove-orphans
~~~

De AirPlay-ontvanger wordt dan gestopt en verwijderd. MPD en de normale internetradio blijven actief.

**Belangrijke implementatienotitie:** deze branch voegt de optionele AirPlay 2-ontvangstservice toe. Het exclusief omschakelen tussen MPD en AirPlay met één knop op de afspeelpagina van Pi Radio is een afzonderlijke applicatiestap en moet nog worden gebouwd en getest voordat dit als een afgeronde eindgebruikersfunctie kan worden beschouwd. Laat beide audio-engines niet gelijktijdig hetzelfde ALSA-hardwareapparaat gebruiken. De ontvanger gebruikt de upstream AirPlay 2-image; AirPlay 2 kent beperkingen en moet vóór productiegebruik met de daadwerkelijke Apple TV en DAC worden gevalideerd.

### Optionele Apple TV-integratie (1.7.0)

Stel `COMPOSE_PROFILES=apple-tv` in `.env` in en controleer `AIRPLAY_NAME` en `AIRPLAY_ALSA_DEVICE`. Start daarna:

```bash
docker compose up -d --build
```

De afspeelpagina biedt Apple TV zoeken, koppelen via de beschikbare protocollen (MRP, Companion of AirPlay), bediening en afspeelmetadata. Kies **AirPlay** als audiobron om MPD eerst te stoppen en daarna de AirPlay-ontvanger exclusief toegang tot de HiFiBerry ALSA-uitgang te geven. Kies **Radio** om AirPlay te stoppen en de audiobron weer vrij te geven aan MPD. Voor volledige bediening kan het nodig zijn de Apple TV afzonderlijk via meerdere aangeboden protocollen te koppelen.

Apple TV-detectie vereist dat de Pi en Apple TV zich op hetzelfde lokale netwerk bevinden; Bonjour/mDNS gebruikt host networking. De controller luistert op TCP-poort 8090 op de Pi. Houd deze poort binnen het vertrouwde LAN en stel hem niet bloot aan internet. Controleer de ALSA-apparaatnaam met `aplay -L`.

Koppelgegevens worden opgeslagen in `data/apple-tv/pyatv.json`; bescherm deze map en neem hem op in back-ups. Het uitschakelen van het Compose-profiel stopt de optionele integratie zonder de koppelgegevens te verwijderen.
