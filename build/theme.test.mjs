// The anti-flash script @ryrStyles prints (AssetManager::ANTI_FLASH) restores the stored theme and «Transparencia»
// before the first paint. It runs here against a fake document and localStorage.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const php = readFileSync(join(ROOT, 'src', 'AssetManager.php'), 'utf8');
const SCRIPT = php.match(/ANTI_FLASH = "([^"]+)";/)[1];

function run(stored, attrs = {}) {
  const dataset = { ...attrs };
  const documentElement = { dataset, hasAttribute: name => name.startsWith('data-') && name.slice(5) in dataset };
  const localStorage = { getItem: k => (k in stored ? stored[k] : null) };
  new Function('document', 'localStorage', SCRIPT)({ documentElement }, localStorage);
  return dataset;
}

test('a stored theme is applied before the first paint', () => {
  assert.equal(run({ 'ryr:tema': 'dark' }).theme, 'dark');
  assert.equal(run({ 'ryr:tema': 'light' }).theme, 'light');
});

test('without a stored theme the page keeps following the operating system', () => {
  assert.equal(run({}).theme, undefined);
});

test('a theme the server printed wins over the stored one', () => {
  assert.equal(run({ 'ryr:tema': 'dark' }, { theme: 'light' }).theme, 'light');
});

test('the 1.9 key g-theme is read when there is no ryr:tema', () => {
  assert.equal(run({ 'g-theme': 'dark' }).theme, 'dark');
  assert.equal(run({ 'g-theme': 'dark', 'ryr:tema': 'light' }).theme, 'light');
});

test('anything but light or dark is ignored', () => {
  assert.equal(run({ 'ryr:tema': 'sepia' }).theme, undefined);
});

test('the «Transparencia» choice is still restored', () => {
  assert.equal(run({ 'ryr:transparencia': 'reducida' }).transparencia, 'reducida');
  assert.equal(run({}).transparencia, undefined);
});

test('blocked storage never throws', () => {
  const documentElement = { dataset: {}, hasAttribute: () => false };
  const localStorage = { getItem() { throw new Error('SecurityError'); } };
  assert.doesNotThrow(() => new Function('document', 'localStorage', SCRIPT)({ documentElement }, localStorage));
});
