import { el } from '../dom.js';
import { sound } from './audio.js';

/** Abre una tarjeta emergente ya dibujada en la página. Al cerrarla, el navegador devuelve el foco. */
export function openCard(dialog) {
  if (!dialog || dialog.open) return;
  dialog.showModal();
  sound.play('open');
}

/**
 * Crea una tarjeta, espera a que se cierre y la quita. Devuelve el valor del botón elegido;
 * con Escape devuelve el último, que siempre es el de continuar.
 *
 * @param {{title?: string, tone?: string, content: Node[], actions: [string, string][]}} card
 */
export function askCard({ title, tone = '', content, actions }) {
  const buttons = actions.map(([value, text], i) => el('button', { value, class: i === actions.length - 1 ? 'btn' : 'btn btn-alt' }, text));
  const dialog = el('dialog', { class: `pop ${tone}`, 'aria-labelledby': title ? 'tarjeta-titulo' : 'consecuencia-titulo' },
    title && el('h2', { id: 'tarjeta-titulo' }, title), ...content, el('form', { method: 'dialog', class: 'row' }, ...buttons));
  document.getElementById('pantalla').append(dialog);
  return new Promise((done) => {
    dialog.addEventListener('close', () => { dialog.remove(); done(dialog.returnValue || actions.at(-1)[0]); }, { once: true });
    openCard(dialog);
    (dialog.querySelector('.outcome') ?? buttons.at(-1)).focus();
  });
}
