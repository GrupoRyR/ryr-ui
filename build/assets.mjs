// Asset build: tokens + resources/css -> dist/ryr.css, resources/js -> dist/ryr.js (IIFE, global Ryr),
// resources/icons/* -> dist/ (as they are),
// then dist/manifest.json with a content hash per file (the ?id= of the package asset route).
import * as esbuild from 'esbuild';
import { createHash } from 'node:crypto';
import { copyFileSync, existsSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';
import { buildTokens } from './tokens.mjs';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const DIST = join(ROOT, 'dist');
const VERSION = JSON.parse(readFileSync(join(ROOT, 'package.json'), 'utf8')).version;
const CSS_ORDER = ['base.css', 'layout.css', 'components.css', 'fallbacks.css'];
const BUDGET = { 'ryr.css': 50 * 1024, 'ryr.js': 30 * 1024 }; // gzipped, marca-ryr rendimiento.md §1
const BANNER = `/*! ryr/ui ${VERSION} | Grupo RYR | marca-ryr 2.0 */`;

if (!existsSync(join(ROOT, 'build', '.cache', 'tokens.css'))) await buildTokens();

// ---------- CSS ----------
const css = [readFileSync(join(ROOT, 'build', '.cache', 'tokens.css'), 'utf8'), ...CSS_ORDER.map(f => readFileSync(join(ROOT, 'resources', 'css', f), 'utf8'))].join('\n');
const cssOut = await esbuild.transform(css, { loader: 'css', minify: true, legalComments: 'none' });
writeFileSync(join(DIST, 'ryr.css'), `${BANNER}\n${cssOut.code}`);

// ---------- JS ----------
const jsOut = await esbuild.build({
  entryPoints: [join(ROOT, 'resources', 'js', 'index.js')],
  bundle: true,
  format: 'iife',
  minify: true,
  target: ['es2020'],
  write: false,
  legalComments: 'none'
});
const js = jsOut.outputFiles[0].text.replace(/__RYR_VERSION__/g, VERSION);
writeFileSync(join(DIST, 'ryr.js'), `${BANNER}\n${js}`);

// ---------- icons: copied as they are (build/favicons.mjs renders the PNGs) ----------
const ICONS = join(ROOT, 'resources', 'icons');
const icons = readdirSync(ICONS).filter(f => /^[a-z0-9][a-z0-9-]*\.(svg|png)$/.test(f)).sort();
for (const f of icons) copyFileSync(join(ICONS, f), join(DIST, f));

// ---------- manifest ----------
const files = ['ryr.css', 'ryr.js', 'tokens.json', 'tailwind-theme.css', ...icons];
const manifest = { version: VERSION, files: {} };
const report = [];
for (const f of files) {
  const buf = readFileSync(join(DIST, f));
  const gz = gzipSync(buf, { level: 9 }).length;
  manifest.files[f] = { hash: createHash('sha256').update(buf).digest('hex').slice(0, 12), bytes: buf.length, gzip: gz };
  report.push(`${f.padEnd(20)} ${String(buf.length).padStart(7)} B  gzip ${String(gz).padStart(6)} B`);
  if (BUDGET[f] && gz > BUDGET[f]) {
    console.error(`${f} is ${gz} B gzipped, over the ${BUDGET[f]} B budget`);
    process.exitCode = 1;
  }
}
writeFileSync(join(DIST, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
console.log(report.join('\n'));
