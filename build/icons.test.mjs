// The app tab icons ship in dist/ and in the manifest (the whitelist of the package asset route).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const manifest = JSON.parse(readFileSync(join(ROOT, 'dist', 'manifest.json'), 'utf8'));

for (const file of ['favicon-sgx-gastos.svg', 'favicon-sgx-gastos-180.png']) {
  test(`the manifest lists ${file} with the hash and size of the dist copy`, () => {
    const entry = manifest.files[file];
    assert.ok(entry, `${file} is missing from dist/manifest.json`);
    const dist = readFileSync(join(ROOT, 'dist', file));
    assert.deepEqual(dist, readFileSync(join(ROOT, 'resources', 'icons', file)), 'dist copy equals the source');
    assert.equal(entry.hash, createHash('sha256').update(dist).digest('hex').slice(0, 12));
    assert.equal(entry.bytes, dist.length);
  });
}

test('the apple-touch-icon PNG is 180 x 180', () => {
  const png = readFileSync(join(ROOT, 'resources', 'icons', 'favicon-sgx-gastos-180.png'));
  assert.equal(png.subarray(1, 4).toString(), 'PNG');
  assert.deepEqual([png.readUInt32BE(16), png.readUInt32BE(20)], [180, 180]);
});

test('the SVG icon has no script, event handler or external reference', () => {
  const svg = readFileSync(join(ROOT, 'resources', 'icons', 'favicon-sgx-gastos.svg'), 'utf8');
  assert.doesNotMatch(svg, /<script|\son\w+\s*=|href\s*=|<foreignObject|url\(/i);
  assert.match(svg, /<title[^>]*>SGX Gastos<\/title>/);
});
