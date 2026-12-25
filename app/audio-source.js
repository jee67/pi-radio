(() => {
  const panel = document.getElementById('audio-source');
  if (!panel) return;

  const buttons = [...panel.querySelectorAll('[data-audio-source]')];
  const status = document.getElementById('audio-source-status');
  panel.hidden = true;

  async function refresh() {
    try {
      const response = await fetch('audio-source.php?action=status', { cache: 'no-store' });
      const result = await response.json();
      if (!response.ok || !result.available) {
        throw new Error(result.error || 'Audiomatrix niet beschikbaar');
      }
      panel.hidden = false;
      buttons.forEach(button => {
        const active = button.dataset.audioSource === result.source;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      status.textContent = result.source === 'airplay'
        ? 'AirPlay 2 geselecteerd'
        : 'Internetradio geselecteerd';
    } catch (error) {
      panel.hidden = true;
      status.textContent = 'Audiobronstatus niet beschikbaar: ' + error.message;
    }
  }

  buttons.forEach(button => button.addEventListener('click', async () => {
    buttons.forEach(item => { item.disabled = true; });
    status.textContent = 'Audiobron omschakelen…';
    try {
      const response = await fetch('audio-source.php?action=select', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ source: button.dataset.audioSource })
      });
      const result = await response.json();
      if (!response.ok || !result.ok) {
        throw new Error(result.error || 'Omschakelen mislukt');
      }
      await refresh();
    } catch (error) {
      status.textContent = 'Omschakelen mislukt: ' + error.message;
    } finally {
      buttons.forEach(item => { item.disabled = false; });
    }
  }));

  refresh();
  window.setInterval(refresh, 5000);
})();
