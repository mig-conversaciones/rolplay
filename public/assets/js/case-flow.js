import { post } from './http.js';
import { connect, generate } from './puter.js';

/**
 * Recorrido de un caso: empezar, completar pasos cortos y enviar decisiones.
 * Lo comparten la práctica suelta y el modo Expedición; cada una decide cómo mostrarlo.
 *
 * ui: opened(), introFailed(error), waiting(state), failed(state, error, retry), step(state, decide), finished(state).
 * decide(opción) devuelve el estado siguiente o falla con el error del servidor.
 */
export function caseFlow(data, ui) {
  let useAi = false;

  async function begin() {
    try {
      if (data.puter && !useAi) useAi = await connect(data.puter);
      const state = await post(data.startUrl);
      ui.opened();
      await show(state);
    } catch (error) {
      ui.introFailed(error);
    }
  }

  async function show(state) {
    if (state.completed) return ui.finished(state);
    if (state.needs_step) return extend(state);
    return ui.step(state, (option) => post(`${data.sessionUrl}${state.session_id}/decisions`, { step: state.step.number, option }));
  }

  async function extend(state) {
    ui.waiting(state);
    const generated = useAi ? await generate(data.puter, stepPrompt(state)) : null;
    try {
      await show(await post(`${data.sessionUrl}${state.session_id}/steps`, { generated: generated && JSON.stringify(generated) }));
    } catch (error) {
      ui.failed(state, error, () => extend(state));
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

  return { begin, show };
}
