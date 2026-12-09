// <x-ryr::money-input>: formats pesos while typing and sends the plain number in a hidden input. The server
// renders the visible input with the name, so without JS the typed digits still reach the server; on start
// the hidden input takes the name. A minus sign is refused with a message, and an optional data-max warns
// next to the field without blocking the submit. The app may change data-max (Alpine :data-max="saldo").
import { $, icon } from './core.js';
import { caretAfter, cleanMoney, formatClean, formatTyped, hasMinus, pasteText, significantBefore } from './money.js';

export const NEGATIVE = 'Escribe el valor sin signo menos: no se aceptan valores negativos.';

export function moneyInput(el) {
  const input = $('.ryr-money__input', el);
  if (!input) return null;
  const decimals = Math.min(2, Math.max(0, parseInt(el.dataset.decimals || '0', 10) || 0));
  const warn = document.getElementById(`${input.id}-warn`);
  const hidden = document.createElement('input');
  hidden.type = 'hidden';
  input.inputMode = decimals ? 'decimal' : 'numeric';
  let last = warn ? warn.textContent.trim() : '';
  let negative = false;

  // The hidden input carries the name; a morph that restored it on the visible input is undone here.
  function takeName() {
    if (input.hasAttribute('name')) { hidden.name = input.name; input.removeAttribute('name'); }
    if (!hidden.isConnected) el.append(hidden);
  }

  function say(text) {
    if (!warn || text === last) return; // same text: no new announcement
    last = text;
    warn.textContent = '';
    if (!text) return;
    const span = document.createElement('span');
    span.textContent = text;
    warn.insertAdjacentHTML('afterbegin', icon('alert', 16));
    warn.append(span);
  }

  function check() {
    const value = parseFloat(hidden.value || '0');
    const max = parseFloat(el.dataset.max || '');
    const prefix = el.dataset.prefix ?? '$';
    const over = max > 0 && value > max
      ? el.dataset.maxMessage || `Supera el saldo abierto (${prefix ? `${prefix} ` : ''}${formatClean(el.dataset.max, decimals)}).`
      : '';
    say(negative ? NEGATIVE : over);
  }

  function reformat() {
    const caret = input.selectionStart ?? input.value.length;
    const before = significantBefore(input.value, caret);
    const formatted = formatTyped(input.value, decimals);
    if (formatted !== input.value) {
      input.value = formatted;
      if (document.activeElement === input) { const pos = caretAfter(formatted, before); input.setSelectionRange(pos, pos); }
    }
    hidden.value = cleanMoney(input.value, decimals);
    check();
  }

  const replaceSelection = text =>
    input.setRangeText(text, input.selectionStart ?? input.value.length, input.selectionEnd ?? input.value.length, 'end');

  // A comma already in the value outside the text being replaced: a second separator would move digits into
  // the fraction («1.215,50» + «,» after the 1 -> «1,21»), so it is refused.
  function commaOutsideSelection() {
    const start = input.selectionStart ?? input.value.length;
    const end = input.selectionEnd ?? input.value.length;
    return (input.value.slice(0, start) + input.value.slice(end)).includes(',');
  }

  input.addEventListener('beforeinput', e => {
    if (!e.inputType.startsWith('insert')) return;
    // A drop (insertFromDrop) carries its text in dataTransfer, not in data.
    const data = e.data ?? e.dataTransfer?.getData('text') ?? null;
    if (data == null) return;
    if (hasMinus(data)) { e.preventDefault(); negative = true; check(); return; }
    // A dot typed where a decimal fits is the decimal separator; otherwise the field adds the dots itself.
    // With 0 decimals a comma or dot is dropped without a message (user decision, 2026-12-09), wherever the
    // caret is; with decimals a second separator is dropped the same way.
    if (data === '.' || data === ',') {
      if (decimals > 0 && data === ',' && !commaOutsideSelection()) return;
      e.preventDefault();
      negative = false; // a new key clears the minus message, as a typed digit does
      if (decimals > 0 && data === '.' && !commaOutsideSelection()) { replaceSelection(','); reformat(); } else check();
    }
  });
  input.addEventListener('paste', e => {
    const text = e.clipboardData?.getData('text');
    if (!text) return;
    e.preventDefault();
    if (hasMinus(text)) { negative = true; check(); return; }
    negative = false;
    replaceSelection(pasteText(text, decimals));
    reformat();
  });
  input.addEventListener('input', () => { negative = false; reformat(); });

  takeName();
  // The server prints the clean value (1215500.5), shown rounded half up to the field's decimals; old input typed
  // without the script reads as typed text.
  input.value = input.value === input.defaultValue ? formatClean(input.value, decimals) : formatTyped(input.value, decimals);
  hidden.value = cleanMoney(input.value, decimals);
  check();
  // Back-forward cache restore and live data-max changes. Both are released once the field leaves the page
  // (a Livewire morph or a removed row) and attached again if createAll calls update() on it later.
  const observer = new MutationObserver(() => (el.isConnected ? check() : release()));
  const onPageShow = e => { if (!el.isConnected) release(); else if (e.persisted) reformat(); };
  let attached = false;
  function attach() {
    if (attached) return;
    attached = true;
    addEventListener('pageshow', onPageShow);
    observer.observe(el, { attributes: true, attributeFilter: ['data-max', 'data-max-message'] });
  }
  function release() {
    attached = false;
    removeEventListener('pageshow', onPageShow);
    observer.disconnect();
  }
  attach();

  return {
    update() { attach(); takeName(); check(); },
    release,
    check,
    value: () => (hidden.value === '' ? null : parseFloat(hidden.value)),
    hidden
  };
}
