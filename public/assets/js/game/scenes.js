/** Escenarios en pixel art. "paint" dibuja lo fijo una vez; "live" añade lo que se mueve. Todo se coloca desde el centro. */
import { mix } from './sprites.js';

export const PLACES = ['oficina', 'tecnologia', 'comercio', 'salud', 'industrial', 'agropecuario'];
const tick = (time, step, frames) => Math.floor(time / step) % frames;

/** Azar repetible: la misma semilla dibuja siempre lo mismo. */
export function seeded(seed) {
  let value = (seed * 2654435761) >>> 0 || 1;
  return () => {
    value ^= value << 13; value >>>= 0;
    value ^= value >>> 17;
    value ^= value << 5; value >>>= 0;
    return value / 4294967296;
  };
}

const box = (g, x, y, w, h, color) => { g.fillStyle = color; g.fillRect(Math.round(x), Math.round(y), Math.round(w), Math.round(h)); };
function disc(g, cx, cy, r, color) {
  g.fillStyle = color;
  for (let y = -r; y <= r; y++) {
    const half = Math.floor(Math.sqrt(r * r + r * 0.6 - y * y));
    if (half >= 0) g.fillRect(Math.round(cx) - half, Math.round(cy) + y, half * 2 + 1, 1);
  }
}
function triangle(g, cx, top, half, height, color) {
  g.fillStyle = color;
  for (let y = 0; y < height; y++) { const w = Math.round(half * y / height); g.fillRect(Math.round(cx) - w, Math.round(top) + y, w * 2 + 1, 1); }
}
/** Degradado de franjas con trama, como en las consolas de 16 bits. */
function bands(g, x, y, w, h, colors) {
  const step = h / colors.length;
  colors.forEach((color, i) => {
    box(g, x, y + i * step, w, step + 1, color);
    if (i === 0) return;
    g.fillStyle = colors[i - 1];
    for (let row = 0; row < 3; row++) for (let px = (row % 2); px < w; px += row === 2 ? 4 : 2) g.fillRect(x + px, Math.round(y + i * step) + row, 1, 1);
  });
}
function framed(g, x, y, w, h, color, edge = '#1f2238') { box(g, x - 1, y - 1, w + 2, h + 2, edge); box(g, x, y, w, h, color); box(g, x, y, w, 1, mix(color, '#ffffff', 0.35)); box(g, x, y + h - 1, w, 1, mix(color, '#1b1440', 0.3)); }

function room(g, w, h, { wall, floor, trim }) {
  const horizon = h - 30;
  bands(g, 0, 0, w, horizon, [mix(wall, '#1b1440', 0.22), mix(wall, '#1b1440', 0.1), wall, mix(wall, '#ffffff', 0.1)]);
  box(g, 0, horizon - 5, w, 5, trim);
  box(g, 0, horizon - 5, w, 1, mix(trim, '#ffffff', 0.35));
  box(g, 0, horizon, w, 30, floor);
  g.fillStyle = mix(floor, '#1b1440', 0.18);
  for (let i = 0; i < 4; i++) g.fillRect(0, horizon + [3, 8, 15, 24][i], w, 1);
  for (let i = -14; i <= 14; i++) for (let y = 0; y < 30; y++) g.fillRect(Math.round(w / 2 + i * (11 + y * 0.55)), horizon + y, 1, 1);
  box(g, 0, horizon, w, 2, mix(floor, '#1b1440', 0.4));
  return horizon;
}

function windowPane(g, x, y, w, h, sky) {
  framed(g, x - 2, y - 2, w + 4, h + 4, '#f3ead8');
  bands(g, x, y, w, h, sky);
}
function skyline(g, x, y, w, h, seed) {
  const random = seeded(seed);
  for (let px = 0; px < w;) {
    const bw = Math.min(w - px, 6 + Math.floor(random() * 8));
    const bh = Math.floor(h * (0.25 + random() * 0.5));
    box(g, x + px, y + h - bh, bw, bh, random() > 0.5 ? '#5b7fa6' : '#476a94');
    for (let j = 3; j < bh - 1; j += 4) for (let i = 2; i < bw - 1; i += 3) if (random() > 0.45) box(g, x + px + i, y + h - bh + j, 1, 2, '#ffe9a3');
    px += bw;
  }
}
function plant(g, x, y) {
  box(g, x - 4, y - 8, 9, 8, '#b3573a'); box(g, x - 5, y - 9, 11, 2, '#cf6f4c');
  for (const [dx, dy, r] of [[-4, -14, 3], [4, -15, 3], [0, -19, 4], [-2, -12, 3], [3, -11, 2]]) disc(g, x + dx, y + dy, r, dx > 0 ? '#2f8a3a' : '#43a548');
  box(g, x - 1, y - 20, 1, 2, '#8ed66e'); box(g, x - 5, y - 15, 2, 1, '#8ed66e');
}
function shelf(g, x, y, w, rows, colors, seed) {
  const random = seeded(seed);
  framed(g, x, y, w, rows * 14 + 2, '#6b4630');
  for (let r = 0; r < rows; r++) {
    box(g, x + 2, y + 2 + r * 14, w - 4, 12, '#3b2620');
    for (let px = x + 3; px < x + w - 5;) {
      const bw = 2 + Math.floor(random() * 4);
      const bh = 6 + Math.floor(random() * 5);
      const color = colors[Math.floor(random() * colors.length)];
      box(g, px, y + 14 + r * 14 - bh, bw, bh, color); box(g, px, y + 14 + r * 14 - bh, 1, bh, mix(color, '#ffffff', 0.35));
      px += bw + (random() > 0.75 ? 3 : 1);
    }
  }
}
function table(g, x, y, w, color) {
  box(g, x, y, w, 4, color); box(g, x, y, w, 1, mix(color, '#ffffff', 0.35)); box(g, x + 1, y + 4, w - 2, 2, mix(color, '#1b1440', 0.35));
  box(g, x + 3, y + 6, 4, 14, mix(color, '#1b1440', 0.25)); box(g, x + w - 7, y + 6, 4, 14, mix(color, '#1b1440', 0.25));
}
function monitor(g, x, y, w, h) { framed(g, x, y, w, h, '#14203a', '#0f1424'); box(g, x + w / 2 - 2, y + h + 1, 4, 3, '#39415c'); box(g, x + w / 2 - 6, y + h + 4, 12, 1, '#4e587a'); }
function code(g, x, y, w, h, time, colors) {
  const shift = tick(time, 260, 1000);
  for (let line = 0; line < Math.floor(h / 3); line++) {
    const n = line + shift;
    box(g, x + (n * 5) % 4, y + line * 3, Math.min(w - 4, 3 + (n * 7) % (w - 4)), 1, colors[n % colors.length]);
  }
}

const ROOMS = {
  oficina: {
    paint(g, w, h) {
      const y = room(g, w, h, { wall: '#c9a877', floor: '#9a6a48', trim: '#7c4f38' });
      const c = w / 2;
      windowPane(g, c - 32, 14, 64, 40, ['#6fb7e6', '#8ccbef', '#b5e0f4', '#e3f2ea']);
      skyline(g, c - 32, 14, 64, 40, 7);
      box(g, c - 1, 14, 2, 40, '#f3ead8'); box(g, c - 36, 56, 72, 3, '#fff8e6');
      shelf(g, c - 98, 24, 40, 4, ['#d1463f', '#2f6fd0', '#eeb42f', '#39a900', '#7d54c4', '#f1ead9'], 4);
      table(g, c + 88, y - 16, 56, '#a8683a'); monitor(g, c + 100, y - 36, 24, 15);
      plant(g, c - 46, y - 1); shelf(g, c + 146, 30, 44, 3, ['#2f6fd0', '#f1ead9', '#1fa396'], 9); plant(g, c - 116, y - 1);
      framed(g, c + 56, 20, 26, 20, '#f7f1de'); box(g, c + 59, 32, 3, 5, '#39a900'); box(g, c + 64, 29, 3, 8, '#2f6fd0'); box(g, c + 69, 25, 3, 12, '#eeb42f'); box(g, c + 74, 27, 3, 10, '#d1463f');
      shelf(g, c - 170, 30, 44, 3, ['#eeb42f', '#39a900', '#f1ead9'], 12);
    },
    live(g, w, h, time) {
      const c = w / 2;
      disc(g, c + 96, 24, 8, '#1f2238'); disc(g, c + 96, 24, 7, '#fffaf0');
      const angle = time / 9000; box(g, c + 96, 19, 1, 5, '#1f2238'); box(g, c + 96 + Math.round(Math.cos(angle) * 4), 24 + Math.round(Math.sin(angle) * 4), 1, 1, '#d1463f'); box(g, c + 96, 24, 1, 1, '#d1463f');
      code(g, c + 102, h - 30 - 33, 18, 9, time, ['#5fd37a', '#8ccbef', '#f1ead9']);
    },
  },
  tecnologia: {
    paint(g, w, h) {
      const y = room(g, w, h, { wall: '#3a4a86', floor: '#4b5578', trim: '#27315c' });
      const c = w / 2;
      for (const x of [c - 108, c - 84, c + 132, c + 156]) {
        framed(g, x, 20, 20, y - 21, '#262d4a', '#12162a');
        for (let i = 0; i < 6; i++) { box(g, x + 2, 24 + i * 9, 16, 7, '#374068'); box(g, x + 11, 26 + i * 9, 6, 1, '#1b2038'); box(g, x + 11, 28 + i * 9, 6, 1, '#1b2038'); }
      }
      framed(g, c - 34, 14, 68, 38, '#101a33', '#0c1122'); box(g, c - 2, 53, 4, 3, '#27315c');
      box(g, 0, 8, w, 1, '#7fe3ff'); box(g, 0, 9, w, 1, '#3d6fb5');
      table(g, c + 74, y - 16, 52, '#66738c'); monitor(g, c + 78, y - 36, 20, 15); monitor(g, c + 102, y - 36, 20, 15);
      framed(g, c + 60, 16, 20, 26, '#7d54c4'); disc(g, c + 70, 27, 5, '#f6c945'); box(g, c + 65, 36, 10, 2, '#ffffff');
      framed(g, c - 58, 18, 16, 22, '#1fa396'); box(g, c - 54, 23, 8, 2, '#ffffff'); box(g, c - 54, 27, 8, 2, '#bff3ea'); box(g, c - 54, 31, 5, 2, '#bff3ea');
      plant(g, c - 50, y - 1);
    },
    live(g, w, h, time) {
      const c = w / 2;
      const colors = ['#5fd37a', '#ffcf5c', '#7fe3ff'];
      [c - 108, c - 84, c + 132, c + 156].forEach((x, r) => { for (let i = 0; i < 6; i++) for (let k = 0; k < 3; k++) if ((i * 3 + k + r + tick(time, 500, 7)) % 4) box(g, x + 4 + k * 2, 27 + i * 9, 1, 1, colors[(i + k + r) % 3]); });
      code(g, c - 30, 18, 38, 30, time, ['#5fd37a', '#7fe3ff', '#ffcf5c', '#f08ac0']);
      for (let i = 0; i < 7; i++) { const v = 4 + Math.round(8 + 8 * Math.sin(time / 700 + i * 1.3)); box(g, c + 12 + i * 3, 48 - v, 2, v, i % 2 ? '#7fe3ff' : '#4a9fe0'); }
      code(g, c + 80, h - 63, 16, 9, time, colors); code(g, c + 104, h - 63, 16, 9, time + 900, colors);
    },
  },
  comercio: {
    paint(g, w, h) {
      const y = room(g, w, h, { wall: '#e6c48d', floor: '#c98d5e', trim: '#a24b3a' });
      const c = w / 2;
      const goods = ['#d1463f', '#eeb42f', '#39a900', '#2f6fd0', '#e87a2c', '#f1ead9', '#d85c97'];
      shelf(g, c - 32, 26, 64, 3, goods, 5); shelf(g, c - 116, 26, 58, 4, goods, 8); shelf(g, c + 120, 26, 58, 4, goods, 14); shelf(g, c - 182, 26, 58, 4, goods, 21);
      for (let x = -8; x < w; x += 16) { box(g, x, 0, 8, 12, '#d1463f'); box(g, x + 8, 0, 8, 12, '#fff3dd'); disc(g, x + 3, 12, 3, '#d1463f'); disc(g, x + 11, 12, 3, '#fff3dd'); }
      box(g, 0, 0, w, 2, '#8d2f2b');
      box(g, c + 74, y - 18, 58, 20, '#8a5334'); box(g, c + 72, y - 21, 62, 4, '#d9a066'); box(g, c + 72, y - 21, 62, 1, '#f3cd9b');
      for (let i = 0; i < 4; i++) box(g, c + 78 + i * 14, y - 14, 10, 13, '#754528');
      framed(g, c + 84, y - 32, 18, 10, '#4c5876'); box(g, c + 86, y - 38, 12, 6, '#1f2238'); box(g, c + 87, y - 37, 10, 4, '#8ed66e'); box(g, c + 112, y - 28, 10, 7, '#c98d5e'); box(g, c + 113, y - 31, 3, 3, '#d1463f'); box(g, c + 117, y - 32, 3, 4, '#39a900');
      box(g, c - 50, y - 12, 18, 12, '#a8683a'); for (let i = 0; i < 4; i++) disc(g, c - 47 + i * 4, y - 13, 2, i % 2 ? '#e87a2c' : '#d1463f');
    },
    live(g, w, h, time) {
      const c = w / 2;
      framed(g, c + 44, 26 + (tick(time, 900, 2) ? 1 : 0), 24, 12, '#0f6b34'); const y = 30 + (tick(time, 900, 2) ? 1 : 0);
      box(g, c + 48, y, 3, 4, '#ffffff'); box(g, c + 53, y, 3, 4, '#ffffff'); box(g, c + 58, y, 3, 4, '#ffe58a'); box(g, c + 63, y, 2, 4, '#ffffff'); box(g, c + 50, 17, 1, y - 21, '#5b3424'); box(g, c + 62, 17, 1, y - 21, '#5b3424');
    },
  },
  salud: {
    paint(g, w, h) {
      const y = room(g, w, h, { wall: '#a9dcd6', floor: '#c9d8e2', trim: '#4fa9a3' });
      const c = w / 2;
      windowPane(g, c - 26, 16, 52, 36, ['#8ccbef', '#b5e0f4', '#d9f1f5', '#f3fbf4']);
      disc(g, c - 8, 44, 9, '#6fbf73'); disc(g, c + 10, 47, 8, '#58a862'); box(g, c - 26, 48, 52, 4, '#58a862');
      box(g, c - 30, 14, 8, 40, '#f7fbff'); box(g, c + 22, 14, 8, 40, '#f7fbff'); for (let i = 0; i < 3; i++) { box(g, c - 28 + i * 3, 16, 1, 37, '#cfdfea'); box(g, c + 24 + i * 3, 16, 1, 37, '#cfdfea'); }
      framed(g, c + 54, 16, 20, 20, '#ffffff'); box(g, c + 61, 19, 6, 14, '#d1463f'); box(g, c + 57, 23, 14, 6, '#d1463f');
      framed(g, c - 96, 22, 36, 22, '#e9f3f8'); box(g, c - 79, 23, 1, 20, '#9fb7c6'); for (const [x, color] of [[-92, '#e87a2c'], [-87, '#2f6fd0'], [-74, '#39a900'], [-69, '#d1463f']]) box(g, c + x, 32, 4, 9, color);
      box(g, c + 84, y - 14, 64, 7, '#ffffff'); box(g, c + 84, y - 8, 64, 3, '#7fc4e8'); box(g, c + 86, y - 20, 16, 7, '#f3f8ff'); box(g, c + 104, y - 16, 44, 9, '#5fb6cf'); box(g, c + 84, y - 5, 3, 9, '#7c8aa6'); box(g, c + 145, y - 5, 3, 9, '#7c8aa6'); box(g, c + 82, y - 28, 3, 32, '#7c8aa6');
      box(g, c - 56, 20, 1, y - 20, '#7c8aa6'); box(g, c - 60, 20, 9, 1, '#7c8aa6'); framed(g, c - 63, 22, 7, 11, '#d4f0ff'); box(g, c - 60, y - 1, 9, 2, '#5b6785');
      monitor(g, c + 106, 24, 34, 22); plant(g, c - 108, y - 1); framed(g, c - 160, 26, 30, 38, '#f7fbff'); box(g, c - 154, 32, 18, 2, '#4fa9a3'); box(g, c - 154, 38, 14, 2, '#9fb7c6'); box(g, c - 154, 43, 18, 2, '#9fb7c6');
    },
    live(g, w, h, time) {
      const c = w / 2 + 109;
      const beat = [0, 0, 0, -1, 0, 0, 3, -8, 5, 0, 0, -2, 0, 0];
      const now = tick(time, 60, 28);
      for (let i = 0; i < 28; i++) if ((now - i + 28) % 28 < 22) box(g, c + i, 35 + beat[i % 14], 1, 2, (now - i + 28) % 28 < 3 ? '#e9ffe0' : '#5fd37a');
      box(g, w / 2 - 60, 34 + tick(time, 220, 8), 1, 2, '#8ccbef');
    },
  },
  industrial: {
    paint(g, w, h) {
      const y = room(g, w, h, { wall: '#8a93a8', floor: '#737b90', trim: '#4c5876' });
      const c = w / 2;
      for (let x = c - 200; x < w; x += 50) windowPane(g, x + 8, 14, 34, 18, ['#f7d79a', '#f3c27c', '#e9a468']);
      box(g, 0, 38, w, 5, '#5b6785'); box(g, 0, 38, w, 1, '#aab4c9');
      for (let x = 0; x < w; x += 24) { box(g, x, 38, 1, 5, '#3e475f'); }
      for (const x of [c - 130, c + 126]) { box(g, x, 0, 9, y, '#6a748d'); box(g, x, 0, 2, y, '#9aa5bd'); for (let k = 6; k < y; k += 12) box(g, x + 4, k, 1, 1, '#2d3450'); }
      framed(g, c - 112, y - 34, 40, 34, '#d18a2c'); box(g, c - 108, y - 30, 20, 10, '#1f2238'); box(g, c - 82, y - 29, 4, 4, '#d1463f'); box(g, c - 82, y - 22, 4, 4, '#5fd37a'); box(g, c - 108, y - 14, 32, 3, '#a8641a'); box(g, c - 108, y - 8, 32, 3, '#a8641a');
      box(g, c + 40, y - 14, w, 4, '#2d3450'); box(g, c + 40, y - 10, w, 3, '#454f6d'); for (let x = c + 46; x < w; x += 26) box(g, x, y - 7, 4, 10, '#39415c');
      for (let x = -((w / 2) % 12) - 12; x < w; x += 12) { g.fillStyle = '#f2c230'; for (let k = 0; k < 4; k++) g.fillRect(Math.round(x + k), y - 5 + k, 6, 1); }
      framed(g, c - 60, 48, 22, 16, '#f2c230'); triangle(g, c - 49, 50, 6, 10, '#1f2238'); box(g, c - 49, 54, 1, 3, '#f2c230'); box(g, c - 49, 58, 1, 1, '#f2c230');
    },
    live(g, w, h, time) {
      const y = h - 30;
      const c = w / 2;
      const travel = (time / 60) % 40;
      for (let x = c + 24 + travel; x < w + 10; x += 40) if (x > c + 40) { framed(g, x, y - 26, 13, 11, '#c08a52'); box(g, x + 5, y - 26, 3, 11, '#e4c08c'); }
      const turn = tick(time, 180, 4);
      for (const [gx, gy, r, dir] of [[c - 6, 54, 11, 1], [c + 13, 60, 7, -1]]) {
        for (let k = 0; k < 8; k++) { const a = Math.PI / 4 * k + dir * turn * Math.PI / 16; box(g, gx + Math.cos(a) * (r + 1) - 1, gy + Math.sin(a) * (r + 1) - 1, 3, 3, '#4c5876'); }
        disc(g, gx, gy, r, '#4c5876'); disc(g, gx, gy, r - 2, '#aab4c9'); disc(g, gx, gy, 2, '#39415c');
      }
      for (let i = 0; i < 3; i++) { const p = ((time / 2600) + i / 3) % 1; g.globalAlpha = 0.5 * (1 - p); disc(g, c - 92 + p * 8, y - 36 - p * 26, 2 + Math.round(p * 4), '#eef2fa'); g.globalAlpha = 1; }
    },
  },
  agropecuario: {
    paint(g, w, h) {
      const c = w / 2;
      const y = h - 30;
      bands(g, 0, 0, w, y - 14, ['#5fb4e8', '#7cc6ee', '#a2daf2', '#d3f0ee']);
      const range = (base, color, seed, size) => { const random = seeded(seed); for (let x = -20; x < w + 40; x += size) triangle(g, c + (x - w / 2) + random() * 12, base - 16 - random() * size * 0.5, size, 60, color); };
      range(y - 22, '#7fa9c9', 3, 44); range(y - 12, '#5d9a86', 8, 36);
      box(g, 0, y - 16, w, 20, '#6bbf4a'); for (let x = 0; x < w; x += 7) disc(g, x, y - 16, 4, '#57ab42');
      box(g, 0, y, w, 30, '#b9824e'); for (let r = 0; r < 4; r++) { const ry = y + [2, 8, 16, 25][r]; box(g, 0, ry, w, 2, '#9a6539'); for (let x = (r * 5) % 9; x < w; x += 10 + r * 2) { box(g, x, ry - 3 - r, 1, 4 + r, '#2f8a3a'); box(g, x - 1 - (r > 1 ? 1 : 0), ry - 3 - r, 1, 2, '#6fd04f'); box(g, x + 1 + (r > 1 ? 1 : 0), ry - 4 - r, 1, 2, '#6fd04f'); } }
      const barn = c + 88; box(g, barn, y - 40, 52, 34, '#c1443a'); for (let i = 0; i < 6; i++) box(g, barn + 3 + i * 9, y - 40, 1, 34, '#9c3230'); triangle(g, barn + 26, y - 60, 32, 21, '#7c4f38'); triangle(g, barn + 26, y - 56, 24, 17, '#d85a4c'); box(g, barn + 17, y - 26, 18, 20, '#5b3424'); box(g, barn + 25, y - 26, 1, 20, '#f3ead8'); box(g, barn + 21, y - 48, 10, 8, '#3b2620'); 
      const tree = c - 98; box(g, tree - 2, y - 40, 5, 34, '#7c4f38'); disc(g, tree, y - 50, 14, '#2f8a3a'); disc(g, tree - 9, y - 42, 9, '#3f9f45'); disc(g, tree + 10, y - 42, 9, '#277a35'); disc(g, tree - 3, y - 56, 6, '#5cc24f'); for (const [dx, dy] of [[-8, -46], [5, -52], [9, -41], [-1, -42]]) disc(g, tree + dx, y + dy, 1, '#f6843c');
      for (let x = (c % 18) - 18; x < w; x += 18) { box(g, x, y - 14, 3, 14, '#e9d5ac'); box(g, x, y - 14, 1, 14, '#fff3d4'); } box(g, 0, y - 11, w, 2, '#dcc598'); box(g, 0, y - 5, w, 2, '#dcc598');
    },
    live(g, w, h, time) {
      disc(g, w / 2 + 34, 20, 9, '#ffe27a'); disc(g, w / 2 + 34, 20, 7, '#fff4b8');
      for (let i = 0; i < 4; i++) { const x = ((time / 120 + i * 90) % (w + 60)) - 30; const y = 12 + (i * 13) % 24; disc(g, x, y, 5, '#ffffff'); disc(g, x + 7, y + 1, 4, '#ffffff'); disc(g, x - 7, y + 2, 3, '#ffffff'); box(g, x - 9, y + 3, 20, 2, '#e2f2fa'); }
    },
  },
};

const LANDS = {
  /** Fogata: pausa y regreso al campamento. */
  campamento: {
    paint(g, w, h) {
      const c = w / 2;
      const y = h - 30;
      bands(g, 0, 0, w, y, ['#141a3e', '#1b2450', '#263368', '#3a4580', '#5b5a94']);
      disc(g, c + 62, 22, 10, '#fff4cf'); disc(g, c + 58, 20, 8, '#263368');
      const random = seeded(11);
      for (let x = -10; x < w + 20; x += 22) triangle(g, x + random() * 10, y - 34 - random() * 14, 24, 50, '#222b58');
      for (let x = -4; x < w + 10; x += 13) { const top = y - 24 - random() * 18; for (let k = 0; k < 3; k++) triangle(g, x, top + k * 7, 7 + k * 2, 12, '#16243c'); }
      box(g, 0, y, w, 30, '#27413f'); box(g, 0, y, w, 2, '#3b6153'); for (let i = 0; i < 60; i++) box(g, random() * w, y + 3 + random() * 26, 2, 1, '#355750');
      triangle(g, c - 78, y - 36, 30, 40, '#c4632c'); triangle(g, c - 78, y - 36, 20, 40, '#e88a3c'); triangle(g, c - 78, y - 18, 9, 22, '#3a2030');
      box(g, c + 66, y + 2, 24, 7, '#7c4f38'); box(g, c + 66, y + 2, 24, 2, '#a0704f'); disc(g, c + 66, y + 5, 3, '#c79a6a');
    },
    live(g, w, h, time) {
      const random = seeded(5);
      for (let i = 0; i < 40; i++) { const x = random() * w; const y = random() * (h - 80); if ((i + tick(time, 700, 5)) % 5) box(g, x, y, 1, 1, i % 4 ? '#c8d2ff' : '#ffffff'); }
      const c = w / 2;
      const y = h - 14;
      const f = tick(time, 140, 4);
      g.globalAlpha = 0.16; disc(g, c, y - 6, 30 + (f % 2), '#ffb347'); disc(g, c, y - 6, 20, '#ffd27a'); g.globalAlpha = 1;
      box(g, c - 11, y - 1, 22, 4, '#5b3424'); box(g, c - 8, y + 1, 18, 3, '#7c4f38');
      const tongues = [[-5, 11], [0, 18], [5, 12]];
      tongues.forEach(([dx, size], i) => { const s = size + ((f + i) % 3) * 2; triangle(g, c + dx + ((f + i) % 2), y - s, 4, s, '#ef5b2a'); triangle(g, c + dx, y - s * 0.65, 3, s * 0.65, '#ffb52e'); }); triangle(g, c, y - 7, 2, 7, '#fff3b0');
      for (let i = 0; i < 5; i++) { const p = ((time / 2200) + i / 5) % 1; if (p < 0.9) box(g, c - 7 + i * 4 + Math.sin(p * 6 + i) * 4, y - 16 - p * 46, 1, 1, '#ffcf5c'); }
    },
  },
  /** Cima al amanecer: portada, personaje y victoria. */
  cumbre: {
    paint(g, w, h) {
      const c = w / 2;
      const y = h - 30;
      bands(g, 0, 0, w, y, ['#2b4a8a', '#4a72b5', '#7fa6d6', '#f3bf97', '#ffd98f']);
      disc(g, c, y - 22, 19, '#ffe9a3'); disc(g, c, y - 22, 16, '#fff7d6');
      const random = seeded(17);
      const range = (base, color, snow, size) => { for (let x = -20; x < w + 40; x += size * 1.1) { const px = x + random() * 10; const top = base - size * (0.6 + random() * 0.5); triangle(g, px, top, size, base - top + 30, color); if (snow) triangle(g, px, top, size * 0.22, (base - top + 30) * 0.22, snow); } };
      range(y - 2, '#8a9cc8', '#f4f6ff', 42); range(y + 4, '#4f7f8f', null, 34);
      box(g, 0, y - 8, w, 10, '#3f8f5a'); for (let x = 0; x < w; x += 6) disc(g, x, y - 8, 3 + (x % 4), '#3f8f5a');
      box(g, 0, y, w, 30, '#5cb04a'); box(g, 0, y, w, 2, '#8ed66e'); for (let i = 0; i < 70; i++) box(g, random() * w, y + 4 + random() * 24, 1, 2, i % 3 ? '#479a3e' : '#a7e37f');
      for (let i = 0; i < 9; i++) { const x = random() * w; box(g, x, y + 8 + random() * 18, 2, 2, ['#ffffff', '#ffcf5c', '#f08ac0'][i % 3]); }
    },
    live(g, w, h, time) {
      for (let i = 0; i < 4; i++) { const x = ((time / 160 + i * 100) % (w + 80)) - 40; const y = 10 + (i * 17) % 32; g.globalAlpha = 0.85; disc(g, x, y, 4, '#ffffff'); disc(g, x + 7, y + 1, 3, '#ffffff'); box(g, x - 8, y + 2, 20, 2, '#ffffff'); g.globalAlpha = 1; }
    },
  },
};

/** Luz del caso final: atardecer denso y haces lentos. */
export function finale(g, w, h, time) {
  g.save();
  g.globalCompositeOperation = 'multiply'; box(g, 0, 0, w, h, '#ffc48f');
  g.globalCompositeOperation = 'screen'; g.globalAlpha = 0.24;
  for (let i = 0; i < 3; i++) { const x = w * (0.2 + i * 0.3) + Math.sin(time / 2600 + i) * 10; g.fillStyle = '#ff9d3c'; for (let y = 0; y < h; y += 2) g.fillRect(Math.round(x - y * 0.35), y, 16, 2); }
  g.restore();
}

export const scene = (name) => LANDS[name] ?? ROOMS[name] ?? ROOMS.oficina;

export function confetti(g, w, h, time) {
  const random = seeded(29);
  const colors = ['#39a900', '#ffcf5c', '#2f6fd0', '#d85c97', '#ffffff'];
  for (let i = 0; i < 46; i++) { const speed = 0.02 + random() * 0.03; const y = (random() * h + time * speed) % h; box(g, random() * w + Math.sin(time / 500 + i) * 4, y, 2, 1 + tick(time + i * 90, 200, 2), colors[i % 5]); }
}

export function flag(g, x, y, time, color = '#39a900') {
  box(g, x, y - 46, 2, 46, '#e9eef8'); box(g, x + 1, y - 46, 1, 46, '#8a93a8');
  for (let i = 0; i < 20; i++) { const wave = Math.round(Math.sin(time / 260 + i / 3)); box(g, x + 2 + i, y - 45 + wave, 1, 13, i % 7 === 6 ? mix(color, '#1b1440', 0.2) : color); }
  disc(g, x, y - 47, 1, '#ffcf5c');
}

/* ---------- Mapa ---------- */

/** Las mismas proporciones están en game.css para colocar los botones de cada parada. */
export const TRAIL = {
  wide: [[0.11, 0.7], [0.3, 0.4], [0.5, 0.7], [0.7, 0.4], [0.89, 0.64]],
  tall: [[0.24, 0.82], [0.74, 0.7], [0.26, 0.53], [0.74, 0.36], [0.4, 0.17]],
};
export const trailFor = (w, h) => TRAIL[w > h ? 'wide' : 'tall'].map(([x, y]) => [Math.round(x * w), Math.round(y * h)]);
/** Punto del camino entre dos paradas, con una curva suave. */
export function along([ax, ay], [bx, by], t) {
  const cx = (ax + bx) / 2 + (by - ay) * 0.22;
  const cy = (ay + by) / 2 - (bx - ax) * 0.22;
  const u = 1 - t;
  return [u * u * ax + 2 * u * t * cx + t * t * bx, u * u * ay + 2 * u * t * cy + t * t * by];
}

export function paintMap(g, w, h, seed) {
  const random = seeded(seed + 3);
  const points = trailFor(w, h);
  box(g, 0, 0, w, h, '#6fbf57');
  for (let i = 0; i < w * h / 420; i++) disc(g, random() * w, random() * h, 5 + random() * 12, random() > 0.5 ? '#7ccb60' : '#62b14f');
  for (let i = 0; i < w * h / 90; i++) { const x = random() * w; const y = random() * h; box(g, x, y, 1, 2, '#4f9c45'); box(g, x + 2, y + 1, 1, 1, '#a5e27c'); }
  // Río: cruza el mapa sin tapar las paradas.
  const river = [0.18, 0.62][Math.floor(random() * 2)];
  for (let i = 0; i <= (w > h ? h : w); i++) {
    const bend = Math.sin(i / 17 + seed) * 7 + Math.sin(i / 7) * 2;
    const [x, y, rw, rh] = w > h ? [river * w + bend + i * 0.12, i, 11, 1] : [i, (river + 0.02) * h + bend, 1, 11];
    box(g, x - (w > h ? 2 : 0), y - (w > h ? 0 : 2), rw + (w > h ? 4 : 0), rh + (w > h ? 0 : 4), '#e3cf94'); 
    box(g, x, y, rw, rh, '#3f9fd8');
    if (i % 9 < 3) box(g, x + (w > h ? 4 : 0), y + (w > h ? 0 : 5), w > h ? 3 : 1, 1, '#9fdcf5');
  }
  // Camino.
  for (const [r, color] of [[5, '#a87b4c'], [4, '#e6c78e']]) for (let i = 0; i < points.length - 1; i++) for (let t = 0; t <= 1; t += 0.012) { const [x, y] = along(points[i], points[i + 1], t); disc(g, x, y, r, color); }
  for (let i = 0; i < points.length - 1; i++) for (let t = 0; t <= 1; t += 0.03) { const [x, y] = along(points[i], points[i + 1], t); box(g, x + random() * 5 - 2, y + random() * 5 - 2, 2, 1, '#cfa767'); }
  // Árboles y piedras lejos del camino.
  const free = (x, y) => points.every(([px, py], i) => {
    if (Math.abs(px - x) < 27 && y - py > -36 && y - py < 26) return false;
    for (let t = 0; points[i + 1] && t <= 1; t += 0.1) { const [cx, cy] = along(points[i], points[i + 1], t); if (Math.hypot(cx - x, cy - y) < 13) return false; }
    return true;
  });
  const spots = Array.from({ length: Math.round(w * h / 380) }, () => [random() * w, random() * h, random()]).filter(([x, y]) => free(x, y)).sort((a, b) => a[1] - b[1]);
  for (const [x, y, kind] of spots) {
    box(g, x - 5, y, 11, 2, '#4d9445');
    if (kind < 0.5) { box(g, x - 1, y - 4, 3, 5, '#7c4f38'); disc(g, x, y - 9, 6, '#2c7f3a'); disc(g, x - 1, y - 10, 4, '#3f9f45'); box(g, x - 3, y - 13, 3, 1, '#7ed163'); }
    else if (kind < 0.86) { box(g, x - 1, y - 3, 3, 4, '#6b4630'); for (let k = 0; k < 3; k++) triangle(g, x, y - 20 + k * 5, 4 + k * 2, 8, k % 2 ? '#2a7a4a' : '#226a42'); }
    else { disc(g, x, y - 2, 4, '#8a93a8'); disc(g, x - 1, y - 3, 2, '#b9c2d4'); }
  }
}

/** Edificio pequeño para cada lugar. (x, y) es el centro de la base. */
export function landmark(g, place, x, y, time = 0) {
  const wall = (w, h, color) => { framed(g, x - w / 2, y - h, w, h, color); };
  box(g, x - 17, y - 1, 34, 4, 'rgb(20 40 30 / 0.3)');
  switch (place) {
    case 'tecnologia': wall(28, 22, '#4a67b5'); for (let i = 0; i < 6; i++) box(g, x - 11 + (i % 3) * 8, y - 18 + Math.floor(i / 3) * 7, 5, 4, (i + tick(time, 900, 6)) % 5 ? '#8fe6ff' : '#26407e'); box(g, x + 7, y - 33, 1, 11, '#d8dfee'); disc(g, x + 7, y - 33, 1, tick(time, 700, 2) ? '#ff6b5c' : '#8a2f2b'); break;
    case 'comercio': wall(30, 18, '#f0d3a0'); for (let i = 0; i < 6; i++) box(g, x - 16 + i * 5.4, y - 24, 6, 8, i % 2 ? '#fff3dd' : '#d1463f'); box(g, x - 11, y - 12, 9, 8, '#7fc4e8'); box(g, x + 3, y - 13, 7, 13, '#8a5334'); break;
    case 'salud': wall(30, 24, '#f4f8fd'); box(g, x - 3, y - 22, 6, 12, '#d1463f'); box(g, x - 6, y - 19, 12, 6, '#d1463f'); box(g, x - 13, y - 18, 5, 5, '#7fc4e8'); box(g, x + 8, y - 18, 5, 5, '#7fc4e8'); box(g, x - 4, y - 7, 8, 7, '#4fa9a3'); break;
    case 'industrial': wall(32, 17, '#9aa5bd'); box(g, x + 7, y - 33, 6, 17, '#b3573a'); box(g, x + 7, y - 33, 6, 3, '#f3ead8'); for (let i = 0; i < 3; i++) triangle(g, x - 12 + i * 8, y - 23, 5, 7, '#66738c'); for (let i = 0; i < 3; i++) box(g, x - 12 + i * 8, y - 11, 5, 5, '#ffd27a'); for (let i = 0; i < 2; i++) { const p = (time / 2400 + i / 2) % 1; g.globalAlpha = 0.7 * (1 - p); disc(g, x + 10 + p * 6, y - 36 - p * 12, 2 + p * 3, '#ffffff'); g.globalAlpha = 1; } break;
    case 'agropecuario': wall(26, 17, '#c1443a'); triangle(g, x, y - 31, 17, 15, '#7c4f38'); triangle(g, x, y - 27, 11, 11, '#d85a4c'); box(g, x - 5, y - 11, 10, 11, '#5b3424'); box(g, x, y - 11, 1, 11, '#f3ead8'); break;
    case 'pausa': triangle(g, x - 3, y - 24, 16, 24, '#c4632c'); triangle(g, x - 3, y - 24, 10, 24, '#e88a3c'); triangle(g, x - 3, y - 11, 5, 11, '#3a2030'); triangle(g, x + 13, y - 6 - tick(time, 160, 2), 3, 7, '#ffb52e'); break;
    case 'cruce': box(g, x - 1, y - 28, 3, 28, '#7c4f38'); framed(g, x - 15, y - 27, 17, 7, '#e2c078'); framed(g, x, y - 18, 17, 7, '#e2c078'); break;
    case 'niebla': for (const [dx, dy, r] of [[-9, -7, 7], [0, -11, 9], [10, -7, 7], [0, -4, 7]]) disc(g, x + dx + Math.round(Math.sin(time / 1300 + dx)), y + dy, r, dy < -8 ? '#f4f7ff' : '#dfe7f5'); break;
    case 'final': wall(20, 30, '#8c7cc0'); box(g, x - 13, y - 35, 26, 5, '#a698d8'); for (let i = 0; i < 4; i++) box(g, x - 13 + i * 7, y - 39, 5, 5, '#a698d8'); box(g, x - 4, y - 11, 8, 11, '#3b2d62'); box(g, x - 2, y - 24, 4, 7, '#ffd27a'); flag(g, x, y - 34, time, '#f6843c'); break;
    default: wall(22, 32, '#d9b98a'); for (let i = 0; i < 8; i++) box(g, x - 8 + (i % 2) * 10, y - 29 + Math.floor(i / 2) * 6, 6, 4, i % 3 ? '#8ccbef' : '#ffe58a'); box(g, x - 3, y - 6, 6, 6, '#5b3424');
  }
}
