/** Efectos y melodías propias, generados al momento: no se descarga ningún sonido. */
const MEMORY = 'rolplay-sonido';
const LOUDNESS = { music: 0.16, effects: 0.32 };
const saved = () => { try { return JSON.parse(localStorage.getItem(MEMORY)); } catch { return null; } };
const settings = { music: false, effects: false, ...saved() };

let context = null;
let buses = null;
let song = '';
let timer = 0;
let step = 0;
let next = 0;

/** El navegador solo permite sonar después de una acción de la persona. */
function wake() {
  if (!settings.music && !settings.effects) return false;
  if (!navigator.userActivation?.hasBeenActive && !context) return false;
  if (!context) {
    context = new AudioContext();
    buses = Object.fromEntries(Object.entries(LOUDNESS).map(([name, level]) => {
      const gain = context.createGain();
      gain.gain.value = settings[name] ? level : 0;
      gain.connect(context.destination);
      return [name, gain];
    }));
  }
  if (context.state === 'suspended') context.resume();
  return true;
}

const NOTES = { C: 0, D: 2, E: 4, F: 5, G: 7, A: 9, B: 11 };
/** "A4", "F#3" o "Bb2" en hercios. */
function pitch(name) {
  const [, letter, accidental, octave] = name.match(/^([A-G])([#b]?)(\d)$/);
  return 440 * 2 ** ((NOTES[letter] + (accidental === '#' ? 1 : accidental === 'b' ? -1 : 0) + (Number(octave) - 4) * 12 - 9) / 12);
}

function tone(bus, { from, to = from, at = 0, length = 0.12, type = 'square', level = 0.5 }) {
  const start = context.currentTime + at;
  const wave = context.createOscillator();
  const gain = context.createGain();
  wave.type = type;
  wave.frequency.setValueAtTime(from, start);
  if (to !== from) wave.frequency.exponentialRampToValueAtTime(to, start + length);
  gain.gain.setValueAtTime(0.0001, start);
  gain.gain.linearRampToValueAtTime(level, start + 0.008);
  gain.gain.exponentialRampToValueAtTime(0.0008, start + length);
  wave.connect(gain).connect(buses[bus]);
  wave.start(start);
  wave.stop(start + length + 0.02);
}

let hiss = null;
function noise(bus, { at = 0, length = 0.05, level = 0.2, cut = 5000 }) {
  if (!hiss) {
    hiss = context.createBuffer(1, context.sampleRate / 2, context.sampleRate);
    const samples = hiss.getChannelData(0);
    for (let i = 0; i < samples.length; i++) samples[i] = Math.random() * 2 - 1;
  }
  const start = context.currentTime + at;
  const source = context.createBufferSource();
  const filter = context.createBiquadFilter();
  const gain = context.createGain();
  source.buffer = hiss;
  filter.type = 'highpass';
  filter.frequency.value = cut;
  gain.gain.setValueAtTime(level, start);
  gain.gain.exponentialRampToValueAtTime(0.0008, start + length);
  source.connect(filter).connect(gain).connect(buses[bus]);
  source.start(start);
  source.stop(start + length + 0.02);
}

const run = (notes, gap, extra = {}) => notes.split(' ').forEach((note, i) => tone('effects', { from: pitch(note), at: i * gap, length: gap * 1.7, ...extra }));
const EFFECTS = {
  tap: () => tone('effects', { from: 520, to: 700, length: 0.06, level: 0.25 }),
  open: () => run('E5 A5', 0.05, { level: 0.25 }),
  confirm: () => run('G4 C5', 0.07, { level: 0.35 }),
  step: () => noise('effects', { length: 0.04, level: 0.12, cut: 1800 }),
  good: () => run('C5 E5 G5 C6', 0.08, { level: 0.4 }),
  neutral: () => run('A4 G4', 0.13, { type: 'triangle', level: 0.6 }),
  bad: () => { tone('effects', { from: 240, to: 90, length: 0.35, type: 'sawtooth', level: 0.3 }); noise('effects', { length: 0.12, level: 0.15, cut: 700 }); },
  star: () => run('E6 B6', 0.06, { level: 0.25 }),
  clue: () => run('B5 E6 G6', 0.09, { type: 'triangle', level: 0.5 }),
  unlock: () => { run('C5 G5 C6 E6 G6 C7', 0.09, { level: 0.35 }); run('C4 G4 C5', 0.18, { type: 'triangle', level: 0.5 }); },
  win: () => { run('G4 C5 E5 G5 E5 G5 C6', 0.13, { level: 0.4 }); run('C3 C3 G3 C4', 0.23, { type: 'triangle', level: 0.6 }); },
  lose: () => run('E4 D4 C4 G3', 0.24, { type: 'triangle', level: 0.6 }),
};

/** Cada símbolo dura una semicorchea; "-" es silencio. */
const SONGS = {
  mapa: {
    beat: 0.14,
    lead: 'C5 - E5 - G5 - E5 - A5 - G5 - E5 - - - F5 - E5 - D5 - C5 - D5 - - - G4 - - - C5 - E5 - G5 - C6 - B5 - A5 - G5 - - - A5 - G5 - F5 - D5 - C5 - - - - - - -',
    bass: 'C3 - - G3 - - C3 - A2 - - E3 - - A2 - F2 - - C3 - - F2 - G2 - - D3 - - G2 - C3 - - G3 - - C3 - E2 - - B2 - - E2 - F2 - - C3 - - G2 - C3 - - G3 - - C3 -', hat: 4,
  },
  caso: {
    beat: 0.19,
    lead: 'A4 - - - E5 - - - D5 - C5 - - - - - G4 - - - D5 - - - C5 - A4 - - - - - F4 - - - C5 - - - E5 - D5 - - - - - E4 - G4 - A4 - B4 - C5 - - - - - - -',
    bass: 'A2 - - - - - E3 - A2 - - - - - - - G2 - - - - - D3 - G2 - - - - - - - F2 - - - - - C3 - F2 - - - - - - - E2 - - - - - B2 - E2 - - - G2 - - -', hat: 8,
  },
  final: {
    beat: 0.125,
    lead: 'D5 - - D5 F5 - E5 - D5 - A4 - - - C5 - Bb4 - - Bb4 D5 - C5 - Bb4 - G4 - - - A4 - D5 - - D5 F5 - G5 - A5 - G5 - F5 - E5 - F5 - D5 - Bb4 - C#5 - D5 - - - - - - -',
    bass: 'D2 - D3 - D2 - D3 - D2 - D3 - D2 - C3 - Bb1 - Bb2 - Bb1 - Bb2 - G1 - G2 - A1 - A2 - D2 - D3 - D2 - D3 - F2 - F3 - F2 - F3 - Bb1 - Bb2 - A1 - A2 - D2 - D3 - D2 - A2 -', hat: 2,
  },
};
for (const melody of Object.values(SONGS)) { melody.lead = melody.lead.split(' '); melody.bass = melody.bass.split(' '); }

/** Programa las notas con un poco de adelanto para que el ritmo no dependa del resto de la página. */
function schedule() {
  const melody = SONGS[song];
  if (!melody || !settings.music || document.hidden || !wake() || context.state !== 'running') return;
  if (next < context.currentTime) next = context.currentTime + 0.05;
  while (next < context.currentTime + 0.35) {
    const at = next - context.currentTime;
    const lead = melody.lead[step % melody.lead.length];
    const bass = melody.bass[step % melody.bass.length];
    if (lead !== '-') { tone('music', { from: pitch(lead), at, length: melody.beat * 2.2, level: 0.3 }); tone('music', { from: pitch(lead), at: at + melody.beat * 1.5, length: melody.beat * 1.6, level: 0.07 }); }
    if (bass !== '-') tone('music', { from: pitch(bass), at, length: melody.beat * 2.4, type: 'triangle', level: 0.75 });
    if (step % melody.hat === melody.hat / 2) noise('music', { at, length: 0.035, level: 0.12, cut: 7000 });
    next += melody.beat;
    step++;
  }
}

function music(name) {
  if (name === song) return;
  song = name;
  step = 0;
  clearInterval(timer);
  timer = name ? setInterval(schedule, 110) : 0;
}

function play(name) {
  if (settings.effects && wake()) EFFECTS[name]?.();
}

function set(changes) {
  Object.assign(settings, changes);
  try { localStorage.setItem(MEMORY, JSON.stringify(settings)); } catch { /* Sin almacenamiento, vale solo para esta visita. */ }
  if (buses) for (const name of Object.keys(LOUDNESS)) buses[name].gain.setTargetAtTime(settings[name] ? LOUDNESS[name] : 0, context.currentTime, 0.05);
  show();
}

const group = document.getElementById('sonido');
function show() {
  for (const button of group.querySelectorAll('[data-sound]')) button.setAttribute('aria-pressed', String(settings[button.dataset.sound]));
}
group.addEventListener('click', (event) => {
  const name = event.target.closest('[data-sound]')?.dataset.sound;
  if (!name) return;
  set({ [name]: !settings[name] });
  if (name === 'effects') play('confirm');
});
group.hidden = false;
show();

export const sound = { play, music, set, chosen: () => saved() !== null };
