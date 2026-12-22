<?php
require __DIR__ . '/version.php';
?><?php header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); header('Pragma: no-cache'); ?><!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#111827"><link rel="icon" type="image/svg+xml" href="favicon.svg" sizes="any"><link rel="icon" href="favicon.ico" sizes="16x16 32x32 48x48"><link rel="apple-touch-icon" href="apple-touch-icon.png"><title>Pi Radio</title>
<style>
:root{color-scheme:dark;font-family:Arial,sans-serif;background:#101722;color:#f4f6fa}*{box-sizing:border-box}[hidden]{display:none!important}body{margin:0}.wrap{max-width:820px;margin:auto;padding:22px}.top{display:flex;align-items:center;justify-content:space-between;gap:14px}.top>.nav{flex:1;min-width:0;justify-content:center;flex-wrap:nowrap;margin-top:0;border-bottom:0;padding-bottom:0}.top>.nav button{white-space:nowrap;padding:10px 12px}.brand-line{display:flex;align-items:baseline;gap:9px;flex-wrap:wrap}.brand{font-size:22px;font-weight:700;letter-spacing:.4px}.version{font-size:12px;font-weight:600;color:#9ba9bb;letter-spacing:.3px}.sub{color:#9ba9bb;font-size:13px;margin-top:5px}.language{position:relative;flex:0 0 auto}.language-toggle{border:1px solid #43536a;border-radius:9px;background:#263b53;color:#fff;padding:8px 10px;font-size:16px;cursor:pointer}.language-menu{position:absolute;right:0;top:calc(100% + 6px);z-index:20;min-width:145px;padding:6px;background:#1b2736;border:1px solid #43536a;border-radius:10px;box-shadow:0 8px 24px #0008}.language-menu button{display:block;width:100%;padding:9px 10px;border:0;border-radius:7px;background:transparent;color:#f4f6fa;text-align:left;cursor:pointer}.language-menu button:hover{background:#30445d}.nav{display:flex;gap:8px;margin-top:20px;border-bottom:1px solid #304052;padding-bottom:10px}.nav button{border:0;border-radius:9px;background:transparent;color:#aab8c9;padding:11px 15px;font-size:15px;cursor:pointer}.nav button.active{background:#263b53;color:white}.panel{background:#1b2736;border:1px solid #2b3a4d;border-radius:16px;padding:20px;margin-top:18px}.now{width:100%;padding:16px 20px 14px;min-height:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;background:linear-gradient(145deg,#1d2b3d,#172333)}.player-kicker{font-size:11px;letter-spacing:1.6px;color:#aab8c9;text-transform:uppercase}.station-display{display:flex;align-items:center;justify-content:center;gap:14px;margin-top:9px;max-width:100%;width:100%}.station-icon{width:58px;height:58px;flex:0 0 58px;border-radius:10px;background:#263b53;display:flex;align-items:center;justify-content:center;overflow:hidden;color:#c5cfdb;font-size:28px}.station-icon img{width:100%;height:100%;object-fit:contain}.station{font-size:clamp(22px,3vw,30px);font-weight:700;line-height:1.15;margin:0;max-width:100%;min-width:0;overflow-wrap:anywhere;text-align:left}.track{font-size:15px;color:#c5cfdb;margin-top:7px;min-height:0}.state{color:#9ba9bb;margin-top:5px}.player-actions{display:flex;justify-content:center;align-items:center;gap:8px;flex-wrap:wrap;max-width:100%;margin-top:13px}.player-controls{display:flex;justify-content:center;align-items:center;gap:8px;margin-top:0;flex-wrap:wrap;width:auto}.player-controls .button{min-width:48px;min-height:42px;padding:9px 12px;font-size:15px}.player-controls .primary{min-width:112px;font-weight:700}.player-tools{display:flex;justify-content:center;gap:8px;margin-top:0;flex-wrap:nowrap}.player-tools .button{background:#263b53;padding:8px 12px}.station-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:9px}.manager-summary{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;margin-bottom:12px;border:1px solid #304052;border-radius:9px;background:#111b28}.manager-count{font-size:25px;font-weight:700}.manager-caption{font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#9ba9bb}.manager-row{display:flex;align-items:center;gap:12px;padding:10px 0;border-top:1px solid #304052}.manager-play{display:flex;align-items:center;gap:12px;min-width:0;flex:1;background:transparent;border:0;color:#f4f6fa;padding:2px;text-align:left;cursor:pointer}.manager-play .saved-logo{width:42px;height:42px;flex:0 0 42px}.manager-name{font-weight:700;overflow-wrap:anywhere}dialog{width:min(440px,calc(100% - 32px));border:1px solid #43536a;border-radius:14px;background:#1b2736;color:#f4f6fa;padding:22px;box-shadow:0 18px 55px #000b}dialog::backdrop{background:#0009}.edit-station-form label{display:block;font-size:13px;color:#c5cfdb}.edit-station-form input{display:block}.edit-station-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:12px}.manager-controls{display:flex;align-items:center;gap:6px}.manager-controls .button{min-width:38px;padding:8px 10px;font-size:15px}.manager-controls .button:disabled{opacity:.3}.station-tile{width:100%;min-width:0;min-height:64px;display:flex;align-items:center;gap:8px;text-align:left;padding:8px 10px}.station-tile .saved-logo{width:38px;height:38px;flex:0 0 38px}.station-tile .station-label{min-width:0;flex:1;font-size:13px;font-weight:600;line-height:1.25;overflow-wrap:anywhere}.button{border:0;border-radius:10px;background:#30445d;color:white;padding:11px 15px;font-size:14px;cursor:pointer}.button:disabled{opacity:.5;cursor:default}.primary{background:#1677d2}.volume{display:flex;align-items:center;gap:14px}.volume input{flex:1}.heading{font-size:17px;font-weight:700;margin-bottom:12px}.station-row,.result-row{display:flex;align-items:center;gap:10px;padding:12px 0;border-top:1px solid #304052}.station-row button,.result-row button{margin-left:auto;white-space:nowrap}.saved-logo{width:44px;height:44px;flex:0 0 44px;display:flex;align-items:center;justify-content:center;overflow:hidden;border-radius:7px;background:#263b53;color:#c5cfdb;font-size:25px}.saved-logo img{width:100%;height:100%;object-fit:contain;background:#fff;padding:3px}.muted{color:#9ba9bb;font-size:13px}input{accent-color:#2388e8}input[type=text],input[type=url],select{width:100%;padding:11px;border:1px solid #43536a;border-radius:8px;background:#111b28;color:white;margin:5px 0 10px}.formrow{display:grid;grid-template-columns:1fr 1fr;gap:10px}.searchfilters{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:10px}.directory-name{margin-bottom:2px}.directory-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:2px}.directory-app-status{margin-top:16px}.page[hidden]{display:none}.meta{font-size:12px;color:#9ba9bb;margin-top:4px}.result-logo{width:44px;height:44px;flex:0 0 44px;display:flex;align-items:center;justify-content:center;overflow:hidden;border-radius:7px;background:#263b53;color:#c5cfdb;font-size:25px}.result-logo img{width:100%;height:100%;object-fit:contain;border-radius:7px;background:#fff;padding:3px}.result-info{min-width:0;flex:1}.result-name{font-weight:700}.result-row{align-items:center}.result-row>.directory-actions{margin-left:auto;margin-top:0;flex-wrap:nowrap}.status{font-size:12px;color:#9ba9bb;margin:8px 0}.empty{padding:14px 0;color:#9ba9bb}.sort-controls{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:12px 0}.sort-controls .button{padding:8px 11px}.sort-controls[hidden]{display:none}@media(max-width:760px){.top{flex-wrap:wrap}.top>.nav{order:3;flex:0 0 100%;justify-content:flex-start;overflow-x:auto}.top>.nav button{flex:0 0 auto}}@media(max-width:600px){.wrap{padding:14px}.formrow,.searchfilters{grid-template-columns:1fr}.result-row{flex-wrap:wrap}.result-row button{margin-left:0}.nav button{flex:1;padding:10px 6px}.now{padding:14px 12px}.player-controls{gap:6px}.player-controls .button{min-width:42px;padding:8px 9px}.player-controls .primary{min-width:100px}.station-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.manager-row{gap:7px}.manager-controls{gap:4px}.manager-controls .button{min-width:34px;padding:8px 8px}.manager-play{gap:8px}.manager-play .saved-logo{width:36px;height:36px;flex-basis:36px}}

.category-filters{display:flex;gap:8px;flex-wrap:wrap}.category-filters .button{padding:9px 14px}.category-filters .button.active{background:#1677d2}.category-add-row{display:flex;align-items:center;gap:10px}.category-add-row input{flex:1;min-width:0}.category-manager-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 0;border-top:1px solid #304052}.category-manager-name{font-weight:600;min-width:0;overflow-wrap:anywhere}.manager-controls{flex-wrap:wrap;justify-content:flex-end}.manager-category-select{width:125px;max-width:28vw;margin:0;padding:8px;font-size:12px}.category-add-form label{display:block;color:#c5cfdb;font-size:13px}@media(max-width:600px){.manager-row{flex-wrap:wrap}.manager-play{flex:1 1 100%}.manager-category-select{width:110px;max-width:32vw}.category-add-row{align-items:flex-start}.category-add-row button{white-space:nowrap}}
</style></head><body><main class="wrap">
<header class="top"><div><div class="brand-line"><div class="brand">Pi Radio</div><span class="version">v<?= htmlspecialchars(APP_VERSION, ENT_QUOTES, 'UTF-8') ?></span></div><div class="sub">Internet radio · Raspberry Pi</div></div><nav class="nav" aria-label="Hoofdmenu"><button class="active" data-page="play" onclick="showPage('play')">1. Afspelen</button><button data-page="search" onclick="showPage('search')">2. Zenders zoeken</button><button data-page="apple-tv" onclick="showPage('apple-tv')">3. Apple TV</button></nav><div class="muted" id="connection">Verbinden…</div><div class="language"><button class="language-toggle" id="language-toggle" type="button" aria-label="Taal kiezen" title="Taal kiezen">🌐</button><div class="language-menu" id="language-menu" hidden><button type="button" data-language="nl">🇳🇱 Nederlands</button><button type="button" data-language="en">🇬🇧 English</button></div></div></header>
<div id="page-play" class="page">
<section class="panel now"><div class="player-kicker">NU AAN HET SPELEN</div><div class="station-display"><div class="station-icon" id="station-icon"><span>♫</span></div><div class="station" id="current">Geen zender geselecteerd</div></div><div class="track" id="track-info">Selecteer een zender</div><div class="state" id="state">Gestopt</div><div class="player-actions"><div class="player-controls"><button class="button" aria-label="Vorige zender" title="Vorige zender" onclick="changeStation('previous')">|◀</button><button class="button primary" id="play-button" onclick="togglePlay()">▶ Afspelen</button><button class="button" aria-label="Volgende zender" title="Volgende zender" onclick="changeStation('next')">▶|</button><button class="button" onclick="control('stop')">■</button><button class="button" id="browser-play-button" onclick="toggleBrowserPlayback()" aria-pressed="false">▶ Browser aan</button></div></div><audio id="browser-player" preload="none"></audio></section>

<section class="panel"><div class="heading">Volume</div><div class="volume"><span>−</span><input id="volume" type="range" min="0" max="100" value="50" oninput="setVolume(this.value)"><strong id="voltext">50%</strong><button class="button" id="mute-button" onclick="control('mute')">Mute</button></div></section>
<section class="panel"><div class="heading">Categorieën</div><div id="category-filters" class="category-filters"><button type="button" class="button active" data-category-filter="all">Alle zenders</button></div></section>
<section class="panel"><div class="heading">Mijn zenders</div><div id="stations" class="station-grid"><div class="muted">Zenders laden…</div></div></section>
</div>
<div id="page-search" class="page" hidden>
<section class="panel"><div class="heading">Zenderbeheer</div><div class="manager-summary"><div><div class="manager-caption">Opgeslagen zenders</div><div class="muted">Beheer de volgorde of verwijder een zender. Tik op logo of naam om af te spelen.</div></div><div class="manager-count" id="station-count">0</div></div><div id="managed-stations"><div class="muted">Zenders laden…</div></div></section>
<dialog id="edit-station-dialog" aria-labelledby="edit-station-title">
<form id="edit-station-form" class="edit-station-form">
<div class="heading" id="edit-station-title">Zender bewerken</div>
<input type="hidden" id="edit-station-id">
<label for="edit-station-name">Zendernaam</label>
<input id="edit-station-name" type="text" maxlength="160" required>
<label for="edit-station-url">Stream-URL</label>
<input id="edit-station-url" type="url" maxlength="2048" required>
<div class="edit-station-actions">
<button type="button" class="button" id="edit-station-cancel">Annuleren</button>
<button type="submit" class="button primary" id="edit-station-save">Opslaan</button>
</div>
</form>
</dialog>
<section class="panel"><div class="heading">Online zenderdirectory</div><div class="muted">Zoek in Radio Browser op zendernaam, land of genre. Kies daarna ‘Vastleggen’ om de zender aan Mijn zenders toe te voegen.</div>
<form id="search-form"><div class="directory-name"><label>Naam of zoekterm<input name="name" type="text" placeholder="Bijvoorbeeld NPO of Radio 2"></label></div><div class="formrow"><label>Land<input name="country" type="text" placeholder="Bijvoorbeeld Netherlands"></label><label>Taal<input name="language" type="text" placeholder="Bijvoorbeeld Dutch"></label></div><div class="formrow"><label>Genre / tag<input name="tag" type="text" placeholder="Bijvoorbeeld jazz"></label><label>Codec<select name="codec"><option value="">Alle codecs</option><option value="AAC">AAC</option><option value="MP3">MP3</option><option value="OGG">OGG</option><option value="FLAC">FLAC</option><option value="OPUS">OPUS</option><option value="WMA">WMA</option></select></label></div><div class="directory-actions"><button class="button primary" id="search-button">Zoek stations</button><button type="button" class="button" id="clear-search">Filters wissen</button></div></form><div id="search-status" class="status" aria-live="polite"></div><div id="preview-status" class="status" aria-live="polite">Geen preview actief.</div><audio id="directory-preview" preload="none"></audio><div class="muted directory-app-status" id="directory-app-status">Applicatie actief</div><div id="sort-controls" class="sort-controls" hidden><span class="muted">Sorteren:</span><button type="button" class="button" id="sort-name">Zendernaam ↑</button><button type="button" class="button" id="sort-codec">Compressie ↑</button></div><div id="search-results"></div></section>
<section class="panel"><div class="heading">Categoriebeheer</div><form id="category-add-form" class="category-add-form"><label for="category-new-name">Nieuwe categorie</label><div class="category-add-row"><input id="category-new-name" type="text" maxlength="40" required><button type="submit" class="button primary">Toevoegen</button></div></form><div id="category-list"><div class="muted">Categorieën laden…</div></div></section>
<dialog id="edit-category-dialog" aria-labelledby="edit-category-title"><form id="edit-category-form" class="edit-station-form"><div class="heading" id="edit-category-title">Categorie wijzigen</div><input type="hidden" id="edit-category-id"><label for="edit-category-name">Categorienaam</label><input id="edit-category-name" type="text" maxlength="40" required><div class="edit-station-actions"><button type="button" class="button" id="edit-category-cancel">Annuleren</button><button type="submit" class="button primary" id="edit-category-save">Opslaan</button></div></form></dialog>
</div>
<div id="page-apple-tv" class="page" hidden>
<section class="panel" id="apple-tv-panel">
<div class="heading" data-i18n="Audio source">Audiobron</div>
<div class="muted" id="apple-tv-service-status">Apple TV-integratie wordt gecontroleerd…</div>
<div class="player-actions"><button class="button primary" id="source-radio" type="button">Radio</button><button class="button" id="source-airplay" type="button">AirPlay</button></div>
<div class="heading" style="margin-top:18px" data-i18n="Apple TV">Apple TV</div>
<div class="muted" id="apple-tv-status">Niet verbonden</div>
<div class="player-actions"><button class="button" id="apple-tv-scan" type="button">Zoek Apple TV</button><select id="apple-tv-device" aria-label="Apple TV"><option value="">Selecteer Apple TV</option></select><select id="apple-tv-protocol" aria-label="Pairing protocol" disabled><option value="">Eerst Apple TV zoeken</option></select><button class="button" id="apple-tv-pair" type="button" disabled>Koppelen</button><div class="muted" id="apple-tv-protocol-status">Zoek een Apple TV om de beschikbare koppelprotocollen te laden.</div></div>
<div class="player-actions"><input id="apple-tv-pin" type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="PIN-code" style="max-width:120px"><button class="button" id="apple-tv-pair-finish" type="button">PIN bevestigen</button></div>
<div class="player-actions" id="apple-tv-app-controls" hidden><div id="apple-tv-app-list-controls" class="player-actions"><button class="button" id="apple-tv-apps" type="button">Laad apps</button><select id="apple-tv-app-select" aria-label="Apple TV-app"><option value="">Selecteer app</option></select></div><div id="apple-tv-manual-app-controls" class="player-actions" hidden><input id="apple-tv-app-identifier" type="text" placeholder="App bundle-ID" aria-label="App bundle-ID" style="max-width:260px"><button class="button" id="apple-tv-app-launch-manual" type="button">Start app op ID</button></div><button class="button" id="apple-tv-app-launch" type="button">Start geselecteerde app</button></div><div class="player-actions" id="apple-tv-remote-controls" hidden><button class="button" data-remote="home">Home</button><button class="button" data-remote="menu">Menu</button><button class="button" data-remote="up">↑</button><button class="button" data-remote="left">←</button><button class="button" data-remote="select">OK</button><button class="button" data-remote="right">→</button><button class="button" data-remote="down">↓</button><button class="button" data-remote="play">▶/Ⅱ</button></div><div class="muted" id="apple-tv-capability-status" aria-live="polite"></div>
</section>
</div>
</main><script>
const api='api.php';
async function request(action,opts={}){const r=await fetch(api+'?action='+action,opts);const j=await r.json();if(!r.ok||j.error){const message=j.error||'Fout';throw Error(window.JEE_TRANSLATE?window.JEE_TRANSLATE(message):message)}return j}
function showPage(page){document.querySelectorAll('.page').forEach(el=>el.hidden=el.id!=='page-'+page);document.querySelectorAll('.nav button').forEach(el=>el.classList.toggle('active',el.dataset.page===page));if(page==='play')loadStations().catch(e=>console.error(e));if(page==='apple-tv')refreshAppleTv();}
function playbackErrorMessage(error,mediaError=null){
 const name=error?.name||'';const code=mediaError?.code||0;
 if(code===4||name==='NotSupportedError')return 'Dit audioformaat wordt niet ondersteund door de browser. Probeer de zender via de hoofdafspeler.';
 if(code===3)return 'De audiostream kan niet worden verwerkt. De stream kan beschadigd zijn of een niet-ondersteund formaat gebruiken.';
 if(code===2||name==='NetworkError')return 'De verbinding met de radiozender is verbroken of de stream is niet bereikbaar. Controleer de verbinding en probeer het opnieuw.';
 if(code===1||name==='AbortError')return 'Het afspelen is onderbroken voordat de stream kon starten. Probeer het opnieuw.';
 if(name==='NotAllowedError')return 'De browser heeft het afspelen geblokkeerd. Start het afspelen opnieuw met de afspeelknop.';
 if(name==='SecurityError')return 'De browser heeft de verbinding om veiligheidsredenen geblokkeerd.';
 if(name==='TimeoutError')return 'De radiozender reageert niet op tijd. Probeer het later opnieuw.';
 return 'De stream kon niet worden afgespeeld. Controleer de stream-URL of probeer het later opnieuw.';
}
const browserPlayer=document.getElementById('browser-player');
let browserPlaybackEnabled=false;
let browserSourceGeneration=0;
let browserStartPromise=null;
let browserStartingUrl='';
browserPlayer.addEventListener('error',()=>{
 if(!browserPlaybackEnabled||!browserPlayer.error)return;
 // MEDIA_ERR_ABORTED is expected when a previous source is replaced during station switching.
 if(browserPlayer.error.code===1)return;
 const message=playbackErrorMessage(null,browserPlayer.error);
 stopBrowserPlayback();
 document.getElementById('state').textContent=window.JEE_TRANSLATE?window.JEE_TRANSLATE(message):message;
});
function updateBrowserButton(){const button=document.getElementById('browser-play-button');if(!button)return;button.textContent=browserPlaybackEnabled?'Ⅱ Browser uit':'▶ Browser aan';button.setAttribute('aria-pressed',browserPlaybackEnabled?'true':'false');}
function stopBrowserPlayback(){
 browserPlaybackEnabled=false;
 browserSourceGeneration++;
 browserStartPromise=null;
 browserStartingUrl='';
 browserPlayer.pause();
 browserPlayer.removeAttribute('src');
 browserPlayer.dataset.stationUrl='';
 browserPlayer.load();
 updateBrowserButton();
}
async function startBrowserPlayback(station){
 if(!station?.url)throw new Error('Geen stream-URL beschikbaar voor de geselecteerde zender.');
 const url=station.url;
 browserPlaybackEnabled=true;
 updateBrowserButton();
 if(browserPlayer.dataset.stationUrl===url){
  if(browserStartingUrl===url&&browserStartPromise){await browserStartPromise;return;}
  if(!browserPlayer.paused&&!browserPlayer.ended)return;
 }
 const generation=++browserSourceGeneration;
 browserStartingUrl=url;
 browserPlayer.pause();
 browserPlayer.dataset.stationUrl=url;
 browserPlayer.src='preview.php?url='+encodeURIComponent(url);
 const attempt=browserPlayer.play();
 browserStartPromise=attempt;
 try{
  await attempt;
 }catch(error){
  // A stale play() rejection belongs to the source that was deliberately replaced.
  if(generation!==browserSourceGeneration||!browserPlaybackEnabled)return;
  if(error?.name==='AbortError')return;
  throw new Error(playbackErrorMessage(error,browserPlayer.error));
 }finally{
  if(generation===browserSourceGeneration){
   browserStartPromise=null;
   browserStartingUrl='';
  }
 }
}
async function toggleBrowserPlayback(){try{if(browserPlaybackEnabled){stopBrowserPlayback();return;}if(!playerStatus?.station?.url)await refresh();if(!playerStatus?.station?.url)throw new Error('Selecteer eerst een zender.');await startBrowserPlayback(playerStatus.station);}catch(error){alert(error.message);}}
let playerStatus=null;async function refresh(){try{const s=await request('status');playerStatus=s;document.getElementById('connection').textContent='Verbonden';document.getElementById('state').textContent=window.JEE_TRANSLATE?window.JEE_TRANSLATE(s.error?('Afspelen mislukt: '+s.error):(s.state==='play'?'Speelt':s.state==='pause'?'Gepauzeerd':'Gestopt')):(s.error?('Afspelen mislukt: '+s.error):(s.state==='play'?'Speelt':s.state==='pause'?'Gepauzeerd':'Gestopt'));document.getElementById('current').textContent=s.station?.name||s.song.Title||s.song.Name||'Geen zender geselecteerd';setStationIcon(s.station?.icon_url||'');if(browserPlaybackEnabled&&s.station?.url&&browserPlayer.dataset.stationUrl!==s.station.url){startBrowserPlayback(s.station).catch(e=>console.warn('Browserafspeler kon niet worden gestart:',e.message));}const track=[s.song.Artist,s.song.Title,s.song.Album].filter(Boolean).join(' — ');document.getElementById('track-info').textContent=track||'Internet radio';document.getElementById('play-button').textContent=s.state==='play'?'Ⅱ Pauze':'▶ Afspelen';document.getElementById('volume').value=s.volume;document.getElementById('voltext').textContent=s.volume+'%';document.getElementById('mute-button').textContent=s.volume===0?'Mute (0%)':'Mute';}catch(e){document.getElementById('connection').textContent='Niet verbonden';document.getElementById('state').textContent=e.message}}
let savedStations=[];
let logoBackfillRunning=false;
async function backfillMissingStationLogos(){
 if(logoBackfillRunning)return;
 logoBackfillRunning=true;
 try{
  let changed=false;
  for(let batch=0;batch<4;batch++){
   const result=await request('resolve-missing-icons',{method:'POST'});
   if(result.resolved>0)changed=true;
   if(result.checked<2)break;
  }
  if(changed)await loadStations();
 }catch(e){console.warn('Logo-aanvulling niet voltooid:',e.message)}
 finally{logoBackfillRunning=false}
}
let categories=[];
let selectedCategoryId='all';
async function loadCategories(){
 const result=await request('categories');
 categories=(result.categories||[]).sort((a,b)=>a.name.localeCompare(b.name,'nl',{sensitivity:'base'}));
 renderCategoryFilters();
 renderCategoryManager();
}
function renderCategoryFilters(){
 const host=document.getElementById('category-filters');
 if(!host)return;
 host.innerHTML='';
 const all=document.createElement('button');
 all.type='button';all.className='button'+(selectedCategoryId==='all'?' active':'');
 all.textContent='Alle zenders';all.onclick=()=>selectCategory('all');host.append(all);
 categories.forEach(category=>{
  const button=document.createElement('button');
  button.type='button';button.className='button'+(String(selectedCategoryId)===String(category.id)?' active':'');
  button.textContent=category.name;button.onclick=()=>selectCategory(String(category.id));host.append(button);
 });
}
function selectCategory(id){selectedCategoryId=id;renderCategoryFilters();renderStationTiles();}
function renderCategoryManager(){
 const host=document.getElementById('category-list');if(!host)return;
 host.innerHTML='';
 if(!categories.length){host.className='muted';host.textContent='Nog geen categorieën aangemaakt.';return;}
 host.className='';
 categories.forEach(category=>{
  const row=document.createElement('div');row.className='category-manager-row';
  const name=document.createElement('span');name.className='category-manager-name';name.textContent=category.name;
  const actions=document.createElement('div');actions.className='manager-controls';
  const edit=document.createElement('button');edit.type='button';edit.className='button';edit.textContent='✎';edit.title='Categorie wijzigen';edit.onclick=()=>openCategoryEditor(category);
  const remove=document.createElement('button');remove.type='button';remove.className='button';remove.textContent='×';remove.title='Categorie verwijderen';remove.onclick=async()=>{
   if(!confirm('Categorie “'+category.name+'” verwijderen? De zenders blijven behouden en worden niet gecategoriseerd.'))return;
   remove.disabled=true;
   try{await request('categories&id='+encodeURIComponent(category.id),{method:'DELETE'});if(String(selectedCategoryId)===String(category.id))selectedCategoryId='all';await loadCategories();await loadStations();}
   catch(error){remove.disabled=false;alert(error.message);}
  };
  actions.append(edit,remove);row.append(name,actions);host.append(row);
 });
}
const editCategoryDialog=document.getElementById('edit-category-dialog');
function openCategoryEditor(category){
 document.getElementById('edit-category-id').value=String(category.id);
 document.getElementById('edit-category-name').value=category.name;
 editCategoryDialog.showModal();document.getElementById('edit-category-name').focus();
}
document.getElementById('edit-category-cancel').addEventListener('click',()=>editCategoryDialog.close());
document.getElementById('edit-category-form').addEventListener('submit',async event=>{
 event.preventDefault();const save=document.getElementById('edit-category-save');
 const id=Number(document.getElementById('edit-category-id').value);
 const name=document.getElementById('edit-category-name').value.trim();if(!id||!name)return;
 save.disabled=true;
 try{await request('categories',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id,name})});editCategoryDialog.close();await loadCategories();await loadStations();}
 catch(error){alert(error.message)}finally{save.disabled=false;}
});
document.getElementById('category-add-form').addEventListener('submit',async event=>{
 event.preventDefault();const input=document.getElementById('category-new-name');const name=input.value.trim();if(!name)return;
 const button=event.submitter;button.disabled=true;
 try{await request('categories',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({name})});input.value='';await loadStations();}
 catch(error){alert(error.message)}finally{button.disabled=false;}
});
async function updateStationCategory(stationId,categoryId,select){
 select.disabled=true;
 try{await request('station-category',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({station_id:stationId,category_id:categoryId||null})});const station=savedStations.find(item=>String(item.id)===String(stationId));if(station){station.category_id=categoryId||null;station.category_name=categories.find(c=>String(c.id)===String(categoryId))?.name||null;}renderStationTiles();}
 catch(error){alert(error.message);select.value=savedStations.find(item=>String(item.id)===String(stationId))?.category_id||'';}
 finally{select.disabled=false;}
}
async function loadStations(){
 await loadCategories();
 const j=await request('stations');savedStations=j.stations||[];
 const count=document.getElementById('directory-app-status');if(count)count.textContent='Applicatie actief · '+savedStations.length+' opgeslagen zenders.';
 const countEl=document.getElementById('station-count');if(countEl)countEl.textContent=String(savedStations.length);
 renderStationTiles();
 const manager=document.getElementById('managed-stations');
 if(manager){
  manager.innerHTML='';
  if(!savedStations.length){manager.className='muted';manager.textContent='Nog geen zenders vastgelegd.';}
  else{
   manager.className='';
   savedStations.forEach((station,index)=>{
    const row=document.createElement('div');row.className='manager-row';
    const play=document.createElement('button');play.type='button';play.className='manager-play';play.title='Speel '+station.name+' af';play.onclick=()=>selectStation(station.id);
    const logoBox=document.createElement('div');logoBox.className='saved-logo';
    if(station.icon_url){const img=document.createElement('img');img.src=station.icon_url;img.alt='';img.loading='lazy';img.referrerPolicy='no-referrer';img.onerror=()=>{logoBox.innerHTML='<span>♫</span>'};logoBox.append(img);}else logoBox.innerHTML='<span>♫</span>';
    const name=document.createElement('span');name.className='manager-name';name.textContent=station.name;play.append(logoBox,name);
    const controls=document.createElement('div');controls.className='manager-controls';
    const categorySelect=document.createElement('select');categorySelect.className='manager-category-select';categorySelect.setAttribute('aria-label','Categorie voor '+station.name);
    const none=document.createElement('option');none.value='';none.textContent='Geen categorie';categorySelect.append(none);
    categories.forEach(category=>{const option=document.createElement('option');option.value=String(category.id);option.textContent=category.name;categorySelect.append(option);});
    categorySelect.value=station.category_id?String(station.category_id):'';categorySelect.onchange=()=>updateStationCategory(station.id,categorySelect.value,categorySelect);
    const edit=document.createElement('button');edit.type='button';edit.className='button';edit.textContent='✎';edit.title='Bewerk '+station.name;edit.setAttribute('aria-label','Bewerk '+station.name);edit.onclick=()=>openStationEditor(station);
    const remove=document.createElement('button');remove.type='button';remove.className='button';remove.textContent='×';remove.title='Verwijder '+station.name;remove.setAttribute('aria-label','Verwijder '+station.name);remove.onclick=async()=>{if(!confirm('Zender “'+station.name+'” verwijderen?'))return;remove.disabled=true;try{await request('station&id='+encodeURIComponent(station.id),{method:'DELETE'});await loadStations();}catch(error){remove.disabled=false;alert(error.message)}};
    const up=document.createElement('button');up.type='button';up.className='button';up.textContent='↑';up.title='Verplaats omhoog';up.disabled=index===0;up.onclick=()=>moveStation(station.id,'up');
    const down=document.createElement('button');down.type='button';down.className='button';down.textContent='↓';down.title='Verplaats omlaag';down.disabled=index===savedStations.length-1;down.onclick=()=>moveStation(station.id,'down');
    controls.append(categorySelect,edit,remove,up,down);row.append(play,controls);manager.append(row);
   });
  }
 }
 if(directoryStations.length)renderDirectoryStations();
 if(!logoBackfillRunning)backfillMissingStationLogos();
}
function renderStationTiles(){
 const grid=document.getElementById('stations');if(!grid)return;
 const visible=savedStations.filter(station=>selectedCategoryId==='all'||String(station.category_id||'')===String(selectedCategoryId));
 grid.innerHTML='';grid.className='station-grid';
 if(!visible.length){grid.className='muted';grid.textContent=savedStations.length?'Geen zenders in deze categorie.':'Nog geen zenders vastgelegd.';return;}
 visible.forEach(station=>{
  const tile=document.createElement('button');tile.type='button';tile.className='button station-tile';tile.title='Speel '+station.name+' af';tile.onclick=()=>selectStation(station.id);
  const logoBox=document.createElement('div');logoBox.className='saved-logo';
  if(station.icon_url){const img=document.createElement('img');img.src=station.icon_url;img.alt='';img.loading='lazy';img.referrerPolicy='no-referrer';img.onerror=()=>{logoBox.innerHTML='<span>♫</span>'};logoBox.append(img);}else logoBox.innerHTML='<span>♫</span>';
  const name=document.createElement('span');name.className='station-label';name.textContent=station.name;tile.append(logoBox,name);grid.append(tile);
 });
}

const editStationDialog=document.getElementById('edit-station-dialog');
function openStationEditor(station){
 document.getElementById('edit-station-id').value=String(station.id);
 document.getElementById('edit-station-name').value=station.name||'';
 document.getElementById('edit-station-url').value=station.url||'';
 editStationDialog.showModal();
 document.getElementById('edit-station-name').focus();
}
document.getElementById('edit-station-cancel').addEventListener('click',()=>editStationDialog.close());
document.getElementById('edit-station-form').addEventListener('submit',async event=>{
 event.preventDefault();
 const save=document.getElementById('edit-station-save');
 const id=Number(document.getElementById('edit-station-id').value);
 const name=document.getElementById('edit-station-name').value.trim();
 const url=document.getElementById('edit-station-url').value.trim();
 if(!id||!name||!url)return;
 save.disabled=true;
 try{
  await request('station',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id,name,url})});
  editStationDialog.close();
  await loadStations();
 }catch(error){alert(error.message)}
 finally{save.disabled=false}
});
async function moveStation(id,direction){try{await request('station-order',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id,direction})});await loadStations()}catch(e){alert('Volgorde wijzigen mislukt: '+e.message)}}
async function selectStation(id){try{await post('play',{id});const result=await request('resolve-icon',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id,force:true})});if(result.icon_url)await loadStations();}catch(e){alert(e.message)}}
async function post(action,data={}){const body=new URLSearchParams(data);const result=await request(action,{method:'POST',body});await refresh();return result}
async function control(a){try{await post(a)}catch(e){alert(e.message)}}
async function togglePlay(){try{if(playerStatus?.state==='play')await control('pause');else if(playerStatus?.station)await control('resume');else{const first=document.querySelector('#stations .station-row .primary');if(first)first.click()}}catch(e){alert(e.message)}}
async function changeStation(direction){try{const result=await post('tune',{direction});if(result?.id){const icon=await request('resolve-icon',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:result.id,force:true})});if(icon.icon_url)await loadStations();await refresh();}}catch(e){alert(e.message)}}
function setStationIcon(url){const box=document.getElementById('station-icon');if(box.dataset.url===url)return;box.dataset.url=url;box.innerHTML='';if(url){const img=document.createElement('img');img.alt='Zenderlogo';img.referrerPolicy='no-referrer';img.src=url;img.onerror=()=>{box.innerHTML='<span>♫</span>'};box.append(img)}else{box.innerHTML='<span>♫</span>'}}
let volumeTimer;function setVolume(v){document.getElementById('voltext').textContent=v+'%';clearTimeout(volumeTimer);volumeTimer=setTimeout(()=>post('volume',{value:v}).catch(e=>console.error(e)),180)}
const DIRECTORY_SETTINGS_KEY='jeePiRadio.directorySettings.v1';
let directoryStations=[];let nameSort=1;let codecSort=1;window.directorySortField='name';
function saveDirectorySettings(){const form=document.getElementById('search-form');const values={};for(const field of ['name','country','language','tag','codec'])values[field]=form.elements[field].value;const settings={filters:values,nameSort,codecSort,sortField:window.directorySortField};try{localStorage.setItem(DIRECTORY_SETTINGS_KEY,JSON.stringify(settings));}catch(error){console.warn('Browserinstellingen konden niet worden bewaard:',error);}}
function restoreDirectorySettings(){try{const settings=JSON.parse(localStorage.getItem(DIRECTORY_SETTINGS_KEY)||'{}');const form=document.getElementById('search-form');for(const field of ['name','country','language','tag','codec'])if(settings.filters&&typeof settings.filters[field]==='string')form.elements[field].value=settings.filters[field];nameSort=settings.nameSort===-1?-1:1;codecSort=settings.codecSort===-1?-1:1;window.directorySortField=['name','codec'].includes(settings.sortField)?settings.sortField:'name';document.getElementById('sort-name').textContent='Zendernaam '+(nameSort===1?'↑':'↓');document.getElementById('sort-codec').textContent='Compressie '+(codecSort===1?'↑':'↓');}catch(error){console.warn('Browserinstellingen konden niet worden hersteld:',error);}}
restoreDirectorySettings();document.getElementById('search-form').addEventListener('input',saveDirectorySettings);document.getElementById('search-form').addEventListener('change',saveDirectorySettings);
const directoryPreview=document.getElementById('directory-preview');
let activePreviewUrl='';
let activePreviewButton=null;
let previewRequestId=0;
function stopDirectoryPreview(message='Preview gestopt.'){
 previewRequestId++;
 if(directoryPreview){directoryPreview.pause();directoryPreview.removeAttribute('src');directoryPreview.load();}
 if(activePreviewButton){activePreviewButton.textContent='▶ Preview';activePreviewButton.disabled=false;}
 activePreviewButton=null;activePreviewUrl='';
 const status=document.getElementById('preview-status');if(status)status.textContent=window.JEE_TRANSLATE?window.JEE_TRANSLATE(message):message;
}
function previewErrorDetail(error=null){return playbackErrorMessage(error,directoryPreview.error);}
async function diagnosePreview(url){try{const r=await fetch('preview.php?diagnose=1&url='+encodeURIComponent(url),{cache:'no-store'});const j=await r.json();if(j&&j.message)return j.message;}catch(e){}return null;}
async function toggleDirectoryPreview(station,button){
 if(activePreviewUrl===station.url){stopDirectoryPreview();return;}
 stopDirectoryPreview('Preview wordt gestart: '+station.name);
 const requestId=previewRequestId;
 activePreviewUrl=station.url;activePreviewButton=button;button.textContent='Laden…';button.disabled=false;
 directoryPreview.onerror=async()=>{if(requestId===previewRequestId){const detail=await diagnosePreview(station.url)||previewErrorDetail();if(requestId===previewRequestId)stopDirectoryPreview('Voorbeluistering mislukt voor '+station.name+'. '+detail);}};
 directoryPreview.onplaying=()=>{if(requestId===previewRequestId){if(activePreviewButton===button){button.textContent='Ⅱ Stop';button.disabled=false;}document.getElementById('preview-status').textContent='Voorbeluistering speelt: '+station.name;}};
 directoryPreview.src='preview.php?url='+encodeURIComponent(station.url);
 try{
  await directoryPreview.play();
  if(requestId!==previewRequestId)return;
  if(activePreviewButton===button){button.disabled=false;button.textContent='Ⅱ Stop';}
  document.getElementById('preview-status').textContent='Voorbeluistering gestart: '+station.name;
 }catch(error){
  if(requestId===previewRequestId){
   const detail=await diagnosePreview(station.url)||previewErrorDetail(error);
   stopDirectoryPreview('Voorbeluistering mislukt voor '+station.name+'. '+detail);
  }
 }
}

function renderDirectoryStations(){const results=document.getElementById('search-results');results.innerHTML='';const sorted=[...directoryStations].sort((a,b)=>{const n=(a.name||'').localeCompare(b.name||'', 'nl',{sensitivity:'base'});const codec=(a.codec||'').localeCompare(b.codec||'', 'nl',{sensitivity:'base'});return (window.directorySortField==='codec'?codec*codecSort:n*nameSort)||n;});sorted.forEach(s=>{const row=document.createElement('div');row.className='result-row';const logoBox=document.createElement('div');logoBox.className='result-logo';if(s.icon_url){const logo=document.createElement('img');logo.src=s.icon_url;logo.alt='';logo.loading='lazy';logo.referrerPolicy='no-referrer';logo.onerror=()=>{logoBox.innerHTML='<span>♫</span>'};logoBox.append(logo)}else{logoBox.innerHTML='<span>♫</span>'}row.append(logoBox);const info=document.createElement('div');info.className='result-info';const title=document.createElement('div');title.className='result-name';title.textContent=s.name||'Naamloze zender';const meta=document.createElement('div');meta.className='meta';meta.textContent=[s.country,s.language,s.codec,s.bitrate?s.bitrate+' kbps':null].filter(Boolean).join(' · ');info.append(title,meta);const saved=savedStations.find(x=>x.url===s.url);const preview=document.createElement('button');preview.type='button';preview.className='button';preview.textContent=activePreviewUrl===s.url?'Ⅱ Stop':'▶ Preview';preview.title='Beluister '+(s.name||'deze zender')+' in de browser';preview.setAttribute('aria-label','Preview '+(s.name||'deze zender'));preview.onclick=()=>toggleDirectoryPreview(s,preview);if(activePreviewUrl===s.url)activePreviewButton=preview;const action=document.createElement('button');action.className='button '+(saved?'':'primary');action.textContent=saved?'Verwijderen':'Vastleggen';action.onclick=async()=>{action.disabled=true;try{if(saved){await request('station&id='+encodeURIComponent(saved.id),{method:'DELETE'});}else{await request('station',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({name:s.name,url:s.url,stationuuid:s.stationuuid||'',homepage:s.homepage||'',countrycode:s.countrycode||'',favicon:s.favicon||s.icon_url||''})});}await loadStations();renderDirectoryStations();}catch(err){action.disabled=false;alert(err.message)}};const controls=document.createElement('div');controls.className='directory-actions';controls.append(preview,action);row.append(info,controls);results.append(row)});}
document.getElementById('sort-name').addEventListener('click',()=>{nameSort*=-1;window.directorySortField='name';document.getElementById('sort-name').textContent='Zendernaam '+(nameSort===1?'↑':'↓');saveDirectorySettings();renderDirectoryStations()});
document.getElementById('sort-codec').addEventListener('click',()=>{codecSort*=-1;window.directorySortField='codec';document.getElementById('sort-codec').textContent='Compressie '+(codecSort===1?'↑':'↓');saveDirectorySettings();renderDirectoryStations()});
document.getElementById('clear-search').addEventListener('click',()=>{stopDirectoryPreview('Geen preview actief.');document.getElementById('search-form').reset();saveDirectorySettings();document.getElementById('search-status').textContent='';document.getElementById('search-results').innerHTML='';document.getElementById('sort-controls').hidden=true;directoryStations=[];});
document.getElementById('search-form').addEventListener('submit',async e=>{e.preventDefault();stopDirectoryPreview('Zoeken gestopt de vorige preview.');const button=document.getElementById('search-button'),status=document.getElementById('search-status'),controls=document.getElementById('sort-controls');const params=new URLSearchParams(new FormData(e.target));for(const [k,v] of [...params])if(!v.trim())params.delete(k);if(![...params].length){status.textContent='Vul minimaal een zoekveld in.';return}button.disabled=true;status.textContent='Zoeken in Radio Browser…';document.getElementById('search-results').innerHTML='';controls.hidden=true;try{const j=await request('directory-search&'+params.toString());directoryStations=j.stations;status.textContent=j.stations.length+' zenders gevonden';if(!j.stations.length){document.getElementById('search-results').innerHTML='<div class="empty">Geen zenders gevonden. Probeer een andere zoekterm.</div>';return}saveDirectorySettings();controls.hidden=false;renderDirectoryStations()}catch(err){status.textContent='Zoeken mislukt: '+err.message}finally{button.disabled=false}});



async function appleRequest(action,data=null){
 const options=data===null?{}:{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)};
 const response=await fetch(api+'?action='+action,options);const result=await response.json();
 if(!response.ok||result.error)throw new Error(result.detail||result.error||'Apple TV request failed');return result;
}
function applyAppleTvCapabilities(caps){
 const remote=caps.remote||{};let visibleRemote=0;
 document.querySelectorAll('[data-remote]').forEach(button=>{
  const supported=remote[button.dataset.remote]===true;
  button.hidden=!supported;if(supported)visibleRemote++;
 });
 document.getElementById('apple-tv-remote-controls').hidden=visibleRemote===0;
 const canList=caps.apps?.list===true;
 const canLaunch=caps.apps?.launch===true;
 document.getElementById('apple-tv-app-controls').hidden=!canLaunch;
 document.getElementById('apple-tv-app-list-controls').hidden=!canList;
 document.getElementById('apple-tv-app-launch').hidden=!canList;
 document.getElementById('apple-tv-manual-app-controls').hidden=canList||!canLaunch;
 const notes=[];
 if(!canList&&canLaunch)notes.push('De applijst is niet beschikbaar. Een app kan wel rechtstreeks met een bundle-ID worden gestart.');
 if(!canLaunch)notes.push('Apps starten wordt door dit apparaat/protocol niet ondersteund.');
 const unsupported=Object.keys(remote).filter(name=>remote[name]!==true);
 if(unsupported.length)notes.push('Niet beschikbare afstandsbedieningsfuncties zijn verborgen.');
 document.getElementById('apple-tv-capability-status').textContent=notes.join(' ');
}
async function refreshAppleTv(){
 const status=document.getElementById('apple-tv-service-status');if(!status)return;
 try{const health=await appleRequest('apple-tv-health');status.textContent=health.ok?'Apple TV-service beschikbaar':'Apple TV-service niet beschikbaar';}
 catch(e){status.textContent='Apple TV-integratie niet beschikbaar';document.getElementById('apple-tv-app-controls').hidden=true;document.getElementById('apple-tv-remote-controls').hidden=true;return;}
 try{const caps=await appleRequest('apple-tv-capabilities');applyAppleTvCapabilities(caps);}
 catch(e){document.getElementById('apple-tv-app-controls').hidden=true;document.getElementById('apple-tv-remote-controls').hidden=true;document.getElementById('apple-tv-capability-status').textContent='Mogelijkheden van Apple TV konden niet worden vastgesteld.';}
 try{const s=await appleRequest('apple-tv-status');const title=[s.title,s.artist].filter(Boolean).join(' — ');
 document.getElementById('apple-tv-status').textContent=[s.app,title,s.state].filter(Boolean).join(' · ')||'Verbonden';}
 catch(e){document.getElementById('apple-tv-status').textContent=e.message;}
}
let discoveredAppleTvDevices=[];
let pendingPairing=null;
function updateAppleTvProtocols(){
 const deviceSelect=document.getElementById('apple-tv-device');
 const protocolSelect=document.getElementById('apple-tv-protocol');
 const pairButton=document.getElementById('apple-tv-pair');
 const message=document.getElementById('apple-tv-protocol-status');
 const device=discoveredAppleTvDevices.find(item=>item.identifier===deviceSelect.value);
 const previous=protocolSelect.value;
 protocolSelect.replaceChildren();
 if(!device){
  protocolSelect.add(new Option('Eerst Apple TV zoeken',''));
  protocolSelect.disabled=true;pairButton.disabled=true;
  message.textContent='Zoek en selecteer een Apple TV om de beschikbare koppelprotocollen te laden.';
  pendingPairing=null;return;
 }
 const protocols=(device.services||[]).filter(service=>service.pairable===true);
 if(!protocols.length){
  protocolSelect.add(new Option('Geen koppelbaar protocol',''));
  protocolSelect.disabled=true;pairButton.disabled=true;
  message.textContent='Deze Apple TV biedt geen protocol aan waarvoor koppeling nodig en mogelijk is.';
  pendingPairing=null;return;
 }
 protocols.forEach(service=>{
  const name=String(service.protocol||'');
  protocolSelect.add(new Option(name,name.toLowerCase()));
 });
 protocolSelect.disabled=false;
 if(protocols.some(service=>String(service.protocol||'').toLowerCase()===previous))protocolSelect.value=previous;
 else protocolSelect.selectedIndex=0;
 pairButton.disabled=false;
 message.textContent='Beschikbare protocollen voor '+device.name+'.';
 pendingPairing=null;
}
document.getElementById('apple-tv-device')?.addEventListener('change',updateAppleTvProtocols);
document.getElementById('apple-tv-protocol')?.addEventListener('change',()=>{pendingPairing=null;});
document.getElementById('apple-tv-scan')?.addEventListener('click',async()=>{
 const select=document.getElementById('apple-tv-device');select.replaceChildren(new Option('Zoeken…',''));
 const protocolSelect=document.getElementById('apple-tv-protocol');
 protocolSelect.replaceChildren(new Option('Protocollen laden…',''));protocolSelect.disabled=true;
 document.getElementById('apple-tv-pair').disabled=true;
 document.getElementById('apple-tv-protocol-status').textContent='Apple TV-apparaten zoeken…';
 discoveredAppleTvDevices=[];pendingPairing=null;
 try{
  const result=await appleRequest('apple-tv-devices');
  discoveredAppleTvDevices=Array.isArray(result.devices)?result.devices:[];
  select.replaceChildren(new Option('Selecteer Apple TV',''));
  discoveredAppleTvDevices.forEach(device=>select.add(new Option(device.name+' ('+device.address+')',device.identifier)));
  if(!discoveredAppleTvDevices.length)throw new Error('Geen Apple TV gevonden');
  select.selectedIndex=1;updateAppleTvProtocols();
 }catch(e){
  select.replaceChildren(new Option('Selecteer Apple TV',''));
  protocolSelect.replaceChildren(new Option('Geen protocollen beschikbaar',''));
  protocolSelect.disabled=true;document.getElementById('apple-tv-pair').disabled=true;
  document.getElementById('apple-tv-protocol-status').textContent=e.message;
  alert(e.message);
 }
});
document.getElementById('apple-tv-pair')?.addEventListener('click',async()=>{
 const identifier=document.getElementById('apple-tv-device').value;
 const protocol=document.getElementById('apple-tv-protocol').value;
 const device=discoveredAppleTvDevices.find(item=>item.identifier===identifier);
 const advertised=(device?.services||[]).some(service=>service.pairable===true&&String(service.protocol||'').toLowerCase()===protocol);
 if(!identifier||!protocol||!advertised){alert('Selecteer een Apple TV en een door dat apparaat aangeboden koppelprotocol.');return;}
 try{
  const r=await appleRequest('apple-tv-pair-start',{identifier,protocol});
  pendingPairing={identifier,protocol};
  if(r.device_provides_pin){document.getElementById('apple-tv-pin').value='';alert('Voer de PIN in die op de Apple TV verschijnt en vul die hieronder in.');}
  else{document.getElementById('apple-tv-pin').value=String(r.pin_to_enter_on_device||'');alert('Voer deze PIN in op de Apple TV: '+r.pin_to_enter_on_device);}
 }catch(e){pendingPairing=null;alert(e.message);}
});
document.getElementById('apple-tv-pair-finish')?.addEventListener('click',async()=>{
 const pin=Number(document.getElementById('apple-tv-pin').value);
 if(!pendingPairing||!/^\d{4}$/.test(String(pin))){alert('Start eerst de koppeling en vul daarna de viercijferige PIN in.');return;}
 try{
  await appleRequest('apple-tv-pair-finish',{...pendingPairing,pin});
  pendingPairing=null;alert('Apple TV gekoppeld.');await refreshAppleTv();
 }catch(e){alert(e.message);}
});
document.getElementById('apple-tv-apps')?.addEventListener('click',async()=>{
 const select=document.getElementById('apple-tv-app-select');
 const listControls=document.getElementById('apple-tv-app-list-controls');
 const manualControls=document.getElementById('apple-tv-manual-app-controls');
 const launchButton=document.getElementById('apple-tv-app-launch');
 const status=document.getElementById('apple-tv-capability-status');
 const loadButton=document.getElementById('apple-tv-apps');
 loadButton.disabled=true;loadButton.textContent='Apps laden…';select.replaceChildren(new Option('Laden…',''));
 try{
  const r=await appleRequest('apple-tv-apps');
  if(r.supported===false){
   listControls.hidden=true;
   launchButton.hidden=true;
   manualControls.hidden=!r.launch_supported;
   document.getElementById('apple-tv-app-controls').hidden=!r.launch_supported;
   status.textContent=r.message||'De applijst is niet beschikbaar.';
   return;
  }
  select.replaceChildren(new Option('Selecteer app',''));
  r.apps.forEach(a=>{const o=document.createElement('option');o.value=a.identifier;o.textContent=a.name;select.append(o);});
  listControls.hidden=false;manualControls.hidden=true;
  launchButton.hidden=false;
  document.getElementById('apple-tv-app-controls').hidden=false;
  status.textContent=r.apps.length?r.apps.length+' apps gevonden.':'De Apple TV heeft een lege applijst teruggegeven.';
 }catch(e){
  listControls.hidden=true;launchButton.hidden=true;
  manualControls.hidden=true;
  document.getElementById('apple-tv-app-controls').hidden=true;
  status.textContent='Applijst ophalen mislukt: '+e.message;
 }finally{
  loadButton.disabled=false;loadButton.textContent='Laad apps';
 }
});
async function launchAppleTvApp(identifier){
 const appId=String(identifier||'').trim();
 if(!appId){alert('Selecteer een app of vul een bundle-ID in.');return;}
 try{await appleRequest('apple-tv-app-launch',{identifier:appId});await refreshAppleTv();}
 catch(e){alert(e.message);}
}
document.getElementById('apple-tv-app-launch')?.addEventListener('click',async()=>{
 await launchAppleTvApp(document.getElementById('apple-tv-app-select').value);
});
document.getElementById('apple-tv-app-launch-manual')?.addEventListener('click',async()=>{
 await launchAppleTvApp(document.getElementById('apple-tv-app-identifier').value);
});
document.querySelectorAll('[data-remote]').forEach(button=>button.addEventListener('click',async()=>{try{await appleRequest('apple-tv-remote',{command:button.dataset.remote});}catch(e){alert(e.message);}}));
document.getElementById('source-airplay')?.addEventListener('click',async()=>{try{await appleRequest('audio-source',{source:'airplay'});document.getElementById('state').textContent='AirPlay actief';}catch(e){alert(e.message);}});
document.getElementById('source-radio')?.addEventListener('click',async()=>{try{await appleRequest('audio-source',{source:'radio'});document.getElementById('state').textContent='Radio geselecteerd';}catch(e){alert(e.message);}});
loadStations().catch(e=>console.error(e));refresh();refreshAppleTv();setInterval(refresh,4000);setInterval(refreshAppleTv,6000);
</script><script src="i18n.js"></script></body></html>
