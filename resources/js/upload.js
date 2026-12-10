// File upload (marca-ryr patrones.md §9). The <input type="file"> inside its <label> works without JS.
// With JS: drag and drop, a list with thumbnails, photos reduced to JPEG 0.8 with the longest side 1600 px,
// GOV.UK error messages, and milestones announced in a live region.
// No network code: in data-mode="form" (default) the reduced files go back into the input and travel with
// the form; in data-mode="events" each ready file fires "ryr-upload-file" and the app reports progress with
// el.ryrUpload.progress(id, percent) / .done(id) / .fail(id, message).
import { $, $$, emit, icon } from './core.js';

const TYPES = ['application/pdf', 'image/jpeg', 'image/png'];
const STATE_TEXT = { preparing: 'Preparando', reducing: 'Reduciendo la foto…', queued: 'En cola', uploading: 'Subiendo', ready: 'Listo para enviar', done: 'Subido', error: 'No se subió' };
const size = n => n === 0 ? '0 KB' : n < 1048576 ? `${Math.max(1, Math.round(n / 1024))} KB` : `${(n / 1048576).toLocaleString('es-CO', { maximumFractionDigits: 1 })} MB`;
const isPdf = f => f.type === 'application/pdf' || (!f.type && /\.pdf$/i.test(f.name));
const hasFiles = e => [...(e.dataTransfer?.types || [])].includes('Files');
const canAssignFiles = (() => { try { return typeof DataTransfer === 'function' && !!new DataTransfer().items; } catch (e) { return false; } })();

// createImageBitmap applies the EXIF orientation; white background (a transparent PNG must not turn black);
// JPEG, never WebP (Safari cannot encode WebP from a canvas and silently returns a heavier PNG).
export async function reducePhoto(file, { side = 1600, quality = 0.8, light = 500 * 1024 } = {}) {
  const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
  const longest = Math.max(bmp.width, bmp.height);
  if (longest <= side && file.size <= light) { bmp.close(); return null; }
  const k = Math.min(1, side / longest), w = Math.round(bmp.width * k), h = Math.round(bmp.height * k);
  const c = document.createElement('canvas');
  c.width = w; c.height = h;
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#FFFFFF';
  ctx.fillRect(0, 0, w, h);
  ctx.drawImage(bmp, 0, 0, w, h);
  bmp.close();
  const blob = await new Promise(res => c.toBlob(res, 'image/jpeg', quality));
  if (!blob || blob.size >= file.size) return null;
  return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
}

export function upload(root) {
  const cfg = {
    max: +(root.dataset.maxFiles || 10),
    bytes: +(root.dataset.maxBytes || 10 * 1024 * 1024),
    types: (root.dataset.types || TYPES.join(',')).split(',').map(s => s.trim()).filter(Boolean),
    parallel: +(root.dataset.parallel || 3),
    mode: root.dataset.mode === 'events' ? 'events' : 'form',
    reduce: root.dataset.reduce !== 'false'
  };
  const mb = Math.round(cfg.bytes / 1048576);
  const input = $('.ryr-upload__input', root), camera = $('.ryr-upload__camera', root), zone = $('.ryr-upload__zone', root);
  const list = $('.ryr-upload__list', root), live = $('.ryr-upload__live', root), notice = $('.ryr-upload__notice', root);
  const items = [];
  let n = 0, queue = [], liveTimer = 0;

  // Milestones only (added, reduced, uploaded, failed), batched so quick ones are not lost. Never every percent.
  const say = m => { queue.push(m); clearTimeout(liveTimer); liveTimer = setTimeout(() => { if (live) live.textContent = queue.join('. ') + '.'; queue = []; }, 400); };

  function validate(f, fromCamera) {
    const typeOk = cfg.types.includes(f.type) || (!f.type && /\.(pdf|jpe?g|png)$/i.test(f.name)) || (fromCamera && f.type.startsWith('image/'));
    if (!typeOk) return root.dataset.typeError || 'El archivo debe ser PDF, JPG o PNG';
    if (f.size === 0) return 'El archivo está vacío';
    if (f.size > cfg.bytes) return `El archivo debe pesar menos de ${mb} MB`;
    return '';
  }

  function row(it) {
    const li = document.createElement('li');
    li.className = 'ryr-file';
    li.id = it.id;
    li.tabIndex = -1;
    li.innerHTML = `<span class="ryr-file__thumb"></span>
      <div class="ryr-file__info"><p class="ryr-file__name"></p><p class="ryr-file__meta"></p>
        <div class="ryr-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" hidden><span></span></div></div>
      <div class="ryr-file__actions"></div>
      <p class="ryr-file__error" hidden>${icon('alert', 16)}<span></span></p>`;
    const name = $('.ryr-file__name', li);
    name.textContent = it.name;
    name.title = it.name;
    $('.ryr-progress', li).setAttribute('aria-label', `Subida de ${it.name}`);
    return li;
  }

  // Progress ticks touch only the bar and the size line, so a focused button is never rebuilt mid-upload.
  function paintProgress(it) {
    const bar = $('.ryr-progress', it.li), v = Math.round(it.progress);
    bar.hidden = !(it.state === 'uploading' || it.state === 'done');
    bar.setAttribute('aria-valuenow', String(v));
    $('span', bar).style.width = `${v}%`;
    const meta = $('.ryr-file__meta', it.li);
    meta.textContent = size(it.file.size);
    if (it.final) {
      meta.append(` → ${size(it.final.size)} `);
      const s = document.createElement('span');
      s.className = 'ryr-file__saving';
      s.textContent = `(${Math.round((1 - it.final.size / it.file.size) * 100)} % menos)`;
      meta.append(s);
    }
    meta.append(` · ${STATE_TEXT[it.state]}${it.state === 'uploading' ? ` ${v} %` : ''}`);
  }

  function paint(it) {
    const li = it.li, hadFocus = li.contains(document.activeElement) && document.activeElement !== li;
    li.dataset.state = it.state;
    const thumb = $('.ryr-file__thumb', li);
    if (it.url && !isPdf(it.final || it.file) && !$('img', thumb)) { const img = document.createElement('img'); img.alt = ''; img.src = it.url; thumb.replaceChildren(img); }
    else if (!thumb.firstChild) thumb.innerHTML = icon('file', 24);
    const err = $('.ryr-file__error', li);
    err.hidden = !it.error;
    $('span', err).textContent = it.error;
    paintProgress(it);
    const acts = [];
    if (['preparing', 'reducing', 'queued', 'uploading'].includes(it.state)) acts.push(['cancel', 'Cancelar']);
    else {
      if (it.state === 'error' && it.retry) acts.push(['retry', 'Reintentar']);
      acts.push(['remove', 'Quitar']);
    }
    const box = $('.ryr-file__actions', li);
    box.replaceChildren(...acts.map(([k, t]) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'ryr-btn ryr-btn--ghost ryr-btn--s';
      b.dataset.act = k;
      b.textContent = t;
      b.setAttribute('aria-label', `${t} ${it.name}`);
      return b;
    }));
    if (hadFocus) ($('.ryr-btn', box) || li).focus();
  }

  // Form mode: the input carries every accepted, prepared file (reduced photos included).
  function syncInput() {
    if (cfg.mode !== 'form' || !canAssignFiles || !input) return;
    const dt = new DataTransfer();
    for (const it of items) if (it.state === 'ready') dt.items.add(it.final || it.file);
    input.files = dt.files;
  }

  const active = () => items.filter(it => it.state === 'uploading').length;
  function pump() {
    if (cfg.mode !== 'events') return;
    for (const it of items) {
      if (active() >= cfg.parallel) return;
      if (it.state !== 'queued') continue;
      it.state = 'uploading'; it.progress = 0; it.error = '';
      paint(it);
      emit(root, 'ryr-upload-file', { id: it.id, file: it.final || it.file, original: it.file, upload: api });
    }
  }

  async function prepare(it) {
    const f = it.file;
    if (cfg.reduce && f.type.startsWith('image/') && typeof createImageBitmap === 'function') {
      it.state = 'reducing'; paint(it);
      try {
        it.final = await reducePhoto(f);
        if (it.final) say(`${it.name} reducido de ${size(f.size)} a ${size(it.final.size)}`);
      } catch (e) {
        // Not decodable here (a HEIC photo on some browsers): JPG and PNG go as they are, anything else is refused.
        if (!TYPES.includes(f.type)) { it.error = 'El archivo debe ser PDF, JPG o PNG'; it.state = 'error'; paint(it); say(`Error en ${it.name}: ${it.error}`); changed(); return; }
      }
    }
    if (!items.includes(it)) return; // removed while it was being reduced
    it.url = URL.createObjectURL(it.final || f);
    it.state = cfg.mode === 'events' ? 'queued' : 'ready';
    paint(it);
    pump();
    changed();
  }

  function changed() { syncInput(); emit(root, 'ryr-upload-change', { files: items.map(publicItem) }); }
  const publicItem = it => ({ id: it.id, name: it.name, state: it.state, error: it.error, file: it.final || it.file, original: it.file });

  function add(files, fromCamera = false) {
    const incoming = [...files];
    if (!incoming.length) return;
    const free = Math.max(0, cfg.max - items.length), over = incoming.length - free;
    if (notice) {
      notice.hidden = over <= 0;
      if (over > 0) notice.innerHTML = `${icon('alert', 16)}<span>Puedes subir hasta ${cfg.max} archivos a la vez. ${over === 1 ? 'No se agregó 1 archivo' : `No se agregaron ${over} archivos`}.</span>`;
    }
    const accepted = incoming.slice(0, free);
    if (accepted.length) say(accepted.length === 1 ? `Se agregó ${accepted[0].name || 'la foto'}` : `Se agregaron ${accepted.length} archivos`);
    if (over > 0) say(`Puedes subir hasta ${cfg.max} archivos a la vez`);
    for (const file of accepted) {
      const it = { id: `${root.id || 'ryr-upload'}-f${++n}`, file, name: file.name || 'foto.jpg', final: null, url: null, state: 'preparing', progress: 0, error: '', retry: false };
      it.li = row(it);
      list.append(it.li);
      items.push(it);
      it.error = validate(file, fromCamera);
      if (it.error) { it.state = 'error'; paint(it); say(`Error en ${it.name}: ${it.error}`); continue; }
      paint(it);
      prepare(it);
    }
    changed();
  }

  function remove(it, message) {
    const i = items.indexOf(it);
    if (i < 0) return;
    items.splice(i, 1);
    if (it.url) URL.revokeObjectURL(it.url);
    // Focus moves to the next row, the previous one, or the picker; never lost on <body>.
    const next = items[i] || items[i - 1], hadFocus = it.li.contains(document.activeElement);
    it.li.remove();
    if (hadFocus) (next ? ($('.ryr-file__actions .ryr-btn', next.li) || next.li) : input)?.focus();
    if (notice && items.length < cfg.max) notice.hidden = true;
    say(message || `Se quitó ${it.name}`);
    emit(root, 'ryr-upload-remove', { id: it.id });
    pump();
    changed();
  }

  const byId = id => items.find(it => it.id === id);
  const api = {
    add,
    files: () => items.map(publicItem),
    count: () => items.length,
    // For the error summary on submit: anything not ready or done is an error to fix.
    errors: () => items.filter(it => !['ready', 'done'].includes(it.state)).map(it => ({ id: it.id, message: it.state === 'error' ? `${it.name}: ${it.error}` : `${it.name}: espera a que termine de subir` })),
    progress(id, percent) { const it = byId(id); if (!it) return; it.state = 'uploading'; it.progress = Math.max(0, Math.min(100, +percent || 0)); paintProgress(it); },
    done(id) { const it = byId(id); if (!it) return; it.state = 'done'; it.progress = 100; paint(it); say(`${it.name} subido`); pump(); changed(); },
    fail(id, message = 'No se pudo subir el archivo. Inténtalo de nuevo', { retry = true } = {}) {
      const it = byId(id); if (!it) return;
      it.state = 'error'; it.error = message; it.retry = retry; paint(it); say(`Error en ${it.name}: no se pudo subir`); pump(); changed();
    },
    clear() { for (const it of [...items]) { if (it.url) URL.revokeObjectURL(it.url); it.li.remove(); } items.length = 0; if (notice) notice.hidden = true; changed(); }
  };

  list.addEventListener('click', e => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const it = items.find(x => x.li.contains(b));
    if (!it) return;
    const act = b.dataset.act;
    if (act === 'cancel') remove(it, `Se canceló ${it.name}`);
    else if (act === 'remove') remove(it);
    else if (act === 'retry') {
      it.state = 'queued'; it.error = ''; it.retry = false; paint(it); say(`Reintentando ${it.name}`);
      emit(root, 'ryr-upload-retry', { id: it.id });
      pump();
    }
  });

  // Each pick adds to the list (iOS replaces the input's own selection on every camera shot).
  input?.addEventListener('change', () => {
    const picked = [...input.files];
    if (canAssignFiles) input.value = '';
    add(picked, false);
  });
  camera?.addEventListener('change', () => { const picked = [...camera.files]; camera.value = ''; add(picked, true); });
  let depth = 0;
  zone?.addEventListener('dragenter', e => { if (!hasFiles(e)) return; e.preventDefault(); depth++; zone.classList.add('is-over'); });
  zone?.addEventListener('dragover', e => { if (!hasFiles(e)) return; e.preventDefault(); e.dataTransfer.dropEffect = 'copy'; });
  zone?.addEventListener('dragleave', () => { depth = Math.max(0, depth - 1); if (!depth) zone.classList.remove('is-over'); });
  zone?.addEventListener('drop', e => { if (!hasFiles(e)) return; e.preventDefault(); depth = 0; zone.classList.remove('is-over'); add(e.dataTransfer.files, false); });

  root.ryrUpload = api;
  return api;
}

// A file dropped next to a zone must not replace the page with the file.
let guarded = false;
export function guardDrops() {
  if (guarded) return;
  guarded = true;
  addEventListener('dragover', e => { if (hasFiles(e) && !e.target.closest?.('.ryr-upload__zone')) { e.preventDefault(); e.dataTransfer.dropEffect = 'none'; } });
  addEventListener('drop', e => { if (hasFiles(e) && !e.target.closest?.('.ryr-upload__zone')) e.preventDefault(); });
}
