import { busy, el, icon, notice, outcome, pageData, selectable } from './dom.js';
import { post } from './http.js';
import { connect, generate } from './puter.js';

const data = pageData();
const form = document.getElementById('decision');
const confirm = document.getElementById('confirmar-decision');
const message = document.getElementById('consecuencia');
const choice = selectable(form, () => { confirm.disabled = false; });

function stagePrompt(option) {
  const chosen = form.querySelector(`[data-option="${option}"] span:last-child`).textContent;
  const history = [...data.history, { text: data.situation, choice: chosen }]
    .map((item, i) => `Etapa ${i + 1}: ${item.text}\nDecisión tomada: ${item.choice}`).join('\n\n');
  const last = data.stage === 2;
  return `Programa de formación: ${data.program.title}
Sector: ${data.program.sector}
Habilidades que se practican: ${data.skills.join(', ')}

${history}

Escribe la etapa ${data.stage + 1} de 3${last ? ', que cierra el caso' : ''}. Debe ser consecuencia directa de la última decisión y propia del oficio de este programa.
Incluye exactamente tres opciones creíbles y de extensión parecida, en este orden: la más acertada, una aceptable con un costo y una que empeora la situación.
Formato: {"title": "", "${last ? 'resolution' : 'consequence'}": "qué provocó la decisión", "${last ? 'final_situation' : 'new_situation'}": "situación en 2 a 4 frases", "question": "", "options": [{"text": "acción", "feedbackText": "qué ocurre y por qué"}]}`;
}

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (choice.value === null || confirm.disabled) return;
  confirm.disabled = true;
  choice.lock(true);

  let generated = null;
  if (data.puter && await connect(data.puter)) {
    message.replaceChildren(busy('Preparando la siguiente etapa con IA…'));
    generated = await generate(data.puter, stagePrompt(choice.value));
  }
  message.replaceChildren(busy('Guardando tu decisión…'));

  try {
    const result = await post(data.stageUrl, { stage: data.stage, option: choice.value, generated: generated && JSON.stringify(generated) });
    const consequence = outcome(result.feedback, result.achievements);
    message.replaceChildren();
    message.after(consequence);
    const forward = el('button', {
      type: 'button',
      class: 'btn',
      onclick: () => (result.completed ? window.location.assign(data.resultsUrl) : window.location.reload()),
    }, result.completed ? 'Ver resultados' : 'Continuar', icon('next'));
    confirm.replaceWith(forward);
    consequence.focus();
  } catch (error) {
    message.replaceChildren(notice(error.message));
    if (error.status === 409) {
      const reload = el('button', { type: 'button', class: 'btn', onclick: () => window.location.reload() }, icon('retry'), 'Actualizar');
      confirm.replaceWith(reload);
      return;
    }
    confirm.disabled = false;
    choice.lock(false);
  }
});
