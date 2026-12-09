// Toasts: floating controls with role="status". Ryr.toast({ message, variant, action, undo, timeout }).
// A toast with an action («Deshacer») never closes alone (WCAG 2.2.1); plain ones pause on hover or focus.
// Server-side and Livewire: dispatch a "ryr-toast" browser event with the same options.
import { $, $$, icon, reducedMotion } from './core.js';

const ICONS = { ok: 'check', info: 'clock', warn: 'alert', crit: 'x' };
const DEFAULT_TIMEOUT = 4500;

function region() {
  let r = $('[data-ryr-toasts]');
  if (!r) {
    r = document.createElement('div');
    r.className = 'ryr-toasts';
    r.setAttribute('role', 'status');
    r.setAttribute('aria-live', 'polite');
    r.setAttribute('data-ryr-toasts', '');
    document.body.append(r);
  }
  return r;
}

function actionButton(label, onClick) {
  const b = document.createElement('button');
  b.type = 'button';
  b.className = 'ryr-btn ryr-btn--ghost ryr-btn--s';
  b.textContent = label;
  b.addEventListener('click', onClick);
  return b;
}

// Wires timers and buttons on a toast element (created here or printed by the server).
function arm(t, opts) {
  let timer = 0, left = opts.timeout, t0 = 0;
  const close = () => {
    clearTimeout(timer);
    t.classList.add('is-leaving');
    setTimeout(() => t.remove(), reducedMotion() ? 0 : 300);
  };
  const actionable = !!t.querySelector('[data-ryr-toast-action]');
  $$('[data-ryr-toast-close]', t).forEach(b => b.addEventListener('click', close));
  if (!actionable && left > 0) {
    const start = () => { t0 = Date.now(); timer = setTimeout(close, left); };
    const pause = () => { clearTimeout(timer); left -= Date.now() - t0; };
    t.addEventListener('pointerenter', pause);
    t.addEventListener('pointerleave', start);
    t.addEventListener('focusin', pause);
    t.addEventListener('focusout', start);
    start();
  }
  return { element: t, close };
}

export function toast(input) {
  const opts = typeof input === 'string' ? { message: input } : { ...input };
  const variant = ICONS[opts.variant] ? opts.variant : 'ok';
  if (typeof opts.undo === 'function') opts.action = { label: 'Deshacer', run: opts.undo };
  const t = document.createElement('div');
  t.className = `ryr-toast ryr-toast--${variant} ryr-ctrl`;
  t.innerHTML = `${icon(ICONS[variant])}<span class="ryr-toast__msg"></span>`;
  $('.ryr-toast__msg', t).textContent = opts.message ?? '';
  let handle;
  if (opts.action) {
    const { label = 'Deshacer', run, event, params } = opts.action;
    const b = actionButton(label, () => {
      handle.close();
      if (typeof run === 'function') run();
      else if (event) {
        if (window.Livewire?.dispatch) window.Livewire.dispatch(event, params ?? {});
        else window.dispatchEvent(new CustomEvent(event, { detail: params ?? {} }));
      }
    });
    b.setAttribute('data-ryr-toast-action', '');
    const x = document.createElement('button');
    x.type = 'button';
    x.className = 'ryr-btn ryr-btn--ghost ryr-btn--icon ryr-btn--s';
    x.setAttribute('aria-label', 'Cerrar aviso');
    x.setAttribute('data-ryr-toast-close', '');
    x.innerHTML = icon('close', 16);
    t.append(b, x);
  }
  // Haptic tick on Android only; never the only feedback.
  if (opts.vibrate && navigator.userActivation?.hasBeenActive) { try { navigator.vibrate?.(10); } catch (e) { /* ignore */ } }
  region().append(t);
  handle = arm(t, { timeout: opts.timeout ?? DEFAULT_TIMEOUT });
  return handle;
}

// <x-ryr::toast /> container: arms the toasts the server printed (session flash).
export function toasts(el) {
  el.setAttribute('data-ryr-toasts', '');
  $$('.ryr-toast', el).forEach(t => arm(t, { timeout: t.hasAttribute('data-timeout') ? +t.dataset.timeout : DEFAULT_TIMEOUT }));
  return null;
}

let listening = false;
export function listenToasts() {
  if (listening) return;
  listening = true;
  // Livewire 3/4: $this->dispatch('ryr-toast', message: '…', variant: 'ok'); Alpine: $dispatch('ryr-toast', {…}).
  window.addEventListener('ryr-toast', e => {
    const d = Array.isArray(e.detail) ? e.detail[0] : e.detail;
    if (d) toast(d);
  });
}
