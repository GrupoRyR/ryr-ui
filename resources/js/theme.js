// Theme toggle. The page theme lives on <html data-theme>; without it the CSS follows the operating system.
// @ryrStyles restores a stored choice before the first paint (AssetManager::ANTI_FLASH). A click stores the other
// theme in this browser ("ryr:tema"), applies it, fires "ryr-theme-change" with { theme } on <html> and, with
// data-action, POSTs it so the app can save it per user. Blocked storage: the choice lasts until the page closes.
import { emit, storage } from './core.js';
import { toast } from './toast.js';

const KEY = 'ryr:tema';
const LABELS = { dark: 'Cambiar a modo oscuro', light: 'Cambiar a modo claro' };
const system = () => window.matchMedia?.('(prefers-color-scheme: dark)');

export function currentTheme(root = document.documentElement) {
  const t = root.dataset.theme;
  if (t === 'light' || t === 'dark') return t;
  return system()?.matches ? 'dark' : 'light';
}

export function setTheme(theme) {
  if (theme !== 'light' && theme !== 'dark') return;
  const root = document.documentElement;
  root.dataset.theme = theme;
  storage.set(KEY, theme);
  emit(root, 'ryr-theme-change', { theme });
}

async function save(btn, theme) {
  try {
    const res = await fetch(btn.dataset.action, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': btn.dataset.csrf || '' },
      body: new URLSearchParams({ theme })
    });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
  } catch (e) {
    toast({ message: 'No se pudo guardar el tema en tu cuenta. Queda guardado en este navegador.', variant: 'warn' });
  }
}

export function themeToggle(btn) {
  const paint = () => {
    const next = currentTheme() === 'dark' ? 'light' : 'dark';
    btn.setAttribute('aria-label', LABELS[next]);
    btn.dataset.next = next;
  };
  btn.hidden = false;
  paint();
  btn.addEventListener('click', () => {
    const next = btn.dataset.next || (currentTheme() === 'dark' ? 'light' : 'dark');
    setTheme(next);
    if (btn.dataset.action) save(btn, next);
  });
  document.documentElement.addEventListener('ryr-theme-change', paint);
  system()?.addEventListener?.('change', paint);
  return { update: paint };
}
