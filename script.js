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

// Inquiry form: validates in Bulgarian, then posts to send.php, which emails the inquiry to us.
// If the server can't send, fall back to opening the visitor's email client.
const CONTACT_EMAIL = 'yotova.stephanie@gmail.com';
const MIN_WORDS = 15;
const form = document.getElementById('contact-form');

const countWords = text => (text.trim().match(/[\p{L}\p{N}]+/gu) || []).length;

// Each rule returns an error message in Bulgarian, or '' when the value is fine
const RULES = {
  name: v => v.trim().length < 2 ? 'Моля, напиши името си.' : '',
  email: v => !v.trim() ? 'Моля, напиши имейла си, за да ти отговорим.'
    : !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ? 'Този имейл не изглежда правилен. Пример: ime@gmail.com' : '',
  phone: v => v.trim() && !/^\+?[\d\s()-]{7,20}$/.test(v.trim()) ? 'Телефонът може да съдържа само цифри, интервали и +. Пример: 0888 123 456' : '',
  message: v => {
    const n = countWords(v);
    return n === 0 ? 'Моля, разкажи ни накратко какво ти трябва.'
      : n < MIN_WORDS ? `Напиши още малко: поне ${MIN_WORDS} думи (сега са ${n}).` : '';
  },
};

if (form) {
  form.elements.ts.value = Date.now();
  const status = form.querySelector('.form-status');
  const button = form.querySelector('button[type=submit]');
  const wordCount = document.getElementById('word-count');

  const showError = (name, message) => {
    const input = form.elements[name];
    input.setAttribute('aria-invalid', message ? 'true' : 'false');
    document.getElementById('err-' + name).textContent = message;
  };
  const validate = name => {
    const message = RULES[name](form.elements[name].value);
    showError(name, message);
    return !message;
  };

  // Re-check a field once the visitor leaves it, and live after a first error
  Object.keys(RULES).forEach(name => {
    const input = form.elements[name];
    input.addEventListener('blur', () => { if (input.value) validate(name); });
    input.addEventListener('input', () => { if (input.getAttribute('aria-invalid') === 'true') validate(name); });
  });
  form.elements.message.addEventListener('input', () => {
    const n = countWords(form.elements.message.value);
    wordCount.textContent = `${n} от ${MIN_WORDS} думи`;
    wordCount.classList.toggle('done', n >= MIN_WORDS);
  });

  const openMailClient = f => {
    const body = `Име: ${f.get('name')}\nБизнес: ${f.get('business')}\nИмейл: ${f.get('email')}\nТелефон: ${f.get('phone')}\nИнтерес: ${f.get('service')}\n\n${f.get('message')}`;
    location.href = `mailto:${CONTACT_EMAIL}?subject=${encodeURIComponent('Запитване от сайта – ' + f.get('name'))}&body=${encodeURIComponent(body)}`;
  };

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const invalid = Object.keys(RULES).filter(name => !validate(name));
    if (invalid.length) {
      status.textContent = 'Провери отбелязаните полета.';
      form.elements[invalid[0]].focus();
      return;
    }
    const data = new FormData(form);
    button.disabled = true;
    status.textContent = 'Изпращаме...';
    try {
      const res = await fetch(form.action, { method: 'POST', body: data });
      const json = await res.json();
      if (res.ok && json.ok) {
        form.reset();
        form.elements.ts.value = Date.now();
        wordCount.textContent = `0 от ${MIN_WORDS} думи`;
        wordCount.classList.remove('done');
        status.textContent = 'Благодарим! Получихме съобщението ти и ще ти пишем скоро.';
      } else if (res.status === 429) {
        status.textContent = 'Изчакай минутка и опитай пак.';
      } else if (res.status === 422 && json.field) {
        showError(json.field, json.message);
        status.textContent = 'Провери отбелязаните полета.';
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

// Price info icons: tap toggles the per-video price on touch screens
document.querySelectorAll('.info').forEach(btn => btn.addEventListener('click', e => {
  e.stopPropagation();
  const wasOpen = btn.classList.contains('open');
  document.querySelectorAll('.info.open').forEach(b => b.classList.remove('open'));
  btn.classList.toggle('open', !wasOpen);
}));
document.addEventListener('click', () => document.querySelectorAll('.info.open').forEach(b => b.classList.remove('open')));

document.getElementById('year').textContent = new Date().getFullYear();
