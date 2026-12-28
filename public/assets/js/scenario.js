import { busy, el, icon, notice, outcome, pageData, selectable } from './dom.js';
import { post } from './http.js';
import { connect, generate } from './puter.js';

const data = pageData();
const intro = document.getElementById('intro');
const game = document.getElementById('juego');
const startButton = document.getElementById('empezar');
const title = intro.querySelector('h1').textContent;
let useAi = false;

const show = (...nodes) => game.replaceChildren(...nodes);

function header(state, answered = state.answered) {
  return el(
    'div',
    { class: 'stack' },
    el('h1', { class: 'text-xl' }, title),
    el(
      'div',
      { class: 'flex items-center gap-3' },
      el('progress', { class: 'meter', max: state.total, value: answered, 'aria-label': 'Avance' }),
      el('span', { class: 'hint whitespace-nowrap' }, `Decisión ${Math.min(answered + 1, state.total)} de ${state.total}`),
    ),
  );
}

function failure(error, retry) {
  // La partida cambió en otra pestaña o el envío se repitió: se recupera el estado guardado.
  const reload = error.status === 409;
  return el(
    'div',
    { class: 'stack' },
    notice(error.message),
    el('div', {}, el('button', { type: 'button', class: 'btn', onclick: reload ? begin : retry }, icon('retry'), reload ? 'Actualizar' : 'Reintentar')),
  );
}

async function begin() {
  startButton.disabled = true;
  intro.querySelector('.notice.is-error')?.remove();
  try {
    if (data.puter && !useAi) useAi = await connect(data.puter);
    const state = await post(data.startUrl);
    intro.hidden = true;
    game.hidden = false;
    await render(state);
  } catch (error) {
    intro.hidden = false;
    intro.append(notice(error.message));
  } finally {
    startButton.disabled = false;
  }
}

function stepPrompt(state) {
  const history = state.history.map((item, i) => `Paso ${i + 1}: ${item.text}\nDecisión tomada: ${item.choice}`).join('\n\n');
  return `Escenario: ${data.scenario.title}
Descripción: ${data.scenario.description}
Área: ${data.scenario.area}
${history ? `\nLo ocurrido hasta ahora:\n${history}\n` : ''}
Escribe el paso ${state.answered + 1} de ${state.total}. ${history ? 'Debe ser consecuencia de la última decisión.' : 'Presenta el problema inicial.'}
Incluye exactamente tres opciones creíbles y de extensión parecida, en este orden: la más acertada, una aceptable con un costo y una que empeora la situación.
Formato: {"text": "situación en 2 a 4 frases", "options": [{"text": "acción", "feedbackText": "qué ocurre y por qué"}]}`;
}

async function extend(state) {
  show(header(state), busy('Preparando la siguiente situación…'));
  const generated = useAi ? await generate(data.puter, stepPrompt(state)) : null;
  try {
    await render(await post(`${data.sessionUrl}${state.session_id}/steps`, { generated: generated && JSON.stringify(generated) }));
  } catch (error) {
    show(header(state), failure(error, () => extend(state)));
  }
}

async function render(state) {
  if (state.completed) {
    window.location.assign(`${data.resultsUrl}${state.session_id}/results`);
    return;
  }
  if (state.needs_step) {
    await extend(state);
    return;
  }

  const situation = el('p', { class: 'situation', tabindex: '-1' }, state.step.text);
  const confirm = el('button', { class: 'btn', disabled: true }, 'Confirmar decisión');
  const actions = el('div', { class: 'row justify-end' }, confirm);
  const message = el('div', { 'aria-live': 'polite' });
  const options = el(
    'fieldset',
    { class: 'options' },
    el('legend', { class: 'mb-3 text-lg font-semibold text-navy' }, 'Elige una opción'),
    state.step.options.map((text, i) => el(
      'button',
      { type: 'button', class: 'option', 'data-option': i, 'aria-pressed': 'false' },
      el('span', { class: 'option-key', 'aria-hidden': 'true' }, String.fromCharCode(65 + i)),
      el('span', {}, text),
    )),
  );
  const choice = selectable(options, () => { confirm.disabled = false; });

  const form = el('form', {
    class: 'stack',
    onsubmit: async (event) => {
      event.preventDefault();
      if (choice.value === null || confirm.disabled) return;
      confirm.disabled = true;
      choice.lock(true);
      message.replaceChildren(busy('Guardando tu decisión…'));
      try {
        const next = await post(`${data.sessionUrl}${state.session_id}/decisions`, { step: state.step.number, option: choice.value });
        const result = outcome(next.feedback, next.achievements);
        message.replaceChildren();
        message.after(result);
        const forward = el('button', { type: 'button', class: 'btn', onclick: () => render(next) }, next.completed ? 'Ver resultados' : 'Continuar', icon('next'));
        actions.replaceChildren(forward);
        result.focus();
      } catch (error) {
        if (error.status === 409) {
          message.replaceChildren(failure(error));
          return;
        }
        message.replaceChildren(notice(error.message));
        confirm.disabled = false;
        choice.lock(false);
      }
    },
  }, options, message, actions);

  show(header(state), situation, form);
  situation.focus({ preventScroll: true });
  game.scrollIntoView({ block: 'start' });
}

startButton.addEventListener('click', begin);
