/* Asystent Bajtowni: widget czatu. Tekst od modelu wstawiamy wyłącznie przez textContent. */
(() => {
  const box = document.getElementById('bjt-chat');
  const toggle = document.getElementById('bjt-chat-toggle');
  if (!box || !toggle || !window.bajtowniaAi) return;

  const log = box.querySelector('.bjt-chat__log');
  const form = box.querySelector('.bjt-chat__form');
  const input = form.querySelector('input');
  const history = [];
  let handoffShown = false;

  const setOpen = (open) => {
    box.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
    if (open) {
      if (!log.childElementCount) {
        add('assistant', 'Cześć! Pomogę w sprawie dostawy, płatności, zwrotów i reklamacji albo sprawdzę status zamówienia (potrzebny numer i e-mail z zamówienia).');
      }
      input.focus();
    }
  };
  toggle.addEventListener('click', () => setOpen(box.hidden));
  box.querySelector('.bjt-chat__close').addEventListener('click', () => { setOpen(false); toggle.focus(); });

  function el(tag, cls, text) {
    const node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  function add(role, text, extra = {}) {
    const msg = el('div', `bjt-chat__msg bjt-chat__msg--${role}`);
    msg.appendChild(el('p', '', text));
    (extra.products || []).forEach((p) => {
      const a = el('a', 'bjt-chat__product');
      a.href = p.url; // adres z bazy WordPressa, nie od modelu
      if (p.image) {
        const img = el('img');
        img.src = p.image; img.alt = ''; img.width = 48; img.height = 48; img.loading = 'lazy';
        a.appendChild(img);
      }
      const t = el('span');
      t.appendChild(el('strong', '', p.name));
      t.appendChild(el('span', '', p.price));
      a.appendChild(t);
      msg.appendChild(a);
    });
    if (extra.sources && extra.sources.length) {
      msg.appendChild(el('small', 'bjt-chat__src', 'Źródło: ' + extra.sources.join('; ')));
    }
    log.appendChild(msg);
    log.scrollTop = log.scrollHeight;
    return msg;
  }

  function handoffForm(reasonText) {
    if (handoffShown) return;
    handoffShown = true;
    const wrap = el('form', 'bjt-chat__handoff');
    wrap.appendChild(el('p', '', reasonText || 'Mogę przekazać tę rozmowę konsultantowi — odpowie e-mailem.'));
    const email = el('input'); email.type = 'email'; email.required = true; email.placeholder = 'Twój e-mail'; email.autocomplete = 'email';
    const label = el('label');
    const check = el('input'); check.type = 'checkbox'; check.required = true;
    label.appendChild(check);
    label.appendChild(document.createTextNode(' Zgadzam się na przekazanie tej rozmowy i adresu e-mail obsłudze Bajtowni w celu odpowiedzi. '));
    if (window.bajtowniaAi.privacy) {
      const pp = el('a', '', 'Polityka prywatności'); pp.href = window.bajtowniaAi.privacy; pp.target = '_blank';
      label.appendChild(pp);
    }
    const btn = el('button', '', 'Przekaż konsultantowi');
    wrap.append(email, label, btn);
    wrap.addEventListener('submit', async (event) => {
      event.preventDefault();
      btn.disabled = true;
      try {
        const data = await post(window.bajtowniaAi.handoff, { messages: history.slice(-6), email: email.value, zgoda: check.checked });
        wrap.replaceWith(el('p', 'bjt-chat__note', data.message));
      } catch (error) {
        btn.disabled = false;
        add('assistant', error.message);
      }
    });
    log.appendChild(wrap);
    log.scrollTop = log.scrollHeight;
  }

  async function post(url, body) {
    const res = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.message || 'Błąd połączenia. Spróbuj ponownie.');
    return data;
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const question = input.value.trim();
    if (!question) return;
    input.value = '';
    add('user', question);
    history.push({ role: 'user', content: question });
    const typing = add('assistant', 'Piszę…');
    typing.classList.add('is-typing');
    form.querySelector('button').disabled = true;
    try {
      const data = await post(window.bajtowniaAi.chat, { messages: history.slice(-6) });
      typing.remove();
      add('assistant', data.answer, data);
      history.push({ role: 'assistant', content: data.answer, sig: data.sig });
      if (data.handoff) handoffForm();
    } catch (error) {
      typing.remove();
      add('assistant', error.message);
    } finally {
      form.querySelector('button').disabled = false;
      input.focus();
    }
  });
})();
