/** Busca claves, hashes y datos personales en los archivos versionados. */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const RULES = {
  'clave de Google': /AIza[\w-]{35}/,
  'clave privada': /-----BEGIN [A-Z ]*PRIVATE KEY-----/,
  'token de servicio': /\b(?:gh[pousr]_\w{36}|sk-[\w-]{20,}|xox[abp]-[\w-]{10,}|AKIA[0-9A-Z]{16})\b/,
  'hash de contraseña': /\$2[aby]\$\d\d\$[./\w]{53}/,
  'correo personal': /[\w.+-]+@(?:gmail|hotmail|outlook|yahoo|live|icloud|soy\.sena|misena|sena)\.[\w.]+/i,
  'contraseña en .env': /^\s*\w*(?:PASSWORD|SECRET|API_KEY)\s*=\s*["']?[^\s"'#]+/m,
};
// Hash sin contraseña asociada: iguala el tiempo de respuesta cuando la cuenta no existe.
const ALLOWED = ['app/controllers/AuthController.php: hash de contraseña'];

const files = execFileSync('git', ['ls-files', '-z'], { encoding: 'utf8' }).split('\0').filter((file) => file && !/\.(?:png|webp|woff2|mp4|zip|pdf|z)$|(?:^|\/)vendor\/|-lock\.json$|composer\.lock$/.test(file));
const found = files.flatMap((file) => {
  const text = readFileSync(file, 'utf8');
  return Object.entries(RULES).filter(([name, rule]) => rule.test(text) && !(name === 'contraseña en .env' && !/(?:^|\/)\.env/.test(file)) && !ALLOWED.includes(`${file}: ${name}`)).map(([name]) => `${file}: ${name}`);
});
if (found.length > 0) {
  console.error(`Hay datos que no deben publicarse:\n${found.join('\n')}`);
  process.exit(1);
}
console.log(`${files.length} archivos sin secretos`);
