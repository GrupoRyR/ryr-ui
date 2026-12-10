// Glass behaviour: SVG lens (Chromium only, never on touch), touch-point glow, and :active on iOS.
import { reducedMotion } from './core.js';

const LENS =
  '<svg class="ryr-lens-svg" width="0" height="0" aria-hidden="true" focusable="false">' +
  '<filter id="ryr-lens" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">' +
  '<feTurbulence type="fractalNoise" baseFrequency="0.008 0.011" numOctaves="2" seed="11" result="noise"/>' +
  '<feGaussianBlur in="noise" stdDeviation="2.4" result="soft"/>' +
  '<feDisplacementMap in="SourceGraphic" in2="soft" scale="42" xChannelSelector="R" yChannelSelector="G"/>' +
  '</filter></svg>';

// Safari accepts backdrop-filter: url() but paints nothing, so @supports cannot detect it: detect Chromium.
export function lensSupported() {
  const chromium = (navigator.userAgentData?.brands || []).some(b => /Chromium/.test(b.brand));
  return chromium && !matchMedia('(pointer: coarse)').matches;
}

export function ensureLens() {
  if (!lensSupported()) return false;
  if (!document.getElementById('ryr-lens')) document.body.insertAdjacentHTML('afterbegin', LENS);
  document.documentElement.classList.add('lente-ok');
  return true;
}

let started = false;
export function startGlass() {
  ensureLens();
  if (started) return;
  started = true;
  // Apple's glass lights up where it is touched: one opacity pulse, nothing on pointermove.
  addEventListener('pointerdown', e => {
    const c = e.target.closest?.('.ryr-ctrl');
    if (!c || reducedMotion()) return;
    const r = c.getBoundingClientRect();
    c.style.setProperty('--ryr-mx', `${e.clientX - r.left}px`);
    c.style.setProperty('--ryr-my', `${e.clientY - r.top}px`);
    c.classList.remove('is-touched');
    void c.offsetWidth;
    c.classList.add('is-touched');
  }, { passive: true });
  addEventListener('animationend', e => {
    if (e.animationName === 'ryr-glow') e.target.classList.remove('is-touched');
  });
  // iOS Safari applies :active (the press compression) only when a touch listener exists.
  document.addEventListener('touchstart', () => {}, { passive: true });
}
