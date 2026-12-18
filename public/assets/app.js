// Skupne pomožne funkcije za vmesnik
window.toggleTheme = () => {
  const dark = document.documentElement.classList.toggle('dark');
  localStorage.setItem('theme', dark ? 'dark' : 'light');
};

window.csrf = () => document.querySelector('meta[name=csrf-token]').content;

window.api = async (url, options = {}) => {
  const res = await fetch(url, {
    ...options,
    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrf(), ...(options.headers || {}) },
  });
  let data = {};
  try { data = await res.json(); } catch (e) { data = { ok: false, error: 'Neveljaven odgovor strežnika' }; }
  if (!res.ok && data.ok !== false) data = { ok: false, error: `Napaka ${res.status}` };
  return data;
};

window.money = (v) => new Intl.NumberFormat('sl-SI', { style: 'currency', currency: document.documentElement.dataset.currency || 'EUR' }).format(v ?? 0);

// potrditev pred nevarnimi dejanji: <form data-confirm="...">
document.addEventListener('submit', (e) => {
  const msg = e.target.dataset.confirm;
  if (msg && !confirm(msg)) e.preventDefault();
});
