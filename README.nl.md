## AirPlay 2 als tweede audiobron (testversie 1.7.0)

Shairport Sync met AirPlay 2 en NQPTP start automatisch. PipeWire levert twee virtuele PulseAudio-ingangen: `radio_sink` voor MPD en `airplay_sink` voor AirPlay. De audio-service identificeert de fysieke HiFiBerry DAC+ aan de hand van de ALSA-kaartnaam `snd_rpi_hifiberry_dacplus`; als deze kaart niet wordt gevonden, start de audiomatrix niet en wordt niet naar HDMI of een andere uitgang uitgeweken.

De bronkeuzeknop schakelt de enige actieve PipeWire-loopback tussen de geselecteerde virtuele ingang en de vastgelegde HiFiBerry-uitgang. De AirPlay-ontvanger blijft actief, ook wanneer internetradio is geselecteerd.

De GitHub Actions-workflow controleert configuratie en syntaxis en bouwt alle vier Docker-images expliciet voor `linux/arm64`. Dit valideert de image-build, niet de werking van de fysieke DAC of de netwerkdetectie op de Pi.

Optioneel kan de ALSA-kaartnaam worden aangepast met `HIFIBERRY_CARD_NAME` in `.env` als de kernel een afwijkende naam rapporteert.
