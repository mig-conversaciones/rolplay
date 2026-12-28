import { busy, notice, pageData } from './dom.js';
import { post } from './http.js';
import { connect, generate } from './puter.js';

const data = pageData();
const form = document.getElementById('generar');
const status = document.getElementById('estado');
const button = form.querySelector('button');
const say = (...nodes) => status.replaceChildren(...nodes);

function prompt(focus) {
  const { program } = data;
  const scores = Object.fromEntries(program.skills.slice(0, 5).map((skill) => [skill, 0]));
  return `Crea un escenario laboral para un aprendiz de este programa.
Programa: ${program.title}
Sector: ${program.sector}
Perfil: ${program.profile}
Contextos laborales: ${program.contexts.join(', ')}
Competencias: ${program.competencies.join('; ')}
Énfasis: ${focus || 'todas las competencias'}

Reglas:
- Entre 3 y 5 pasos con tres opciones cada uno, y un cierre sin opciones.
- El caso ocurre en el oficio de este programa, con personas, lugares y tareas concretas.
- Las opciones son creíbles y de extensión parecida. No siempre es mejor la misma posición.
- Los puntajes van de -10 a 10 según cómo afecta la opción a cada habilidad.
Formato: {"title": "", "description": "2 frases", "area": "", "difficulty": "basico, intermedio o avanzado", "steps": [{"text": "situación", "options": [{"text": "acción", "feedbackText": "qué ocurre y por qué", "scores": ${JSON.stringify(scores)}}]}, {"text": "cierre", "feedbackText": "aprendizaje principal", "options": []}]}`;
}

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (button.disabled) return;
  button.disabled = true;
  try {
    if (!await connect(data.puter, { insist: true })) {
      say(notice('Para crear escenarios nuevos necesitas conectar Puter.', 'warning'));
      return;
    }
    say(busy('Creando el escenario. Puede tardar hasta un minuto…'));
    const scenario = await generate(data.puter, prompt(form.elements.focus.value.trim()));
    if (scenario === null) {
      say(notice('La IA no respondió. Inténtalo de nuevo.'));
      return;
    }
    const saved = await post(data.saveUrl, scenario, { json: true });
    window.location.assign(`${data.scenarioUrl}${saved.scenario_id}/review`);
  } catch (error) {
    say(notice(error.message));
  } finally {
    button.disabled = false;
  }
});
