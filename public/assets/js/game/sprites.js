/**
 * Personajes en pixel art. Cada pieza se dibuja por filas en una rejilla propia, recibe su contorno y se superpone:
 * cambiar un peinado o una prenda no obliga a tocar lo demás. Miran a la derecha; para mirar a la izquierda se reflejan.
 */
export const WIDTH = 40;
export const HEIGHT = 56;

/** Colores que elige cada persona. Las claves coinciden con AvatarCatalog en el servidor. */
export const COLORS = {
  skin: { s1: '#ffdcc2', s2: '#f3bf97', s3: '#dc9c6c', s4: '#b9764a', s5: '#8d5433', s6: '#5f3826' },
  hairColor: { negro: '#2b2636', castano: '#5b3424', miel: '#a8683a', rubio: '#e3b54d', rojizo: '#b3452c', canoso: '#b9bfcc', azul: '#3f66cf', rosa: '#d85c97' },
  color: { verde: '#39a900', azul: '#2f6fd0', rojo: '#d1463f', amarillo: '#eeb42f', morado: '#7d54c4', naranja: '#e87a2c', turquesa: '#1fa396', gris: '#66738c' },
};

const EYE = '#1c1730';
const PANTS = '#33456f';
const SHOES = '#54382f';
const GOLD = '#f6c945';

const channels = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
/** Mezcla dos colores: sirve para sacar sombras frías y luces cálidas de un solo tono. */
export function mix(from, to, amount) {
  const a = channels(from);
  const b = channels(to);
  return `#${a.map((v, i) => Math.round(v + (b[i] - v) * amount).toString(16).padStart(2, '0')).join('')}`;
}
const dark = (color, amount = 0.3) => mix(color, '#23174a', amount);
const light = (color, amount = 0.3) => mix(color, '#fff4cf', amount);

export function surface(width, height) {
  const canvas = document.createElement('canvas');
  canvas.width = width;
  canvas.height = height;
  return canvas;
}

class Part {
  constructor() { this.cells = new Map(); }

  dot(x, y, color) { if (x >= 0 && y >= 0 && x < WIDTH && y < HEIGHT) this.cells.set(y * WIDTH + x, color); return this; }

  box(x, y, w, h, color) {
    for (let j = 0; j < h; j++) for (let i = 0; i < w; i++) this.dot(x + i, y + j, color);
    return this;
  }

  /** Filas consecutivas: cada una es [inicio, fin] o varios pares seguidos. */
  rows(x, y, rows, color) {
    rows.forEach((row, j) => { for (let i = 0; i < row.length; i += 2) this.box(x + row[i], y + j, row[i + 1] - row[i] + 1, 1, color); });
    return this;
  }

  disc(cx, cy, r, color) {
    for (let y = -r; y <= r; y++) for (let x = -r; x <= r; x++) if (x * x + y * y <= r * r + r * 0.8) this.dot(cx + x, cy + y, color);
    return this;
  }

  /** Solo pinta donde ya hay color: sombras y detalles que no se salen de la pieza. */
  tint(x, y, w, h, color) {
    for (let j = y; j < y + h; j++) for (let i = x; i < x + w; i++) if (this.cells.has(j * WIDTH + i)) this.dot(i, j, color);
    return this;
  }

  stamp(target, outline = true) {
    if (outline) {
      for (const [cell, color] of this.cells) {
        const x = cell % WIDTH;
        for (const [near, inside] of [[cell - 1, x > 0], [cell + 1, x < WIDTH - 1], [cell - WIDTH, true], [cell + WIDTH, true]]) {
          if (inside && near >= 0 && near < WIDTH * HEIGHT && !this.cells.has(near)) target.set(near, mix(color, '#120d24', 0.78));
        }
      }
    }
    for (const [cell, color] of this.cells) target.set(cell, color);
  }
}

const HEAD = [[4, 11], [2, 13], [1, 14], [0, 15], [0, 15], [0, 15], [0, 15], [0, 15], [0, 15], [0, 15], [0, 15], [1, 15], [2, 14], [3, 13], [5, 11]];
/** Casquete común: cubre arriba y atrás y deja libre la cara. */
const CAP = [[5, 12], [3, 14], [1, 16], [0, 17], [0, 17], [0, 17], [0, 17], [0, 7, 11, 13, 17, 17], [0, 5], [0, 4], [0, 3], [0, 3], [0, 2]];

function cap(part, x, y, hair, rows = CAP) {
  part.rows(x, y, rows, hair);
  part.tint(x, y + 6, 3, 9, dark(hair));
  part.tint(x + 5, y + 2, 6, 1, light(hair, 0.35)).tint(x + 4, y + 3, 3, 1, light(hair, 0.35));
  return part;
}

/** Cada peinado dibuja lo que queda detrás del cuerpo y lo que va sobre la cara. */
const HAIR = {
  corto: { front: (p, x, y, c) => cap(p, x, y, c) },
  rapado: { front: (p, x, y, c) => p.rows(x + 1, y + 1, [[4, 11], [2, 13], [1, 14], [0, 15], [0, 15], [0, 4], [0, 2], [0, 2], [0, 1]], mix(c, '#8d5433', 0.15)) },
  largo: {
    back: (p, x, y, c) => p.rows(x - 2, y + 6, Array(21).fill([1, 9]).concat([[2, 9], [3, 7]]), dark(c, 0.2)).rows(x + 13, y + 8, Array(12).fill([0, 4]), dark(c, 0.35)),
    front: (p, x, y, c) => cap(p, x, y, c, [...CAP.slice(0, 12), [0, 3], [0, 3], [0, 3], [0, 2]]),
  },
  ondulado: {
    back: (p, x, y, c) => { [[0, 9], [-1, 13], [1, 17], [15, 14], [16, 10]].forEach(([dx, dy]) => p.disc(x + dx + 1, y + dy, 3, dark(c, 0.2))); },
    front: (p, x, y, c) => { cap(p, x, y, c); [[1, 5], [0, 9], [2, 2], [6, 0], [11, 0], [15, 3], [16, 6]].forEach(([dx, dy]) => p.disc(x + dx, y + dy + 1, 2, c)); p.tint(x + 5, y + 1, 5, 1, light(c)); },
  },
  rizado: {
    back: (p, x, y, c) => p.disc(x + 7, y + 7, 11, dark(c, 0.3)),
    front: (p, x, y, c) => {
      [[0, 9], [-1, 5], [1, 1], [5, -1], [9, -2], [13, 0], [16, 3], [17, 7]].forEach(([dx, dy]) => p.disc(x + dx, y + dy, 3, c));
      p.box(x + 2, y + 1, 14, 5, c);
      [[4, -1], [9, -3], [1, 3], [13, 1], [6, 3]].forEach(([dx, dy]) => p.dot(x + dx, y + dy, light(c)).dot(x + dx + 1, y + dy, light(c)));
    },
  },
  recogido: {
    back: (p, x, y, c) => p.disc(x + 4, y - 2, 4, c).tint(x + 2, y - 4, 3, 2, light(c)),
    front: (p, x, y, c) => cap(p, x, y, c),
  },
  coleta: {
    back: (p, x, y, c) => p.rows(x - 6, y + 4, [[4, 8], [2, 7], [1, 6], [0, 5], [0, 5], [0, 5], [0, 5], [0, 5], [1, 5], [1, 5], [1, 4], [2, 4], [2, 3]], c).tint(x - 5, y + 6, 1, 6, light(c)),
    front: (p, x, y, c) => cap(p, x, y, c).box(x, y + 5, 2, 3, GOLD),
  },
  trenzas: {
    back: (p, x, y, c) => { for (let i = 0; i < 5; i++) p.disc(x + 15, y + 11 + i * 3, 1, i % 2 ? dark(c) : c); },
    front: (p, x, y, c) => { cap(p, x, y, c); for (let i = 0; i < 5; i++) p.disc(x + 1, y + 13 + i * 3, 1 + (i < 3 ? 1 : 0), i % 2 ? dark(c) : light(c, 0.12)); p.box(x, y + 27, 3, 2, GOLD); },
  },
  panuelo: {
    back: (p, x, y, c, cloth) => p.rows(x - 1, y + 12, [[1, 17], [0, 18], [0, 18], [1, 18], [2, 17]], dark(cloth, 0.25)),
    front: (p, x, y, c, cloth) => {
      p.rows(x - 1, y - 1, [[6, 13], [4, 15], [2, 17], [1, 18], [0, 7, 16, 19], [0, 5, 18, 19], [0, 4, 18, 19], [0, 4, 18, 19], [0, 4, 18, 19], [0, 4, 18, 19], [0, 4, 18, 19], [0, 4, 18, 19], [0, 4, 18, 19], [0, 5, 18, 19], [0, 6, 17, 19], [1, 8, 15, 18], [2, 17], [3, 16]], cloth);
      p.tint(x - 1, y + 7, 2, 10, dark(cloth)).tint(x + 6, y + 1, 6, 1, light(cloth)).tint(x + 4, y + 2, 3, 1, light(cloth)).tint(x + 4, y + 15, 9, 1, dark(cloth));
    },
  },
};

function face(part, x, y, mood) {
  const near = x + 7;
  const far = x + 12;
  const brow = dark('#5b3424', 0.4);
  if (mood === 'happy') {
    for (const eye of [near, far]) part.dot(eye - 1, y + 8, EYE).dot(eye, y + 7, EYE).dot(eye + 1, y + 7, EYE).dot(eye + 2, y + 8, EYE);
    part.box(x + 9, y + 10, 4, 1, '#7a2330').box(x + 10, y + 11, 2, 1, '#e0606b');
  } else {
    const down = mood === 'sad' ? 1 : 0;
    for (const eye of [near, far]) part.box(eye, y + 6 + down, 2, 3 - down, EYE).dot(eye + 1, y + 6 + down, '#ffffff');
    if (mood === 'sad') part.dot(near - 1, y + 5, brow).dot(near, y + 5, brow).dot(near + 1, y + 4, brow).dot(far, y + 4, brow).dot(far + 1, y + 5, brow).box(x + 10, y + 11, 3, 1, '#7a2330').dot(x + 9, y + 12, '#7a2330');
    else if (mood === 'worry') part.dot(near, y + 5, brow).dot(near + 1, y + 4, brow).dot(far, y + 4, brow).dot(far + 1, y + 5, brow).box(x + 10, y + 11, 2, 2, '#7a2330');
    else if (mood === 'think') part.box(near, y + 4, 2, 1, brow).box(far, y + 3, 2, 1, brow).box(x + 11, y + 11, 2, 1, '#7a2330');
    else part.dot(x + 9, y + 10, '#8a3038').box(x + 10, y + 11, 2, 1, '#8a3038').dot(x + 12, y + 10, '#8a3038');
  }
}

const TORSO = [[2, 12], [1, 13], [1, 13], [1, 13], [1, 13], [1, 13], [1, 13], [1, 13], [1, 13], [1, 13], [2, 12], [2, 12]];
/** Prendas: torso, color de las mangas y largo de estas. "x" e "y" son la esquina del torso. */
const CLOTHES = {
  camiseta: { short: true, draw: (p, x, y, c) => p.box(x + 6, y, 4, 1, dark(c)).tint(x + 6, y + 5, 5, 2, light(c, 0.65)) },
  buzo: { draw: (p, x, y, c) => p.box(x + 3, y - 1, 9, 2, dark(c, 0.2)).box(x + 6, y + 1, 1, 3, '#ffffff').box(x + 9, y + 1, 1, 3, '#ffffff').tint(x + 4, y + 7, 7, 3, dark(c, 0.16)).tint(x + 1, y + 10, 13, 2, dark(c, 0.28)) },
  camisa: { sleeve: () => '#eef2fa', base: () => '#eef2fa', draw: (p, x, y, c) => p.tint(x + 1, y + 2, 4, 9, c).tint(x + 11, y + 2, 3, 9, c).tint(x + 1, y + 2, 1, 9, dark(c)).box(x + 7, y + 1, 2, 2, dark('#d1463f')).box(x + 7, y + 3, 2, 5, '#d1463f').tint(x + 4, y, 3, 1, '#ffffff').tint(x + 9, y, 3, 1, '#ffffff') },
  overol: { short: true, legs: () => '#3f5f9c', draw: (p, x, y) => p.tint(x + 3, y + 4, 9, 8, '#3f5f9c').box(x + 3, y, 2, 4, '#3f5f9c').box(x + 10, y, 2, 4, '#3f5f9c').box(x + 5, y + 6, 5, 3, '#5679b8').dot(x + 4, y + 4, GOLD).dot(x + 10, y + 4, GOLD) },
  vestido: { short: true, skirt: true, draw: (p, x, y, c) => p.box(x + 6, y, 4, 1, dark(c)).tint(x + 1, y + 8, 13, 1, light(c, 0.5)) },
  chaleco: { base: () => '#4c5876', sleeve: () => '#4c5876', draw: (p, x, y) => p.tint(x + 1, y + 1, 5, 10, '#f08a24').tint(x + 9, y + 1, 5, 10, '#f08a24').tint(x + 1, y + 5, 5, 2, '#fff2a8').tint(x + 9, y + 5, 5, 2, '#fff2a8') },
  explorador: { base: () => '#8a7446', sleeve: () => '#8a7446', legs: () => '#4d5a3a', draw: (p, x, y, c) => p.tint(x + 3, y + 5, 3, 3, '#6d5a33').tint(x + 9, y + 5, 3, 3, '#6d5a33').tint(x + 1, y + 9, 13, 1, '#4a3526').box(x + 4, y, 7, 2, c).box(x + 7, y + 2, 2, 2, c).dot(x + 7, y + 9, GOLD) },
  capa: { back: (p, x, y, c) => { p.rows(x - 4, y, [[3, 16], [2, 17], [2, 17], [1, 18], [1, 18], [1, 18], [0, 19], [0, 19], [0, 19], [0, 19], [0, 20], [0, 20], [0, 20], [0, 20], [0, 20], [1, 20], [1, 20], [1, 19]], dark(c, 0.45)); [[0, 8], [2, 13], [16, 6], [15, 12], [1, 4]].forEach(([dx, dy]) => p.tint(x - 3 + dx, y + dy, 1, 1, '#fff2a8')); }, draw: (p, x, y, c) => p.tint(x + 1, y + 9, 13, 1, dark(c, 0.5)).box(x + 3, y - 1, 9, 2, dark(c, 0.45)).box(x + 7, y, 2, 2, GOLD) },
  bata: { base: () => '#f2f6fb', sleeve: () => '#f2f6fb', coat: '#f2f6fb', draw: (p, x, y) => p.tint(x + 6, y, 4, 6, '#3fa7a0').tint(x + 7, y + 6, 1, 6, '#b9c6d8').tint(x + 3, y + 5, 2, 1, '#d1463f').tint(x + 1, y + 2, 1, 10, '#c9d5e4') },
  delantal: { draw: (p, x, y, c) => p.tint(x + 3, y + 3, 9, 9, dark(c, 0.5)).box(x + 4, y, 1, 3, dark(c, 0.5)).box(x + 10, y, 1, 3, dark(c, 0.5)).tint(x + 5, y + 7, 5, 1, light(c, 0.5)) },
};

const ACCESSORIES = {
  ninguno: () => {},
  gafas: (p, x, y) => { for (const lens of [x + 6, x + 11]) p.box(lens + 1, y + 6, 1, 3, '#e6f4ff').box(lens, y + 5, 4, 1, '#2a2440').box(lens, y + 9, 4, 1, '#2a2440').box(lens, y + 5, 1, 5, '#2a2440').box(lens + 3, y + 5, 1, 5, '#2a2440'); p.dot(x + 10, y + 6, '#2a2440').box(x + 2, y + 6, 4, 1, '#2a2440'); },
  gorra: (p, x, y, c) => p.rows(x - 1, y - 4, [[5, 13], [3, 15], [2, 16], [1, 17], [1, 17], [1, 17], [1, 22], [10, 22]], c).tint(x - 1, y + 2, 24, 2, dark(c)).tint(x + 4, y - 3, 5, 1, light(c, 0.5)).tint(x + 9, y - 2, 4, 3, '#ffffff'),
  audifonos: (p, x, y, c) => p.rows(x - 1, y - 5, [[5, 13], [3, 5, 13, 15], [2, 3, 15, 16]], '#39415c').disc(x + 1, y + 7, 3, c).tint(x, y + 5, 2, 2, light(c, 0.6)),
  bufanda: (p, x, y, c) => p.rows(x + 1, y + 14, [[1, 13], [0, 14], [0, 14], [1, 13]], '#5a3fae').rows(x + 1, y + 17, [[1, 4], [1, 4], [0, 4], [0, 3], [0, 3]], '#5a3fae').dot(x + 4, y + 15, '#fff2a8').dot(x + 9, y + 16, '#fff2a8').dot(x + 3, y + 19, '#fff2a8').tint(x + 1, y + 17, 14, 1, '#432d8a'),
  laureles: (p, x, y) => { [[0, 5], [0, 2], [2, 0], [5, -2], [11, -2], [14, 0], [16, 3]].forEach(([dx, dy], i) => p.box(x + dx, y + dy, 2, 2, i % 2 ? '#d99d1e' : GOLD).dot(x + dx + (i < 4 ? 0 : 1), y + dy - 1, '#ffe890')); },
  casco: (p, x, y) => p.rows(x - 1, y - 4, [[6, 12], [3, 15], [2, 16], [1, 17], [1, 17], [1, 17], [0, 20], [0, 20]], '#f2c230').tint(x - 1, y + 2, 22, 2, '#c8921a').tint(x + 7, y - 4, 3, 6, '#ffe58a'),
  sombrero: (p, x, y) => p.rows(x - 5, y - 4, [[8, 18], [7, 19], [7, 19], [7, 19], [6, 20], [1, 25], [0, 26], [2, 24]], '#e2c078').tint(x - 5, y, 27, 1, '#8d5433').tint(x + 4, y - 3, 6, 1, '#f6e0a6').tint(x - 5, y + 3, 27, 1, '#b48f4a'),
};

/** Posturas. Brazos: [x, y, forma]; piernas: desplazamiento horizontal y cuánto se levanta el pie. */
const STAND = { near: [0, 0], far: [0, 0] };
const STEPS = [{ near: [4, 0], far: [-3, 1] }, STAND, { near: [-3, 1], far: [4, 0] }, STAND];

function pose(name, frame) {
  switch (name) {
    case 'walk': return { bob: frame % 2 ? -1 : 0, legs: STEPS[frame % 4], swing: [-2, 0, 2, 0][frame % 4], arms: 'down' };
    case 'cheer': return { bob: frame % 2 ? -2 : 0, legs: STAND, swing: 0, arms: 'up', mood: 'happy' };
    case 'sad': return { bob: 1, legs: STAND, swing: 0, arms: 'down', mood: 'sad', drop: 1 };
    case 'worry': return { bob: frame % 2, legs: STAND, swing: 0, arms: 'down', mood: 'worry' };
    case 'think': return { bob: frame % 2, legs: STAND, swing: 0, arms: 'chin', mood: 'think' };
    case 'talk': return { bob: frame % 2, legs: STAND, swing: 0, arms: 'open' };
    default: return { bob: frame % 2, legs: STAND, swing: 0, arms: 'down' };
  }
}

function limb(part, shape, x, y, sleeve, skin, short, front) {
  const cuff = short ? 3 : 8;
  const put = (dx, dy, w, h, i) => part.box(x + dx, y + dy, w, h, i < cuff ? sleeve : skin);
  if (shape === 'up') {
    for (let i = 0; i < 9; i++) put(front ? Math.floor(i / 3) : -Math.floor(i / 3), 3 - i, 4, 1, i);
    part.box(x + (front ? 3 : -3), y - 8, 4, 3, skin);
  } else if (shape === 'chin') {
    for (let i = 0; i < 5; i++) put(0, i, 4, 1, i);
    for (let i = 0; i < 7; i++) put(1 + i, 4 - Math.floor(i / 2), 1, 4, i + 3);
    part.box(x + 7, y - 2, 4, 4, skin);
  } else if (shape === 'open') {
    for (let i = 0; i < 5; i++) put(0, i, 4, 1, i);
    for (let i = 0; i < 6; i++) put(2 + i, 4, 1, 4, i + 3);
    part.box(x + 8, y + 3, 3, 4, skin);
  } else {
    for (let i = 0; i < 9; i++) put(0, i, 4, 1, i);
    part.box(x, y + 9, 4, 3, skin);
  }
  part.tint(x, y + 1, 1, 8, dark(sleeve, 0.35));
}

function compose(avatar, name, frame) {
  const target = new Map();
  const draw = (paint, outline = true) => { const part = new Part(); paint(part); part.stamp(target, outline); };
  const { bob, legs, swing, arms, mood = 'calm', drop = 0 } = pose(name, frame);
  const skin = COLORS.skin[avatar.skin] ?? COLORS.skin.s3;
  const hair = COLORS.hairColor[avatar.hairColor] ?? COLORS.hairColor.negro;
  const cloth = COLORS.color[avatar.color] ?? COLORS.color.verde;
  const wear = CLOTHES[avatar.outfit] ?? CLOTHES.camiseta;
  const style = HAIR[avatar.hair] ?? HAIR.corto;
  const accessory = ACCESSORIES[avatar.accessory] ?? ACCESSORIES.ninguno;
  const base = wear.base?.(cloth) ?? cloth;
  const sleeve = wear.sleeve?.(cloth) ?? base;
  const pants = wear.legs?.(cloth) ?? PANTS;

  const tx = 12;
  const ty = 29 + bob;
  const hx = 11 + drop;
  const hy = 13 + bob + drop;

  if (wear.back) draw((p) => wear.back(p, tx, ty, cloth));
  if (style.back) draw((p) => style.back(p, hx - 1, hy - 3, hair, cloth));
  draw((p) => limb(p, arms === 'chin' ? 'down' : arms, tx + 12 + (arms === 'down' || arms === 'chin' ? -swing : 0), ty + 1, dark(sleeve, 0.22), dark(skin, 0.15), wear.short, true));
  for (const [side, x] of [['far', tx + 8], ['near', tx + 3]]) {
    const [shift, lift] = legs[side];
    draw((p) => {
      const tone = side === 'far' ? dark(pants, 0.28) : pants;
      for (let i = 0; i < 11 - lift; i++) p.box(x + Math.round(shift * i / 11), 40 + Math.min(i, 10), 5, 1, wear.skirt && i > 3 ? (side === 'far' ? dark(skin, 0.2) : skin) : tone);
      p.box(x + shift, 51 - lift, 6, 3, side === 'far' ? dark(SHOES, 0.3) : SHOES).tint(x + shift, 53 - lift, 6, 1, '#e8e2d2');
    });
  }
  draw((p) => {
    p.rows(tx, ty, TORSO, base);
    if (wear.skirt) p.rows(tx - 1, ty + 9, [[1, 15], [1, 15], [0, 16], [0, 16], [0, 16], [-1, 17], [-1, 17]], base);
    if (wear.coat) p.rows(tx, ty + 11, Array(6).fill([1, 13]), wear.coat);
    p.tint(tx - 2, ty, 4, 18, dark(base, 0.22));
    p.box(tx + 5, ty - 1, 5, 2, dark(skin, 0.25));
    wear.draw(p, tx, ty, cloth);
  });
  draw((p) => limb(p, arms, tx - 1 + (arms === 'down' ? swing : 0), ty + 1, sleeve, skin, wear.short, false));
  draw((p) => {
    p.rows(hx, hy, HEAD, skin);
    p.tint(hx, hy + 3, 2, 11, dark(skin, 0.2)).tint(hx + 3, hy + 13, 9, 2, dark(skin, 0.2)).box(hx + 3, hy + 7, 2, 3, dark(skin, 0.25)).dot(hx + 11, hy + 9, dark(skin, 0.28));
    p.dot(hx + 6, hy + 10, mix(skin, '#e8505b', 0.35)).dot(hx + 14, hy + 10, mix(skin, '#e8505b', 0.35));
    face(p, hx, hy, mood);
  });
  if (style.front) draw((p) => style.front(p, hx - 1, hy - 3, hair, cloth));
  // Con gorra, casco o sombrero el volumen del peinado queda debajo.
  draw((p) => accessory(p, hx, hy, cloth), avatar.accessory !== 'gafas');
  if (arms === 'chin') draw((p) => limb(p, 'chin', tx - 1 + 4, ty + 1, sleeve, skin, wear.short, false));

  const canvas = surface(WIDTH, HEIGHT);
  const context = canvas.getContext('2d');
  for (const [cell, color] of target) {
    context.fillStyle = color;
    context.fillRect(cell % WIDTH, Math.floor(cell / WIDTH), 1, 1);
  }
  return canvas;
}

const cache = new Map();

/** Dibujo del personaje, guardado: el mismo cuadro no se vuelve a componer. */
export function character(avatar, name = 'idle', frame = 0) {
  const key = [avatar.skin, avatar.hair, avatar.hairColor, avatar.outfit, avatar.color, avatar.accessory, name, frame].join();
  if (!cache.has(key)) {
    if (cache.size > 400) cache.clear();
    cache.set(key, compose(avatar, name, frame));
  }
  return cache.get(key);
}

const RATES = { idle: 700, talk: 420, think: 800, worry: 500, cheer: 240, walk: 130, sad: 900 };

/** Pinta el personaje con los pies en (x, y). */
export function drawCharacter(context, avatar, x, y, { pose: name = 'idle', time = 0, left = false } = {}) {
  const frame = Math.floor(time / RATES[name]) % (name === 'walk' ? 4 : 2);
  const sprite = character(avatar, name, frame);
  context.fillStyle = 'rgb(10 14 34 / 0.28)';
  context.fillRect(Math.round(x) - 11, Math.round(y) - 1, 22, 2);
  context.fillRect(Math.round(x) - 8, Math.round(y) + 1, 16, 1);
  context.save();
  context.translate(Math.round(x), Math.round(y) - 54);
  if (left) context.scale(-1, 1);
  context.drawImage(sprite, -20, 0);
  context.restore();
}

const pick = (list, seed) => list[seed % list.length];
const WORKWEAR = {
  salud: ['bata', 'ninguno'], industrial: ['chaleco', 'casco'], agropecuario: ['overol', 'sombrero'],
  comercio: ['delantal', 'ninguno'], tecnologia: ['buzo', 'audifonos'], oficina: ['camisa', 'gafas'],
};

/** La otra persona del caso: siempre la misma para un mismo caso y vestida según el lugar. */
export function companion(place, seed) {
  const [outfit, accessory] = WORKWEAR[place] ?? WORKWEAR.oficina;
  const n = Math.abs(seed * 7919 + 13);
  const covers = accessory === 'casco' || accessory === 'sombrero';
  return {
    skin: pick(Object.keys(COLORS.skin), n), hair: pick(covers ? ['corto', 'largo', 'coleta', 'trenzas'] : ['corto', 'recogido', 'rizado', 'largo', 'ondulado', 'coleta'], n >> 3),
    hairColor: pick(['negro', 'castano', 'miel', 'canoso', 'rojizo'], n >> 5), color: pick(Object.keys(COLORS.color), n >> 2), outfit, accessory,
  };
}
