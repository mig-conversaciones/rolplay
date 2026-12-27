import { busy, notice, pageData } from './dom.js';
import { connect, generate } from './puter.js';

const MAX_TEXT = 20_000;
const { puter } = pageData();
const button = document.getElementById('analizar');
const status = document.getElementById('estado');
const file = document.getElementById('program-pdf');
const say = (...nodes) => status.replaceChildren(...nodes);

async function readPdf(source) {
  const pdfjs = await import('./vendor/pdf.min.js');
  pdfjs.GlobalWorkerOptions.workerSrc = new URL('./vendor/pdf.worker.min.js', import.meta.url).href;
  const task = pdfjs.getDocument({ data: await source.arrayBuffer(), isEvalSupported: false });
  try {
    const pdf = await task.promise;
    const pages = [];
    for (let number = 1; number <= pdf.numPages; number += 1) {
      const content = await (await pdf.getPage(number)).getTextContent();
      pages.push(content.items.map((item) => item.str ?? '').join(' '));
    }
    return pages.join('\n').trim();
  } finally {
    await task.destroy();
  }
}

/** Los datos clave suelen estar al principio y al final del documento. */
function shorten(text) {
  return text.length <= MAX_TEXT ? text : `${text.slice(0, MAX_TEXT * 0.65)}\n…\n${text.slice(-MAX_TEXT * 0.35)}`;
}

const prompt = (text) => `Extrae los datos de este programa de formación del SENA. No inventes información que no esté en el texto, salvo las habilidades blandas, que debes deducir del perfil.
Formato: {"nombre": "", "codigo_programa": "", "nivel": "", "perfil_egresado": "resumen de 2 o 3 frases", "competencias": [""], "resultados_aprendizaje": ["máximo 5"], "contextos_laborales": [""], "sector": "tecnologia, salud, comercio, industrial, agropecuario, servicios, construccion, turismo, gastronomia, educacion, logistica u otro", "soft_skills": [{"nombre": "", "peso": 20, "criterios": [""], "descripcion": ""}]}
Incluye cinco habilidades blandas cuyos pesos sumen 100.

TEXTO DEL PROGRAMA:
${text}`;

/** Muchos programas están escritos en mayúsculas sostenidas. */
function sentence(value) {
  const text = String(value ?? '').trim();
  return text !== '' && text === text.toUpperCase() ? text[0] + text.slice(1).toLowerCase() : text;
}

function fill(id, value) {
  const input = document.getElementById(id);
  if (value && input.value.trim() === '') input.value = value;
}

async function analyze() {
  const source = file.files[0];
  if (!source) {
    say(notice('Elige primero el PDF del programa.', 'warning'));
    file.focus();
    return;
  }
  if (!await connect(puter, { insist: true })) {
    say(notice('Seguimos sin IA. Escribe los datos del programa y guárdalo.', 'warning'));
    return;
  }

  say(busy('Leyendo el PDF…'));
  let text;
  try {
    text = await readPdf(source);
  } catch (error) {
    console.warn(error);
    say(notice('No pudimos leer este PDF. Escribe los datos del programa.'));
    return;
  }
  if (text.length < 100) {
    say(notice('Este PDF parece escaneado y no contiene texto. Escribe los datos del programa.', 'warning'));
    return;
  }

  say(busy('Identificando competencias. Puede tardar hasta un minuto…'));
  const analysis = await generate(puter, prompt(shorten(text)));
  if (analysis === null) {
    say(notice('La IA no respondió. Inténtalo de nuevo o escribe los datos.'));
    return;
  }

  fill('title', sentence(analysis.nombre));
  fill('codigo-programa', String(analysis.codigo_programa ?? ''));
  fill('competencias', [analysis.competencias ?? []].flat().map(sentence).join('\n'));
  fill('perfil-egreso', sentence(analysis.perfil_egresado));
  document.getElementById('analysis-json').value = JSON.stringify(analysis);
  say(notice('Datos listos. Revísalos y guarda el programa.', 'success'));
}

button.addEventListener('click', async () => {
  button.disabled = true;
  try {
    await analyze();
  } finally {
    button.disabled = false;
  }
});
