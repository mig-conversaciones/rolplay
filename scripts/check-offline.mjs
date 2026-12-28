/** Revisa los casos y los archivos de la versión offline. Lo usan la compilación y las pruebas. */
import { existsSync, readFileSync, readdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createContext, runInContext } from 'node:vm';

const base = join(dirname(fileURLToPath(import.meta.url)), '..', 'offline');
const read = (path) => readFileSync(join(base, path), 'utf8');
const SECTORS = { salud: 5, comercio: 5, industria: 5, agro: 5, transversal: 4 };

/** Carga el motor y los casos igual que el navegador. */
export const loadEngine = () => {
  const context = createContext({});
  for (const file of ['motor', ...Object.keys(SECTORS).map((sector) => `casos/${sector}`)]) {
    runInContext(read(`assets/js/${file}.js`), context, { filename: `${file}.js` });
  }
  return runInContext('RP', context);
};

/** Todos los recorridos posibles de un caso; un paso repetido cuenta como bucle. */
export const walk = (story) => {
  const routes = [];
  const loops = [];
  const visit = (step, qualities, seen) => {
    if (seen.includes(step)) return loops.push([...seen, step].join(' → '));
    for (const [quality, next] of story.pasos[step][2]) {
      if (next.startsWith('!')) routes.push({ final: next[1], qualities: [...qualities, quality], steps: [...seen, step] });
      else visit(next, [...qualities, quality], [...seen, step]);
    }
  };
  visit('1', [], []);
  return { routes, loops };
};

export const checkCases = () => {
  const problems = [];
  const engine = loadEngine();
  let longest = 0;
  let total = 0;
  for (const [sector, amount] of Object.entries(SECTORS)) {
    const count = engine.delSector(sector).length;
    if (count !== amount) problems.push(`${sector}: tiene ${count} casos y se esperaban ${amount}`);
  }
  for (const story of Object.values(engine.casos)) {
    const report = (text) => problems.push(`${story.id}: ${text}`);
    if (!engine.HABILIDADES[story.habilidad] || !engine.NIVELES[story.nivel] || !(story.minutos > 0)) report('faltan competencia, dificultad o duración');
    if (story.personajes.length < 2) report('necesita al menos dos personajes');
    let broken = false;
    for (const [step, [skill, situation, options]] of Object.entries(story.pasos)) {
      if (!engine.HABILIDADES[skill] || !situation) report(`paso ${step} incompleto`);
      if ([...options].map(([quality]) => quality).sort().join() !== '0,1,2') report(`paso ${step} necesita una opción acertada, una aceptable y una desacertada`);
      for (const option of options) {
        const [, next, ...rest] = option;
        if (option.length !== 8 || rest.slice(0, 3).some((text) => !text) || rest.slice(3).some((value) => !Number.isInteger(value))) report(`paso ${step} tiene una opción incompleta`);
        if (!(next.startsWith('!') ? story.finales[next[1]] : story.pasos[next])) {
          report(`paso ${step} lleva a «${next}», que no existe`);
          broken = true;
        }
      }
      const lengths = options.map((option) => option[2].length);
      total += 1;
      if (options.find(([quality]) => quality === 2)?.[2].length === Math.max(...lengths)) longest += 1;
    }
    if (broken) continue;
    const { routes, loops } = walk(story);
    if (loops.length > 0) report(`tiene un bucle: ${loops[0]}`);
    const reached = new Set(routes.flatMap(({ steps }) => steps));
    for (const step of Object.keys(story.pasos)) if (!reached.has(step)) report(`no se puede llegar al paso ${step}`);
    for (const final of ['l', 'p', 'c']) if (!routes.some((route) => route.final === final)) report(`no se puede llegar al final «${engine.FINALES[final]}»`);
    if (routes.some(({ final, qualities }) => final === 'l' && qualities.includes(0))) report('una decisión desacertada llega al final logrado');
    if (routes.some(({ final, qualities }) => final === 'c' && !qualities.includes(0))) report('se llega al final crítico sin ninguna decisión desacertada');
  }
  if (longest / total > 0.45) problems.push(`la opción acertada es la más larga en ${Math.round(longest / total * 100)} % de los pasos: se puede adivinar`);
  return problems;
};

/** Ningún archivo puede faltar ni pedirse a otra web. El único enlace externo es el del sitio. */
export const checkFiles = () => {
  const problems = [];
  const html = read('index.html');
  for (const [, url] of html.matchAll(/(?:src|href)="([^"]+)"/g)) {
    if (url.startsWith('#') || url === 'https://roleplayedu.com/') continue;
    if (/^(?:[a-z]+:|\/)/i.test(url)) problems.push(`index.html usa una dirección externa o absoluta: ${url}`);
    else if (!existsSync(join(base, url))) problems.push(`index.html usa un archivo que no existe: ${url}`);
  }
  const css = read('assets/css/offline.css');
  for (const [, url] of css.matchAll(/url\(["']?([^"')]+)["']?\)/g)) {
    if (url.startsWith('data:')) continue;
    if (/^(?:[a-z]+:|\/)/i.test(url)) problems.push(`offline.css usa una dirección externa o absoluta: ${url}`);
    else if (!existsSync(join(base, 'assets/css', url))) problems.push(`offline.css usa un archivo que no existe: ${url}`);
  }
  if (/@import/.test(css)) problems.push('offline.css importa otra hoja');
  const own = ['assets/js/app.js', 'assets/js/motor.js', 'assets/js/reporte.js', ...readdirSync(join(base, 'assets/js/casos')).map((file) => `assets/js/casos/${file}`)];
  for (const file of own) {
    const code = read(file);
    for (const [url] of code.matchAll(/https?:\/\/[^\s'"]+/g)) if (!url.startsWith('http://www.w3.org/')) problems.push(`${file} usa una dirección externa: ${url}`);
    if (/\bfetch\(|^\s*(?:import|export)\s/m.test(code)) problems.push(`${file} usa módulos o fetch, que no funcionan al abrir el archivo directamente`);
    for (const [, url] of code.matchAll(/'(assets\/[^']+)'/g)) if (!existsSync(join(base, url))) problems.push(`${file} usa un archivo que no existe: ${url}`);
    for (const [, name] of code.matchAll(/icono\('([\w-]+)'\)/g)) if (!html.includes(`id="icono-${name}"`)) problems.push(`${file} usa un icono que no existe: ${name}`);
  }
  return problems;
};
