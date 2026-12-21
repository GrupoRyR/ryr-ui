// Menu: a native popover (popover="auto"). The browser opens it from a button with popovertarget, closes it with
// Esc or a click outside and returns focus. This module only anchors it to its button (below it, or above it when
// there is no room or placement="up"), keeps it there while the page scrolls, and closes it after a choice.
let invoker = null;
let listening = false;

function listen() {
  if (listening) return;
  listening = true;
  // Remember which button opened a popover (event.source exists only in recent engines).
  document.addEventListener('click', e => { const b = e.target.closest?.('[popovertarget]'); if (b) invoker = b; }, true);
}

// Anchored by its edges, so it needs no size before it shows (beforetoggle): below the button, right edges aligned
// (end) or left edges (start); above it with placement="up". Once shown (measured), it flips above when it would
// leave the viewport below and there is room above.
function place(menu, button, measured) {
  if (!button || !button.isConnected) return;
  const r = button.getBoundingClientRect();
  const vw = document.documentElement.clientWidth, vh = innerHeight, gap = 6, edge = 8;
  let up = menu.dataset.placement === 'up';
  if (measured && !up) {
    const h = menu.offsetHeight;
    up = r.bottom + gap + h > vh - edge && r.top - gap - h >= edge;
  }
  const style = { inset: 'auto', top: 'auto', bottom: 'auto', left: 'auto', right: 'auto' };
  if (up) style.bottom = `${Math.round(Math.max(edge, vh - r.top + gap))}px`;
  else style.top = `${Math.round(Math.min(Math.max(edge, r.bottom + gap), vh - edge - 40))}px`;
  if (menu.dataset.placement === 'start') style.left = `${Math.round(Math.max(edge, Math.min(r.left, vw - edge - 220)))}px`;
  else style.right = `${Math.round(Math.max(edge, vw - r.right))}px`;
  menu.dataset.side = up ? 'top' : 'bottom';
  Object.assign(menu.style, style);
}

export function menu(el) {
  listen();
  let opener = null;
  const ownButton = () => document.querySelector(`[popovertarget="${CSS.escape(el.id)}"]`);
  const follow = () => { if (el.matches(':popover-open')) place(el, opener, true); };
  el.addEventListener('beforetoggle', e => {
    if (e.newState !== 'open') return;
    opener = e.source || (invoker?.getAttribute('popovertarget') === el.id ? invoker : ownButton());
    place(el, opener, false);
  });
  el.addEventListener('toggle', e => {
    if (e.newState === 'open') {
      place(el, opener, true);
      addEventListener('scroll', follow, { passive: true, capture: true });
      addEventListener('resize', follow, { passive: true });
    } else {
      removeEventListener('scroll', follow, { capture: true });
      removeEventListener('resize', follow);
    }
  });
  el.addEventListener('click', e => {
    const item = e.target.closest('.ryr-menu__item');
    if (item && el.contains(item) && !item.hasAttribute('data-keep-open') && el.matches(':popover-open')) el.hidePopover();
  });
  return null;
}
