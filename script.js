// Mobile menu
const toggle = document.querySelector('.nav-toggle');
const nav = document.querySelector('.nav');
toggle?.addEventListener('click', () => {
  const open = nav.classList.toggle('open');
  toggle.setAttribute('aria-expanded', open);
});
nav?.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
  nav.classList.remove('open');
  toggle.setAttribute('aria-expanded', 'false');
}));

// Pricing tabs
function showPriceTab(panelId) {
  document.querySelectorAll('.tab').forEach(t =>
    t.setAttribute('aria-selected', t.getAttribute('aria-controls') === panelId ? 'true' : 'false'));
  document.querySelectorAll('.tab-panel').forEach(p => p.hidden = p.id !== panelId);
}
document.querySelectorAll('.tab').forEach(tab => {
  tab.addEventListener('click', () => showPriceTab(tab.getAttribute('aria-controls')));
});

// Service card links open the matching pricing tab before scrolling to #ceni
document.querySelectorAll('a[data-tab]').forEach(link => {
  link.addEventListener('click', () => showPriceTab(link.dataset.tab));
});

// Inquiry form: posts to send.php, which emails the inquiry to us.
// If the server can't send, fall back to opening the visitor's email client.
const CONTACT_EMAIL = 'yotova.stephanie@gmail.com';
const form = document.getElementById('contact-form');
if (form) {
  form.elements.ts.value = Date.now();
  const status = form.querySelector('.form-status');
  const button = form.querySelector('button[type=submit]');

  const openMailClient = f => {
    const body = `Име: ${f.get('name')}\nБизнес: ${f.get('business')}\nТелефон/имейл: ${f.get('contact')}\nИнтерес: ${f.get('service')}\n\n${f.get('message')}`;
    location.href = `mailto:${CONTACT_EMAIL}?subject=${encodeURIComponent('Запитване от сайта – ' + f.get('name'))}&body=${encodeURIComponent(body)}`;
  };

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const data = new FormData(form);
    button.disabled = true;
    status.textContent = 'Изпращаме...';
    try {
      const res = await fetch(form.action, { method: 'POST', body: data });
      const json = await res.json();
      if (res.ok && json.ok) {
        form.reset();
        form.elements.ts.value = Date.now();
        status.textContent = 'Благодарим! Получихме съобщението ти и ще ти пишем скоро.';
      } else if (res.status === 429) {
        status.textContent = 'Изчакай минутка и опитай пак.';
      } else {
        throw new Error(json.message || 'send failed');
      }
    } catch {
      status.textContent = 'Нещо се обърка. Отваряме имейла ти, за да ни пишеш директно.';
      openMailClient(data);
    } finally {
      button.disabled = false;
    }
  });
}

document.getElementById('year').textContent = new Date().getFullYear();
