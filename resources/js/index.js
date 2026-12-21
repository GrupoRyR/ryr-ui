// ryr/ui runtime. Vanilla modules registered by data-module="ryr-<name>", started by Ryr.createAll(scope)
// on DOMContentLoaded, again on livewire:navigated and after Livewire morphs when Livewire is present.
// Alpine apps call window.Ryr.createAll(el) themselves after they insert markup (x-init).
import { createAll, instance, register, state, storage } from './core.js';
import { ensureLens, startGlass } from './glass.js';
import { chip, segmented } from './segmented.js';
import { listenToasts, toast, toasts } from './toast.js';
import { dialog, listenDialogs, openDialog } from './dialog.js';
import { errorSummary, submitButton, table, transparency } from './forms.js';
import { guardDrops, reducePhoto, upload } from './upload.js';
import { moneyInput } from './money-input.js';
import { bulkProgress } from './bulk-progress.js';
import { viewer } from './viewer.js';
import { currentTheme, setTheme, themeToggle } from './theme.js';
import { menu } from './menu.js';
import { sheet } from './sheet.js';

const VERSION = '__RYR_VERSION__';

register('segmented', segmented);
register('chip', chip);
register('toasts', toasts);
register('dialog', dialog);
register('error-summary', errorSummary);
register('submit', submitButton);
register('table', table);
register('transparency', el => transparency(el, storage));
register('upload', upload);
register('money-input', moneyInput);
register('bulk-progress', bulkProgress);
register('viewer', viewer);
register('theme-toggle', themeToggle);
register('menu', menu);
register('sheet', sheet);

const Ryr = {
  version: VERSION,
  createAll,
  register,
  instance,
  toast,
  openDialog,
  reducePhoto,
  upload: el => (el && el.ryrUpload) || null,
  theme: { get: currentTheme, set: setTheme },
  set onError(fn) { if (typeof fn === 'function') state.onError = fn; },
  get onError() { return state.onError; }
};

function start() {
  startGlass();
  listenToasts();
  listenDialogs();
  guardDrops();
  createAll(document);
}

if (!window.Ryr || !window.Ryr.version) {
  window.Ryr = Ryr;
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
  else start();

  // Livewire (guarded: apps without Livewire never reach these hooks).
  document.addEventListener('livewire:navigated', () => { ensureLens(); createAll(document); });
  const hookLivewire = () => {
    const L = window.Livewire;
    if (!L || typeof L.hook !== 'function' || hookLivewire.done) return;
    hookLivewire.done = true;
    const again = el => { if (el && el.nodeType === 1) createAll(el); };
    L.hook('morph.added', ({ el }) => again(el));
    L.hook('morphed', ({ el }) => again(el));
    L.hook('commit', ({ succeed }) => succeed?.(() => queueMicrotask(() => createAll(document))));
  };
  document.addEventListener('livewire:init', hookLivewire);
  if (window.Livewire) hookLivewire();
}

export default Ryr;
