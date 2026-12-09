// <x-ryr::viewer>: the files of one payment support. The server renders the first file (an <img> or a PDF <object>)
// and a link to every file; the script adds the file buttons, zoom, fit, fit width, rotation, pan, keys and the full
// screen <dialog>. A file loads only once the viewer is laid out (a closed side panel loads nothing), the
// neighbours preload when the browser is idle, and zoom, rotation and pan only ever change `transform`.
import { $, $$, emit } from './core.js';
import { clampOffset, fit, isZoomedIn, transformOf, zoomAt } from './viewer-math.js';

const KEYS = { ArrowLeft: 'prev', ArrowRight: 'next', '+': 'in', '=': 'in', '-': 'out', _: 'out', 0: 'fit', r: 'rotate', R: 'rotate', w: 'width', W: 'width' };
const PAN_STEP = 48;
const idle = fn => (window.requestIdleCallback ? requestIdleCallback(fn, { timeout: 1500 }) : setTimeout(fn, 200));

function readFiles(el) {
  try {
    const files = JSON.parse(el.dataset.files || '[]');
    return Array.isArray(files) ? files.filter(f => f && typeof f.url === 'string' && f.url) : [];
  } catch {
    return [];
  }
}

// Resolves once the image has loaded or failed; decode() keeps the first paint off the main thread.
const loaded = im => new Promise(resolve => {
  if (im.complete) resolve();
  else { im.addEventListener('load', resolve, { once: true }); im.addEventListener('error', resolve, { once: true }); }
}).then(() => (im.naturalWidth && im.decode ? im.decode().catch(() => {}) : null));

const node = (tag, className, text) => {
  const n = document.createElement(tag);
  if (className) n.className = className;
  if (text) n.textContent = text;
  return n;
};

export function viewer(el) {
  const stage = $('.ryr-viewer__stage', el);
  if (!stage) return null;
  const nameEl = $('.ryr-viewer__file', el), countEl = $('.ryr-viewer__count', el), zoomEl = $('.ryr-viewer__zoom', el);
  const imgTools = $('.ryr-viewer__img-tools', el), note = $('.ryr-viewer__note', el), download = $('.ryr-viewer__download', el);
  const live = $('.ryr-viewer__live', el), btn = action => $(`[data-action="${action}"]`, el);
  const preloaded = new Set();
  let raw = el.dataset.files, files = readFiles(el), views = new Map();
  let index = 0, ticket = 0, started = false, current = null, img = null, size = null, view = null;
  let dlg = null, marker = null;

  const reveal = () => {
    for (const n of $$('[data-js]', el)) n.hidden = false;
    for (const list of $$('.ryr-viewer__list', el)) list.hidden = true; // the buttons replace the no-JS links
    if (imgTools) imgTools.hidden = files[index]?.type === 'pdf';
  };
  const box = () => ({ w: stage.clientWidth, h: stage.clientHeight });
  const paint = () => {
    if (!img) return;
    img.style.transform = transformOf(view);
    // At the whole-file scale a vertical swipe scrolls the sheet (touch-action: pan-y); zoomed in, panned or fitted
    // to the width, every gesture belongs to the photo (touch-action: none).
    stage.classList.toggle('is-zoomed', view.mode !== 'fit' || isZoomedIn(view, box(), size));
    if (zoomEl) zoomEl.textContent = `${Math.round(view.s * 100)} %`;
  };
  const refit = mode => {
    const b = box();
    if (!img || !b.w || !b.h) return; // not laid out yet: the ResizeObserver comes back
    Object.assign(view, fit(mode, b, size, view.r), { mode });
    paint();
  };
  const keep = () => { if (img) { Object.assign(view, clampOffset(view, box(), size)); paint(); } };
  const relayout = () => (view?.mode === 'free' ? keep() : refit(view?.mode));
  const zoom = (k, px = 0, py = 0) => { if (img) { Object.assign(view, zoomAt(view, k, px, py, box(), size)); paint(); } };
  const say = text => { if (!live) return; live.textContent = ''; setTimeout(() => { live.textContent = text; }, 50); };
  const place = n => { stage.replaceChildren(n); current = n; };

  // Buttons and keys animate (the transition is off under reduced motion); gestures follow the finger.
  const smooth = fn => () => { stage.classList.add('is-smooth'); fn(); };
  const actions = {
    prev: () => { if (index > 0) show(index - 1); },
    next: () => { if (index < files.length - 1) show(index + 1); },
    in: smooth(() => zoom(1.25)),
    out: smooth(() => zoom(0.8)),
    fit: smooth(() => refit('fit')),
    width: smooth(() => refit('width')),
    rotate: smooth(() => { if (img) { view.r += 90; relayout(); } }),
    fullscreen: () => toggleFullscreen()
  };

  function pdfNode(f) {
    const o = document.createElement('object');
    o.type = 'application/pdf';
    o.data = f.url;
    o.setAttribute('aria-label', f.label);
    const p = node('p', 'ryr-viewer__fallback', 'Este navegador no muestra el PDF dentro de la página. ');
    const a = node('a', null, 'Descárgalo');
    a.href = f.download;
    a.download = f.name;
    p.append(a, ' para verlo.');
    o.append(p);
    return o;
  }
  function preload(f) {
    if (!f || f.type === 'pdf' || preloaded.has(f.url)) return;
    preloaded.add(f.url);
    const im = new Image();
    im.decoding = 'async';
    im.src = f.url;
  }

  async function show(i, announce = true) {
    index = i;
    const f = files[i], n = files.length, t = ++ticket;
    img = null; size = null; view = null;
    if (nameEl) { nameEl.textContent = f.name; nameEl.title = f.name; }
    if (countEl) countEl.textContent = `${i + 1} de ${n}`;
    stage.dataset.type = f.type;
    stage.classList.remove('is-smooth', 'is-zoomed');
    stage.setAttribute('aria-label', `Archivo ${i + 1} de ${n}: ${f.name}`);
    if (imgTools) imgTools.hidden = f.type === 'pdf';
    if (note) note.hidden = f.type !== 'pdf';
    if (download) {
      download.href = f.download;
      download.setAttribute('download', f.name);
      download.setAttribute('aria-label', `Descargar original: ${f.name}`);
    }
    btn('prev')?.setAttribute('aria-disabled', String(i === 0));
    btn('next')?.setAttribute('aria-disabled', String(i === n - 1));
    if (announce) say(`Archivo ${i + 1} de ${n}: ${f.name}`);

    // The server already drew this file (first show, or after a Livewire morph): keep that node.
    const server = $(`:scope > [data-index="${i}"]`, stage);
    server?.removeAttribute('data-index');
    if (f.type === 'pdf') {
      // The browser's own viewer, with its pages and zoom. Android Chrome shows no inline PDF: the fallback links it.
      if (server) current = server; else place(pdfNode(f));
    } else {
      let im = server;
      if (!im) {
        const wait = node('p', 'ryr-viewer__loading', 'Cargando el archivo…');
        wait.prepend(node('span', 'ryr-spin'));
        wait.firstChild.setAttribute('aria-hidden', 'true');
        place(wait);
        im = new Image();
        im.decoding = 'async';
        im.alt = `${f.label} (${f.name})`;
        im.draggable = false;
        im.src = f.url;
      }
      await loaded(im);
      if (t !== ticket) return; // the person moved on while it loaded
      if (!im.naturalWidth) {
        place(node('p', 'ryr-viewer__loading', 'No se pudo cargar el archivo. Vuelve a abrirlo o usa «Descargar original».'));
        return;
      }
      size = { w: im.naturalWidth, h: im.naturalHeight };
      im.width = size.w;
      im.height = size.h;
      view = views.get(i) || { r: 0, mode: 'fit', s: 1, x: 0, y: 0 }; // each file keeps its rotation and zoom
      views.set(i, view);
      img = im;
      stage.classList.add('is-live');
      if (server) current = server; else { im.style.transform = 'translate(-50%, -50%) scale(0)'; place(im); }
      relayout();
    }
    emit(el, 'ryr-viewer-change', { index: i, name: f.name });
    idle(() => { for (const j of [i + 1, i - 1]) preload(files[j]); });
  }

  // ---------- full screen: the same node moves into a native modal <dialog> and back ----------
  function buildDialog() {
    const d = node('dialog', 'ryr-dialog ryr-viewer-full');
    d.id = `${el.id || 'ryr-viewer'}-full`;
    d.setAttribute('aria-labelledby', `${d.id}-title`);
    const backing = node('div', 'ryr-backing');
    const head = node('header', 'ryr-dialog__head');
    const text = node('div', 'ryr-viewer-full__text');
    const title = node('h2', null, el.getAttribute('aria-label') || 'Archivos');
    title.id = `${d.id}-title`;
    text.append(title);
    // A secondary (glass) button, which loses its glass inside the dialog frame: never glass on glass.
    const close = node('button', 'ryr-btn ryr-btn--secondary ryr-ctrl', 'Cerrar');
    close.type = 'button';
    close.addEventListener('click', () => d.close());
    head.append(text, close);
    backing.append(head, node('div', 'ryr-viewer-full__place'));
    d.append(backing);
    // Esc only leaves full screen: it never reaches the page's own Esc handlers (a side panel closing in the same
    // keystroke). stopPropagation keeps the dialog's default close.
    d.addEventListener('keydown', e => { if (e.key === 'Escape') e.stopPropagation(); });
    d.addEventListener('cancel', e => e.stopPropagation());
    d.addEventListener('close', restore);
    document.body.append(d);
    return d;
  }
  function setFullscreenButton(on) {
    const b = btn('fullscreen');
    if (b) b.setAttribute('aria-label', on ? 'Salir de pantalla completa' : 'Pantalla completa');
    el.classList.toggle('is-fullscreen', on);
  }
  function toggleFullscreen() {
    if (dlg?.open) { dlg.close(); return; }
    dlg ??= buildDialog();
    const text = $('.ryr-viewer-full__text', dlg), summary = el.dataset.summary;
    $('h2', text).textContent = el.getAttribute('aria-label') || 'Archivos';
    $('p', text)?.remove();
    if (summary) {
      const p = node('p', 'ryr-muted', summary);
      p.id = `${dlg.id}-description`;
      text.append(p);
      dlg.setAttribute('aria-describedby', p.id);
    } else dlg.removeAttribute('aria-describedby');
    marker = document.createComment('ryr-viewer');
    el.before(marker);
    $('.ryr-viewer-full__place', dlg).append(el);
    setFullscreenButton(true);
    dlg.showModal();
    stage.focus();
  }
  function restore() {
    if (!marker) return;
    marker.replaceWith(el);
    marker = null;
    setFullscreenButton(false);
    if (releaseIfGone()) return; // the place it came from left the page while in full screen
    // Focus goes back to «Pantalla completa». Checked again on the next frame in case the browser's own dialog focus
    // restore lands on <body>: that button moved into the dialog and back.
    const b = btn('fullscreen');
    b?.focus();
    requestAnimationFrame(() => { const a = document.activeElement; if (b?.isConnected && (!a || a === document.body)) b.focus(); });
  }

  // ---------- events ----------
  el.addEventListener('click', e => {
    const b = e.target.closest('[data-action]');
    if (!b || !el.contains(b) || b.getAttribute('aria-disabled') === 'true') return;
    actions[b.dataset.action]?.();
  });
  // Keys act only while focus is inside the viewer (WCAG 2.1.4), never inside the PDF.
  el.addEventListener('keydown', e => {
    if (e.defaultPrevented || e.altKey || e.ctrlKey || e.metaKey || e.target.closest?.('object')) return;
    const k = e.key;
    if (e.shiftKey && img && k.startsWith('Arrow')) {
      view.x += k === 'ArrowLeft' ? PAN_STEP : k === 'ArrowRight' ? -PAN_STEP : 0;
      view.y += k === 'ArrowUp' ? PAN_STEP : k === 'ArrowDown' ? -PAN_STEP : 0;
      view.mode = 'free';
      keep();
      e.preventDefault();
      return;
    }
    const action = KEYS[k];
    if (!action) return;
    if (img || action === 'prev' || action === 'next') actions[action]();
    e.preventDefault();
  });
  // Pointer: drag to pan, two fingers to pinch, double click to zoom in or back to the whole file.
  const pointers = new Map();
  let gesture = null;
  const rel = (cx, cy) => { const r = stage.getBoundingClientRect(); return { x: cx - r.left - r.width / 2, y: cy - r.top - r.height / 2 }; };
  const snapshot = () => {
    const ps = [...pointers.values()];
    if (ps.length === 1) return { pan: true, p: ps[0], x: view.x, y: view.y };
    if (ps.length < 2) return null;
    const [a, b] = ps;
    return { pan: false, d: Math.hypot(a.x - b.x, a.y - b.y) || 1, view: { ...view }, m: rel((a.x + b.x) / 2, (a.y + b.y) / 2) };
  };
  stage.addEventListener('pointerdown', e => {
    if (!img || e.button > 0) return;
    stage.setPointerCapture(e.pointerId);
    pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
    stage.classList.remove('is-smooth');
    stage.classList.add('is-dragging');
    gesture = snapshot();
  });
  stage.addEventListener('pointermove', e => {
    if (!pointers.has(e.pointerId) || !img || !gesture) return;
    pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (gesture.pan) {
      view.x = gesture.x + e.clientX - gesture.p.x;
      view.y = gesture.y + e.clientY - gesture.p.y;
      view.mode = 'free';
      keep();
    } else {
      const [a, b] = [...pointers.values()];
      Object.assign(view, zoomAt(gesture.view, Math.hypot(a.x - b.x, a.y - b.y) / gesture.d, gesture.m.x, gesture.m.y, box(), size));
      paint();
    }
  });
  const release = e => {
    pointers.delete(e.pointerId);
    gesture = img && pointers.size ? snapshot() : null;
    if (!pointers.size) stage.classList.remove('is-dragging');
  };
  stage.addEventListener('pointerup', release);
  stage.addEventListener('pointercancel', release);
  // Ctrl + wheel (a trackpad pinch arrives as Ctrl + wheel) zooms; a plain wheel still scrolls the page.
  stage.addEventListener('wheel', e => {
    if (!e.ctrlKey || !img) return;
    e.preventDefault();
    stage.classList.remove('is-smooth');
    const p = rel(e.clientX, e.clientY);
    zoom(Math.exp(-e.deltaY * 0.01), p.x, p.y);
  }, { passive: false });
  stage.addEventListener('dblclick', e => {
    if (!img) return;
    stage.classList.add('is-smooth');
    if (isZoomedIn(view, box(), size)) refit('fit');
    else { const p = rel(e.clientX, e.clientY); zoom(2, p.x, p.y); }
  });
  // The first file loads when the stage first gets a size (the viewer is shown); later sizes refit the photo.
  // A viewer that left the page (it reports 0 × 0) releases the observer and its full-screen <dialog>.
  let released = false;
  function releaseIfGone() {
    if (el.isConnected) return false;
    if (!released) {
      released = true;
      resizer.disconnect();
      dlg?.remove();
      dlg = null;
    }
    return true;
  }
  const resizer = new ResizeObserver(() => {
    if (releaseIfGone()) return;
    const b = box();
    if (!b.w || !b.h || !files.length) return;
    if (!started) { started = true; show(index, false); return; }
    stage.classList.remove('is-smooth');
    relayout();
  });
  resizer.observe(stage);

  reveal();
  const api = {
    go(i) {
      i = Number(i);
      if (!Number.isInteger(i) || !files[i]) return;
      if (started) show(i); else index = i;
    },
    get index() { return index; },
    // Ryr.createAll calls this on a running viewer: show new files, or redraw after a morph reset the markup.
    update() {
      if (releaseIfGone()) return;
      if (released) { released = false; resizer.observe(stage); } // moved back into the page by a morph
      const changed = el.dataset.files !== raw;
      if (changed) { raw = el.dataset.files; files = readFiles(el); views = new Map(); index = 0; }
      reveal();
      if (started && files.length && (changed || !current || !stage.contains(current))) show(Math.min(index, files.length - 1), false);
    }
  };
  el.ryrViewer = api;
  return api;
}
