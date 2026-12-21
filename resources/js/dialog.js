// Native <dialog> (showModal): openers carry data-ryr-open="<id>", closers data-ryr-close. The same opener attribute
// opens a <x-ryr::sheet>, with data-ryr-item="<id>" for its deep link.
// Esc closes natively; a click on the backdrop closes; focus returns to the opener.
const openers = new WeakMap();

export function openDialog(target, opener) {
  const dlg = typeof target === 'string' ? document.getElementById(target) : target;
  if (!dlg || typeof dlg.showModal !== 'function' || dlg.open) return dlg;
  openers.set(dlg, opener || document.activeElement);
  dlg.showModal();
  return dlg;
}

export function dialog(dlg) {
  dlg.addEventListener('click', e => {
    const closer = e.target.closest('[data-ryr-close]');
    if (closer && dlg.contains(closer)) { dlg.close(closer.value || closer.dataset.ryrClose || ''); return; }
    // Light dismiss: a click on the backdrop lands on the <dialog> itself, outside its box.
    if (e.target === dlg && dlg.dataset.dismissible !== 'false') {
      const r = dlg.getBoundingClientRect();
      const inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
      if (!inside) dlg.close();
    }
  });
  dlg.addEventListener('close', () => {
    const o = openers.get(dlg);
    if (o && o.isConnected && typeof o.focus === 'function') o.focus();
  });
  if (dlg.hasAttribute('data-open') && !dlg.open) openDialog(dlg);
  return null;
}

let listening = false;
export function listenDialogs() {
  if (listening) return;
  listening = true;
  document.addEventListener('click', e => {
    const t = e.target.closest('[data-ryr-open]');
    if (!t) return;
    const dlg = document.getElementById(t.getAttribute('data-ryr-open'));
    if (!dlg || dlg.tagName !== 'DIALOG') return;
    // A link that opens a sheet keeps Ctrl / Cmd / Shift + click and the middle button: a new tab with ?item=.
    if (t.tagName === 'A' && (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0)) return;
    e.preventDefault();
    if (dlg.ryrSheet) dlg.ryrSheet.open(t.getAttribute('data-ryr-item'), t);
    else openDialog(dlg, t);
  });
}
