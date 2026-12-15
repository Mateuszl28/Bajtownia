/* Bajtownia AI: przycisk „Generuj propozycję” w edycji produktu. wp.apiFetch dołącza nonce REST. */
(() => {
  const button = document.getElementById('bjt-ai-generate');
  if (!button || !window.wp || !wp.apiFetch) return;
  const $ = (id) => document.getElementById(id);
  const status = $('bjt-ai-status');
  const warnings = $('bjt-ai-warnings');
  const meta = $('bjt-ai-meta');
  const count = () => { $('bjt-ai-meta-count').textContent = `${meta.value.length}/155`; };
  meta.addEventListener('input', count);
  count();

  const notice = (type, text) => {
    status.replaceChildren();
    const div = document.createElement('div');
    div.className = `notice notice-${type} inline`;
    const p = document.createElement('p');
    p.textContent = text;
    div.appendChild(p);
    status.appendChild(div);
  };

  button.addEventListener('click', async () => {
    button.disabled = true;
    button.textContent = 'Generuję…';
    notice('info', 'Model pisze propozycję (kilka sekund)…');
    try {
      const data = await wp.apiFetch({ path: `/bajtownia-ai/v1/describe/${button.dataset.id}`, method: 'POST' });
      $('bjt-ai-description').value = data.description;
      $('bjt-ai-short').value = data.short_description;
      meta.value = data.meta_description;
      $('bjt-ai-tags').value = (data.tags || []).join(', ');
      count();
      warnings.replaceChildren();
      (data.ostrzezenia || []).forEach((w) => {
        const li = document.createElement('li');
        li.textContent = w;
        warnings.appendChild(li);
      });
      notice(data.ostrzezenia && data.ostrzezenia.length ? 'warning' : 'success',
        `Propozycja gotowa (${data.tokens[0]} + ${data.tokens[1]} tokenów). Przeczytaj, popraw i zaznacz „Zastosuj przy zapisie produktu”.`);
    } catch (error) {
      notice('error', error.message || 'Błąd generowania.');
    } finally {
      button.disabled = false;
      button.textContent = 'Generuj propozycję';
    }
  });
})();
