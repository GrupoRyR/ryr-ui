// <x-ryr::bulk-progress>: progress of a bulk mail run. The server renders the whole view from the run state, which
// also travels in data-run (the shape of Ryr\Ui\Support\BulkRun::from), so a reload or a second person sees the same
// figures. The script only refreshes the view: from the JSON at data-poll (every data-interval seconds while the run
// is open, the page is visible and the view is on screen), from Ryr.instance(el, 'bulk-progress').update(run), or
// from data-run again after a Livewire morph. A polite live region says milestones only (start, 25/50/75 %, first
// failure, retry, end), never one per row, and a view that cannot be seen says nothing.
// Unknown status: BulkRun::from throws on the server (a programmer error in the render), while a polled or pushed
// state with an unknown status is ignored here: the last good view stays and polling stops, so a broken endpoint
// never loops. A missing status reads as «scheduled» on both sides.
import { $, $$, emit } from './core.js';

const KEYS = ['pending', 'sending', 'sent', 'bounced', 'failed', 'no_email', 'excluded'];
const STATUSES = ['scheduled', 'sending', 'finished'];

// 1234 -> «1.234», like PHP number_format (Intl's Spanish locales leave four-digit numbers ungrouped).
export const formatNumber = n => String(Math.max(0, Math.trunc(Number(n)) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');

// «p. m.» or «S.A.S.» already end in a dot: a sentence that ends on one takes no second dot.
const endSentence = sentence => (sentence.endsWith('.') ? sentence : `${sentence}.`);

const clocks = new Map();
// «5:00 p. m.» in the app timezone (data-timezone), the string Carbon prints on the server.
export function formatTime(iso, timeZone) {
  const date = iso ? new Date(iso) : null;
  if (!date || Number.isNaN(date.getTime())) return null;
  if (!clocks.has(timeZone)) {
    const options = { hour: 'numeric', minute: '2-digit', hour12: true };
    let clock;
    try { clock = new Intl.DateTimeFormat('es-CO', { ...options, timeZone }); } catch { clock = new Intl.DateTimeFormat('es-CO', options); }
    clocks.set(timeZone, clock);
  }
  return clocks.get(timeZone).format(date).replace(/\s/g, ' '); // ICU puts U+00A0 or U+202F between the parts
}

/** False only for a status that is present and not one of scheduled, sending or finished. */
export const knownStatus = run => run?.status == null || STATUSES.includes(run.status);

export function normalize(run) {
  const r = run && typeof run === 'object' ? run : {};
  const counts = Object.fromEntries(KEYS.map(k => [k, Math.max(0, Math.trunc(Number(r.counts?.[k])) || 0)]));
  const failures = (Array.isArray(r.failures) ? r.failures : []).map(f => ({
    client: String(f?.client ?? ''), email: String(f?.email ?? ''), reason: String(f?.reason ?? ''), kind: f?.kind === 'bounced' ? 'bounced' : 'failed'
  }));
  failures.sort((a, b) => (a.kind === 'failed' ? 0 : 1) - (b.kind === 'failed' ? 0 : 1)); // stable: the app's order stays
  return {
    title: String(r.title ?? ''),
    status: STATUSES.includes(r.status) ? r.status : 'scheduled',
    started_at: r.started_at || null,
    finished_at: r.finished_at || null,
    started_by: r.started_by ? String(r.started_by) : null,
    retries: Math.max(0, Math.trunc(Number(r.retries)) || 0),
    counts,
    failures
  };
}

// Excluded clients and clients without an e-mail are never mails to send: they stay out of the bar.
export function totals({ counts: c }) {
  const toSend = c.pending + c.sending + c.sent + c.bounced + c.failed;
  const done = c.sent + c.bounced + c.failed;
  return { toSend, done, left: toSend - done, clients: toSend + c.no_email + c.excluded, ratio: toSend ? done / toSend : 0 };
}

// Same sentences as BulkRun::texts() on the server.
export function texts(run, { perMinute = 0, timeZone } = {}) {
  const t = totals(run), n = formatNumber, by = run.started_by, failed = run.counts.failed;
  const start = formatTime(run.started_at, timeZone), end = formatTime(run.finished_at, timeZone);
  let when = null, notice = null;
  if (run.status === 'scheduled') {
    when = start ? `Sale a las ${start}` : null;
    notice = start ? endSentence(`Este envío sale solo a las ${start}`) : null;
  } else if (run.status === 'sending') {
    when = start ? `Empezó a las ${start}` : null;
    notice = by ? `${endSentence(`${by} empezó este envío${start ? ` a las ${start}` : ''}`)} Lo ves en vivo: se actualiza sin recargar.` : null;
  } else {
    when = start && end ? `Empezó a las ${start} y terminó a las ${end}` : end ? `Terminó a las ${end}` : start ? `Empezó a las ${start}` : null;
    notice = by ? endSentence(`${by} empezó este envío${start ? ` a las ${start}` : ''}${end ? ` y terminó a las ${end}` : ''}`) : null;
  }
  const rate = run.status !== 'finished' && perMinute > 0 ? `a ${n(perMinute)} por minuto` : null;
  return {
    meta: [when, `${n(t.clients)} ${t.clients === 1 ? 'cliente' : 'clientes'}`, rate].filter(Boolean).join(' · '),
    notice,
    state: run.status === 'finished' ? (failed > 0 ? 'finished-failed' : 'finished') : run.status,
    left: t.left === 0 ? 'No falta ninguno' : t.left === 1 ? 'Falta 1' : `Faltan ${n(t.left)}`,
    value: `${n(t.done)} de ${n(t.toSend)} correos procesados`,
    out: `No se envían ${n(run.counts.excluded)} excluidos ni ${n(run.counts.no_email)} sin correo.`,
    heading: run.failures.length ? `Fallidos y rebotados (${n(run.failures.length)})` : 'Fallidos y rebotados',
    empty: run.status === 'scheduled' ? 'Todavía no sale ningún correo.' : 'Ningún correo falló ni rebotó.',
    retry: `Reintentar fallidos (${n(failed)})`
  };
}

export const snapshot = run => {
  const t = totals(run);
  return { status: run.status, quarter: t.toSend ? Math.floor(t.ratio * 4) : 0, failed: run.counts.failed, retries: run.retries };
};

// The one sentence worth saying between two states, or null. Order matters when one poll crosses several.
export function milestone(prev, run, { perMinute = 0, canRetry = true } = {}) {
  if (!prev) return null;
  const t = totals(run), c = run.counts, n = formatNumber, now = snapshot(run);
  if (prev.status === 'scheduled' && run.status === 'sending') {
    return `Empezó el envío: ${n(t.toSend)} correos${perMinute > 0 ? ` a ${n(perMinute)} por minuto` : ''}.`;
  }
  if (run.retries > prev.retries) {
    const again = prev.failed - c.failed > 0 ? prev.failed - c.failed : prev.failed;
    return again === 1 ? 'Reintentando 1 correo fallido.' : again ? `Reintentando ${n(again)} correos fallidos.` : 'Reintentando los correos fallidos.';
  }
  if (run.status === 'finished' && prev.status !== 'finished') {
    return `Terminó el envío: ${n(c.sent)} enviados, ${n(c.bounced)} rebotados y ${n(c.failed)} fallidos.`;
  }
  if (c.failed > 0 && prev.failed === 0) {
    const first = run.failures.find(f => f.kind === 'failed');
    const failed = first ? `Falló el correo a ${first.client}` : 'Falló un correo';
    return canRetry ? `${failed}; podrás reintentarlo.` : endSentence(failed);
  }
  if (run.status === 'sending' && now.quarter > prev.quarter && now.quarter < 4) {
    return `Envío al ${now.quarter * 25} %: ${n(t.done)} de ${n(t.toSend)} correos procesados.`;
  }
  return null;
}

export function bulkProgress(el) {
  const q = sel => $(sel, el);
  const live = q('.ryr-bulk__live'), bar = q('.ryr-bulk__bar'), list = q('.ryr-bulk__list'), title = q('.ryr-bulk__title');
  const retryForm = q('.ryr-bulk__retry'), tpl = q('template.ryr-bulk__tpl');
  if (!live || !bar || !list || !tpl) return null;
  const options = { perMinute: parseInt(el.dataset.perMinute || '0', 10) || 0, timeZone: el.dataset.timezone || undefined, canRetry: !!retryForm };
  const read = () => { try { return normalize(JSON.parse(el.dataset.run || '{}')); } catch { return normalize({}); } };
  let run = read(), prev = snapshot(run), listKey = '';

  const visible = () => (el.checkVisibility ? el.checkVisibility({ visibilityProperty: true }) : el.getClientRects().length > 0);
  // Cleared first so the same sentence is said again; a second call within the 50 ms replaces the first.
  let sayTimer = 0;
  function say(text) {
    if (!text || !visible()) return;
    clearTimeout(sayTimer);
    live.textContent = '';
    sayTimer = setTimeout(() => { live.textContent = text; }, 50);
  }

  function row(failure) {
    const li = tpl.content.querySelector(`[data-kind="${failure.kind}"]`).cloneNode(true);
    $('.ryr-bulk__client', li).textContent = failure.client;
    $('.ryr-bulk__reason', li).textContent = [failure.email, failure.reason].filter(Boolean).join(': ');
    return li;
  }

  function paint() {
    const t = totals(run), x = texts(run, options);
    title.textContent = run.title;
    q('.ryr-bulk__meta').textContent = x.meta;
    for (const pill of $$('.ryr-bulk__state > [data-state]', el)) pill.hidden = pill.dataset.state !== x.state;
    q('.ryr-bulk__notice').hidden = !x.notice;
    q('.ryr-bulk__notice-text').textContent = x.notice || '';
    q('.ryr-bulk__done').textContent = formatNumber(t.done);
    q('.ryr-bulk__to-send').textContent = formatNumber(t.toSend);
    q('.ryr-bulk__left').textContent = x.left;
    bar.setAttribute('aria-valuemax', String(t.toSend || 1)); // never 0: nothing to send reads as 0 of 1
    bar.setAttribute('aria-valuenow', String(t.done));
    bar.setAttribute('aria-valuetext', x.value);
    $('span', bar).style.transform = `scaleX(${t.ratio})`; // CSSOM: allowed under a CSP without style-src-attr
    q('.ryr-bulk__out').textContent = x.out;
    for (const k of KEYS) q(`[data-count="${k}"] .ryr-bulk__n`).textContent = formatNumber(run.counts[k]);
    q('.ryr-bulk__failures-title').textContent = x.heading;
    // The list is rebuilt only when it changes, so focus and scroll inside it survive the polls.
    const key = JSON.stringify([run.failures, x.empty]);
    if (key !== listKey) {
      listKey = key;
      if (run.failures.length) list.replaceChildren(...run.failures.map(row));
      else { const li = document.createElement('li'); li.className = 'ryr-bulk__empty'; li.textContent = x.empty; list.replaceChildren(li); }
    }
    if (retryForm) {
      const hadFocus = retryForm.contains(document.activeElement);
      retryForm.hidden = run.counts.failed === 0;
      const label = $('.ryr-bulk__retry-label', retryForm); // gone while the button shows «Reintentando…»
      if (label) label.textContent = x.retry;
      if (hadFocus && retryForm.hidden) title.focus(); // the button leaves with the failures: focus stays nearby
    }
  }

  // ---------- polling: GET JSON, same-origin cookies, only while open and visible, backing off on errors ----------
  const url = el.dataset.poll;
  const every = Math.max(1, parseFloat(el.dataset.interval) || 5) * 1000;
  let timer = 0, errors = 0, busy = false, waiting = false, stopped = !url, inView = true;
  const observer = url && 'IntersectionObserver' in window
    ? new IntersectionObserver(entries => { inView = entries[entries.length - 1].isIntersecting; if (inView && waiting) tick(); })
    : null;
  const onVisibility = () => { if (document.visibilityState === 'visible' && waiting) tick(); };
  // The observer and the listener live only while there is something to poll: a finished run releases them and a
  // later update() with an open run attaches them again. stop() (or a run that left the page) ends polling for good.
  let listening = false;
  function listen() {
    if (listening || stopped) return;
    listening = true;
    observer?.observe(el);
    document.addEventListener('visibilitychange', onVisibility);
  }
  function unlisten() {
    if (!listening) return;
    listening = false;
    waiting = false;
    observer?.disconnect();
    document.removeEventListener('visibilitychange', onVisibility);
  }

  function schedule() {
    clearTimeout(timer);
    timer = 0;
    if (stopped || run.status === 'finished') { unlisten(); return; }
    listen();
    timer = setTimeout(tick, every * 2 ** Math.min(errors, 4));
  }
  function stop() {
    stopped = true;
    clearTimeout(timer);
    unlisten();
  }
  async function tick() {
    timer = 0;
    waiting = false;
    if (!el.isConnected) { stop(); return; }
    if (busy || stopped) return;
    if (document.visibilityState !== 'visible' || !inView) { waiting = true; return; }
    busy = true;
    try {
      const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const data = await response.json();
      errors = 0;
      busy = false;
      if (!knownStatus(data)) { stop(); return; } // a broken endpoint: keep the last good view, never loop
      update(data);
    } catch {
      errors++;
      busy = false;
      schedule();
    }
  }

  // update(run) takes a state pushed by the app; update() with no argument re-reads data-run (Livewire morph).
  // The same state twice says nothing and emits nothing.
  function update(next) {
    if (next !== undefined && !knownStatus(next)) { stop(); return; }
    const before = JSON.stringify(run);
    run = next === undefined ? read() : normalize(next);
    const after = JSON.stringify(run);
    if (next !== undefined) el.dataset.run = after;
    paint();
    const message = milestone(prev, run, options);
    prev = snapshot(run);
    say(message);
    if (after !== before) emit(el, 'ryr-bulk-progress-change', { run, milestone: message });
    schedule();
  }

  paint();
  schedule();

  return { update, stop, get run() { return run; }, get polling() { return listening; } };
}
