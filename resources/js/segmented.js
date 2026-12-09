// Segmented control (APG toolbar): one Tab stop, arrows / Home / End move, the liquid indicator follows the
// selected option. Modes: "toggle" (buttons with aria-pressed, optional hidden input) and "nav" (links with
// aria-current, the browser navigates). Emits "ryr-change" with { value }.
import { $, $$, emit, reducedMotion } from './core.js';

const SELECTED = '[aria-pressed="true"], [aria-current="page"], [aria-current="true"]';

export function segmented(seg) {
  const options = () => $$(':scope > .ryr-seg__opt', seg);
  const nav = seg.dataset.mode === 'nav';
  let ind = $(':scope > .ryr-seg__ind', seg);
  if (!ind) {
    ind = document.createElement('span');
    ind.className = 'ryr-seg__ind';
    ind.setAttribute('aria-hidden', 'true');
    seg.prepend(ind);
  }

  function place(animate) {
    const on = options().find(o => o.matches(SELECTED));
    ind.classList.toggle('is-empty', !on);
    if (!on) return;
    ind.style.width = `${on.offsetWidth}px`;
    ind.style.transform = `translateX(${on.offsetLeft}px)`;
    if (animate && !reducedMotion()) { ind.classList.remove('is-moving'); void ind.offsetWidth; ind.classList.add('is-moving'); }
  }
  // Toolbar of toggles: one Tab stop. Navigation links stay in the normal Tab order.
  function roving() {
    if (nav) return;
    const os = options();
    const on = os.find(o => o.matches(SELECTED)) || os[0];
    os.forEach(o => { o.tabIndex = o === on ? 0 : -1; });
  }
  function select(opt) {
    if (nav) return;
    for (const o of options()) o.setAttribute('aria-pressed', String(o === opt));
    const input = $(':scope > input[type="hidden"]', seg);
    const value = opt.dataset.value ?? opt.textContent.trim();
    if (input) { input.value = value; input.dispatchEvent(new Event('change', { bubbles: true })); }
    place(true);
    roving();
    emit(seg, 'ryr-change', { value });
  }

  seg.addEventListener('click', e => {
    const opt = e.target.closest('.ryr-seg__opt');
    if (!opt || !seg.contains(opt) || opt.getAttribute('aria-disabled') === 'true') return;
    select(opt);
  });
  seg.addEventListener('keydown', e => {
    if (nav) return;
    const os = options(), i = os.indexOf(document.activeElement);
    if (i < 0) return;
    const j = { ArrowRight: (i + 1) % os.length, ArrowLeft: (i - 1 + os.length) % os.length, Home: 0, End: os.length - 1 }[e.key];
    if (j === undefined) return;
    e.preventDefault();
    os.forEach((o, k) => { o.tabIndex = k === j ? 0 : -1; });
    os[j].focus();
  });

  roving();
  place(false);
  if ('ResizeObserver' in window) new ResizeObserver(() => place(false)).observe(seg);
  document.fonts?.ready.then(() => place(false));
  return { update: () => { roving(); place(false); } };
}

// Chip: a filter toggle (aria-pressed). Links keep their own navigation.
export function chip(el) {
  if (el.tagName !== 'BUTTON' || !el.hasAttribute('aria-pressed')) return null;
  el.addEventListener('click', () => {
    const on = el.getAttribute('aria-pressed') !== 'true';
    el.setAttribute('aria-pressed', String(on));
    emit(el, 'ryr-change', { value: el.dataset.value ?? el.textContent.trim(), pressed: on });
  });
  return null;
}
