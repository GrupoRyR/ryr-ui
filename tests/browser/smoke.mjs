// Browser smoke test: the kitchen sink (tests/browser/kitchen-sink.html, built dist/ files, no Laravel)
// in every brand x theme at 375 px and 1280 px. Fails on axe violations (serious or critical), horizontal
// scroll, console errors, or a broken interaction. Uses the installed Edge (channel msedge) unless
// RYR_BROWSER_CHANNEL says otherwise: npx playwright install is not needed.
import { chromium } from 'playwright';
import { AxeBuilder } from '@axe-core/playwright';
import { createServer } from 'node:http';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, extname, join, normalize, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..');
const OUT = join(ROOT, 'tests', 'browser', 'output');
const BRANDS = ['segurex', 'derivados', 'neutral'];
const THEMES = ['light', 'dark'];
const WIDTHS = [[375, 812], [1280, 800]];
const TYPES = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.json': 'application/json', '.svg': 'image/svg+xml' };

// Static server over http (not file://), limited to the repository.
const server = createServer((req, res) => {
  const path = normalize(join(ROOT, decodeURIComponent(new URL(req.url, 'http://x').pathname)));
  if (!path.startsWith(ROOT)) { res.writeHead(403).end(); return; }
  try {
    const body = readFileSync(path);
    res.writeHead(200, { 'Content-Type': TYPES[extname(path)] || 'application/octet-stream' }).end(body);
  } catch { res.writeHead(404).end(); }
});
await new Promise(r => server.listen(0, '127.0.0.1', r));
const base = `http://127.0.0.1:${server.address().port}/tests/browser/kitchen-sink.html`;

const browser = await chromium.launch({ channel: process.env.RYR_BROWSER_CHANNEL || 'msedge' });
const results = [];
let failed = false;

for (const brand of BRANDS) {
  for (const theme of THEMES) {
    for (const [width, height] of WIDTHS) {
      const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: 1 });
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', e => errors.push(e.message));
      page.on('console', m => { if (m.type() === 'error') errors.push(m.text()); });
      await page.goto(`${base}?brand=${brand}&theme=${theme}`, { waitUntil: 'networkidle' });
      await page.waitForFunction(() => window.Ryr && document.querySelector('[data-ryr-init]'));
      await page.waitForTimeout(400); // finite animations (dialog, indicator) settle

      const scroll = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      const axe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
      const serious = axe.violations.filter(v => ['serious', 'critical'].includes(v.impact));
      const checks = await page.evaluate(() => {
        const html = document.documentElement;
        const ok = {};
        ok.version = html.dataset.ryrUi === window.Ryr.version;
        ok.brand = getComputedStyle(html).getPropertyValue('--ryr-btn').trim() !== '';
        ok.errorSummaryFocused = document.activeElement?.classList.contains('ryr-error-summary') ?? false;
        ok.tableLabels = [...document.querySelectorAll('.ryr-table tbody td')].every(td => td.hasAttribute('data-label'));
        ok.indicator = parseFloat(document.querySelector('#seg-periodo .ryr-seg__ind').style.width) > 0;
        return ok;
      });
      // Interactions: segmented, toast with undo, dialog open and close, transparency switch.
      await page.click('#seg-periodo [data-value="mes"]');
      checks.segmented = await page.evaluate(() =>
        document.querySelector('#seg-periodo [data-value="mes"]').getAttribute('aria-pressed') === 'true' &&
        document.querySelector('#seg-periodo input[type="hidden"]').value === 'mes');
      await page.click('#lanzar-toast');
      checks.toast = await page.locator('.ryr-toast', { hasText: 'Pago aprobado' }).count() === 1 &&
        await page.locator('.ryr-toast [data-ryr-toast-action]').count() === 1;
      await page.click('#abrir-dialogo');
      checks.dialogOpen = await page.evaluate(() => document.getElementById('anular').open);
      await page.keyboard.press('Escape');
      await page.waitForTimeout(300);
      checks.dialogClosed = await page.evaluate(() => !document.getElementById('anular').open && document.activeElement?.id === 'abrir-dialogo');
      await page.evaluate(() => { const s = document.getElementById('ryr-transparencia'); s.click(); });
      checks.transparency = await page.evaluate(() => document.documentElement.dataset.transparencia === 'reducida' && localStorage.getItem('ryr:transparencia') === 'reducida');

      // Money input: typing formats and fills the hidden input, a minus is refused, a paste from Excel keeps its
      // decimal, and the over-max warning shows without marking the field invalid.
      checks.moneyStart = await page.evaluate(() => {
        const abono = document.getElementById('abono');
        const warn = document.getElementById('abono-warn');
        return !abono.hasAttribute('name') && abono.value === '4.000.000' &&
          abono.parentElement.querySelector('input[type="hidden"][name="abono"]')?.value === '4000000' &&
          warn.textContent.trim() === 'Supera el saldo abierto ($ 3.480.000).' && !!warn.querySelector('svg') &&
          abono.getAttribute('aria-invalid') !== 'true' && abono.validity.valid &&
          document.getElementById('centavos').value === '1.215.500,5';
      });
      await page.click('#monto');
      await page.keyboard.type('1215500');
      checks.moneyTyped = await page.evaluate(() => {
        const monto = document.getElementById('monto');
        return monto.value === '1.215.500' && !monto.hasAttribute('name') &&
          document.querySelector('#nueva input[type="hidden"][name="monto"]')?.value === '1215500';
      });
      // «1.215.5|00» + 9 -> «12.155.9|00»: the caret stays after the digit just typed.
      await page.keyboard.press('ArrowLeft');
      await page.keyboard.press('ArrowLeft');
      await page.keyboard.type('9');
      checks.moneyCaret = await page.evaluate(() => {
        const monto = document.getElementById('monto');
        return monto.value === '12.155.900' && monto.selectionStart === 8 &&
          document.querySelector('#nueva input[type="hidden"][name="monto"]').value === '12155900';
      });
      await page.keyboard.type('-');
      checks.moneyMinus = await page.evaluate(() =>
        document.getElementById('monto').value === '12.155.900' &&
        document.getElementById('monto-warn').textContent.includes('sin signo menos'));
      await page.keyboard.press('End');
      await page.keyboard.type(',');
      checks.moneyCommaIgnored = await page.evaluate(() =>
        document.getElementById('monto').value === '12.155.900' && document.getElementById('monto-warn').textContent === '');
      checks.moneyPaste =await page.evaluate(() => {
        const cents = document.getElementById('centavos');
        cents.focus();
        cents.select();
        const data = new DataTransfer();
        data.setData('text', '1234567.50');
        cents.dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true }));
        return cents.value === '1.234.567,50' && cents.parentElement.querySelector('input[type="hidden"]').value === '1234567.50';
      });
      checks.moneyMaxLive = await page.evaluate(() => {
        const wrap = document.getElementById('abono').closest('.ryr-money');
        wrap.dataset.max = '5000000';
        return new Promise(r => setTimeout(() => r(document.getElementById('abono-warn').textContent === ''), 50));
      });
      // With 0 decimals a comma typed mid-figure or at the start is dropped instead of cutting the amount.
      await page.evaluate(() => { const m = document.getElementById('monto'); m.focus(); m.setSelectionRange(4, 4); });
      await page.keyboard.type(',');
      await page.evaluate(() => document.getElementById('monto').setSelectionRange(0, 0));
      await page.keyboard.type(',');
      checks.moneyCommaMiddle = await page.evaluate(() =>
        document.getElementById('monto').value === '12.155.900' &&
        document.querySelector('#nueva input[type="hidden"][name="monto"]').value === '12155900');
      // With decimals a second separator before the existing comma is dropped (never moves digits to the cents).
      await page.evaluate(() => { const c = document.getElementById('centavos'); c.focus(); c.setSelectionRange(1, 1); });
      await page.keyboard.type(',');
      await page.keyboard.type('.');
      checks.moneySecondComma = await page.evaluate(() => document.getElementById('centavos').value === '1.234.567,50');
      // A dropped text with a minus is refused like a typed one.
      checks.moneyDropMinus = await page.evaluate(() => {
        const monto = document.getElementById('monto');
        const data = new DataTransfer();
        data.setData('text', '-5');
        const ev = new InputEvent('beforeinput', { inputType: 'insertFromDrop', dataTransfer: data, bubbles: true, cancelable: true });
        monto.dispatchEvent(ev);
        return ev.defaultPrevented && document.getElementById('monto-warn').textContent.includes('sin signo menos');
      });
      // Out of the page the data-max observer is released; update() from createAll attaches it again.
      checks.moneyRelease = await page.evaluate(async () => {
        const tick = () => new Promise(r => setTimeout(r, 30));
        const wrap = document.getElementById('abono').closest('.ryr-money');
        const warn = () => document.getElementById('abono-warn').textContent;
        const parent = wrap.parentElement;
        const next = wrap.nextSibling;
        wrap.remove();
        wrap.dataset.max = '1';
        await tick();
        parent.insertBefore(wrap, next);
        wrap.dataset.max = '100';
        await tick();
        const released = warn() === '';
        window.Ryr.createAll(parent);
        wrap.dataset.max = '5000000';
        await tick();
        const cleared = warn() === '';
        wrap.dataset.max = '100';
        await tick();
        return released && cleared && warn().includes('Supera el saldo abierto ($ 100)');
      });

      const failedChecks =Object.entries(checks).filter(([, v]) => !v).map(([k]) => k);
      const row = {
        brand, theme, width,
        axe: serious.map(v => `${v.id} (${v.impact}): ${v.nodes.length} node(s) ${v.nodes.slice(0, 3).map(n => n.target.join(' ')).join(' | ')}`),
        incomplete: axe.incomplete.filter(v => ['serious', 'critical'].includes(v.impact)).map(v => v.id),
        horizontalScroll: scroll,
        consoleErrors: errors,
        failedChecks
      };
      if (row.axe.length || scroll > 0 || errors.length || failedChecks.length) failed = true;
      results.push(row);
      mkdirSync(OUT, { recursive: true });
      await page.screenshot({ path: join(OUT, `${brand}-${theme}-${width}.png`), fullPage: true });
      await context.close();
    }
  }
}

await browser.close();
server.close();
mkdirSync(OUT, { recursive: true });
writeFileSync(join(OUT, 'results.json'), JSON.stringify(results, null, 2));
for (const r of results) {
  const status = r.axe.length || r.horizontalScroll > 0 || r.consoleErrors.length || r.failedChecks.length ? 'FAIL' : 'ok  ';
  console.log(`${status} ${r.brand.padEnd(9)} ${r.theme.padEnd(5)} ${String(r.width).padStart(4)} px  axe serious/critical: ${r.axe.length}  h-scroll: ${r.horizontalScroll}px  console errors: ${r.consoleErrors.length}  checks failed: ${r.failedChecks.join(', ') || 'none'}`);
  for (const a of r.axe) console.log(`       axe ${a}`);
  for (const e of r.consoleErrors) console.log(`       console ${e}`);
}
process.exitCode = failed ? 1 : 0;
