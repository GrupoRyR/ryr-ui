// Unit tests of the submit button loading state (resources/js/forms.js) with a minimal fake DOM.
import { test } from 'node:test';
import assert from 'node:assert/strict';

const element = tag => ({
  tagName: tag.toUpperCase(),
  attributes: {},
  className: '',
  setAttribute(name, value) { this.attributes[name] = String(value); },
});

globalThis.document = { createElement: element, body: { append() {} } };
const pageshow = [];
globalThis.addEventListener = (type, fn) => { if (type === 'pageshow') pageshow.push(fn); };

const { submitButton } = await import('../resources/js/forms.js');

function fakeButton(loadingText) {
  const handlers = {};
  const attrs = new Map();
  const btn = {
    ownerDocument: globalThis.document,
    dataset: loadingText === undefined ? {} : { loadingText },
    style: {},
    offsetWidth: 120,
    classList: { add() {}, remove() {} },
    childNodes: ['Guardar'],
    innerHTMLWrites: [],
    set innerHTML(value) { this.innerHTMLWrites.push(value); },
    get innerHTML() { return 'Guardar'; },
    replaceChildren(...nodes) { this.childNodes = nodes; },
    getAttribute: name => attrs.get(name) ?? null,
    setAttribute: (name, value) => attrs.set(name, String(value)),
    removeAttribute: name => attrs.delete(name),
    addEventListener() {},
    form: {
      attributes: [],
      hasAttribute: () => false,
      addEventListener: (type, fn) => { handlers[type] = fn; },
    },
  };
  return { btn, submit: () => handlers.submit({ defaultPrevented: false, preventDefault() {} }) };
}

const tick = () => new Promise(resolve => setTimeout(resolve, 0));

test('the loading text is set as text, never parsed as HTML', async () => {
  const markup = '<img src=x onerror="alert(1)">';
  const { btn, submit } = fakeButton(markup);
  submitButton(btn);
  submit();
  await tick();

  assert.deepEqual(btn.innerHTMLWrites, [], 'innerHTML is never written');
  const [spin, label] = btn.childNodes;
  assert.equal(spin.tagName, 'SPAN');
  assert.equal(spin.className, 'ryr-spin');
  assert.equal(spin.attributes['aria-hidden'], 'true');
  assert.equal(label, markup, 'the attribute value goes in as a text node, character for character');
  assert.equal(btn.getAttribute('aria-disabled'), 'true');
});

test('without a loading text the button says «Enviando…»', async () => {
  const { btn, submit } = fakeButton();
  submitButton(btn);
  submit();
  await tick();

  assert.equal(btn.childNodes[1], 'Enviando…');
});

test('a page restored from the back/forward cache gets its original label back', async () => {
  const { btn, submit } = fakeButton('Guardando…');
  pageshow.length = 0;
  submitButton(btn);
  submit();
  await tick();
  pageshow.forEach(fn => fn({ persisted: true }));

  assert.deepEqual(btn.childNodes, ['Guardar']);
  assert.deepEqual(btn.innerHTMLWrites, []);
  assert.equal(btn.getAttribute('aria-disabled'), null);
});
