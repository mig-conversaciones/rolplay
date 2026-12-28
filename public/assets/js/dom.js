/** Crea un elemento. El texto siempre entra como nodo de texto: nunca se interpreta como HTML. */
export function el(tag, props = {}, ...children) {
  const node = document.createElement(tag);
  for (const [name, value] of Object.entries(props)) {
    if (value === null || value === undefined || value === false) continue;
    if (name.startsWith('on')) node.addEventListener(name.slice(2), value);
    else if (name === 'class') node.className = value;
    else node.setAttribute(name, value === true ? '' : value);
  }
  node.append(...children.flat().filter((child) => child !== null && child !== undefined && child !== false));
  return node;
}

const SVG = 'http://www.w3.org/2000/svg';
const sprite = document.querySelector('svg.icon use')?.getAttribute('href')?.split('#')[0] ?? '';

export function icon(name) {
  const svg = document.createElementNS(SVG, 'svg');
  svg.setAttribute('class', 'icon');
  svg.setAttribute('aria-hidden', 'true');
  const use = document.createElementNS(SVG, 'use');
  use.setAttribute('href', `${sprite}#${name}`);
  svg.append(use);
  return svg;
}

export const busy = (text) => el('p', { class: 'notice', role: 'status' }, el('span', { class: 'spinner', 'aria-hidden': 'true' }), el('span', {}, text));

export const notice = (text, type = 'error') => el(
  'p',
  { class: `notice is-${type}`, role: type === 'error' ? 'alert' : 'status' },
  icon({ error: 'error', success: 'check', warning: 'alert' }[type] ?? 'info'),
  el('span', {}, text),
);

export const pageData = () => JSON.parse(document.getElementById('datos').textContent);

/** Consecuencia de una decisión: qué pasó, por qué y qué funcionaba mejor. Recibe el foco para que se lea completa. */
export function outcome(feedback, achievements = []) {
  const icons = { good: 'check', neutral: 'info', bad: 'alert' };
  return el(
    'div',
    { class: `outcome is-${feedback.type}`, role: 'group', tabindex: '-1', 'aria-labelledby': 'consecuencia-titulo', 'aria-describedby': 'consecuencia-texto' },
    el('p', { class: 'outcome-title', id: 'consecuencia-titulo' }, icon(icons[feedback.type] ?? 'info'), `Decisión: ${feedback.label.toLowerCase()}`),
    el('div', { class: 'stack gap-2', id: 'consecuencia-texto' },
      el('p', {}, feedback.text),
      feedback.better && el('p', {}, el('strong', {}, 'Funcionaba mejor: '), feedback.better)),
    ...achievements.map((a) => el('p', { class: 'row' }, icon('trophy'), `Nuevo logro: ${a.name} (${a.points} puntos)`)),
  );
}

/** Opciones de respuesta: se elige una y se confirma aparte. Devuelve la elección actual. */
export function selectable(root, onSelect) {
  const buttons = [...root.querySelectorAll('.option')];
  let selected = null;
  for (const button of buttons) {
    button.addEventListener('click', () => {
      selected = Number(button.dataset.option);
      for (const other of buttons) other.setAttribute('aria-pressed', String(other === button));
      onSelect(selected);
    });
  }
  return {
    get value() { return selected; },
    lock(locked) { for (const button of buttons) button.disabled = locked; },
  };
}
