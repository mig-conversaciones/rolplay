/**
 * Textos creados con Puter, un servicio externo que funciona en el navegador.
 * Solo se carga si la persona acepta. Cuando algo falla se devuelve null y la plataforma usa sus plantillas.
 */
const SCRIPT = 'https://js.puter.com/v2/';
const MEMORY = 'rolplay-puter';
const WAIT = 60_000;

let loading = null;

function load() {
  loading ??= new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = SCRIPT;
    script.onload = resolve;
    script.onerror = () => {
      loading = null;
      script.remove();
      reject(new Error('Puter no está disponible.'));
    };
    document.head.append(script);
  });
  return loading;
}

function ask() {
  const dialog = document.getElementById('puter-aviso');
  dialog.returnValue = '';
  return new Promise((resolve) => {
    dialog.addEventListener('close', () => resolve(dialog.returnValue === 'ok'), { once: true });
    dialog.showModal();
  });
}

/** Pide permiso una vez por sesión del navegador. Con `insist`, vuelve a preguntar aunque antes se rechazara. */
export async function connect(settings, { insist = false } = {}) {
  if (!settings?.enabled) return false;
  const answer = sessionStorage.getItem(MEMORY);
  if (answer === 'no' && !insist) return false;
  if (answer !== 'si' && !(await ask())) {
    sessionStorage.setItem(MEMORY, 'no');
    return false;
  }
  try {
    await load();
    if (!window.puter.auth.isSignedIn()) {
      await window.puter.auth.signIn({ prompt: settings.promptMode, login_hint: settings.loginHint || undefined });
    }
    const ready = window.puter.auth.isSignedIn();
    sessionStorage.setItem(MEMORY, ready ? 'si' : 'no');
    return ready;
  } catch (error) {
    console.warn('No se pudo conectar con Puter.', error);
    sessionStorage.setItem(MEMORY, 'no');
    return false;
  }
}

function textOf(response) {
  const content = typeof response === 'string' ? response : response?.message?.content ?? response?.text ?? '';
  return Array.isArray(content) ? content.map((part) => part.text ?? '').join('') : String(content);
}

/** Primer objeto JSON de la respuesta, aunque venga rodeado de texto. */
export function parseJson(text) {
  const start = text.indexOf('{');
  const end = text.lastIndexOf('}');
  if (start === -1 || end <= start) throw new Error('La respuesta no contiene datos.');
  return JSON.parse(text.slice(start, end + 1));
}

export async function generate(settings, prompt) {
  let timer;
  const timeout = new Promise((_, reject) => {
    timer = setTimeout(() => reject(new Error('Puter tardó demasiado.')), WAIT);
  });
  try {
    const response = await Promise.race([
      window.puter.ai.chat([
        { role: 'system', content: 'Escribes simulaciones laborales para aprendices del SENA en Colombia, en español claro y con tildes. Respondes solo con JSON válido.' },
        { role: 'user', content: prompt },
      ], { model: settings.model }),
      timeout,
    ]);
    return parseJson(textOf(response));
  } catch (error) {
    console.warn('No se pudo generar el texto con Puter.', error);
    return null;
  } finally {
    clearTimeout(timer);
  }
}
