(function () {
  'use strict';

  const translations = {
    'Internet radio · Raspberry Pi': 'Internet radio · Raspberry Pi',
    'Hoofdmenu': 'Main menu',
    '1. Afspelen': '1. Play',
    '2. Zenders zoeken': '2. Find stations',
    'Verbinden…': 'Connecting…',
    'Verbonden': 'Connected',
    'Niet verbonden': 'Not connected',
    'NU AAN HET SPELEN': 'NOW PLAYING',
    'Geen zender geselecteerd': 'No station selected',
    'Selecteer een zender': 'Select a station',
    'Gestopt': 'Stopped',
    'Speelt': 'Playing',
    'Gepauzeerd': 'Paused',
    'Vorige zender': 'Previous station',
    'Volgende zender': 'Next station',
    'Afspelen': 'Play',
    '▶ Afspelen': '▶ Play',
    'Ⅱ Pauze': 'Ⅱ Pause',
    '▶ Browser aan': '▶ Browser audio on',
    'Ⅱ Browser uit': 'Ⅱ Browser audio off',
    'Pauze': 'Pause',
    'Browser aan': 'Browser audio on',
    'Browser uit': 'Browser audio off',
    'Volume': 'Volume',
    'Mute': 'Mute',
    'Mute (0%)': 'Muted (0%)',
    'Mijn zenders': 'My stations',
    'Zenders laden…': 'Loading stations…',
    'Nog geen zenders vastgelegd.': 'No stations saved yet.',
    'Categorieën': 'Categories',
    'Categoriebeheer': 'Category management',
    'Alle zenders': 'All stations',
    'Geen categorie': 'No category',
    'Geen zenders in deze categorie.': 'No stations in this category.',
    'Nog geen categorieën aangemaakt.': 'No categories created yet.',
    'Nieuwe categorie': 'New category',
    'Toevoegen': 'Add',
    'Categorie wijzigen': 'Edit category',
    'Categorienaam': 'Category name',
    'Categorie verwijderen': 'Delete category',
    'Categorie voor ': 'Category for ',
    'Deze categorienaam bestaat al': 'This category name already exists',
    'Vul een categorienaam van maximaal 40 tekens in': 'Enter a category name of up to 40 characters',
    'Categorie niet gevonden': 'Category not found',
    'Ongeldige categorie': 'Invalid category',
    'Ongeldige zender of categorie': 'Invalid station or category',
    'Categorie “': 'Category “',
    '” verwijderen? De zenders blijven behouden en worden niet gecategoriseerd.': '” — delete? Stations will be kept and become uncategorized.',
    'Zenderbeheer': 'Station management',
    'Zender bewerken': 'Edit station',
    'Bewerk ': 'Edit ',
    'Stream-URL': 'Stream URL',
    'Annuleren': 'Cancel',
    'Opslaan': 'Save',
    'Vul een zendernaam en een geldige HTTP(S)-stream-URL in': 'Enter a station name and a valid HTTP(S) stream URL',
    'Ongeldige invoer': 'Invalid input',
    'Ongeldige zender': 'Invalid station',
    'Opgeslagen zenders': 'Saved stations',
    'Beheer de volgorde of verwijder een zender. Tik op logo of naam om af te spelen.': 'Change the order or remove a station. Tap its logo or name to play it.',
    'Online zenderdirectory': 'Online station directory',
    'Zoek in Radio Browser op zendernaam, land of genre. Kies daarna ‘Vastleggen’ om de zender aan Mijn zenders toe te voegen.': 'Search Radio Browser by station name, country or genre. Then select “Save” to add the station to My stations.',
    'Naam of zoekterm': 'Name or search term',
    'Bijvoorbeeld NPO of Radio 2': 'For example NPO or Radio 2',
    'Land': 'Country',
    'Bijvoorbeeld Netherlands': 'For example Netherlands',
    'Taal': 'Language',
    'Bijvoorbeeld Dutch': 'For example Dutch',
    'Genre / tag': 'Genre / tag',
    'Bijvoorbeeld jazz': 'For example jazz',
    'Codec': 'Codec',
    'Alle codecs': 'All codecs',
    'Zoek stations': 'Search stations',
    'Audiobron': 'Audio source',
    'Audio source': 'Audiobron',
    'Apple TV': 'Apple TV',
    'Apple TV-integratie wordt gecontroleerd…': 'Checking Apple TV integration…',
    'Apple TV-service beschikbaar': 'Apple TV service available',
    'Apple TV-service niet beschikbaar': 'Apple TV service unavailable',
    'Apple TV-integratie niet beschikbaar': 'Apple TV integration unavailable',
    'Niet verbonden': 'Not connected',
    'Eerst Apple TV zoeken': 'Discover an Apple TV first',
    'Geen koppelbaar protocol': 'No pairable protocol',
    'Geen protocollen beschikbaar': 'No protocols available',
    'Zoek een Apple TV om de beschikbare koppelprotocollen te laden.': 'Discover an Apple TV to load its available pairing protocols.',
    'Apple TV-apparaten zoeken…': 'Discovering Apple TV devices…',
    'Deze Apple TV biedt geen protocol aan waarvoor koppeling nodig en mogelijk is.': 'This Apple TV does not advertise a protocol that supports pairing.',
    'Beschikbare protocollen voor ': 'Available protocols for ',
    'Selecteer een Apple TV en een door dat apparaat aangeboden koppelprotocol.': 'Select an Apple TV and a pairing protocol advertised by that device.',
    'Start eerst de koppeling en vul daarna de viercijferige PIN in.': 'Start pairing first, then enter the four-digit PIN.',
    'Zoek Apple TV': 'Discover Apple TV',
    'Selecteer Apple TV': 'Select Apple TV',
    'Koppelen': 'Pair',
    'PIN-code': 'PIN code',
    'PIN bevestigen': 'Confirm PIN',
    'Geen Apple TV gevonden': 'No Apple TV found',
    'Zoek en selecteer eerst de Apple TV.': 'Discover and select the Apple TV first.',
    'Voer de PIN in die op de Apple TV verschijnt.': 'Enter the PIN shown on the Apple TV.',
    'Voer de getoonde PIN op de Apple TV in.': 'Enter the displayed PIN on the Apple TV.',
    'Selecteer de Apple TV en vul de viercijferige PIN in.': 'Select the Apple TV and enter its four-digit PIN.',
    'Apple TV gekoppeld.': 'Apple TV paired.',
    'AirPlay actief': 'AirPlay active',
    'Radio geselecteerd': 'Radio selected',
    'Laad apps': 'Load apps',
    'Apple TV-app': 'Apple TV app',
    'Selecteer app': 'Select app',
    'Start app': 'Launch app',
    'Geen apps gerapporteerd door Apple TV.': 'No apps reported by Apple TV.',
    'Selecteer eerst een app.': 'Select an app first.',
    'Filters wissen': 'Clear filters',
    'Geen preview actief.': 'No preview active.',
    'Applicatie actief': 'Application active',
    'Sorteren:': 'Sort by:',
    'Zendernaam ↑': 'Station name ↑',
    'Zendernaam ↓': 'Station name ↓',
    'Compressie ↑': 'Codec ↑',
    'Compressie ↓': 'Codec ↓',
    'Preview': 'Preview',
    'Voorbeluistering mislukt voor ': 'Preview failed for ',
    'Voorbeluistering speelt: ': 'Preview playing: ',
    'Voorbeluistering gestart: ': 'Preview started: ',
    'Dit audioformaat wordt niet ondersteund door de browser. Probeer de zender via de hoofdafspeler.': 'This audio format is not supported by the browser. Try the main player.',
    'De audiostream kan niet worden verwerkt. De stream kan beschadigd zijn of een niet-ondersteund formaat gebruiken.': 'The audio stream could not be decoded. It may be damaged or use an unsupported format.',
    'De verbinding met de radiozender is verbroken of de stream is niet bereikbaar. Controleer de verbinding en probeer het opnieuw.': 'The connection to the station was lost or the stream is unavailable. Check the connection and try again.',
    'Het afspelen is onderbroken voordat de stream kon starten. Probeer het opnieuw.': 'Playback was interrupted before the stream could start. Try again.',
    'De browser heeft het afspelen geblokkeerd. Start het afspelen opnieuw met de afspeelknop.': 'The browser blocked playback. Start it again using the play button.',
    'De browser heeft de verbinding om veiligheidsredenen geblokkeerd.': 'The browser blocked the connection for security reasons.',
    'De radiozender reageert niet op tijd. Probeer het later opnieuw.': 'The station is not responding in time. Try again later.',
    'De stream kon niet worden afgespeeld. Controleer de stream-URL of probeer het later opnieuw.': 'The stream could not be played. Check the stream URL or try again later.',
    'Afspelen mislukt: ': 'Playback failed: ',
    'Het beveiligingscertificaat hoort niet bij het gebruikte serveradres. Controleer de stream-URL.': 'The security certificate does not match the server address being used. Check the stream URL.',
    'Het beveiligingscertificaat van deze radiozender kan niet worden gecontroleerd.': 'The security certificate of this station cannot be verified.',
    'De beveiligde verbinding met deze radiozender kan niet tot stand worden gebracht.': 'A secure connection to this station cannot be established.',
    'De servernaam van deze radiozender kan niet worden gevonden.': 'The server name of this station could not be found.',
    'Er kan geen verbinding met deze radiozender worden gemaakt.': 'A connection to this station could not be established.',
    'De radiozender reageert niet binnen de verwachte tijd.': 'The station did not respond within the expected time.',
    'De verbinding met deze radiozender kon niet worden gecontroleerd.': 'The connection to this station could not be verified.',
    'De serververbinding en beveiligingscontrole zijn in orde. De browser kan de ontvangen audio mogelijk niet verwerken.': 'The server connection and security check are successful. The browser may not be able to process the received audio.',
    'Deze stream gebruikt een ongeldig of niet-toegestaan serveradres.': 'This stream uses an invalid or disallowed server address.',
    'De ontvangen stream gebruikt een audioformaat dat de afspeelmodule niet kan verwerken.': 'The received stream uses an audio format that the playback service cannot process.',
    'De radioafspeelmodule kon de stream niet openen. Controleer de stream-URL of probeer het later opnieuw.': 'The radio playback service could not open the stream. Check the stream URL or try again later.',
    'De radioafspeelmodule is niet bereikbaar. Controleer of de MPD-service actief is.': 'The radio playback service is unavailable. Check whether the MPD service is running.',
    'De radioafspeelmodule kan deze stream niet afspelen. Controleer de stream-URL of probeer een andere stream.': 'The radio playback service cannot play this stream. Check the stream URL or try another stream.',
    'De radioafspeelmodule reageert niet goed. Probeer het opnieuw.': 'The radio playback service is not responding correctly. Try again.',
    'Er is een onverwachte fout opgetreden bij het bedienen van de radio. Probeer het later opnieuw.': 'An unexpected error occurred while controlling the radio. Try again later.',
    'Ⅱ Stop': 'Ⅱ Stop',
    'Laden…': 'Loading…',
    'Verwijderen': 'Remove',
    'Vastleggen': 'Save',
    'Naamloze zender': 'Unnamed station',
    'Preview gestopt.': 'Preview stopped.',
    'Preview wordt gestart: ': 'Starting preview: ',
    'Preview speelt: ': 'Preview playing: ',
    'Preview gestart: ': 'Preview started: ',
    'Preview mislukt voor ': 'Preview failed for ',
    'Preview starten mislukt voor ': 'Could not start preview for ',
    'Zoeken gestopt de vorige preview.': 'Searching stopped the previous preview.',
    'Vul minimaal een zoekveld in.': 'Enter at least one search field.',
    'Zoeken in Radio Browser…': 'Searching Radio Browser…',
    'Geen zenders gevonden. Probeer een andere zoekterm.': 'No stations found. Try another search term.',
    'zenders gevonden': 'stations found',
    'Zoeken mislukt: ': 'Search failed: ',
    'Volgorde wijzigen mislukt: ': 'Could not change order: ',
    'Zender “': 'Station “',
    '” verwijderen?': '” — remove?',
    'Verwijder': 'Remove',
    'Verplaats omhoog': 'Move up',
    'Verplaats omlaag': 'Move down',
    'Speel ': 'Play ',
    ' af': ' (play)',
    'Beluister ': 'Listen to ',
    ' in de browser': ' in the browser',
    'Browser kan deze stream niet afspelen: ': 'The browser cannot play this stream: ',
    'Geen stream-URL beschikbaar voor de geselecteerde zender.': 'No stream URL is available for the selected station.',
    'Selecteer eerst een zender.': 'Select a station first.',
    'Fout': 'Error',
    'Vul minimaal een zoekveld in': 'Enter at least one search field',
    'Radio Browser is momenteel niet bereikbaar': 'Radio Browser is currently unavailable',
    'Ongeldig antwoord van Radio Browser': 'Invalid response from Radio Browser',
    'Zender niet gevonden': 'Station not found',
    'Naam en geldige HTTP(S)-stream-URL zijn verplicht': 'A name and valid HTTP(S) stream URL are required',
    'Ongeldige zender of verplaatsrichting': 'Invalid station or move direction',
    'Ongeldige zenderkeuze': 'Invalid station selection',
    'Er zijn geen zenders vastgelegd': 'No stations have been saved',
    'Onbekende actie': 'Unknown action',
    'Preview gestart': 'Preview started',
    'Browserinstellingen konden niet worden bewaard:': 'Could not save browser settings:',
    'Browserinstellingen konden niet worden hersteld:': 'Could not restore browser settings:',
    'afspelen afgebroken': 'playback aborted',
    'netwerkfout': 'network error',
    'audiodecodering mislukt': 'audio decoding failed',
    'streamformaat of MIME-type niet ondersteund': 'stream format or MIME type not supported',
    'onbekende mediafout': 'unknown media error',
    'browser kon de stream niet starten': 'browser could not start the stream',
    'Zendernaam': 'Station name',
    'Compressie': 'Codec',
    'Preview starten mislukt': 'Could not start preview',
    'Zoek stations': 'Search stations'
  };

  const reverse = Object.fromEntries(Object.entries(translations).map(([nl, en]) => [en, nl]));
  const storageKey = 'jeePiRadio.language.v1';
  let language = localStorage.getItem(storageKey) === 'en' ? 'en' : 'nl';

  function translate(value) {
    const dictionary = language === 'en' ? translations : reverse;
    if (Object.prototype.hasOwnProperty.call(dictionary, value)) return dictionary[value];
    // Normalize complete dynamic playback messages in either source language.
    const previewPrefixes = ['Voorbeluistering mislukt voor ', 'Preview failed for '];
    const playbackPrefixes = ['Afspelen mislukt: ', 'Playback failed: '];
    for (const prefix of previewPrefixes) {
      if (value.startsWith(prefix)) {
        const rest = value.slice(prefix.length);
        const separator = rest.indexOf('. ');
        if (separator >= 0) {
          const station = rest.slice(0, separator);
          const detail = rest.slice(separator + 2);
          const localizedDetail = language === 'en'
            ? (translations[detail] || detail)
            : (reverse[detail] || detail);
          return (language === 'en' ? 'Preview failed for ' : 'Voorbeluistering mislukt voor ') + station + '. ' + localizedDetail;
        }
      }
    }
    for (const prefix of playbackPrefixes) {
      if (value.startsWith(prefix)) {
        const detail = value.slice(prefix.length);
        const localizedDetail = language === 'en'
          ? (translations[detail] || reverse[detail] || detail)
          : (reverse[detail] || translations[detail] || detail);
        return (language === 'en' ? 'Playback failed: ' : 'Afspelen mislukt: ') + localizedDetail;
      }
    }
    if (language === 'en') {
      let match = value.match(/^Categorie “(.*)” verwijderen\? De zenders blijven behouden en worden niet gecategoriseerd\.$/);
      if (match) return 'Delete category “' + match[1] + '”? Stations will be kept and become uncategorized.';
      match = value.match(/^Zender “(.*)” verwijderen\?$/);
      if (match) return 'Remove station “' + match[1] + '”?';
      match = value.match(/^Speel (.*) af$/);
      if (match) return 'Play ' + match[1];
      match = value.match(/^Verwijder (.*)$/);
      if (match) return 'Remove ' + match[1];
      match = value.match(/^(\d+) zenders gevonden$/);
      if (match) return match[1] + ' stations found';
    } else {
      let match = value.match(/^Remove station “(.*)”\?$/);
      if (match) return 'Zender “' + match[1] + '” verwijderen?';
      match = value.match(/^Play (.*)$/);
      if (match) return 'Speel ' + match[1] + ' af';
      match = value.match(/^Remove (.*)$/);
      if (match) return 'Verwijder ' + match[1];
      match = value.match(/^(\d+) stations found$/);
      if (match) return match[1] + ' zenders gevonden';
    }
    for (const [source, target] of Object.entries(dictionary)) {
      if (source && value.startsWith(source) && source.endsWith(' ')) return target + value.slice(source.length);
    }
    const countMatch = value.match(/^Applicatie actief · (\d+) opgeslagen zenders\.$/);
    if (countMatch) return language === 'en' ? 'Application active · ' + countMatch[1] + ' saved stations.' : 'Applicatie actief · ' + countMatch[1] + ' opgeslagen zenders.';
    return value;
  }

  function isExternalContent(node) {
    const parent = node.parentElement;
    if (!parent) return false;
    const current = parent.closest('#current');
    if (current && node.nodeValue.trim() !== 'Geen zender geselecteerd') return true;
    const track = parent.closest('#track-info');
    if (track && node.nodeValue.trim() !== 'Selecteer een zender') return true;
    return !!parent.closest('.station-label, .manager-name, .result-name, .meta');
  }

  function translateTextNodes(root) {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach(node => {
      if (isExternalContent(node)) return;
      const original = node.nodeValue;
      const leading = (original.match(/^\s*/) || [''])[0];
      const trailing = (original.match(/\s*$/) || [''])[0];
      const core = original.slice(leading.length, original.length - trailing.length);
      if (!core) return;
      const result = translate(core);
      if (result !== core) node.nodeValue = leading + result + trailing;
    });
  }

  function translateAttributes(root) {
    const attributeNames = ['placeholder', 'title', 'aria-label'];
    const elements = [root, ...root.querySelectorAll('*')];
    elements.forEach(element => {
      if (!element || !element.getAttribute) return;
      if (element.closest && element.closest('#current, #track-info, .station-label, .manager-name, .result-name, .meta')) return;
      attributeNames.forEach(name => {
        const value = element.getAttribute(name);
        if (value) {
          const result = translate(value);
          if (result !== value) element.setAttribute(name, result);
        }
      });
    });
  }

  function applyLanguage() {
    document.documentElement.lang = language;
    translateTextNodes(document.body);
    translateAttributes(document.body);
    document.querySelectorAll('[data-language]').forEach(button => {
      button.setAttribute('aria-pressed', button.dataset.language === language ? 'true' : 'false');
    });
    const toggle = document.getElementById('language-toggle');
    if (toggle) {
      toggle.title = language === 'en' ? 'Choose language' : 'Taal kiezen';
      toggle.setAttribute('aria-label', toggle.title);
    }
  }

  window.JEE_TRANSLATE = translate;
  window.JEE_LANGUAGE = () => language;
  const nativeAlert = window.alert.bind(window);
  window.alert = message => nativeAlert(translate(String(message)));
  const nativeConfirm = window.confirm.bind(window);
  window.confirm = message => nativeConfirm(translate(String(message)));

  const toggle = document.getElementById('language-toggle');
  const menu = document.getElementById('language-menu');
  if (toggle && menu) {
    toggle.addEventListener('click', () => { menu.hidden = !menu.hidden; });
    menu.querySelectorAll('[data-language]').forEach(button => {
      button.addEventListener('click', () => {
        language = button.dataset.language === 'en' ? 'en' : 'nl';
        localStorage.setItem(storageKey, language);
        menu.hidden = true;
        applyLanguage();
      });
    });
    document.addEventListener('click', event => {
      if (!event.target.closest('.language')) menu.hidden = true;
    });
  }

  applyLanguage();
  const observer = new MutationObserver(records => {
    records.forEach(record => {
      record.addedNodes.forEach(node => {
        if (node.nodeType === Node.TEXT_NODE) {
          if (!isExternalContent(node)) {
            const result = translate(node.nodeValue);
            if (result !== node.nodeValue) node.nodeValue = result;
          }
        } else if (node.nodeType === Node.ELEMENT_NODE) {
          translateTextNodes(node);
          translateAttributes(node);
        }
      });
      if (record.type === 'characterData' && !isExternalContent(record.target)) {
        const result = translate(record.target.nodeValue);
        if (result !== record.target.nodeValue) record.target.nodeValue = result;
      }
    });
  });
  observer.observe(document.body, { childList: true, subtree: true, characterData: true });
})();
