/**
 * Compila los recursos de la plataforma, la landing y la versión offline.
 * El resultado se versiona: el servidor no necesita Node.
 */
import { spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { copyFileSync, existsSync, mkdirSync, readFileSync, readdirSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const at = (...parts) => join(root, ...parts);
const copy = (from, to) => {
  mkdirSync(dirname(at(to)), { recursive: true });
  copyFileSync(at(from), at(to));
};

/** Nombre en el sitio → nombre en Lucide. */
const ICONS = {
  gauge: 'gauge', users: 'users', clipboard: 'clipboard-list', book: 'book-open', route: 'route', chart: 'chart-column',
  trophy: 'trophy', settings: 'settings', star: 'star', medal: 'medal', flag: 'flag', flame: 'flame', compass: 'compass',
  clock: 'clock', sun: 'sun', moon: 'moon', message: 'message-circle', bulb: 'lightbulb', laptop: 'laptop', store: 'store',
  heart: 'heart-pulse', factory: 'factory', leaf: 'leaf', check: 'circle-check', graduation: 'graduation-cap', award: 'award',
  menu: 'menu', close: 'x', bell: 'bell', user: 'user', logout: 'log-out', eye: 'eye', 'eye-off': 'eye-off',
  alert: 'triangle-alert', info: 'info', plus: 'plus', pencil: 'pencil', trash: 'trash-2', download: 'download', upload: 'upload',
  back: 'arrow-left', next: 'arrow-right', play: 'play', retry: 'rotate-ccw', search: 'search', sparkles: 'sparkles',
  shield: 'shield-check', offline: 'wifi-off', file: 'file-text', key: 'key-round', database: 'database', error: 'circle-x',
  globe: 'globe', print: 'printer', lock: 'lock', brain: 'brain', robot: 'bot', wifi: 'wifi', home: 'house', mail: 'mail', login: 'log-in',
  music: 'music', volume: 'volume-2', pause: 'pause',
};

const sprite = Object.entries(ICONS).map(([name, source]) => {
  const svg = readFileSync(at('node_modules/lucide-static/icons', `${source}.svg`), 'utf8');
  const body = svg.replace(/^[\s\S]*?<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '').replace(/\s*\n\s*/g, '');
  return `<symbol id="${name}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${body}</symbol>`;
}).join('\n');
writeFileSync(at('resources/images/icons.svg'), `<svg xmlns="http://www.w3.org/2000/svg">\n<!-- Lucide, licencia ISC: https://lucide.dev/license -->\n${sprite}\n</svg>\n`);

for (const out of ['public', 'landing']) copy('node_modules/@fontsource/jersey-10/files/jersey-10-latin-400-normal.woff2', `${out}/assets/fonts/pixel.woff2`);
const targets = [
  { css: 'resources/css/app.css', out: 'public/assets' },
  { css: 'resources/css/landing.css', out: 'landing/assets' },
  { css: 'resources/css/game.css', out: 'public/assets' },
];
for (const { css, out } of targets) {
  copy('node_modules/@fontsource-variable/outfit/files/outfit-latin-wght-normal.woff2', `${out}/fonts/outfit.woff2`);
  for (const image of ['logo.webp', 'mark.webp', 'favicon.png', 'sena.webp']) copy(`resources/images/${image}`, `${out}/images/${image}`);
  copy('resources/images/icons.svg', `${out}/icons.svg`);
  const name = css.split('/').pop();
  const run = spawnSync(process.execPath, [at('node_modules/@tailwindcss/cli/dist/index.mjs'), '-i', at(css), '-o', at(out, 'css', name), '--minify'], { cwd: root, stdio: ['ignore', 'ignore', 'pipe'], encoding: 'utf8' });
  if (run.status !== 0) {
    console.error(run.stderr);
    process.exit(1);
  }
  console.log(`${out}/css/${name}: ${Math.round(readFileSync(at(out, 'css', name)).length / 1024)} KB`);
}

copy('node_modules/pdfjs-dist/legacy/build/pdf.min.mjs', 'public/assets/js/vendor/pdf.min.js');
copy('node_modules/pdfjs-dist/legacy/build/pdf.worker.min.mjs', 'public/assets/js/vendor/pdf.worker.min.js');
console.log(`Iconos: ${Object.keys(ICONS).length}`);

// Páginas de la landing: cada archivo de resources/landing empieza con un comentario que trae sus datos.
const hash = (file) => createHash('sha256').update(readFileSync(at(file))).digest('hex').slice(0, 8);
const layout = readFileSync(at('resources/landing/_layout.html'), 'utf8');
const zip = at('landing/assets/offline.zip');
const zipSize = existsSync(zip) ? `Pesa ${Math.round(statSync(zip).size / 1024)} KB` : '';
for (const file of readdirSync(at('resources/landing')).filter((name) => name.endsWith('.html') && !name.startsWith('_'))) {
  const source = readFileSync(at('resources/landing', file), 'utf8');
  const [, header, content] = source.match(/^<!--\r?\n([\s\S]*?)\r?\n-->\r?\n([\s\S]*)$/);
  const meta = Object.fromEntries(header.split(/\r?\n/).map((line) => [line.slice(0, line.indexOf(':')), line.slice(line.indexOf(':') + 1).trim()]));
  const values = {
    ...meta,
    content: content.trim(),
    zipSize,
    path: file === 'index.html' ? '' : file,
    version: hash('landing/assets/css/landing.css'),
    manualCurrent: file === 'manual_app.html' ? ' aria-current="page"' : '',
    scripts: (meta.scripts ?? '').split(', ').filter(Boolean).map((name) => `<script defer src="assets/js/${name}?v=${hash(`landing/assets/js/${name}`)}"></script>`).join('\n'),
  };
  let html = layout;
  for (let pass = 0; pass < 2; pass++) html = html.replace(/\{\{(\w+)\}\}/g, (_, key) => values[key]);
  // El navegador guarda los iconos varios días: la versión evita que falten los nuevos.
  html = html.replaceAll('assets/icons.svg#', `assets/icons.svg?v=${hash('landing/assets/icons.svg')}#`);
  if (html.includes('undefined')) throw new Error(`Falta un dato en resources/landing/${file}`);
  writeFileSync(at('landing', file), html);
}
