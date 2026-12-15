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
document.querySelectorAll('.tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach(t => t.setAttribute('aria-selected', 'false'));
    document.querySelectorAll('.tab-panel').forEach(p => p.hidden = true);
    tab.setAttribute('aria-selected', 'true');
    document.getElementById(tab.getAttribute('aria-controls')).hidden = false;
  });
});

// Inquiry form: in the draft it opens the email client with a prefilled message.
// TODO: replace with the official business email (or a PHP mail script on Hostline).
const CONTACT_EMAIL = 'hello@megdana.bg';
document.getElementById('contact-form')?.addEventListener('submit', e => {
  e.preventDefault();
  const f = new FormData(e.target);
  const body = `Име: ${f.get('name')}\nБизнес: ${f.get('business')}\nТелефон/имейл: ${f.get('contact')}\nИнтерес: ${f.get('service')}\n\n${f.get('message')}`;
  location.href = `mailto:${CONTACT_EMAIL}?subject=${encodeURIComponent('Запитване от сайта – ' + f.get('name'))}&body=${encodeURIComponent(body)}`;
});

document.getElementById('year').textContent = new Date().getFullYear();
