/**
 * Prepara la versión offline: completa la carpeta offline/ y crea un único ZIP desde ella.
 * Falla si el simulador necesitaría internet, si falta un archivo o si un caso está mal armado.
 */
import { spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { copyFileSync, existsSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { dirname, join, posix, relative, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { crc32, deflateRawSync } from 'node:zlib';
import { checkCases, checkFiles } from './check-offline.mjs';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const at = (...parts) => join(root, ...parts);
const read = (path) => readFileSync(at(path), 'utf8');
const copy = (from, to) => {
  mkdirSync(dirname(at(to)), { recursive: true });
  copyFileSync(at(from), at(to));
};

copy('node_modules/@fontsource-variable/outfit/files/outfit-latin-wght-normal.woff2', 'offline/assets/fonts/outfit.woff2');
for (const image of ['mark.webp', 'favicon.png', 'sena.webp']) copy(`resources/images/${image}`, `offline/assets/images/${image}`);
copy('node_modules/jspdf/dist/jspdf.umd.min.js', 'offline/assets/js/vendor/jspdf.umd.min.js');

const css = spawnSync(process.execPath, [at('node_modules/@tailwindcss/cli/dist/index.mjs'), '-i', at('resources/css/offline.css'), '-o', at('offline/assets/css/offline.css'), '--minify'], { cwd: root, stdio: ['ignore', 'ignore', 'pipe'], encoding: 'utf8' });
if (css.status !== 0) throw new Error(css.stderr);

// Los iconos van dentro de la página: al abrirla como archivo, el navegador no deja leerlos de otro.
const script = read('offline/assets/js/motor.js') + read('offline/assets/js/app.js');
const symbols = [...read('resources/images/icons.svg').matchAll(/<symbol id="([\w-]+)"[\s\S]*?<\/symbol>/g)]
  .filter(([, name]) => script.includes(`'${name}'`))
  .map(([symbol, name]) => symbol.replace(`id="${name}"`, `id="icono-${name}"`));
const page = read('offline/index.html').replace(/<!-- iconos -->[\s\S]*<!-- \/iconos -->/, () => `<!-- iconos -->\n<svg hidden aria-hidden="true">${symbols.join('')}</svg>\n<!-- /iconos -->`);
writeFileSync(at('offline/index.html'), page);

const list = (folder) => readdirSync(folder, { withFileTypes: true }).flatMap((entry) => (entry.isDirectory() ? list(join(folder, entry.name)) : [join(folder, entry.name)]));
const files = list(at('offline')).map((file) => relative(at('offline'), file).split(sep).join(posix.sep)).filter((file) => !['.htaccess', 'sw.js'].includes(file)).sort();

const hash = createHash('sha256');
for (const file of files) hash.update(file).update(readFileSync(at('offline', file)));
const build = { version: hash.digest('hex').slice(0, 10), files: ['./', ...files.filter((file) => file !== 'index.html')] };
writeFileSync(at('offline/sw.js'), read('offline/sw.js').replace(/^const BUILD = .*$/m, () => `const BUILD = ${JSON.stringify(build)};`));

const problems = [...checkCases(), ...checkFiles()];
if (problems.length > 0) {
  console.error(`La versión offline tiene ${problems.length} problemas:\n- ${problems.join('\n- ')}`);
  process.exit(1);
}

/** ZIP mínimo con fecha fija, para que la misma fuente produzca siempre el mismo archivo. */
const zip = (entries) => {
  const DATE = ((2026 - 1980) << 9) | (1 << 5) | 1;
  const parts = [];
  const directory = [];
  let offset = 0;
  for (const [name, content] of entries) {
    const path = Buffer.from(name, 'utf8');
    const data = deflateRawSync(content, { level: 9 });
    const common = Buffer.alloc(26);
    common.writeUInt16LE(20, 0);
    common.writeUInt16LE(0x0800, 2);
    common.writeUInt16LE(8, 4);
    common.writeUInt16LE(DATE, 8);
    common.writeUInt32LE(crc32(content), 10);
    common.writeUInt32LE(data.length, 14);
    common.writeUInt32LE(content.length, 18);
    common.writeUInt16LE(path.length, 22);
    parts.push(Buffer.from('504b0304', 'hex'), common, path, data);
    const tail = Buffer.alloc(14);
    tail.writeUInt32LE(offset, 10);
    directory.push(Buffer.from('504b01021400', 'hex'), common, tail, path);
    offset += 30 + path.length + data.length;
  }
  const central = Buffer.concat(directory);
  const end = Buffer.alloc(22);
  end.write('504b0506', 'hex');
  end.writeUInt16LE(entries.length, 8);
  end.writeUInt16LE(entries.length, 10);
  end.writeUInt32LE(central.length, 12);
  end.writeUInt32LE(offset, 16);
  return Buffer.concat([...parts, central, end]);
};

const readme = 'RolPlay EDU, versión offline\r\n\r\n1. Descomprime toda la carpeta. No la abras desde dentro del ZIP.\r\n2. Abre index.html con doble clic.\r\n\r\nNo necesita internet. Tu progreso se guarda solo en el navegador de este equipo.\r\n';
const archive = zip([['LEEME.txt', Buffer.from(`\ufeff${readme}`, 'utf8')], ...files.map((file) => [file, readFileSync(at('offline', file))])].map(([name, content]) => [`rolplay-edu-offline/${name}`, content]));
writeFileSync(at('landing/assets/offline.zip'), archive);
console.log(`offline/: ${files.length} archivos, versión ${build.version}. ZIP: ${Math.round(archive.length / 1024)} KB`);
if (!existsSync(at('landing/assets/offline.zip'))) process.exit(1);
