// Module registry. Every interactive component carries data-module="ryr-<name>"; Ryr.createAll(scope) starts
// the ones not started yet (idempotent) and marks them with data-ryr-init. A module may return { update }:
// createAll calls it again on elements that are already running (after a Livewire morph, for example).
const registry = new Map();
const running = new WeakMap(); // element -> Map(name -> instance). Survives morphs that strip data-ryr-init.

export const state = {
  onError(error, element, name) {
    console.error(`[ryr-ui] module "${name}" failed`, element, error);
  }
};

export function register(name, init) {
  registry.set(name, init);
}

export function createAll(scope = document) {
  const root = scope && (scope.nodeType === 1 || scope.nodeType === 9 || scope.nodeType === 11) ? scope : document;
  const elements = [];
  if (root.nodeType === 1 && root.hasAttribute('data-module')) elements.push(root);
  elements.push(...root.querySelectorAll('[data-module]'));
  for (const el of elements) {
    for (const token of (el.getAttribute('data-module') || '').split(/\s+/)) {
      if (!token.startsWith('ryr-')) continue;
      const name = token.slice(4);
      const init = registry.get(name);
      if (!init) continue;
      let mods = running.get(el);
      if (!mods) running.set(el, (mods = new Map()));
      try {
        if (mods.has(name)) mods.get(name)?.update?.();
        else mods.set(name, init(el) || null);
      } catch (error) {
        state.onError(error, el, token);
      }
      const marks = new Set((el.getAttribute('data-ryr-init') || '').split(/\s+/).filter(Boolean));
      if (!marks.has(name)) { marks.add(name); el.setAttribute('data-ryr-init', [...marks].join(' ')); }
    }
  }
}

export function instance(el, name) {
  return running.get(el)?.get(name) ?? null;
}

// ---------- shared helpers ----------
export const $ = (sel, el = document) => el.querySelector(sel);
export const $$ = (sel, el = document) => [...el.querySelectorAll(sel)];
export const reducedMotion = () =>
  document.documentElement.dataset.motion === 'reducido' || matchMedia('(prefers-reduced-motion: reduce)').matches;
export const emit = (el, name, detail, cancelable = false) => {
  const ev = new CustomEvent(name, { bubbles: true, cancelable, detail });
  el.dispatchEvent(ev);
  return ev;
};
export const storage = {
  get(key) { try { return localStorage.getItem(key); } catch (e) { return null; } },
  set(key, value) { try { value === null ? localStorage.removeItem(key) : localStorage.setItem(key, value); } catch (e) { /* private mode */ } }
};

// One polite live region for announcements that have no region of their own.
let live;
export function announce(text) {
  if (!live || !live.isConnected) {
    live = document.createElement('p');
    live.className = 'ryr-sr-only';
    live.setAttribute('role', 'status');
    live.setAttribute('aria-live', 'polite');
    document.body.append(live);
  }
  live.textContent = '';
  setTimeout(() => { live.textContent = text; }, 50);
}

// Icons used by the scripts (same 24 x 24 stroke set as <x-ryr::icon>).
const P = {
  check: '<path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5"/>',
  alert: '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5l9.5 16.5h-19z"/><path d="M12 10v4.5M12 17.5v.01"/></g>',
  x: '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><path d="M9 9l6 6M15 9l-6 6"/></g>',
  clock: '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></g>',
  close: '<path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M6.5 6.5l11 11M17.5 6.5l-11 11"/>',
  file: '<g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 13h6M9 17h6"/></g>'
};
export const icon = (name, size = 20) =>
  `<svg class="ryr-icon" width="${size}" height="${size}" viewBox="0 0 24 24" aria-hidden="true" focusable="false">${P[name]}</svg>`;
