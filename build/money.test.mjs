// Unit tests of the peso helpers behind <x-ryr::money-input> (resources/js/money.js).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
  caretAfter, cleanMoney, formatClean, formatTyped, hasMinus, normalizePasted, pasteText, significantBefore
} from '../resources/js/money.js';

// What the field does with a paste: normalise, then read as typed text.
const pasted = (text, decimals = 0) => cleanMoney(pasteText(text, decimals), decimals);

test('typing 1215500 shows thousands dots and sends the plain number', () => {
  assert.equal(formatTyped('1215500', 0), '1.215.500');
  assert.equal(cleanMoney('1.215.500', 0), '1215500');
  assert.equal(formatTyped('0001', 0), '1');
  assert.equal(formatTyped('', 0), '');
  assert.equal(cleanMoney('', 0), '');
});

test('pasting 1.215.500 or 1215500 gives 1215500', () => {
  assert.equal(pasted('1.215.500'), '1215500');
  assert.equal(pasted('1215500'), '1215500');
  assert.equal(pasted('$ 1.215.500'), '1215500');
  assert.equal(pasted('1,215,500'), '1215500');
});

test('an Excel or SAP figure with a dot decimal is read in its notation', () => {
  assert.equal(normalizePasted('1234567.50'), '1234567,50');
  assert.equal(pasted('1234567.50', 2), '1234567.50');
  assert.equal(Number(pasted('1234567.50', 2)), 1234567.5);
  assert.equal(formatTyped(normalizePasted('1234567.50'), 2), '1.234.567,50');
  assert.equal(pasted('1,234,567.5', 2), '1234567.5');
  assert.equal(pasted('1.234.567,5', 2), '1234567.5');
});

test('with 0 decimals a typed comma is ignored and a pasted fraction dropped', () => {
  assert.equal(formatTyped('1215500,', 0), '1.215.500');
  assert.equal(formatTyped('1.215.500,75', 0), '121.550.075'); // the comma is not a separator here
  assert.equal(cleanMoney('1.215.500,75', 0), '121550075');
  assert.equal(pasteText('1234567.50', 0), '1234567');
  assert.equal(pasted('1234567.50', 0), '1234567');
  assert.equal(pasted('1.215.500,75', 0), '1215500');
});

test('with 2 decimals the comma separates the cents and caps them at two', () => {
  assert.equal(formatTyped('1215500,5', 2), '1.215.500,5');
  assert.equal(formatTyped('1215500,567', 2), '1.215.500,56');
  assert.equal(formatTyped(',5', 2), '0,5');
  assert.equal(cleanMoney(',5', 2), '0.5');
  assert.equal(cleanMoney('1.215.500,50', 2), '1215500.50');
});

test('a clean server value is formatted without reading its dot as thousands', () => {
  assert.equal(formatClean('1215500.5', 2), '1.215.500,5');
  assert.equal(formatClean('1215500.50', 2), '1.215.500,50');
  assert.equal(formatClean('4000000', 0), '4.000.000');
  assert.equal(formatClean('1.215.500', 0), '1.215.500'); // old input typed without JS
  assert.equal(formatClean('', 0), '');
});

test('a server fraction longer than the field allows is rounded half up, never truncated', () => {
  assert.equal(formatClean('1215500.5', 0), '1.215.501');
  assert.equal(formatClean('1215500.49', 0), '1.215.500');
  assert.equal(formatClean('1215500.555', 2), '1.215.500,56');
  assert.equal(formatClean('999999.995', 2), '1.000.000,00');
  assert.equal(formatClean('0.5', 0), '1');
  assert.equal(formatClean('99999999999999999.5', 0), '100.000.000.000.000.000'); // no float on the way
  assert.equal(formatClean('1.215.500,75', 0), '1.215.501'); // old input written with a comma decimal
  assert.equal(cleanMoney(formatClean('1215500.5', 0), 0), '1215501');
});

test('the minus sign is detected so the field can refuse it', () => {
  assert.ok(hasMinus('-'));
  assert.ok(hasMinus('-1.000'));
  assert.ok(hasMinus('−1000'));
  assert.ok(!hasMinus('1.000'));
  assert.equal(cleanMoney('-1000', 0), '1000'); // never a negative even if a minus slips through
});

test('the caret stays after the same digit when the text is reformatted', () => {
  // «121550|0» typed as «1215500» with the caret before the last 0 -> after the 6th digit of «1.215.500».
  const before = significantBefore('1215500', 6);
  assert.equal(caretAfter(formatTyped('1215500', 0), before), 8);
  assert.equal(caretAfter('1.215.500', 0), 0);
  assert.equal(caretAfter('1.215.500', 99), 9);
});

test('with 0 decimals a comma typed in the middle or at the start never cuts the amount', () => {
  // «1.2|15.500» + «,» (the beforeinput guard was skipped, e.g. a key the browser did not report).
  assert.equal(formatTyped('1.2,15.500', 0), '1.215.500');
  assert.equal(cleanMoney('1.2,15.500', 0), '1215500');
  // «|1.215.500» + «,»: the field must not empty.
  assert.equal(formatTyped(',1.215.500', 0), '1.215.500');
  assert.equal(cleanMoney(',1.215.500', 0), '1215500');
});
