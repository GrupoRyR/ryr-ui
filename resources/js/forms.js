// Forms: error summary (GOV.UK), submit buttons in their loading state, table labels for the card layout.
import { $$, announce } from './core.js';

// Error summary: takes focus when the page loads with errors; each link moves focus to its field.
export function errorSummary(el) {
  if (el.dataset.autofocus !== 'false' && !el.hidden && !el.closest('[hidden]')) {
    el.setAttribute('tabindex', '-1');
    el.focus();
    el.scrollIntoView({ block: 'start' });
  }
  el.addEventListener('click', e => {
    const a = e.target.closest('a[href^="#"]');
    if (!a) return;
    const field = document.getElementById(decodeURIComponent(a.getAttribute('href').slice(1)));
    if (!field) return;
    e.preventDefault();
    // Scroll the label into view (the field alone can hide its question), then focus without jumping.
    const label = field.id ? document.querySelector(`label[for="${CSS.escape(field.id)}"]`) : null;
    (label || field).scrollIntoView({ block: 'center' });
    field.focus({ preventScroll: true });
  });
  return null;
}

// Submit button loading state: keeps its width, spinner + «Enviando…», aria-disabled (still focusable),
// a polite status message, and a guard against a second submit. Livewire forms (wire:submit) manage their own.
export function submitButton(btn) {
  const form = btn.form;
  if (!form || form.hasAttribute('wire:submit') || [...form.attributes].some(a => a.name.startsWith('wire:submit'))) return null;
  const label = [...btn.childNodes];
  form.addEventListener('submit', e => {
    if (btn.getAttribute('aria-disabled') === 'true') { e.preventDefault(); return; }
    // Wait for other handlers: a client-side validation may cancel the submit.
    setTimeout(() => {
      if (e.defaultPrevented) return;
      btn.style.minWidth = `${btn.offsetWidth}px`;
      btn.setAttribute('aria-disabled', 'true');
      btn.classList.add('is-loading');
      // The text goes in as a text node: innerHTML would parse the attribute Blade escaped as markup again.
      const text = btn.dataset.loadingText || 'Enviando…';
      const spin = btn.ownerDocument.createElement('span');
      spin.className = 'ryr-spin';
      spin.setAttribute('aria-hidden', 'true');
      btn.replaceChildren(spin, text);
      announce(text);
    });
  });
  btn.addEventListener('click', e => { if (btn.getAttribute('aria-disabled') === 'true') e.preventDefault(); });
  // Back/forward cache: the restored page must not keep the spinner.
  addEventListener('pageshow', e => {
    if (!e.persisted) return;
    btn.replaceChildren(...label);
    btn.removeAttribute('aria-disabled');
    btn.classList.remove('is-loading');
    btn.style.minWidth = '';
  });
  return null;
}

// Table: fills data-label on cells from the column headers, for the card layout under 600 px.
export function table(wrap) {
  const fill = () => {
    const heads = $$('thead th', wrap).map(th => th.dataset.label ?? th.textContent.trim());
    for (const tr of $$('tbody tr', wrap)) {
      [...tr.children].forEach((td, i) => { if (!td.hasAttribute('data-label') && heads[i]) td.setAttribute('data-label', heads[i]); });
    }
  };
  fill();
  return { update: fill };
}

// «Transparencia» switch: off sets data-transparencia="reducida" on <html>, saved per browser.
export const TRANSPARENCY_KEY = 'ryr:transparencia';
export function transparency(input, store) {
  const root = document.documentElement;
  input.checked = root.dataset.transparencia !== 'reducida';
  input.addEventListener('change', () => {
    if (input.checked) delete root.dataset.transparencia;
    else root.dataset.transparencia = 'reducida';
    store.set(TRANSPARENCY_KEY, input.checked ? null : 'reducida');
  });
  return { update: () => { input.checked = root.dataset.transparencia !== 'reducida'; } };
}
