// Colombian peso parsing and formatting: thousands «.», decimal «,», 0 to 2 decimals. Pure functions with no
// DOM access, shared by the ryr-money-input module and its node tests. Same rules as Gestor de Cartera's
// resources/js/money-input.js (gallery «Campo de pesos»).

// «1.215.500»: dots that can only be thousands separators.
const THOUSANDS = /^\d{1,3}(?:\.\d{3})+$/;

// Text typed in the field: every character other than digits and the first comma is dropped. With 0 decimals
// every comma is dropped, wherever it was typed: a stray comma never cuts the amount («1.2,15.500» -> 1215500).
function partsOfTyped(text, decimals) {
  const cleaned = String(text).replace(decimals > 0 ? /[^\d,]/g : /\D/g, '');
  const comma = cleaned.indexOf(',');
  const integer = (comma === -1 ? cleaned : cleaned.slice(0, comma)).replace(/^0+(?=\d)/, '');
  const hasComma = comma !== -1;
  const fraction = hasComma ? cleaned.slice(comma + 1).replace(/,/g, '').slice(0, decimals) : '';
  return { integer, fraction, hasComma };
}

// Half up to the field's decimals on the digit strings, so a long figure never goes through a float
// (1215500.5 with 0 decimals -> 1215501; 0.995 with 2 -> 1.00).
function rounded(integer, fraction, decimals) {
  if (fraction.length <= decimals) return { integer, fraction };
  const kept = integer + fraction.slice(0, decimals);
  const digits = fraction[decimals] >= '5' ? (BigInt(kept || '0') + 1n).toString().padStart(kept.length, '0') : kept;
  const cut = digits.length - decimals;
  return { integer: digits.slice(0, cut).replace(/^0+(?=\d)/, ''), fraction: digits.slice(cut) };
}

// A clean number from the server (1215500.5), rounded half up to the field's decimals. Anything else is old
// input typed without the script: written notation, its comma is the decimal separator, rounded the same way.
function partsOfClean(text, decimals) {
  const trimmed = String(text).trim();
  const m = THOUSANDS.test(trimmed) ? null : /^(\d*)(?:\.(\d*))?$/.exec(trimmed);
  const parts = m === null ? partsOfTyped(text, Infinity) : { integer: m[1].replace(/^0+(?=\d)/, ''), fraction: m[2] ?? '', hasComma: false };
  const { integer, fraction } = rounded(parts.integer, parts.fraction, decimals);
  return { integer, fraction, hasComma: decimals > 0 && (fraction !== '' || parts.hasComma) };
}

function show({ integer, fraction, hasComma }) {
  if (integer === '' && !hasComma) return '';
  const grouped = (integer === '' ? '0' : integer).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  return hasComma ? `${grouped},${fraction}` : grouped;
}

/** Typed text -> the plain number the server receives («1.215.500,5» -> «1215500.5»), or '' when empty. */
export function cleanMoney(typed, decimals = 0) {
  const { integer, fraction } = partsOfTyped(typed, decimals);
  if (integer === '' && fraction === '') return '';
  return fraction === '' ? (integer || '0') : `${integer || '0'}.${fraction}`;
}

/** Typed text -> what the field shows («1215500» -> «1.215.500»). */
export const formatTyped = (typed, decimals = 0) => show(partsOfTyped(typed, decimals));

/** Clean number from the server -> what the field shows, rounded half up («1215500.5» -> «1.215.501» with 0 decimals). */
export const formatClean = (clean, decimals = 0) => show(partsOfClean(clean, decimals));

/**
 * Pasted figure -> typed notation. The last separator is the decimal one when both appear; a lone dot followed
 * by 1 or 2 digits is a decimal (Excel or SAP «1234567.50»); other dots and repeated commas are thousands.
 */
export function normalizePasted(text) {
  const figure = String(text).replace(/[^\d.,]/g, '');
  const lastDot = figure.lastIndexOf('.');
  const lastComma = figure.lastIndexOf(',');
  if (lastDot !== -1 && lastComma !== -1) {
    const cut = Math.max(lastDot, lastComma);
    const other = lastDot > lastComma ? /,/g : /\./g;
    return `${figure.slice(0, cut).replace(/[.,]/g, '')},${figure.slice(cut + 1).replace(other, '')}`;
  }
  if (lastDot !== -1) {
    return /\.\d{1,2}$/.test(figure) ? `${figure.slice(0, lastDot).replace(/\./g, '')},${figure.slice(lastDot + 1)}` : figure.replace(/\./g, '');
  }
  if (figure.indexOf(',') !== lastComma) return figure.replace(/,/g, '');
  return figure;
}

/** Pasted figure -> the text the field inserts: typed notation, without the fraction when it has no decimals. */
export function pasteText(text, decimals = 0) {
  const figure = normalizePasted(text);
  return decimals > 0 ? figure : figure.split(',')[0];
}

/** Digits and commas before the caret: the caret goes back after the same one once the text is reformatted. */
export const significantBefore = (text, caret) => String(text).slice(0, caret).replace(/[^\d,]/g, '').length;

/** Position right after the count-th digit or comma of the formatted text. */
export function caretAfter(formatted, count) {
  if (count === 0) return 0;
  let seen = 0;
  for (let i = 0; i < formatted.length; i++) if (/[\d,]/.test(formatted[i]) && ++seen === count) return i + 1;
  return formatted.length;
}

/** A minus sign (hyphen or U+2212) anywhere in typed or pasted text. */
export const hasMinus = text => /[-−]/.test(String(text));
