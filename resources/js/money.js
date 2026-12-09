// Colombian peso parsing and formatting: thousands «.», decimal «,», 0 to 2 decimals. Pure functions with no
// DOM access, shared by the ryr-money-input module and its node tests. Same rules as Gestor de Cartera's
// resources/js/money-input.js (gallery «Campo de pesos»).

// «1.215.500»: dots that can only be thousands separators.
const THOUSANDS = /^\d{1,3}(?:\.\d{3})+$/;

// Text typed in the field: every character other than digits and the first comma is dropped.
function partsOfTyped(text, decimals) {
  const cleaned = String(text).replace(/[^\d,]/g, '');
  const comma = cleaned.indexOf(',');
  const integer = (comma === -1 ? cleaned : cleaned.slice(0, comma)).replace(/^0+(?=\d)/, '');
  const hasComma = comma !== -1 && decimals > 0;
  const fraction = hasComma ? cleaned.slice(comma + 1).replace(/,/g, '').slice(0, decimals) : '';
  return { integer, fraction, hasComma };
}

// A clean number from the server (1215500.5). Anything else is read as typed text.
function partsOfClean(text, decimals) {
  const trimmed = String(text).trim();
  const m = THOUSANDS.test(trimmed) ? null : /^(\d*)(?:\.(\d*))?$/.exec(trimmed);
  if (m === null) return partsOfTyped(text, decimals);
  const fraction = decimals > 0 ? (m[2] ?? '').slice(0, decimals) : '';
  return { integer: m[1].replace(/^0+(?=\d)/, ''), fraction, hasComma: fraction !== '' };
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

/** Clean number from the server -> what the field shows («1215500.5» -> «1.215.500,5» with 2 decimals). */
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
