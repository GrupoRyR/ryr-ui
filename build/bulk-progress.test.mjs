// Unit tests of the pure helpers behind <x-ryr::bulk-progress> (resources/js/bulk-progress.js), plus a parity
// check: the sentences the script writes are the ones BulkRun::texts() prints on the server for the same run.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { formatNumber, formatTime, knownStatus, milestone, normalize, snapshot, texts, totals } from '../resources/js/bulk-progress.js';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const fixture = name => join(ROOT, 'tests', 'browser', 'fixtures', `bulk-run-${name}.json`);
const load = name => normalize(JSON.parse(readFileSync(fixture(name), 'utf8')));
const BOGOTA = { perMinute: 25, timeZone: 'America/Bogota' };

test('times print like Carbon in the app timezone and numbers like number_format', () => {
  assert.equal(formatTime('2026-12-08T17:00:00-05:00', 'America/Bogota'), '5:00 p. m.');
  assert.equal(formatTime('2026-12-08T00:05:00-05:00', 'America/Bogota'), '12:05 a. m.');
  assert.equal(formatTime('2026-12-08T14:30:00Z', 'America/Bogota'), '9:30 a. m.');
  assert.equal(formatTime(null, 'America/Bogota'), null);
  assert.equal(formatTime('not a date', 'America/Bogota'), null);
  assert.equal(formatTime('2026-12-08T22:00:00Z', 'Not/AZone') === null, false, 'a bad timezone falls back instead of throwing');
  assert.equal(formatNumber(1234), '1.234');
  assert.equal(formatNumber(1234567), '1.234.567');
  assert.equal(formatNumber(-3), '0');
});

test('normalize fills defaults and puts failed before bounced in the app order', () => {
  const run = normalize({ status: 'paused', counts: { sent: '7', failed: -1 }, failures: [{ client: 'B', kind: 'bounced' }, { client: 'F', kind: 'failed' }, { client: 'X' }] });
  assert.equal(run.status, 'scheduled');
  assert.deepEqual(run.counts, { pending: 0, sending: 0, sent: 7, bounced: 0, failed: 0, no_email: 0, excluded: 0 });
  assert.deepEqual(run.failures.map(f => f.client), ['F', 'X', 'B']);
  assert.deepEqual(normalize(null).failures, []);
});

test('the bar counts the 104 mails to send, never the excluded or the ones without e-mail', () => {
  const t = totals(load('sending'));
  assert.deepEqual({ ...t, ratio: Math.round(t.ratio * 1e4) / 1e4 }, { toSend: 104, done: 84, left: 20, clients: 136, ratio: 0.8077 });
  const x = texts(load('sending'), BOGOTA);
  assert.equal(x.value, '84 de 104 correos procesados');
  assert.equal(x.left, 'Faltan 20');
  assert.equal(x.meta, 'Empezó a las 5:00 p. m. · 136 clientes · a 25 por minuto');
  assert.equal(x.notice, 'Laura Gómez empezó este envío a las 5:00 p. m. Lo ves en vivo: se actualiza sin recargar.');
  assert.equal(texts(load('finished'), BOGOTA).notice, 'Laura Gómez empezó este envío a las 5:00 p. m. y terminó a las 5:04 p. m.');
});

// The gallery run: 136 clients, 18 excluded, 14 without e-mail, 104 to send at one mail per step; three bounce and
// three fail. Positions follow the gallery: early failures so every case shows up, one of each later on.
function simulate() {
  const outcome = i => ({ 1: 'bounced', 4: 'bounced', 66: 'bounced', 2: 'failed', 8: 'failed', 50: 'failed' })[i] || 'sent';
  const state = i => {
    const counts = { pending: 104, sending: 0, sent: 0, bounced: 0, failed: 0, no_email: 14, excluded: 18 };
    const failures = [];
    for (let k = 0; k < Math.min(i, 104); k++) {
      counts.pending--; counts[outcome(k)]++;
      if (outcome(k) !== 'sent') failures.push({ client: `Cliente de prueba ${String(k + 1).padStart(3, '0')} S.A.S.`, email: `c${k}@example.com`, reason: 'x', kind: outcome(k) });
    }
    if (i < 104) { counts.pending--; counts.sending = 1; }
    return normalize({ status: i >= 104 ? 'finished' : 'sending', counts, failures });
  };
  return [normalize({ status: 'scheduled', counts: { pending: 104, no_email: 14, excluded: 18 } }), ...Array.from({ length: 105 }, (_, i) => state(i))];
}

test('a whole run says six milestones and nothing per row', () => {
  const said = [];
  let prev = null;
  for (const run of simulate()) {
    const m = milestone(prev, run, BOGOTA);
    if (m) said.push(m);
    prev = snapshot(run);
  }
  assert.deepEqual(said, [
    'Empezó el envío: 104 correos a 25 por minuto.',
    'Falló el correo a Cliente de prueba 003 S.A.S.; podrás reintentarlo.',
    'Envío al 25 %: 26 de 104 correos procesados.',
    'Envío al 50 %: 52 de 104 correos procesados.',
    'Envío al 75 %: 78 de 104 correos procesados.',
    'Terminó el envío: 98 enviados, 3 rebotados y 3 fallidos.'
  ]);
});

test('a retry is said once, then the same state says nothing', () => {
  const finished = load('finished');
  const retried = normalize({ ...finished, status: 'sending', retries: 1, counts: { ...finished.counts, pending: 3, failed: 0 }, failures: finished.failures.filter(f => f.kind === 'bounced') });
  assert.equal(milestone(snapshot(finished), retried, BOGOTA), 'Reintentando 3 correos fallidos.');
  assert.equal(milestone(snapshot(retried), retried, BOGOTA), null);
  assert.equal(texts(retried, BOGOTA).retry, 'Reintentar fallidos (0)');
  const without = milestone(snapshot(normalize({ status: 'sending', counts: { pending: 2 } })), normalize({ status: 'sending', counts: { pending: 1, failed: 1 }, failures: [{ client: 'Ferretería El Ejemplo S.A.S.' }] }), { canRetry: false });
  assert.equal(without, 'Falló el correo a Ferretería El Ejemplo S.A.S.');
});

// Parity with the server: run BulkRun::texts() through PHP on the same fixtures. Skipped when php is not on PATH.
const php = (() => { try { execFileSync('php', ['-v'], { stdio: 'ignore' }); return true; } catch { return false; } })();
test('the script writes the same sentences as the server', { skip: !php && 'php not found' }, () => {
  const code = 'require $argv[1]; echo json_encode(Ryr\\Ui\\Support\\BulkRun::texts(Ryr\\Ui\\Support\\BulkRun::from(json_decode(file_get_contents($argv[2]), true)), 25, "America/Bogota"), JSON_UNESCAPED_UNICODE);';
  for (const name of ['sending', 'finished']) {
    const server = JSON.parse(execFileSync('php', ['-r', code, join(ROOT, 'vendor', 'autoload.php'), fixture(name)], { encoding: 'utf8' }));
    assert.deepEqual(texts(load(name), BOGOTA), server, name);
  }
});

test('an unknown status is told apart from a missing one, which reads as scheduled', () => {
  assert.ok(knownStatus({ status: 'sending' }));
  assert.ok(knownStatus({ status: 'finished' }));
  assert.ok(knownStatus({}), 'missing: scheduled, like BulkRun::from');
  assert.ok(knownStatus(null));
  assert.ok(!knownStatus({ status: 'paused' }));
  assert.ok(!knownStatus({ status: 3 }));
  assert.equal(normalize({}).status, 'scheduled');
});
