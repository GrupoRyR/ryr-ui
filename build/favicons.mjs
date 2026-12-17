// Renders each resources/icons/favicon-*.svg into the 180 x 180 PNG of its apple-touch-icon
// (resources/icons/favicon-*-180.png) with the installed Edge, as tests/browser/smoke.mjs does.
// Run after an icon changes: node build/favicons.mjs. The PNGs are committed; npm run build only copies them.
import { chromium } from 'playwright';
import { readdirSync, readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const ICONS = join(resolve(dirname(fileURLToPath(import.meta.url)), '..'), 'resources', 'icons');
const SIZE = 180;

const browser = await chromium.launch({ channel: process.env.RYR_BROWSER_CHANNEL || 'msedge' });
const page = await browser.newPage({ viewport: { width: SIZE, height: SIZE }, deviceScaleFactor: 1 });
for (const svg of readdirSync(ICONS).filter(f => /^favicon-[a-z0-9-]+\.svg$/.test(f))) {
  const data = readFileSync(join(ICONS, svg)).toString('base64');
  await page.setContent(`<!DOCTYPE html><style>html,body{margin:0;background:transparent}img{display:block}</style><img width="${SIZE}" height="${SIZE}" alt="" src="data:image/svg+xml;base64,${data}">`);
  await page.locator('img').evaluate(img => img.decode());
  const png = svg.replace(/\.svg$/, `-${SIZE}.png`);
  await page.screenshot({ path: join(ICONS, png), omitBackground: true, clip: { x: 0, y: 0, width: SIZE, height: SIZE } });
  console.log(`${png} ${SIZE} x ${SIZE}`);
}
await browser.close();
