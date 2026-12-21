// Build-time contrast test (marca-ryr tokens.md §6): every semantic pair on solid colours, per brand x theme.
// Text >= 4.5:1, non-text (icons, field edges, focus, selected fills) >= 3:1. Translucent backgrounds are
// flattened over the theme's solid surface (what the page shows with «Transparencia» off). Pairs over real
// glass and photos are measured through the filter by hand (README «Contraste a través del vidrio»).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const DIST = join(dirname(fileURLToPath(import.meta.url)), '..', 'dist');
const tokens = JSON.parse(readFileSync(join(DIST, 'tokens.json'), 'utf8'));

// ---------- colour maths ----------
export function parse(v) {
  if (typeof v !== 'string') throw new Error(`not a colour: ${JSON.stringify(v)}`);
  let m = v.match(/^#([0-9a-f]{6})$/i);
  if (m) return [0, 2, 4].map(i => parseInt(m[1].slice(i, i + 2), 16)).concat(1);
  m = v.match(/^rgb\(\s*([\d.]+)\s+([\d.]+)\s+([\d.]+)(?:\s*\/\s*([\d.]+))?\s*\)$/);
  if (m) return [+m[1], +m[2], +m[3], m[4] === undefined ? 1 : +m[4]];
  throw new Error(`unparsed colour: ${v}`);
}
export const over = (top, bottom) => { const a = top[3]; return [0, 1, 2].map(i => top[i] * a + bottom[i] * (1 - a)).concat(1); };
const lin = c => { c /= 255; return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; };
const unlin = c => 255 * (c <= 0.0031308 ? 12.92 * c : 1.055 * c ** (1 / 2.4) - 0.055);
export const luminance = ([r, g, b]) => 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
export const ratio = (a, b) => { const [x, y] = [luminance(a), luminance(b)].sort((p, q) => q - p); return (x + 0.05) / (y + 0.05); };
// color-mix(in oklab, c, black p) for the darker end of the primary gradient.
function toOklab([r, g, b]) {
  const [R, G, B] = [r, g, b].map(lin);
  const l = Math.cbrt(0.4122214708 * R + 0.5363325363 * G + 0.0514459929 * B);
  const m = Math.cbrt(0.2119034982 * R + 0.6806995451 * G + 0.1073969566 * B);
  const s = Math.cbrt(0.0883024619 * R + 0.2817188376 * G + 0.6299787005 * B);
  return [0.2104542553 * l + 0.793617785 * m - 0.0040720468 * s, 1.9779984951 * l - 2.428592205 * m + 0.4505937099 * s, 0.0259040371 * l + 0.7827717662 * m - 0.808675766 * s];
}
function fromOklab([L, a, b]) {
  const l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3, m = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3, s = (L - 0.0894841775 * a - 1.291485548 * b) ** 3;
  return [4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s, -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s, -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s].map(c => Math.min(255, Math.max(0, unlin(c)))).concat(1);
}
export const mixBlack = (c, p) => { const [L, a, b] = toOklab(c); return fromOklab([L * (1 - p), a * (1 - p), b * (1 - p)]); };

// ---------- pairs ----------
const TEXT = 4.5, UI = 3;
function pairs(t) {
  const c = name => parse(t[`--ryr-${name}`].value);
  const solid = c('surface-solid');
  const backing = over(c('backing'), solid);
  const field = over(c('field-bg'), backing);
  const pill = name => over(c(`${name}-bg`), backing);
  const btn = c('btn'), btnLow = mixBlack(btn, 0.14);
  const list = [];
  const add = (fg, bg, min, label) => list.push({ fg, bg, min, label });
  for (const ink of ['ink', 'ink-2', 'accent-ink', 'ok', 'warn', 'crit', 'info']) {
    add(c(ink), solid, TEXT, `${ink} on surface-solid`);
    add(c(ink), backing, TEXT, `${ink} on backing`);
  }
  add(c('ink'), field, TEXT, 'ink on field-bg');
  add(c('ink-2'), field, TEXT, 'ink-2 (hint, placeholder) on field-bg');
  for (const s of ['ok', 'warn', 'crit', 'info']) add(c(s), pill(s), TEXT, `${s} on ${s}-bg (status pill)`);
  for (const s of ['ok', 'warn', 'crit', 'info']) add(c('ink'), pill(s), TEXT, `ink on ${s}-bg (alert)`);
  add(c('accent-ink'), over(c('accent-tint'), backing), TEXT, 'accent-ink on accent-tint (active chip)');
  add(c('ink'), over(c('accent-tint'), backing), TEXT, 'ink on accent-tint (selected row)');
  add(c('btn-fg'), btn, TEXT, 'btn-fg on btn (primary button, selected pill, top)');
  add(c('btn-fg'), btnLow, TEXT, 'btn-fg on btn darkened 14 % (bottom of the gradient)');
  add(c('ink-inverse'), c('ink'), TEXT, 'ink-inverse on ink (tooltip)');
  add(c('ctrl-ink-2'), solid, TEXT, 'ctrl-ink-2 on surface-solid (controls, «Transparencia» off)');
  add(c('ink'), solid, TEXT, 'ink on surface-solid (controls, «Transparencia» off)');
  // Non-text.
  add(over(c('field-edge'), backing), backing, UI, 'field-edge on backing');
  add(c('focus'), backing, UI, 'focus ring on backing');
  add(c('ink-3'), backing, UI, 'ink-3 (icons) on backing');
  add(c('field-focus-border'), backing, UI, 'field focus border on backing');
  add(c('toast-ok'), solid, UI, 'toast-ok icon on surface-solid');
  for (const s of ['ok', 'warn', 'crit']) add(c(s), backing, UI, `${s} icon on backing`);
  return list;
}

for (const [combo, t] of Object.entries(tokens.themes)) {
  test(`contrast ${combo}`, () => {
    const failures = [];
    for (const p of pairs(t)) {
      const r = ratio(p.fg, p.bg);
      if (r < p.min) failures.push(`${p.label}: ${r.toFixed(2)}:1 < ${p.min}:1`);
    }
    assert.deepEqual(failures, [], `${combo} has pairs under the threshold`);
  });
}

// ---------- company switch (2.2.0): the marks sit on a white disc in every brand and theme ----------
// The Neutral «Todas» glyph is gray.700 on that disc (non-text, >= 3:1); dark theme uses the disc at 94 % over the
// darkest selected pill or top bar, so the glyph is checked against both whites.
test('company switch: the «Todas» glyph keeps 3:1 on its white disc', () => {
  const glyph = parse(tokens.primitive['--ryr-color-gray-700']);
  const white = [255, 255, 255, 1];
  const darkDisc = over([255, 255, 255, 0.94], [0, 0, 0, 1]);
  assert.ok(ratio(glyph, white) >= UI, `on white: ${ratio(glyph, white).toFixed(2)}:1`);
  assert.ok(ratio(glyph, darkDisc) >= UI, `on the dark-theme disc: ${ratio(glyph, darkDisc).toFixed(2)}:1`);
});

// ---------- worst backgrounds measured through the glass ----------
// SGX Gastos measured ryr/ui 2.1.1 through the real filter (docs/verificacion-marca-2.md, 2026-12-17: Chromium,
// WebKit without the lens, «Transparencia» off). From each measured ratio and the 2.1.1 colour we solve the
// grey the pixel next to it must have had, then check the current tokens against that same pixel.
const grey = l => { let lo = 0, hi = 255; for (let i = 0; i < 50; i++) { const m = (lo + hi) / 2; if (luminance([m, m, m]) < l) lo = m; else hi = m; } return [lo, lo, lo, 1]; };
// The pixel that gave `measured` against `fg`: lighter than fg in light theme, darker in dark theme.
export const impliedBackground = (fg, measured, lighter) => grey(lighter
  ? measured * (luminance(fg) + 0.05) - 0.05
  : (luminance(fg) + 0.05) / measured - 0.05);
const MEASURED = {
  light: { fieldEdge: { was: 'rgb(23 25 28 / 0.48)', ratios: [2.04, 1.70, 2.20] }, ok: { was: '#186237', ratios: [4.41] } },
  dark: { fieldEdge: { was: 'rgb(242 242 239 / 0.4)', ratios: [2.64, 2.22, 2.20] }, ok: { was: '#5BC48A', ratios: [5.33] } },
};
export function measuredPairs(t, theme) {
  const c = name => parse(t[`--ryr-${name}`].value);
  const m = MEASURED[theme], light = theme === 'light';
  // The field border is drawn over the field's own background (background-clip: border-box).
  const field = over(c('field-bg'), over(c('backing'), c('surface-solid')));
  const list = [];
  for (const r of m.fieldEdge.ratios) {
    const was = over(parse(m.fieldEdge.was), field);
    const bg = impliedBackground(was, r, light);
    list.push({ label: `field-edge where 2.1.1 measured ${r}:1`, before: ratio(was, bg), after: ratio(over(c('field-edge'), field), bg), min: UI });
  }
  for (const r of m.ok.ratios) {
    const was = parse(m.ok.was);
    const bg = impliedBackground(was, r, light);
    list.push({ label: `ok text (status pill) where 2.1.1 measured ${r}:1`, before: ratio(was, bg), after: ratio(c('ok'), bg), min: light ? 4.8 : TEXT });
  }
  return list;
}

for (const [combo, t] of Object.entries(tokens.themes)) {
  test(`contrast ${combo} on the worst backgrounds measured through the glass`, () => {
    const failures = measuredPairs(t, combo.endsWith('/dark') ? 'dark' : 'light')
      .filter(p => p.after < p.min).map(p => `${p.label}: ${p.after.toFixed(2)}:1 < ${p.min}:1`);
    assert.deepEqual(failures, []);
  });
}

// SGX Gastos re-measured 2.1.2 (2026-12-17): in light theme the 1.5 px edge (ink at .72) rendered as rgb(149) on a
// backing of rgb(236 236 235), 2.51-2.77:1. Browsers paint 1.5 px as one device pixel at 1x, and a field on a
// fractional position spreads it over two pixels at about half strength, whatever its colour. Since 2.1.3 the edge is
// 2 px (one pixel always fully covered, so the token colour is what shows) and opaque in light theme.
const LIGHT_FIELD_SURROUNDINGS = { 'rgb(236 236 235), SGX 2.1.2 backing': parse('rgb(236 236 235)'), '#FFFFFF': parse('#FFFFFF') };
for (const [combo, t] of Object.entries(tokens.themes).filter(([k]) => k.endsWith('/light'))) {
  test(`${combo}: the opaque field edge reaches 3.3:1 against the lightest field surroundings`, () => {
    const edge = parse(t['--ryr-field-edge'].value);
    assert.equal(edge[3], 1, 'light field edge is opaque');
    for (const [name, bg] of Object.entries(LIGHT_FIELD_SURROUNDINGS)) assert.ok(ratio(edge, bg) >= 3.3, `${ratio(edge, bg).toFixed(2)}:1 on ${name}`);
  });
}

test('the field edge is at least 2 px, so one device pixel is always fully covered', () => {
  for (const [combo, t] of Object.entries(tokens.themes)) assert.ok(parseFloat(t['--ryr-field-edge-width'].value) >= 2, combo);
});

test('regression: the 2.1.2 field edge SGX measured in WebKit fails 3:1', () => {
  assert.ok(Math.abs(ratio(parse('rgb(149 149 149)'), parse('rgb(236 236 235)')) - 2.53) < 0.02);
  assert.ok(ratio(parse('rgb(149 149 149)'), parse('rgb(236 236 235)')) < UI);
});

// The phone tab bar floats over page content that scrolls beneath it, and its labels (ctrl-ink-2) sit on its glass.
// Without the lens (WebKit, every touch screen) the blur is too light to hide a black line or a white photo under a
// label, so the glass alone has to hold 4.5:1 over the worst content: black under a light bar, white under a dark
// one. White counts as pure white: WebKit does not dim it with the filter's brightness(.90) the way Chromium does
// (2.1.3 over a white block: 2.54:1 WebKit, 3.00:1 Chromium). SGX Gastos measured 4.06 (light) and 2.76 (dark) in
// WebKit on 2.1.3.
for (const [combo, t] of Object.entries(tokens.themes)) {
  test(`${combo}: tab bar labels keep 4.5:1 over the worst content beneath the glass`, () => {
    const c = name => parse(t[`--ryr-${name}`].value);
    const dark = combo.endsWith('/dark');
    const beneath = dark ? [255, 255, 255, 1] : [0, 0, 0, 1];
    const r = ratio(c('ctrl-ink-2'), over(c('tabbar-bg'), beneath));
    assert.ok(r >= TEXT, `ctrl-ink-2 on tabbar-bg over ${dark ? 'white' : 'black'}: ${r.toFixed(2)}:1`);
  });
}

test('regression: the 2.1.3 tab bar glass fails over the worst content', () => {
  assert.ok(ratio(parse('#303237'), over(parse('rgb(255 255 255 / 0.52)'), [0, 0, 0, 1])) < TEXT);
  assert.ok(ratio(parse('#D6D8DC'), over(parse('rgb(34 35 40 / 0.55)'), [255, 255, 255, 1])) < TEXT);
});

test('the implied background reproduces the measured ratio', () => {
  const fg = parse('#186237');
  assert.ok(Math.abs(ratio(fg, impliedBackground(fg, 4.41, true)) - 4.41) < 0.01);
  const light = parse('#F2F2EF');
  assert.ok(Math.abs(ratio(light, impliedBackground(light, 2.22, false)) - 2.22) < 0.01);
});

test('every combination has the same token names', () => {
  const names = Object.values(tokens.themes).map(t => Object.keys(t).sort().join());
  assert.equal(new Set(names).size, 1);
});

test('semantic and component tiers hold no opaque literal colour', () => {
  // An opaque colour (a brand hex) lives only in tokens/primitive; the other tiers reference it.
  // Alpha colours (washes, tints, glass) are allowed: they are recipes, not palette entries.
  const ROOT = join(DIST, '..', 'tokens');
  const files = readdirSync(ROOT, { recursive: true }).filter(f => /^(semantic|component)[\\/].+\.json$/.test(f));
  const found = [];
  const walk = (node, path, file) => {
    if (node && typeof node === 'object' && '$value' in node) {
      const v = node.$value;
      if (v && typeof v === 'object' && !Array.isArray(v) && v.colorSpace && (v.alpha ?? 1) === 1) found.push(`${file}: ${path}`);
      return;
    }
    for (const [k, child] of Object.entries(node ?? {})) if (!k.startsWith('$')) walk(child, path ? `${path}.${k}` : k, file);
  };
  for (const f of files) walk(JSON.parse(readFileSync(join(ROOT, f), 'utf8')), '', f);
  assert.ok(files.length > 0);
  assert.deepEqual(found, []);
});

test('the checker flags the known failing pairs of the standard', () => {
  // tokens.md: white on #F26522 is 3:1 and #0B5FA5 on a dark surface fails; white on #C6531C is 4.51:1.
  assert.ok(ratio(parse('#FFFFFF'), parse('#F26522')) < 4.5);
  assert.ok(ratio(parse('#0B5FA5'), parse('#1E1F23')) < 3);
  assert.ok(Math.abs(ratio(parse('#FFFFFF'), parse('#C6531C')) - 4.51) < 0.01);
});
