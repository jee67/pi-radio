(() => {
  const panel = document.getElementById('audio-source');
  if (!panel) return;
  const buttons = [...panel.querySelectorAll('[data-audio-source]')];
  const status = document.getElementById('audio-source-status');
  async function refresh() {
    try {
      const r = await fetch('audio-source.php?action=status', {cache:'no-store'});
      const j = await r.json();
      if (!r.ok || !j.available) throw new Error(j.error || 'Audiomatrix niet beschikbaar');
      buttons.forEach(b => {
        const active = b.dataset.audioSource === j.source;
        b.classList.toggle('active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      status.textContent = j.source === 'airplay' ? 'AirPlay 2 geselecteerd' : 'Internetradio geselecteerd';
    } catch (e) { status.textContent = 'Audiobronstatus niet beschikbaar: ' + e.message; }
  }
  buttons.forEach(button => button.addEventListener('click', async () => {
    buttons.forEach(b => b.disabled = true);
    try {
      const r = await fetch('audio-source.php?action=select', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body:JSON.stringify({source:button.dataset.audioSource})
      });
      const j = await r.json();
      if (!r.ok || !j.ok) throw new Error(j.error || 'Omschakelen mislukt');
      await refresh();
    } catch(e) { status.textContent = 'Omschakelen mislukt: ' + e.message; }
    finally { buttons.forEach(b => b.disabled = false); }
  }));
  refresh();
  setInterval(refresh, 5000);
})();
