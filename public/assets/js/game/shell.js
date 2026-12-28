import { icon, el } from '../dom.js';
import { sound } from './audio.js';
import { openCard } from './cards.js';
import { wait } from './stage.js';

/** Cambia de pantalla sin recargar, para que la música y las transiciones no se corten. Ante la duda, navega normal. */
let screens = {};
let leave = null;
let busy = false;
const main = () => document.getElementById('pantalla');

function mount() {
  const root = main().querySelector('.screen');
  const read = (id) => { const node = document.getElementById(id); return node ? JSON.parse(node.textContent) : {}; };
  leave = screens[root?.dataset.screen]?.(root, { avatar: read('jugador'), data: read('datos'), go }) ?? null;
  const toast = main().querySelector('.toast');
  if (toast) setTimeout(() => toast.remove(), 6000);
}

function toast(text) {
  main().querySelector('.toast')?.remove();
  const message = el('p', { class: 'toast is-error', role: 'alert' }, icon('error'), el('span', {}, text));
  main().append(message);
  setTimeout(() => message.remove(), 6000);
}

export async function go(url, { body = null, push = true } = {}) {
  if (busy) return;
  // Una página con IA tiene otra política de seguridad: se entra y se sale de ella con una carga completa.
  if ('full' in main().dataset && !body) { window.location.assign(url); return; }
  busy = true;
  main().classList.add('is-leaving');
  main().setAttribute('aria-busy', 'true');
  try {
    const [response] = await Promise.all([fetch(url, { method: body ? 'POST' : 'GET', body, headers: { Accept: 'text/html' } }), wait(160)]);
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const next = page.getElementById('pantalla');
    if (!response.ok) {
      const reason = page.querySelector('main p')?.textContent.trim();
      busy = false;
      if (body) { await go(window.location.href, { push: false }); toast(reason || 'No pudimos completar la acción. Inténtalo de nuevo.'); } else window.location.assign(url);
      return;
    }
    if (!next || 'full' in next.dataset || 'full' in main().dataset) { window.location.assign(response.url); return; }
    leave?.();
    document.title = page.title;
    document.querySelector('meta[name="csrf-token"]').content = page.querySelector('meta[name="csrf-token"]').content;
    main().replaceWith(document.adoptNode(next));
    if (push && response.url !== window.location.href) history.pushState(null, '', response.url);
    else history.replaceState(null, '', response.url);
    window.scrollTo(0, 0);
    main().focus({ preventScroll: true });
    busy = false;
    mount();
  } catch {
    busy = false;
    main().classList.remove('is-leaving');
    main().removeAttribute('aria-busy');
    for (const button of main().querySelectorAll('button[data-sent]')) { button.disabled = false; delete button.dataset.sent; }
    toast('No hay conexión con el servidor. Revisa tu internet e inténtalo de nuevo.');
  }
}

function send(form, submitter) {
  const button = submitter ?? form.querySelector('button:not([type="button"])');
  const body = new URLSearchParams(new FormData(form));
  if (button) { button.disabled = true; button.dataset.sent = ''; }
  sound.play('confirm');
  go(form.action, { body });
}

function confirmed(form, submitter) {
  const dialog = document.getElementById('confirmar');
  document.getElementById('confirmar-texto').textContent = form.dataset.confirm;
  dialog.querySelector('[data-confirm-ok]').textContent = form.dataset.confirmAction || 'Continuar';
  dialog.returnValue = '';
  dialog.addEventListener('close', () => { if (dialog.returnValue === 'ok') send(form, submitter); }, { once: true });
  openCard(dialog);
}

export function start(list) {
  screens = list;
  document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-dialog]');
    if (opener) openCard(document.getElementById(opener.dataset.openDialog));
    if (event.target.closest('[data-close-dialog]')) event.target.closest('dialog')?.close();
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if ('exit' in link.dataset || link.origin !== window.location.origin || link.getAttribute('href').startsWith('#')) return;
    event.preventDefault();
    sound.play('tap');
    go(link.href);
  });
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.method !== 'post') return;
    event.preventDefault();
    if (form.dataset.confirm) confirmed(form, event.submitter);
    else send(form, event.submitter);
  });
  window.addEventListener('popstate', () => go(window.location.href, { push: false }));
  mount();
}
