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

// Inquiry form: in the draft it opens the email client with a prefilled message.
// TODO: send through a PHP mail script on Hostline instead of mailto.
const CONTACT_EMAIL = 'yotova.stephanie@gmail.com';
document.getElementById('contact-form')?.addEventListener('submit', e => {
  e.preventDefault();
  const f = new FormData(e.target);
  const body = `Име: ${f.get('name')}\nБизнес: ${f.get('business')}\nТелефон/имейл: ${f.get('contact')}\nИнтерес: ${f.get('service')}\n\n${f.get('message')}`;
  location.href = `mailto:${CONTACT_EMAIL}?subject=${encodeURIComponent('Запитване от сайта – ' + f.get('name'))}&body=${encodeURIComponent(body)}`;
});

document.getElementById('year').textContent = new Date().getFullYear();
