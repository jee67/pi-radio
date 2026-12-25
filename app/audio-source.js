(() => {
  const panel = document.getElementById('audio-source');
  if (!panel) return;

  const buttons = [...panel.querySelectorAll('[data-audio-source]')];
  const status = document.getElementById('audio-source-status');
  // Keep the selector available even when status discovery fails. Hiding it here
  // made the recovery action impossible precisely when the backend needed attention.
  panel.hidden = false;

  async function refresh() {
    try {
      const response = await fetch('audio-source.php?action=status', { cache: 'no-store' });
      const result = await response.json();
      if (!response.ok || !result.available) {
        throw new Error(result.error || 'Audiomatrix niet beschikbaar');
      }
      const previousSource = window.JEE_AUDIO_SOURCE;
      window.JEE_AUDIO_SOURCE = result.source;
      if (previousSource !== result.source) {
        window.dispatchEvent(new CustomEvent('jee-audio-source-change', { detail: { source: result.source } }));
      }
      buttons.forEach(button => {
        const active = button.dataset.audioSource === result.source;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      status.textContent = result.source === 'airplay'
        ? 'AirPlay 2 geselecteerd'
        : 'Internetradio geselecteerd';
    } catch (error) {
      // Do not hide the controls on a status error: allow the user to retry a
      // source switch and expose the backend error in the live status region.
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
