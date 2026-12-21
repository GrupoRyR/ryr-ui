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
const TYPES = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.json': 'application/json', '.svg': 'image/svg+xml', '.png': 'image/png', '.pdf': 'application/pdf' };
const AXE_TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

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

// Phone tab bar over page content (2.1.4). A block of the worst content sits under the bar: black in light theme,
// white in dark. (1) The labels, hidden, must keep 4.5:1 against every pixel of the glass behind them (2.1.3: 4.06
// light and 2.76 dark in WebKit). (2) The bar casts no shadow on the strip between it and the screen edge: that
// strip, over a plain page-coloured block, is the same with the bar shown and hidden (2.1.3: 3.40:1 text there).
async function tabbarOverContent(page, theme) {
  const shotPixels = async clip => page.evaluate(async b64 => {
    const img = new Image(); img.src = 'data:image/png;base64,' + b64; await img.decode();
    const c = document.createElement('canvas'); c.width = img.width; c.height = img.height;
    const g = c.getContext('2d'); g.drawImage(img, 0, 0);
    return { w: img.width, h: img.height, d: Array.from(g.getImageData(0, 0, img.width, img.height).data) };
  }, (await page.screenshot({ clip })).toString('base64'));
  const block = async background => page.evaluate(bg => {
    document.getElementById('smoke-under-bar')?.remove();
    document.body.insertAdjacentHTML('beforeend', `<div id="smoke-under-bar" style="position:fixed;left:0;right:0;bottom:0;height:160px;z-index:44;background:${bg}"></div>`);
    const s = document.createElement('style'); s.id = 'smoke-no-motion'; s.textContent = '*{transition:none!important;animation:none!important}';
    if (!document.getElementById('smoke-no-motion')) document.head.append(s);
  }, background);
  const lin = c => { c /= 255; return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; };
  const L = (r, g, b) => 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
  const out = {};

  await block(theme === 'dark' ? '#FFFFFF' : '#000000');
  const labels = await page.evaluate(() => [...document.querySelectorAll('.ryr-tabbar .ryr-seg__opt:not([aria-current])')].map(o => {
    const r = o.querySelector('span').getBoundingClientRect();
    const fg = getComputedStyle(o).color.match(/[\d.]+/g).map(Number);
    o.style.color = 'transparent';
    return { x: Math.floor(r.left), y: Math.floor(r.top), w: Math.ceil(r.width), h: Math.ceil(r.height), fg };
  }));
  let worst = Infinity;
  for (const l of labels) {
    const fg = l.fg;
    const img = await shotPixels({ x: l.x, y: l.y, width: l.w, height: l.h });
    for (let i = 0; i < img.d.length; i += 4) {
      const a = L(fg[0], fg[1], fg[2]), b = L(img.d[i], img.d[i + 1], img.d[i + 2]);
      worst = Math.min(worst, (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05));
    }
  }
  await page.evaluate(() => document.querySelectorAll('.ryr-tabbar .ryr-seg__opt').forEach(o => { o.style.color = ''; }));
  out.tabbarLabelsOverWorstContent = labels.length > 0 && worst >= 4.5;

  await block(theme === 'dark' ? '#1E1F23' : '#F6F6F4');
  const bar = await page.evaluate(() => { const r = document.querySelector('.ryr-tabbar').getBoundingClientRect(); return { x: Math.max(0, Math.floor(r.left) - 16), y: Math.ceil(r.bottom), w: Math.ceil(r.width) + 32, h: Math.max(1, Math.floor(innerHeight - r.bottom)) }; });
  const shown = await shotPixels({ x: bar.x, y: bar.y, width: bar.w, height: bar.h });
  await page.evaluate(() => { document.querySelector('.ryr-tabbar').style.visibility = 'hidden'; });
  const hidden = await shotPixels({ x: bar.x, y: bar.y, width: bar.w, height: bar.h });
  await page.evaluate(() => { document.querySelector('.ryr-tabbar').style.visibility = ''; document.getElementById('smoke-under-bar').remove(); });
  let shift = 1;
  for (let i = 0; i < shown.d.length; i += 4) {
    const a = L(shown.d[i], shown.d[i + 1], shown.d[i + 2]), b = L(hidden.d[i], hidden.d[i + 1], hidden.d[i + 2]);
    shift = Math.max(shift, (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05));
  }
  out.tabbarNoShadowOnStrip = shift < 1.02;
  return out;
}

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
      const axe = await new AxeBuilder({ page }).withTags(AXE_TAGS).analyze();
      const serious = axe.violations.filter(v => ['serious', 'critical'].includes(v.impact));
      const checks = await page.evaluate(() => {
        const html = document.documentElement;
        const ok = {};
        ok.version = html.dataset.ryrUi === window.Ryr.version;
        ok.brand = getComputedStyle(html).getPropertyValue('--ryr-btn').trim() !== '';
        ok.errorSummaryFocused = document.activeElement?.classList.contains('ryr-error-summary') ?? false;
        ok.tableLabels = [...document.querySelectorAll('.ryr-table tbody td')].every(td => td.hasAttribute('data-label'));
        ok.indicator = parseFloat(document.querySelector('#seg-periodo .ryr-seg__ind').style.width) > 0;
        // Field edge (2.1.3): 2 px, so one device pixel stays fully covered on a fractional position; opaque in light.
        ok.fieldEdge = [...document.querySelectorAll('.ryr-input, .ryr-upload__zone')].every(el => getComputedStyle(el).borderLeftWidth === '2px') &&
          (html.dataset.theme !== 'light' || !getComputedStyle(document.querySelector('.ryr-input')).borderLeftColor.startsWith('rgba'));
        return ok;
      });
      // Phone tab bar: fixed to the bottom of the viewport (it lost to `.ryr-ctrl { position: relative }` in 2.1.0
      // and scrolled away at the end of the page); hidden on desktop.
      checks.tabbar = await page.evaluate(phone => {
        const bar = document.querySelector('.ryr-tabbar');
        const style = getComputedStyle(bar);
        if (!phone) return style.display === 'none';
        window.scrollTo(0, 0);
        const rect = bar.getBoundingClientRect();
        const ok = style.position === 'fixed' && rect.bottom <= innerHeight && rect.bottom > innerHeight - 120 && rect.height > 0;
        window.scrollTo(0, 0);
        return ok;
      }, width < 700);
      if (width < 700) Object.assign(checks, await tabbarOverContent(page, theme));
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

      // Bulk progress. The server render (the raw HTML, before any script) already has the figures and the retry
      // form; the script writes the same text from data-run; hidden views stay silent; milestones only, once each.
      Object.assign(checks, await page.evaluate(async () => {
        const raw = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html');
        const at = (root, sel) => root.querySelector(sel);
        const txt = (root, sel) => at(root, sel)?.textContent.trim();
        const squash = node => node.textContent.replace(/\s+/g, '');
        const sv = at(raw, '#envio-vivo');
        const form = at(sv, 'form.ryr-bulk__retry');
        const ok = {};
        ok.bulkServer = txt(sv, '.ryr-bulk__done') === '84' && txt(sv, '.ryr-bulk__to-send') === '104' && txt(sv, '.ryr-bulk__left') === 'Faltan 20' &&
          at(sv, '.ryr-bulk__bar > span').getAttribute('style') === 'transform: scaleX(0.8077)' &&
          [...sv.querySelectorAll('.ryr-bulk__n')].map(n => n.textContent).join() === '19,1,78,3,3,14,18' &&
          sv.querySelectorAll('.ryr-bulk__list > li').length === 6 && txt(sv, '.ryr-bulk__live') === '';
        ok.bulkRetryForm = form?.method === 'post' && !form.hidden && !!at(form, 'input[type="hidden"][name="_token"]') &&
          txt(form, '.ryr-bulk__retry-label') === 'Reintentar fallidos (3)' && at(raw, '#envio-oculto form.ryr-bulk__retry').hidden;
        const el = document.getElementById('envio-oculto');
        ok.bulkSameText = squash(el) === squash(at(raw, '#envio-oculto'));
        const bp = window.Ryr.instance(el, 'bulk-progress');
        const live = at(el, '.ryr-bulk__live');
        const events = [];
        el.addEventListener('ryr-bulk-progress-change', e => events.push(e.detail.milestone));
        const settle = () => new Promise(r => setTimeout(r, 120));
        const sending = await (await fetch('fixtures/bulk-run-sending.json')).json();
        bp.update(sending);
        await settle();
        const retry = at(el, 'form.ryr-bulk__retry');
        ok.bulkHiddenSilent = live.textContent === '' && events.length === 1 && txt(el, '.ryr-bulk__done') === '84' &&
          !retry.hidden && txt(retry, '.ryr-bulk__retry-label') === 'Reintentar fallidos (3)' &&
          txt(el, '.ryr-bulk__meta') === txt(sv, '.ryr-bulk__meta') && txt(el, '.ryr-bulk__notice-text') === txt(sv, '.ryr-bulk__notice-text');
        document.getElementById('envio-oculto-wrap').hidden = false;
        bp.update({ ...sending, counts: { ...sending.counts, pending: 18, sent: 79 } });
        await settle();
        ok.bulkNoPerRow = live.textContent === '' && txt(el, '.ryr-bulk__done') === '85';
        const finished = await (await fetch('fixtures/bulk-run-finished.json')).json();
        bp.update({ ...finished, status: 'sending', finished_at: null, retries: 1, counts: { ...finished.counts, pending: 3, failed: 0 }, failures: finished.failures.filter(f => f.kind === 'bounced') });
        await settle();
        ok.bulkRetryMilestone = live.textContent === 'Reintentando 3 correos fallidos.' && retry.hidden && el.querySelectorAll('.ryr-bulk__list > li').length === 3;
        live.textContent = '';
        window.Ryr.createAll(el.parentElement); // a Livewire-style re-sync from data-run: no second announcement
        await settle();
        ok.bulkResync = live.textContent === '' && events.length === 3;
        document.getElementById('envio-oculto-wrap').hidden = true;
        window.__bulkNoReload = true;
        return ok;
      }));
      // The visible run polls fixtures/bulk-run-finished.json (every 2 s, only on screen), finishes and stops.
      let polls = 0;
      page.on('request', r => { if (r.url().includes('bulk-run-finished.json') && r.resourceType() === 'fetch') polls++; });
      await page.locator('#envio-vivo').scrollIntoViewIfNeeded();
      checks.bulkPoll = await page.waitForFunction(() => document.querySelector('#envio-vivo .ryr-bulk__left').textContent === 'No falta ninguno', null, { timeout: 10000 })
        .then(() => page.waitForTimeout(150))
        .then(() => page.evaluate(() => {
          const el = document.getElementById('envio-vivo');
          const txt = sel => el.querySelector(sel).textContent.trim();
          return window.__bulkNoReload === true && txt('.ryr-bulk__done') === '104' && txt('[data-count="sent"] .ryr-bulk__n') === '98' &&
            el.querySelector('.ryr-bulk__bar > span').style.transform === 'scaleX(1)' &&
            !el.querySelector('[data-state="finished-failed"]').hidden && el.querySelector('[data-state="sending"]').hidden &&
            txt('.ryr-bulk__notice-text') === 'Laura Gómez empezó este envío a las 5:00 p. m. y terminó a las 5:04 p. m.' &&
            txt('.ryr-bulk__live') === 'Terminó el envío: 98 enviados, 3 rebotados y 3 fallidos.';
        }))
        .catch(() => false);
      const pollsAtFinish = polls;
      await page.waitForTimeout(2500);
      checks.bulkPollStops = pollsAtFinish >= 1 && polls === pollsAtFinish;
      // A finished run releases its observer and visibilitychange listener; an open state pushed later attaches them
      // again and polling resumes until the run is finished once more.
      const vivo = fn => page.evaluate(fn);
      checks.bulkReleased = await vivo(() => window.Ryr.instance(document.getElementById('envio-vivo'), 'bulk-progress').polling === false);
      // Two milestones within 50 ms: only the last one reaches the live region.
      checks.bulkSayLastWins = await vivo(async () => {
        const el = document.getElementById('envio-vivo');
        const bp = window.Ryr.instance(el, 'bulk-progress');
        const live = el.querySelector('.ryr-bulk__live');
        const said = [];
        const mo = new MutationObserver(() => { if (live.textContent) said.push(live.textContent); });
        mo.observe(live, { childList: true, characterData: true, subtree: true });
        const finished = bp.run;
        bp.update({ ...finished, status: 'scheduled', finished_at: null });
        bp.update({ ...finished, status: 'sending', finished_at: null });
        bp.update(finished);
        await new Promise(r => setTimeout(r, 150));
        mo.disconnect();
        return said.length === 1 && said[0].startsWith('Terminó el envío');
      });
      checks.bulkReattach = await vivo(() => {
        const bp = window.Ryr.instance(document.getElementById('envio-vivo'), 'bulk-progress');
        bp.update({ ...bp.run, status: 'sending', finished_at: null });
        return bp.polling === true;
      }) && await page.waitForFunction(() => window.Ryr.instance(document.getElementById('envio-vivo'), 'bulk-progress').polling === false, null, { timeout: 8000 })
        .then(() => true, () => false);
      // An unknown polled status keeps the last good view and stops polling instead of looping.
      await page.route('**/bulk-run-finished.json', route => route.fulfill({ contentType: 'application/json', body: JSON.stringify({ status: 'paused' }) }));
      const pollsBeforeUnknown = polls;
      checks.bulkUnknownStops = await vivo(() => {
        const bp = window.Ryr.instance(document.getElementById('envio-vivo'), 'bulk-progress');
        bp.update({ ...bp.run, status: 'sending', finished_at: null });
        return bp.polling;
      }) && await page.waitForFunction(() => window.Ryr.instance(document.getElementById('envio-vivo'), 'bulk-progress').polling === false, null, { timeout: 8000 })
        .then(() => page.waitForTimeout(2500))
        .then(() => vivo(() => {
          const el = document.getElementById('envio-vivo');
          return !el.querySelector('[data-state="sending"]').hidden && el.querySelector('.ryr-bulk__done').textContent === '104';
        }))
        .then(ok => ok && polls === pollsBeforeUnknown + 1, () => false);
      await page.unroute('**/bulk-run-finished.json');
      // Nothing to send: the bar reads 0 of 1, never a maximum of 0.
      checks.bulkEmptyBar = await vivo(() => {
        const el = document.getElementById('envio-vivo');
        window.Ryr.instance(el, 'bulk-progress').update({ title: 'Sin correos', status: 'finished', counts: { excluded: 3 } });
        const bar = el.querySelector('.ryr-bulk__bar');
        return bar.getAttribute('aria-valuemax') === '1' && bar.getAttribute('aria-valuenow') === '0' && bar.getAttribute('aria-valuetext') === '0 de 0 correos procesados';
      });

      // Viewer. The server render shows the first photo and a link to every file; the script adds the controls, loads
      // a file once the viewer is laid out, keeps zoom and rotation per file, and moves the same node into a modal
      // <dialog> for full screen. Keys act only with focus inside the viewer; two viewers never share state.
      Object.assign(checks, await page.evaluate(async () => {
        const raw = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html');
        const sv = raw.getElementById('visor-a'), img = sv.querySelector('.ryr-viewer__stage > img');
        const el = document.getElementById('visor-a');
        window.__viewerEvents = [];
        document.addEventListener('ryr-viewer-change', e => window.__viewerEvents.push([e.target.id, e.detail.index, e.detail.name]));
        return {
          viewerServer: img?.getAttribute('src') === 'fixtures/viewer/recibo-de-lado.png' && img.getAttribute('decoding') === 'async' &&
            sv.querySelectorAll('.ryr-viewer__list a').length === 3 && sv.querySelector('[data-action="next"]').hidden &&
            sv.querySelector('.ryr-viewer__count').textContent === '1 de 3' && !sv.querySelector('[style]'),
          viewerScript: !el.querySelector('[data-action="next"]').hidden && el.querySelector('.ryr-viewer__list').hidden &&
            typeof el.ryrViewer?.go === 'function' && window.Ryr.instance(el, 'viewer') === el.ryrViewer
        };
      }));
      const viewer = id => page.evaluate(id => {
        const el = document.getElementById(id), im = el.querySelector('.ryr-viewer__stage > img');
        return {
          count: el.querySelector('.ryr-viewer__count').textContent, transform: im?.style.transform ?? '', zoom: el.querySelector('.ryr-viewer__zoom').textContent,
          live: el.querySelector('.ryr-viewer__live').textContent, type: el.querySelector('.ryr-viewer__stage').dataset.type
        };
      }, id);
      const photo = (id, name) => page.waitForFunction(([id, name]) => {
        const im = document.querySelector(`#${id} .ryr-viewer__stage.is-live > img`);
        return im && im.getAttribute('src').endsWith(name) && /scale\((?!0\))/.test(im.style.transform);
      }, [id, name], { timeout: 5000 }).then(() => page.waitForTimeout(120)).then(() => true).catch(() => false);
      const key = async k => { await page.keyboard.press(k); await page.waitForTimeout(60); };
      await page.locator('#visor-a').scrollIntoViewIfNeeded();
      checks.viewerFirstPhoto = await photo('visor-a', 'recibo-de-lado.png');
      await page.focus('#visor-a .ryr-viewer__stage');
      await key('ArrowRight');
      checks.viewerNext = await photo('visor-a', 'comprobante.png') && await page.evaluate(() =>
        document.querySelector('#visor-a .ryr-viewer__count').textContent === '2 de 3' &&
        document.querySelector('#visor-a .ryr-viewer__live').textContent === 'Archivo 2 de 3: comprobante.png' &&
        document.querySelector('#visor-a [data-action="prev"]').getAttribute('aria-disabled') === 'false' &&
        JSON.stringify(window.__viewerEvents.at(-1)) === JSON.stringify(['visor-a', 1, 'comprobante.png']));
      const fitted = await viewer('visor-a');
      await key('+');
      const zoomed = await viewer('visor-a');
      await key('r');
      const rotated = await viewer('visor-a');
      await key('w');
      const fitWidth = await viewer('visor-a');
      await key('0');
      const whole = await viewer('visor-a');
      // «Ver completo» after a quarter turn: the 180 x 320 photo shows as 320 x 180 inside the stage.
      const expectedWhole = await page.evaluate(() => {
        const s = document.querySelector('#visor-a .ryr-viewer__stage');
        return `${Math.round(Math.min(s.clientWidth / 320, s.clientHeight / 180) * 100)} %`;
      });
      checks.viewerZoomRotateFit = zoomed.zoom !== fitted.zoom && zoomed.transform !== fitted.transform &&
        rotated.transform.includes('rotate(90deg)') && !fitted.transform.includes('rotate(90deg)') &&
        fitWidth.transform !== rotated.transform && whole.zoom === expectedWhole && whole.transform.includes('translate(0px, 0px)');
      await page.click('#visor-a [data-action="in"]');
      await page.waitForTimeout(80);
      const clicked = await viewer('visor-a');
      checks.viewerButtons = clicked.zoom !== whole.zoom && clicked.transform.includes('rotate(90deg)');
      await page.focus('#btn-primary');
      await key('ArrowRight');
      await key('r');
      checks.viewerKeysNeedFocus = JSON.stringify(await viewer('visor-a')) === JSON.stringify(clicked);
      await page.locator('#visor-b').scrollIntoViewIfNeeded();
      checks.viewerSecond = await photo('visor-b', 'comprobante.png');
      // Whole-file scale: pan-y lets a vertical swipe scroll the sheet; zoomed in (or panned), the photo takes every gesture.
      checks.viewerTouch = await page.evaluate(() => {
        const a = document.querySelector('#visor-a .ryr-viewer__stage'), b = document.querySelector('#visor-b .ryr-viewer__stage');
        return getComputedStyle(b).touchAction === 'pan-y' && !b.classList.contains('is-zoomed') &&
          getComputedStyle(a).touchAction === 'none' && a.classList.contains('is-zoomed');
      });
      await page.focus('#visor-b .ryr-viewer__stage');
      await key('ArrowRight');
      checks.viewerIndependent = await photo('visor-b', 'recibo-de-lado.png') && (await viewer('visor-b')).count === '2 de 2' &&
        JSON.stringify(await viewer('visor-a')) === JSON.stringify(clicked);
      await page.locator('#visor-a').scrollIntoViewIfNeeded();
      await page.focus('#visor-a .ryr-viewer__stage');
      await key('ArrowRight');
      checks.viewerPdf = await page.evaluate(() => {
        const el = document.getElementById('visor-a'), o = el.querySelector('.ryr-viewer__stage > object');
        const a = o?.querySelector('.ryr-viewer__fallback a');
        return el.querySelector('.ryr-viewer__count').textContent === '3 de 3' && o?.type === 'application/pdf' &&
          o.getAttribute('data') === 'fixtures/viewer/extracto.pdf' && o.getAttribute('aria-label') === 'Extracto bancario de ejemplo, 2 páginas' &&
          a?.getAttribute('href') === 'fixtures/viewer/extracto.pdf' && a.getAttribute('download') === 'extracto.pdf' &&
          el.querySelector('.ryr-viewer__img-tools').hidden && !el.querySelector('.ryr-viewer__note').hidden &&
          el.querySelector('[data-action="next"]').getAttribute('aria-disabled') === 'true' &&
          el.querySelector('.ryr-viewer__download').getAttribute('href') === 'fixtures/viewer/extracto.pdf';
      });
      await page.focus('#visor-a .ryr-viewer__stage');
      await key('ArrowLeft');
      checks.viewerRemembers = await photo('visor-a', 'comprobante.png') && JSON.stringify({ ...(await viewer('visor-a')), live: '' }) === JSON.stringify({ ...clicked, live: '' });
      await page.locator('#visor-a').screenshot({ path: join(OUT, `viewer-${brand}-${theme}-${width}.png`) });
      // Full screen: a modal <dialog>; the same node moves in with its zoom and rotation, Esc brings it back.
      await page.click('#visor-a [data-action="fullscreen"]');
      await page.waitForTimeout(400);
      checks.viewerFullscreen = await page.evaluate(([zoom]) => {
        const d = document.getElementById('visor-a-full'), el = document.getElementById('visor-a');
        const im = el.querySelector('.ryr-viewer__stage > img');
        return !!d?.open && d.matches(':modal') && el.closest('dialog') === d && document.activeElement === el.querySelector('.ryr-viewer__stage') &&
          el.querySelector('[data-action="fullscreen"]').getAttribute('aria-label') === 'Salir de pantalla completa' &&
          im.style.transform.includes('rotate(90deg)') && el.querySelector('.ryr-viewer__zoom').textContent === zoom &&
          document.getElementById(d.getAttribute('aria-labelledby')).textContent === 'Archivos del soporte #1041' &&
          document.getElementById(d.getAttribute('aria-describedby')).textContent === 'Ferretería El Ejemplo S.A.S. · $ 7.599.750 · pagado el 4 dic 2026';
      }, [clicked.zoom]);
      const axeFull = await new AxeBuilder({ page }).include('#visor-a-full').withTags(AXE_TAGS).analyze();
      serious.push(...axeFull.violations.filter(v => ['serious', 'critical'].includes(v.impact)));
      const fullScroll = await page.evaluate(() => document.getElementById('visor-a-full').scrollWidth - document.getElementById('visor-a-full').clientWidth);
      await page.screenshot({ path: join(OUT, `viewer-full-${brand}-${theme}-${width}.png`) });
      await key('r');
      const turnedInFull = (await viewer('visor-a')).transform.includes('rotate(180deg)');
      // One Esc only leaves full screen: a page-level Escape handler (an app's side panel) never sees it.
      await page.evaluate(() => { window.__docEscape = 0; document.addEventListener('keydown', e => { if (e.key === 'Escape') window.__docEscape++; }); });
      await page.keyboard.press('Escape');
      checks.viewerFullscreenClosed = turnedInFull && fullScroll <= 0 && await page.waitForFunction(() => {
        const d = document.getElementById('visor-a-full'), el = document.getElementById('visor-a'), b = el.querySelector('[data-action="fullscreen"]');
        return !d.open && !!el.closest('#soportes') && document.activeElement === b && b.getAttribute('aria-label') === 'Pantalla completa' &&
          el.querySelector('.ryr-viewer__stage > img').style.transform.includes('rotate(180deg)');
      }, null, { timeout: 1500 }).then(() => true).catch(() => false);
      checks.viewerEscapeContained = await page.evaluate(() => window.__docEscape === 0);
      // A viewer that leaves the page drops its ResizeObserver and its full-screen <dialog>; put back and updated, it
      // observes again (a short stage refits the photo).
      await page.click('#visor-b [data-action="fullscreen"]');
      await page.waitForTimeout(300);
      await page.keyboard.press('Escape');
      await page.waitForFunction(() => !document.getElementById('visor-b-full')?.open && !document.getElementById('visor-b').closest('dialog'), null, { timeout: 3000 }).catch(() => {});
      checks.viewerReleased = await page.evaluate(async () => {
        const wait = ms => new Promise(r => setTimeout(r, ms));
        const el = document.getElementById('visor-b');
        const built = !!document.getElementById('visor-b-full');
        const marker = document.createComment('visor-b');
        el.replaceWith(marker);
        // The ResizeObserver reports the removal on a later frame (slower on the long 375 px page).
        for (let i = 0; i < 40 && document.getElementById('visor-b-full'); i++) await wait(50);
        const gone = !document.getElementById('visor-b-full');
        marker.replaceWith(el);
        window.Ryr.createAll(el);
        await wait(100);
        const im = () => el.querySelector('.ryr-viewer__stage > img')?.style.transform;
        const before = im();
        el.style.setProperty('--ryr-viewer-height', '60px');
        for (let i = 0; i < 40 && im() === before; i++) await wait(50);
        const refit = im() !== before;
        el.style.removeProperty('--ryr-viewer-height');
        return built && gone && refit && document.querySelectorAll('dialog.ryr-viewer-full').length === 1;
      });
      checks.viewerEvents = await page.evaluate(() => window.__viewerEvents.some(([id, i]) => id === 'visor-b' && i === 1) &&
        window.__viewerEvents.filter(([id]) => id === 'visor-a').map(([, i]) => i).join().includes('1,2,1'));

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

// 2.2.0 review gallery (tests/browser/gallery.html): theme toggle, company switch, menu, timeline and sheet in every
// brand x theme at 375 and 1280 px. axe runs with the sheet closed and open.
const gallery = base.replace('kitchen-sink.html', 'gallery.html');
for (const brand of BRANDS) {
  for (const theme of THEMES) {
    for (const [width, height] of WIDTHS) {
      const phone = width < 700;
      const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: 1 });
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', e => errors.push(e.message));
      page.on('console', m => { if (m.type() === 'error') errors.push(m.text()); });
      await page.goto(`${gallery}?brand=${brand}&theme=${theme}`, { waitUntil: 'networkidle' });
      await page.waitForFunction(() => window.Ryr && document.querySelector('[data-ryr-init~="sheet"]'));
      await page.waitForTimeout(300);
      const scroll = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      const axeClosed = await new AxeBuilder({ page }).withTags(AXE_TAGS).analyze();
      const checks = {};

      // Company switch: one POST form per company, the page's brand is the current one, marks only on phones.
      Object.assign(checks, await page.evaluate(({ phone, brand }) => {
        const opts = [...document.querySelectorAll('#empresa-switch .ryr-company__opt')];
        const bar = document.querySelector('.ryr-topbar');
        return {
          companyForms: document.querySelectorAll('#empresa-switch form[method="POST"] input[name="_token"]').length === 3,
          companyCurrent: opts.filter(o => o.getAttribute('aria-current') === 'true').map(o => o.dataset.brandOption).join() === brand,
          companyMarksOnly: opts.every(o => (o.querySelector('.ryr-company__name').getBoundingClientRect().width <= 1) === phone && o.getBoundingClientRect().height >= (phone ? 40 : 24)),
          topbarFits: bar.scrollWidth <= bar.clientWidth + 1
        };
      }, { phone, brand }));

      // Theme toggle: visible with JS, flips <html data-theme>, says what the next click does, remembers the choice.
      checks.themeToggle = await page.evaluate(() => {
        const b = document.getElementById('tema'), h = document.documentElement, before = h.dataset.theme;
        if (b.hidden || b.getAttribute('aria-label') !== (before === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro')) return false;
        b.click();
        const after = h.dataset.theme, label = b.getAttribute('aria-label'), stored = localStorage.getItem('ryr:tema');
        b.click();
        return after !== before && stored === after && label === (after === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro') && h.dataset.theme === before;
      });

      // Menu on a scrolled page (sgx-gastos-004 item 1b): fixed, inside the viewport, next to its button; Esc closes
      // it and focus returns to the button.
      await page.locator('#abrir-acciones-abajo').scrollIntoViewIfNeeded();
      await page.click('#abrir-acciones-abajo');
      checks.menuScrolled = await page.evaluate(() => {
        const m = document.getElementById('acciones'), b = document.getElementById('abrir-acciones-abajo');
        const r = m.getBoundingClientRect(), br = b.getBoundingClientRect();
        return scrollY > 300 && m.matches(':popover-open') && getComputedStyle(m).position === 'fixed' &&
          r.top >= 0 && r.bottom <= innerHeight && Math.abs(r.top - br.bottom) <= 8 && Math.abs(r.right - br.right) <= 2;
      });
      await page.keyboard.press('Escape');
      checks.menuEsc = await page.evaluate(() => !document.getElementById('acciones').matches(':popover-open') && document.activeElement.id === 'abrir-acciones-abajo');
      if (phone) {
        await page.click('#abrir-mas');
        checks.menuUp = await page.evaluate(() => {
          const m = document.getElementById('mas').getBoundingClientRect(), t = document.querySelector('.ryr-tabbar').getBoundingClientRect();
          return document.getElementById('mas').matches(':popover-open') && m.bottom <= t.top && m.top >= 0;
        });
        await page.click('#mas .ryr-menu__item[href="#tema-seccion"]');
        checks.menuCloseOnChoice = await page.evaluate(() => !document.getElementById('mas').matches(':popover-open'));
      }

      // Timeline: an ordered list of rounds, the newest open, times in Bogotá with their offset.
      checks.timeline = await page.evaluate(() => {
        const d = [...document.querySelectorAll('#linea-1042 > li > details')];
        const times = [...document.querySelectorAll('#linea-1042 time')];
        return d.length === 3 && d.map(x => x.open).join() === 'false,false,true' && times.every(t => t.dateTime.endsWith('-05:00')) &&
          document.querySelectorAll('#linea-1042 .ryr-timeline__summary').length === 3;
      });

      // Sheet: opens from a row, modal, focus on the title, ?item= in the address; a dialog opens on top and takes
      // the first Esc; the second Esc closes the sheet, cleans the address and returns focus to the row.
      await page.locator('#fila-AP-1051').scrollIntoViewIfNeeded();
      const listScroll = await page.evaluate(() => scrollY);
      await page.click('#fila-AP-1051');
      // The slide runs on the compositor: wait for it to end instead of a fixed time.
      await page.waitForFunction(() => { const s = document.getElementById('detalle'); return s.open && s.getAnimations().every(a => a.playState === 'finished'); }, null, { timeout: 3000 }).catch(() => {});
      await page.waitForTimeout(50);
      const opened = await page.evaluate(() => { const s = document.getElementById('detalle'); return { open: s.open, modal: s.matches(':modal'), focus: document.activeElement.id, item: new URL(location.href).searchParams.get('item'), rect: s.getBoundingClientRect().toJSON(), vw: document.documentElement.clientWidth, iw: innerWidth, ih: innerHeight }; });
      checks.sheetOpen = await page.evaluate(({ phone }) => {
        const s = document.getElementById('detalle'), r = s.getBoundingClientRect();
        const vw = document.documentElement.clientWidth;
        const placed = phone ? Math.abs(r.bottom - innerHeight) <= 1 && Math.abs(r.width - vw) <= 1 : Math.abs(r.right - (vw - 12)) <= 1 && Math.round(r.width) === 600;
        return s.open && s.matches(':modal') && document.activeElement.id === 'detalle-title' && new URL(location.href).searchParams.get('item') === 'AP-1051' &&
          document.getElementById('detalle-title').textContent.startsWith('AP-1051') && placed;
      }, { phone });
      if (!checks.sheetOpen) errors.push(`sheetOpen ${JSON.stringify(opened)}`);
      const axeOpen = await new AxeBuilder({ page }).withTags(AXE_TAGS).analyze();
      await page.click('#hoja-devolver');
      await page.waitForTimeout(250);
      checks.sheetDialogOnTop = await page.evaluate(() => document.getElementById('motivo').open && document.getElementById('detalle').open);
      await page.keyboard.press('Escape');
      await page.waitForTimeout(250);
      checks.sheetFirstEscClosesDialog = await page.evaluate(() => !document.getElementById('motivo').open && document.getElementById('detalle').open);
      await page.keyboard.press('Escape');
      await page.waitForTimeout(350);
      const closed = await page.evaluate(() => ({ open: document.getElementById('detalle').open, item: new URL(location.href).searchParams.has('item'), focus: document.activeElement.id, y: scrollY }));
      checks.sheetClose = !closed.open && !closed.item && closed.focus === 'fila-AP-1051' && Math.abs(closed.y - listScroll) <= 2;
      if (!checks.sheetClose) errors.push(`sheetClose ${JSON.stringify(closed)} list scroll ${listScroll}`);
      // Non-modal on desktop (modal="auto"): the page stays usable and Esc still closes it.
      if (!phone) {
        await page.evaluate(() => { document.getElementById('detalle').dataset.modal = 'auto'; });
        await page.click('#fila-AP-1042');
        await page.waitForTimeout(350);
        checks.sheetNonModal = await page.evaluate(() => document.getElementById('detalle').open && !document.getElementById('detalle').matches(':modal'));
        await page.keyboard.press('Escape');
        await page.waitForTimeout(350);
        checks.sheetNonModalEsc = await page.evaluate(() => !document.getElementById('detalle').open && document.activeElement.id === 'fila-AP-1042');
      }
      // Deep link: ?item= opens the sheet at load.
      await page.goto(`${gallery}?brand=${brand}&theme=${theme}&item=AP-1039`, { waitUntil: 'networkidle' });
      await page.waitForTimeout(400);
      checks.sheetDeepLink = await page.evaluate(() => document.getElementById('detalle').open && document.getElementById('detalle-title').textContent.startsWith('AP-1039'));

      const serious = [...axeClosed.violations, ...axeOpen.violations].filter(v => ['serious', 'critical'].includes(v.impact));
      const failedChecks = Object.entries(checks).filter(([, v]) => !v).map(([k]) => k);
      const row = {
        brand: `gal/${brand}`, theme, width,
        axe: serious.map(v => `${v.id} (${v.impact}): ${v.nodes.length} node(s) ${v.nodes.slice(0, 3).map(n => n.target.join(' ')).join(' | ')}`),
        incomplete: [], horizontalScroll: scroll, consoleErrors: errors, failedChecks
      };
      if (row.axe.length || scroll > 0 || errors.length || failedChecks.length) failed = true;
      results.push(row);
      mkdirSync(OUT, { recursive: true });
      await page.screenshot({ path: join(OUT, `gallery-${brand}-${theme}-${width}.png`) });
      await context.close();
    }
  }
}

// Forced colours: the selected nav option (top bar at 1280 px, tab bar at 375 px) paints its own Highlight pill with
// HighlightText and opts out of the Canvas text backplate, with and without JS. In 2.1.1 the backplate hid the label.
const lin = c => { c /= 255; return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; };
const lum = rgb => { const [r, g, b] = rgb.match(/[\d.]+/g).map(Number); return 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b); };
const contrast = (a, b) => { const [x, y] = [lum(a), lum(b)].sort((p, q) => q - p); return (x + 0.05) / (y + 0.05); };
for (const theme of THEMES) {
  for (const [width, height] of WIDTHS) {
    for (const js of [true, false]) {
      const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: 1, forcedColors: 'active', colorScheme: theme, javaScriptEnabled: js });
      const page = await context.newPage();
      await page.goto(`${base}?brand=segurex&theme=${theme}`, { waitUntil: 'networkidle' });
      const bar = width < 700 ? '.ryr-tabbar' : '.ryr-topbar';
      const s = await page.locator(`${bar} .ryr-seg__opt[aria-current="page"]`).first().evaluate(el => {
        const cs = getComputedStyle(el);
        return { adjust: cs.forcedColorAdjust, color: cs.color, bg: cs.backgroundColor };
      });
      const ratio = /rgba\(.*,\s*0\)$/.test(s.bg) ? 0 : contrast(s.color, s.bg);
      const failedChecks = s.adjust === 'none' && ratio >= 4.5 ? [] : [`forcedColorsSelected (${s.adjust}, ${s.color} on ${s.bg}, ${ratio.toFixed(2)}:1)`];
      if (failedChecks.length) failed = true;
      results.push({ brand: `forced/${js ? 'js' : 'nojs'}`, theme, width, axe: [], incomplete: [], horizontalScroll: 0, consoleErrors: [], failedChecks });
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
