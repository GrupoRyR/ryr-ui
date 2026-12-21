// Sheet: a native <dialog>. Desktop (700 px and up): a panel from the right, modal unless data-modal="auto".
// Phone: always a modal bottom sheet. Esc, «Cerrar» ([data-ryr-close]) and, when modal, a tap outside close it;
// focus moves to the title on open and returns to the opener on close. data-deep-link="item": the open item lives in
// the address (?item=<id>, replaceState: Back leaves the page instead of toggling the panel).
// el.ryrSheet = { open(id, opener), close(), isOpen }. Events: ryr-sheet-open { id }, ryr-sheet-close (cancelable:
// the app moves focus itself), ryr-sheet-missing { id } (cancelable: ?item= came but the server did not open it).
import { emit } from './core.js';

const PHONE = '(max-width: 699px)';
const nativeClose = HTMLDialogElement.prototype.close;
let escListening = false;

// Esc for a non-modal panel where closedby is not supported yet. A modal layer on top (a dialog, the full-screen
// viewer) or an open menu takes Esc first.
function listenEsc() {
  if (escListening) return;
  escListening = true;
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape' || e.defaultPrevented) return;
    if (document.querySelector('dialog:modal, :popover-open')) return;
    const open = [...document.querySelectorAll('dialog.ryr-sheet[open]')].filter(d => !d.matches(':modal'));
    open[open.length - 1]?.close();
  });
}

export function sheet(dlg) {
  listenEsc();
  const mq = window.matchMedia(PHONE);
  const param = dlg.dataset.deepLink || null;
  let opener = null;
  let isOpen = false;

  const shouldBeModal = () => mq.matches || dlg.dataset.modal !== 'auto';
  const linked = () => { try { return param ? new URL(location.href).searchParams.get(param) : null; } catch (e) { return null; } };
  const setLink = id => {
    if (!param) return;
    try {
      const u = new URL(location.href);
      if (id == null) u.searchParams.delete(param); else u.searchParams.set(param, id);
      if (u.href !== location.href) history.replaceState(history.state, '', u);
    } catch (e) { /* sandboxed or file: URL */ }
  };
  const title = () => dlg.querySelector('.ryr-sheet__title h2');

  function show(id, from) {
    if (from) opener = from;
    const modal = shouldBeModal();
    if (dlg.open && dlg.matches(':modal') !== modal) nativeClose.call(dlg);
    dlg.setAttribute('closedby', modal ? 'any' : 'closerequest');
    if (!dlg.open) { if (modal) dlg.showModal(); else dlg.show(); }
    isOpen = true;
    if (id != null && id !== '') { dlg.dataset.item = id; setLink(id); }
    title()?.focus({ preventScroll: true });
    emit(dlg, 'ryr-sheet-open', { id: dlg.dataset.item ?? null });
  }

  // Runs once per closing. The native 'close' event is a queued task: on a page busy with a PDF it arrived
  // 350-400 ms after close() (gallery, seventh round), so close() below runs this at once, and native closes (Esc,
  // closedby, the Android back gesture) run it from the mutation observer below.
  function finish() {
    // A close event queued by a mode switch arrives when the sheet is open again: ignore it.
    if (!isOpen || dlg.open) return;
    isOpen = false;
    setLink(null); // first: a failing listener must never leave ?item= in the address
    delete dlg.dataset.item;
    const from = opener;
    opener = null;
    const ev = emit(dlg, 'ryr-sheet-close', {}, true);
    if (ev.defaultPrevented) return;
    const a = document.activeElement;
    if (!a || a === document.body || dlg.contains(a)) {
      const target = from?.isConnected ? from : document.querySelector('main[tabindex], main');
      target?.focus({ preventScroll: true });
    }
  }

  dlg.close = value => { const was = dlg.open; nativeClose.call(dlg, value); if (was) finish(); };
  dlg.addEventListener('close', finish);
  // The open attribute leaves synchronously on every close: a mutation record (a microtask) runs the clean-up long
  // before a delayed 'close' event, for Esc and a tap outside too.
  new MutationObserver(() => { if (!dlg.open) finish(); }).observe(dlg, { attributes: true, attributeFilter: ['open'] });
  dlg.addEventListener('click', e => {
    const closer = e.target.closest('[data-ryr-close]');
    if (closer && closer.closest('dialog') === dlg) { e.preventDefault(); dlg.close(); return; }
    // Tap outside a modal sheet (where closedby="any" is not supported): the click lands on the <dialog> itself.
    if (e.target !== dlg || !dlg.matches(':modal')) return;
    const r = dlg.getBoundingClientRect();
    if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dlg.close();
  });
  // Crossing 700 px keeps it open in the other mode (side panel <-> bottom sheet).
  mq.addEventListener?.('change', () => { if (dlg.open) show(null, null); });

  // Server-rendered open (?item= or :open): reopen as a modal where needed. ?item= without an open sheet: the item
  // is gone; the app may show its own notice (ryr-sheet-missing) and the address is cleaned.
  const id = linked();
  if (dlg.open || dlg.hasAttribute('data-open')) {
    if (dlg.open) nativeClose.call(dlg);
    show(id ?? dlg.dataset.item ?? null, null);
  } else if (id != null) {
    const ev = emit(dlg, 'ryr-sheet-missing', { id }, true);
    if (!ev.defaultPrevented) setLink(null);
  }

  dlg.ryrSheet = { open: (itemId, from) => show(itemId ?? null, from ?? null), close: () => dlg.close(), get isOpen() { return dlg.open; } };
  return { update() { /* a morph keeps the <dialog> (wire:ignore.self): nothing to redo */ } };
}
