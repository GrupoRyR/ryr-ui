// Generates the sample files of the <x-ryr::viewer> kitchen sink: two small PNG «photos» of a made-up paper
// receipt (one stored sideways, landscape; one small and tall) and a 2-page PDF. Flat shapes only, no real data.
// Run: node tests/browser/fixtures/make-viewer-fixtures.mjs (the output is committed, a few KB each).
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { deflateSync } from 'node:zlib';

const OUT = join(dirname(fileURLToPath(import.meta.url)), 'viewer');
mkdirSync(OUT, { recursive: true });

// ---------- PNG (RGB, 8 bit, no filter) ----------
const CRC = Array.from({ length: 256 }, (_, n) => {
  let c = n;
  for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
  return c >>> 0;
});
const crc32 = buf => {
  let c = 0xffffffff;
  for (const b of buf) c = CRC[(c ^ b) & 0xff] ^ (c >>> 8);
  return (c ^ 0xffffffff) >>> 0;
};
const chunk = (type, data) => {
  const len = Buffer.alloc(4); len.writeUInt32BE(data.length);
  const body = Buffer.concat([Buffer.from(type, 'latin1'), data]);
  const crc = Buffer.alloc(4); crc.writeUInt32BE(crc32(body));
  return Buffer.concat([len, body, crc]);
};
function png(w, h, draw) {
  const px = Buffer.alloc(w * h * 3);
  const rect = (x, y, rw, rh, [r, g, b]) => {
    for (let j = Math.max(0, y); j < Math.min(h, y + rh); j++) {
      for (let i = Math.max(0, x); i < Math.min(w, x + rw); i++) { const o = (j * w + i) * 3; px[o] = r; px[o + 1] = g; px[o + 2] = b; }
    }
  };
  draw(rect);
  const raw = Buffer.alloc((w * 3 + 1) * h);
  for (let j = 0; j < h; j++) px.copy(raw, j * (w * 3 + 1) + 1, j * w * 3, (j + 1) * w * 3);
  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(w, 0); ihdr.writeUInt32BE(h, 4); ihdr[8] = 8; ihdr[9] = 2;
  return Buffer.concat([Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]), chunk('IHDR', ihdr), chunk('IDAT', deflateSync(raw, { level: 9 })), chunk('IEND', Buffer.alloc(0))]);
}
const TABLE = [96, 102, 110], PAPER = [244, 242, 236], INK = [52, 56, 64], FAINT = [168, 172, 178], STAMP = [70, 110, 160];

// A receipt photographed upright but stored turned 90° (EXIF lost): the lines of text run from top to bottom.
writeFileSync(join(OUT, 'recibo-de-lado.png'), png(480, 300, rect => {
  rect(0, 0, 480, 300, TABLE);
  rect(40, 30, 400, 240, PAPER);
  rect(400, 60, 16, 180, INK); // heading
  for (let k = 0; k < 9; k++) rect(360 - k * 30, 60, 8, 60 + ((k * 37) % 110), k % 3 ? FAINT : INK);
  rect(80, 60, 14, 120, INK); // total
  rect(64, 200, 48, 48, STAMP);
}));

// A small, tall photo of the transfer slip.
writeFileSync(join(OUT, 'comprobante.png'), png(180, 320, rect => {
  rect(0, 0, 180, 320, TABLE);
  rect(14, 14, 152, 292, PAPER);
  rect(30, 32, 110, 10, INK);
  for (let k = 0; k < 10; k++) rect(30, 60 + k * 18, 50 + ((k * 29) % 70), 6, k % 4 ? FAINT : INK);
  rect(30, 250, 80, 12, INK);
  rect(118, 244, 30, 30, STAMP);
}));

// ---------- PDF: 2 pages of a made-up bank statement ----------
function pdf(pages) {
  const objects = [];
  const add = body => objects.push(body) && objects.length;
  const font = add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>');
  const pagesId = objects.length + 1 + pages.length * 2;
  const kids = [];
  for (const lines of pages) {
    const text = lines.map((l, i) => `BT /F1 ${i ? 12 : 18} Tf 56 ${760 - i * 28} Td (${l}) Tj ET`).join('\n');
    const content = add(`<< /Length ${Buffer.byteLength(text, 'latin1')} >>\nstream\n${text}\nendstream`);
    kids.push(add(`<< /Type /Page /Parent ${pagesId} 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 ${font} 0 R >> >> /Contents ${content} 0 R >>`));
  }
  add(`<< /Type /Pages /Kids [${kids.map(k => `${k} 0 R`).join(' ')}] /Count ${kids.length} >>`);
  const catalog = add(`<< /Type /Catalog /Pages ${pagesId} 0 R >>`);
  let out = '%PDF-1.4\n';
  const offsets = [];
  objects.forEach((body, i) => { offsets.push(Buffer.byteLength(out, 'latin1')); out += `${i + 1} 0 obj\n${body}\nendobj\n`; });
  const xref = Buffer.byteLength(out, 'latin1');
  out += `xref\n0 ${objects.length + 1}\n0000000000 65535 f \n${offsets.map(o => `${String(o).padStart(10, '0')} 00000 n \n`).join('')}`;
  out += `trailer\n<< /Size ${objects.length + 1} /Root ${catalog} 0 R >>\nstartxref\n${xref}\n%%EOF\n`;
  return Buffer.from(out, 'latin1');
}
writeFileSync(join(OUT, 'extracto.pdf'), pdf([
  ['Extracto de ejemplo', 'Banco de prueba - cuenta 0000', 'Abono de Ferreteria El Ejemplo S.A.S.', 'Valor: $ 7.599.750', 'Pagina 1 de 2'],
  ['Extracto de ejemplo', 'Movimientos sin datos reales', 'Pagina 2 de 2']
]));

console.log('tests/browser/fixtures/viewer: recibo-de-lado.png, comprobante.png, extracto.pdf');
