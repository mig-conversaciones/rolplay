import { caseFlow } from './case-flow.js';
import { busy, choices, el, icon, notice, outcome, pageData, selectable } from './dom.js';

const data = pageData();
const intro = document.getElementById('intro');
const game = document.getElementById('juego');
const startButton = document.getElementById('empezar');
const title = intro.querySelector('h1').textContent;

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

const flow = caseFlow(data, {
  opened() {
    intro.hidden = true;
    game.hidden = false;
  },
  introFailed(error) {
    intro.hidden = false;
    intro.append(notice(error.message));
  },
  waiting: (state) => show(header(state), busy('Preparando la siguiente situación…')),
  failed: (state, error, retry) => show(header(state), failure(error, retry)),
  finished: (state) => window.location.assign(`${data.resultsUrl}${state.session_id}/results`),
  step: render,
});

async function begin() {
  startButton.disabled = true;
  intro.querySelector('.notice.is-error')?.remove();
  await flow.begin();
  startButton.disabled = false;
}

function render(state, decide) {
  const situation = el('p', { class: 'situation', tabindex: '-1' }, state.step.text);
  const confirm = el('button', { class: 'btn', disabled: true }, 'Confirmar decisión');
  const actions = el('div', { class: 'row justify-end' }, confirm);
  const message = el('div', { 'aria-live': 'polite' });
  const options = choices(state.step.options, 'mb-3 text-lg font-semibold text-navy');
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
        const next = await decide(choice.value);
        const result = outcome(next.feedback, next.achievements);
        message.replaceChildren();
        message.after(result);
        const forward = el('button', { type: 'button', class: 'btn', onclick: () => flow.show(next) }, next.completed ? 'Ver resultados' : 'Continuar', icon('next'));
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
