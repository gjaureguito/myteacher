(() => {
  const root = document.querySelector('.mt-sales-chat');
  if (!root) return;
  const log = root.querySelector('.mt-sales-log');
  const options = root.querySelector('.mt-sales-options');
  const form = root.querySelector('form');
  const input = form.elements.message;
  const error = root.querySelector('.mt-sales-error');
  let busy = false;
  function bubble(text, user = false) {
    const p = document.createElement('p');
    p.className = 'mt-sales-bubble' + (user ? ' user' : '');
    p.textContent = text;
    log.append(p);
    log.scrollTop = log.scrollHeight;
    return p;
  }
  async function send(message) {
    if (busy || !message.trim()) return;
    busy = true;
    error.hidden = true;
    bubble(message, true);
    options.replaceChildren();
    const data = new URLSearchParams({csrf: root.dataset.csrf, message});
    try {
      const res = await fetch('/sales-chat.php', {method:'POST', body:data, credentials:'same-origin'});
      if (!res.ok) throw Error();
      const reply = await res.json();
      const p = bubble(reply.text);
      if (reply.url && reply.action !== 'info') {
        const a = document.createElement('a');
        a.href = reply.url;
        a.className = 'mt-sales-action';
        a.textContent = reply.action === 'checkout' ? 'Continuar a la contratación' : 'Crear cuenta o ingresar';
        p.append(document.createElement('br'), a);
      }
      for (const label of reply.options || []) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = label;
        b.addEventListener('click', () => send(label));
        options.append(b);
      }
    } catch {
      error.textContent = 'No pudimos responder. Recargá la página o volvé a intentarlo.';
      error.hidden = false;
      const b = document.createElement('button');
      b.type = 'button'; b.textContent = 'Volver al menú';
      b.addEventListener('click', () => send('Menú'));
      options.append(b);
    } finally { busy = false; }
  }
  form.addEventListener('submit', e => {
    e.preventDefault();
    const message = input.value.trim();
    if (!message || busy) return;
    input.value = '';
    send(message);
  });
  options.querySelectorAll('button').forEach(b => b.addEventListener('click', () => send(b.dataset.message)));
})();
