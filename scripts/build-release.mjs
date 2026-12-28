/**
 * Reúne en dist/public_html exactamente lo que se sube al servidor: portada, online/ y offline/.
 *
 *   node scripts/build-release.mjs                          producción
 *   node scripts/build-release.mjs --staging=/home/x/public_html   además oculta el sitio tras contraseña
 *
 * COMPOSER_CMD indica cómo ejecutar Composer si no está en el PATH.
 */
import { execSync } from 'node:child_process';
import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const out = join(root, 'dist', 'public_html');
const staging = process.argv.find((arg) => arg.startsWith('--staging='))?.slice('--staging='.length);

rmSync(join(root, 'dist'), { recursive: true, force: true });
mkdirSync(out, { recursive: true });
const copy = (from, to) => cpSync(join(root, from), join(out, to), { recursive: true });

copy('landing', '.');
copy('offline', 'offline');
for (const path of ['app', 'public', '.htaccess', '.env.example', 'resources/fonts/pdf', 'scripts/.htaccess', 'scripts/migrate.php', 'scripts/seed_demo.php', 'database/.htaccess', 'database/migrations', 'database/schema.sql', 'storage/.htaccess']) copy(path, `online/${path}`);

// Las dependencias se instalan aparte para dejar fuera las de desarrollo.
for (const file of ['composer.json', 'composer.lock']) copy(file, `online/${file}`);
execSync(`${process.env.COMPOSER_CMD ?? 'composer'} install --no-dev --classmap-authoritative --no-interaction --no-progress --quiet`, { cwd: join(out, 'online'), stdio: 'inherit' });
for (const file of ['composer.json', 'composer.lock']) rmSync(join(out, 'online', file));

if (staging) {
  const access = join(out, '.htaccess');
  const rules = `# Copia de prueba: pide contraseña y no se indexa.
AuthType Basic
AuthName "RolPlay EDU, copia de prueba"
AuthUserFile "${staging}/online/storage/.htpasswd"
Require valid-user
<IfModule mod_headers.c>
    Header always set X-Robots-Tag "noindex, nofollow"
</IfModule>

`;
  writeFileSync(access, rules + readFileSync(access, 'utf8'));
  writeFileSync(join(out, 'robots.txt'), 'User-agent: *\nDisallow: /\n');
}

const list = (folder) => readdirSync(folder, { withFileTypes: true }).flatMap((entry) => (entry.isDirectory() ? list(join(folder, entry.name)) : [join(folder, entry.name)]));
const files = list(out);
const forbidden = files.filter((file) => /[\\/](?:\.env|\.git|tests|phpunit\.xml|node_modules)(?:[\\/]|$)|\.log$/.test(file.slice(out.length).replace(/[\\/]vendor[\\/].*/, '')));
if (forbidden.length > 0 || !existsSync(join(out, 'online/vendor/autoload.php'))) {
  console.error(`El paquete no es válido:\n${forbidden.join('\n')}`);
  process.exit(1);
}
console.log(`dist/public_html: ${files.length} archivos${staging ? ', copia de prueba' : ''}`);
