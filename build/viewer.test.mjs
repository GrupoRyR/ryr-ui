// Unit tests of the pure geometry behind <x-ryr::viewer> (resources/js/viewer-math.js).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { MAX_SCALE, MIN_SCALE, clampOffset, clampScale, fit, isZoomedIn, transformOf, turned, zoomAt } from '../resources/js/viewer-math.js';

const BOX = { w: 400, h: 300 };
const LANDSCAPE = { w: 800, h: 400 };
const TALL = { w: 200, h: 800 };

test('a quarter turn swaps width and height, a half turn does not', () => {
  assert.deepEqual(turned(LANDSCAPE, 0), { w: 800, h: 400 });
  assert.deepEqual(turned(LANDSCAPE, 90), { w: 400, h: 800 });
  assert.deepEqual(turned(LANDSCAPE, 180), { w: 800, h: 400 });
  assert.deepEqual(turned(LANDSCAPE, 270), { w: 400, h: 800 });
  assert.deepEqual(turned(LANDSCAPE, -90), { w: 400, h: 800 });
});

test('fit shows the whole file centred, also after a rotation', () => {
  assert.deepEqual(fit('fit', BOX, LANDSCAPE, 0), { s: 0.5, x: 0, y: 0 });
  assert.deepEqual(fit('fit', BOX, LANDSCAPE, 90), { s: 0.375, x: 0, y: 0 }); // 800 tall into 300
  assert.deepEqual(fit('fit', BOX, TALL, 0), { s: 0.375, x: 0, y: 0 });
});

test('fit width fills the width and starts at the top of the photo', () => {
  const v = fit('width', BOX, TALL, 0);
  assert.equal(v.s, 2);
  assert.equal(v.x, 0);
  assert.equal(v.y, (800 * 2 - 300) / 2, 'the top edge meets the top of the stage');
  assert.deepEqual(fit('width', BOX, LANDSCAPE, 0), { s: 0.5, x: 0, y: 0 }, 'a photo shorter than the stage stays centred');
});

test('scale stays between the limits', () => {
  assert.equal(clampScale(100), MAX_SCALE);
  assert.equal(clampScale(0), MIN_SCALE);
  assert.equal(clampScale(1.5), 1.5);
});

test('pan stops at the photo edge and a small photo stays centred', () => {
  const big = { r: 0, s: 1, x: 999, y: -999 };
  assert.deepEqual(clampOffset(big, BOX, LANDSCAPE), { x: 200, y: -50 });
  const small = { r: 0, s: 0.25, x: 40, y: 40 };
  assert.deepEqual(clampOffset(small, BOX, LANDSCAPE), { x: 0, y: 0 });
  const rotated = { r: 90, s: 1, x: 999, y: 999 };
  assert.deepEqual(clampOffset(rotated, BOX, LANDSCAPE), { x: 0, y: 250 }, 'limits follow the turned size');
});

test('zoom keeps the point under the cursor in place and becomes free', () => {
  const start = { r: 0, mode: 'fit', s: 1, x: 0, y: 0 };
  const v = zoomAt(start, 2, 100, 50, BOX, LANDSCAPE);
  assert.equal(v.s, 2);
  assert.equal(v.mode, 'free');
  assert.equal(v.r, 0);
  // The image point under (100, 50) was (100, 50) at scale 1; at scale 2 it stays there: x = 100 - 2 * 100.
  assert.deepEqual({ x: v.x, y: v.y }, { x: -100, y: -50 });
  const centred = zoomAt(start, 1.25, 0, 0, BOX, LANDSCAPE);
  assert.deepEqual({ s: centred.s, x: centred.x, y: centred.y }, { s: 1.25, x: 0, y: 0 });
  assert.equal(zoomAt(start, 1000, 0, 0, BOX, LANDSCAPE).s, MAX_SCALE);
});

test('double click knows whether the photo is zoomed in past the whole-file scale', () => {
  assert.equal(isZoomedIn({ r: 0, s: 0.5, x: 0, y: 0 }, BOX, LANDSCAPE), false);
  assert.equal(isZoomedIn({ r: 0, s: 0.52, x: 0, y: 0 }, BOX, LANDSCAPE), false, 'within 5 % counts as the whole file');
  assert.equal(isZoomedIn({ r: 0, s: 1, x: 0, y: 0 }, BOX, LANDSCAPE), true);
});

test('the transform carries centre, offset, rotation and scale (transform only, no layout)', () => {
  assert.equal(transformOf({ r: 90, s: 1.5, x: 10, y: -20 }), 'translate(-50%, -50%) translate(10px, -20px) rotate(90deg) scale(1.5)');
});
