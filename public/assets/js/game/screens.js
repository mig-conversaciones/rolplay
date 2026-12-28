import { choices, busy, el, icon, notice, outcome, selectable } from '../dom.js';
import { caseFlow } from '../case-flow.js';
import { post } from '../http.js';
import { sound } from './audio.js';
import { askCard } from './cards.js';
import { paintIcons } from './icons.js';
import { along, confetti, finale, flag, landmark, paintMap, scene, seeded, trailFor } from './scenes.js';
import { Stage, tween, wait } from './stage.js';
import { character, COLORS, companion, drawCharacter } from './sprites.js';

const CLEARED = 'rolplay-parada';
const canvasOf = (root) => root.querySelector('.scene canvas, .world > canvas, .tree > canvas');
/** Escena con fondo fijo, detalles vivos y personajes. */
const stage = (canvas, name, height, actors) => new Stage(canvas, {
  height,
  paint: (g, w, h) => scene(name).paint(g, w, h),
  draw: (g, w, h, time) => { scene(name).live(g, w, h, time); actors(g, w, h, time); },
});

/** La primera vez se pregunta si se quiere jugar con sonido. */
async function askSound() {
  if (sound.chosen()) return;
  const answer = await askCard({ title: '¿Jugamos con sonido?', content: [el('p', {}, 'Hay música y efectos cortos. Puedes cambiarlo cuando quieras con los botones de arriba.')], actions: [['no', 'Sin sonido'], ['si', 'Con sonido']] });
  sound.set({ music: answer === 'si', effects: answer === 'si' });
  sound.play('good');
}

function cover(root, { avatar }) {
  sound.music('mapa');
  const view = stage(canvasOf(root), 'cumbre', 170, (g, w, h, time) => {
    flag(g, w / 2 + 26, h - 14, time);
    drawCharacter(g, avatar, w / 2 - 14, h - 11, { time });
  });
  askSound();
  return () => view.stop();
}

function avatar(root, context) {
  sound.music('mapa');
  const form = root.querySelector('form');
  const parts = [...form.querySelectorAll('fieldset')].map((set) => [...set.querySelectorAll('input[type="radio"]')]);
  const look = { ...context.avatar };
  let cheer = 0;
  const view = stage(canvasOf(root), 'cumbre', 104, (g, w, h, time) => drawCharacter(g, look, w / 2, h - 12, { pose: cheer > performance.now() ? 'cheer' : 'idle', time }));
  for (const chip of root.querySelectorAll('[data-swatch]')) {
    const [part, key] = chip.dataset.swatch.split('.');
    chip.style.setProperty('--swatch', COLORS[part][key]);
  }
  const read = () => {
    for (const inputs of parts) {
      const picked = inputs.find((input) => input.checked);
      if (picked) look[picked.name] = picked.value;
    }
    view.refresh();
  };
  form.addEventListener('change', () => { read(); cheer = performance.now() + 900; sound.play('tap'); });
  const shuffle = root.querySelector('#azar');
  shuffle.hidden = false;
  shuffle.addEventListener('click', () => {
    for (const inputs of parts) { const free = inputs.filter((input) => !input.disabled); free[Math.floor(Math.random() * free.length)].checked = true; }
    read();
    sound.play('star');
  });
  read();
  return () => view.stop();
}

/** Miniatura del lugar en cada tarjeta de camino. */
function paintTickets(root) {
  for (const canvas of root.querySelectorAll('.ticket-art')) {
    canvas.width = 168;
    canvas.height = 80;
    const g = canvas.getContext('2d');
    const place = scene(canvas.dataset.place);
    place.paint(g, 168, 80);
    place.live(g, 168, 80, 1700);
  }
}

/** Personaje compacto para el mapa: la figura completa taparía los lugares. */
function drawPawn(g, look, x, y, { walking, left, time }) {
  const sprite = character(look, walking ? 'walk' : 'idle', walking ? Math.floor(time / 130) % 4 : Math.floor(time / 700) % 2);
  g.save();
  g.translate(Math.round(x), Math.round(y));
  if (left) g.scale(-1, 1);
  g.fillStyle = 'rgb(10 14 34 / 0.3)';
  g.fillRect(-9, -1, 18, 3);
  g.drawImage(sprite, 0, 46, 40, 10, -20, -9, 40, 10);
  g.drawImage(sprite, 0, 0, 40, 38, -20, -46, 40, 38);
  g.restore();
}

function map(root, { avatar: look, data }) {
  sound.music('mapa');
  paintTickets(root);
  const from = Math.max(0, data.current - 1);
  const cleared = sessionStorage.getItem(CLEARED) === String(data.seed) && data.cleared;
  sessionStorage.removeItem(CLEARED);
  let walk = null;
  let position = cleared ? 0 : 1;
  const canvas = canvasOf(root);
  const view = new Stage(canvas, {
    get height() { return canvas.parentElement.clientWidth > canvas.parentElement.clientHeight ? 230 : 250; },
    paint: (g, w, h) => paintMap(g, w, h, data.seed),
    draw: (g, w, h, time) => {
      const points = trailFor(w, h);
      if (walk) position = walk();
      const [ax, ay] = points[from];
      const target = points[data.current];
      const [x, y] = along([ax, ay], target, position);
      const here = data.marks.map((mark, i) => [points[i][1] - 5, () => landmark(g, mark, points[i][0], points[i][1] - 5, time)]);
      const offset = data.current === from ? -26 : -26 * position;
      here.push([y + 1, () => drawPawn(g, look, x + offset, y + 1, { walking: walk !== null && position < 1, left: target[0] < ax, time })]);
      for (const [, draw] of here.sort((a, b) => a[0] - b[0])) draw();
    },
  });
  const arrive = async () => {
    if (data.current === 0) return;
    walk = tween(1500);
    const steps = setInterval(() => sound.play('step'), 190);
    await wait(1500);
    clearInterval(steps);
    walk = null;
    position = 1;
    view.refresh();
  };
  (async () => {
    if (!cleared) return;
    await clearedCard(data.cleared);
    await arrive();
  })();
  return () => view.stop();
}

const tally = (rows) => el('dl', { class: 'tally' }, rows.map(([name, points]) => el('div', {}, el('dt', {}, name), el('dd', {}, `+${points}`))));

async function clearedCard(result) {
  const percent = Number(result.percent.replace(',', '.'));
  const earned = percent >= 80 ? 3 : percent >= 50 ? 2 : 1;
  const stars = el('p', { class: 'stars', role: 'img', 'aria-label': `${earned} de 3 estrellas` }, [1, 2, 3].map((n) => el('canvas', { 'data-icon': n <= earned ? 'estrella' : 'vacia' })));
  paintIcons(stars);
  for (let i = 0; i < earned; i++) setTimeout(() => sound.play('star'), 300 + i * 180);
  await askCard({
    title: '¡Parada superada!',
    tone: 'is-good',
    content: [stars, el('p', {}, el('strong', {}, result.title), `: ${result.percent} sobre 100. Sigues con ${result.confidence} de confianza.`), result.branches.length > 0 && el('h3', {}, 'Experiencia ganada'), result.branches.length > 0 && tally(result.branches)].filter(Boolean),
    actions: [['ok', 'Seguir el camino']],
  });
}

function camp(root, { avatar: look }) {
  sound.music('caso');
  const view = stage(canvasOf(root), 'campamento', 98, (g, w, h, time) => drawCharacter(g, look, w / 2 - 36, h - 12, { pose: 'think', time }));
  return () => view.stop();
}

function summary(root, { avatar: look }) {
  const won = root.dataset.status === 'won';
  const fresh = sessionStorage.getItem(CLEARED) !== null;
  sessionStorage.removeItem(CLEARED);
  sound.music(won ? 'mapa' : 'caso');
  if (fresh) sound.play(won ? 'win' : 'lose');
  const view = stage(canvasOf(root), won ? 'cumbre' : 'campamento', won ? 150 : 112, (g, w, h, time) => {
    if (won) flag(g, w / 2 + 24, h - 14, time);
    drawCharacter(g, look, w / 2 - (won ? 12 : 36), h - 11, { pose: won ? 'cheer' : 'idle', time });
    if (won) confetti(g, w, h, time);
  });
  return () => view.stop();
}

function tree(root, { data }) {
  sound.music('mapa');
  paintIcons(root);
  const canvas = canvasOf(root);
  const nodes = [...root.querySelectorAll('.node')];
  const view = new Stage(canvas, {
    get height() { return Math.round(canvas.parentElement.clientHeight / 3); },
    paint(g, w, h) {
      g.fillStyle = '#131b40'; g.fillRect(0, 0, w, h);
      const random = seeded(23);
      for (let i = 0; i < w * h / 260; i++) { g.fillStyle = ['#2c3870', '#4a5aa0', '#c8d2ff'][Math.floor(random() * 3)]; g.fillRect(Math.floor(random() * w), Math.floor(random() * h), 1, 1); }
      const box = canvas.parentElement.getBoundingClientRect();
      const at = (node) => { const art = node.querySelector('.node-art').getBoundingClientRect(); return [(art.left + art.width / 2 - box.left) / box.width * w, (art.top - box.top) / box.height * h, (art.bottom - box.top) / box.height * h]; };
      for (const list of root.querySelectorAll('.branch ol')) {
        const tone = getComputedStyle(list).getPropertyValue('--tone').trim();
        const items = [...list.querySelectorAll('.node')];
        items.slice(1).forEach((node, i) => {
          const [x, , bottom] = at(items[i]);
          const [, top] = at(node);
          const lit = items[i].classList.contains('is-owned');
          for (let y = bottom; y < top; y += lit ? 1 : 4) { g.fillStyle = '#070a1a'; g.fillRect(Math.round(x) - 2, Math.round(y), 5, 2); g.fillStyle = lit ? tone : '#4a5590'; g.fillRect(Math.round(x) - 1, Math.round(y), 3, lit ? 1 : 2); }
        });
      }
    },
    draw(g, w, h, time) {
      // Las ramas compradas laten despacio.
      const random = seeded(41);
      for (let i = 0; i < 18; i++) { const phase = (time / 2600 + i / 18) % 1; g.globalAlpha = Math.sin(phase * Math.PI) * 0.8; g.fillStyle = '#fff4cf'; g.fillRect(Math.floor(random() * w), Math.floor(random() * h), 1, 1); }
      g.globalAlpha = 1;
    },
  });
  const fresh = data.unlocked && nodes.find((node) => node.dataset.perk === data.unlocked);
  if (fresh) {
    history.replaceState(null, '', window.location.href.replace(/([?&])nueva=[^&]*&?/, '$1').replace(/[?&]$/, ''));
    fresh.closest('li').classList.add('is-new');
    sound.play('unlock');
    const art = el('canvas', { class: 'pop-art', 'data-icon': data.unlocked });
    const source = document.getElementById(`habilidad-${data.unlocked}`);
    const content = [el('p', { class: 'kicker' }, '¡Nueva habilidad!'), art, el('p', {}, source.querySelector('h2 + p').textContent)];
    paintIcons({ querySelectorAll: () => [art] });
    askCard({ title: source.querySelector('h2').textContent, tone: 'pop-perk', content, actions: [['ok', '¡Genial!']] }).then(() => fresh.focus());
  }
  return () => view.stop();
}

const MOOD = { good: ['cheer', 'cheer'], neutral: ['think', 'think'], bad: ['sad', 'worry'] };

function play(root, { avatar: look, data, go }) {
  sound.music(data.final ? 'final' : 'caso');
  const intro = root.querySelector('#intro');
  const game = root.querySelector('#juego');
  const status = root.querySelector('#estado');
  const button = root.querySelector('#empezar');
  const other = companion(data.place, data.seed);
  let poses = ['idle', 'talk'];
  let enter = tween(700);
  let shake = 0;
  const view = stage(canvasOf(root), data.place, 98, (g, w, h, time) => {
    if (data.final) finale(g, w, h, time);
    const gap = Math.min(64, w * 0.25);
    const progress = enter();
    const y = h - 12;
    const tremble = performance.now() < shake ? (Math.floor(time / 60) % 2) * 2 - 1 : 0;
    drawCharacter(g, other, w / 2 + gap, y, { pose: poses[1], time, left: true });
    drawCharacter(g, look, w / 2 - gap - (1 - progress) * (w / 2 - gap + 20) + tremble, y, { pose: progress < 1 ? 'walk' : poses[0], time });
  });
  const act = (mine, theirs) => { poses = [mine, theirs]; view.refresh(); };
  const show = (...nodes) => game.replaceChildren(...nodes);

  const tone = (value) => (value >= 70 ? '' : value >= 40 ? ' is-warn' : ' is-bad');

  function hud(state, answered = state.answered) {
    status.hidden = false;
    let bar = status.querySelector('progress');
    if (!bar) {
      bar = el('progress', { class: 'meter', max: 100, value: 100, 'aria-label': 'Confianza' });
      status.replaceChildren(
        el('p', { class: 'turn' }), el('div', { class: 'life' }, el('span', { class: 'life-name' }, icon('shield'), 'Confianza'), bar, el('span', { class: 'life-value' })));
    }
    bar.className = `meter${tone(state.confidence)}`;
    bar.value = state.confidence;
    status.querySelector('.turn').textContent = `Decisión ${Math.min(answered + 1, state.total)} de ${state.total}`;
    status.querySelector('.life-value').textContent = state.confidence;
  }

  const talk = (...content) => el('div', { class: 'talk' }, el('p', { class: 'talk-name' }, 'Situación'), el('div', { class: 'talk-body' }, ...content));

  function failure(error, retry) {
    const reload = error.status === 409;
    return el('div', { class: 'panel' }, notice(error.message), el('button', { type: 'button', class: 'btn', onclick: reload ? begin : retry }, icon('retry'), reload ? 'Actualizar' : 'Reintentar'));
  }

  function clue(state) {
    const slot = el('div', { 'aria-live': 'polite' });
    const reveal = (skill) => slot.replaceChildren(el('p', { class: 'clue' }, icon('bulb'), `En esta decisión pesa más: ${skill}`));
    if (state.hint?.skill) reveal(state.hint.skill);
    else if (state.hint?.left > 0) {
      const ask = el('button', {
        type: 'button', class: 'btn btn-alt btn-small',
        onclick: async () => {
          ask.disabled = true;
          try {
            const { hint } = await post(data.hintUrl, { step: state.step.number });
            reveal(hint.skill);
            act('think', 'idle');
            sound.play('clue');
          } catch (error) {
            slot.replaceChildren(notice(error.message));
          }
        },
      }, icon('bulb'), `Pedir pista (${state.hint.left})`);
      slot.append(ask);
    }
    return slot;
  }

  function effect(next) {
    const parts = [];
    if (next.confidence === 0) parts.push(el('p', {}, el('strong', {}, 'Te quedaste sin confianza. '), next.completed ? 'La expedición termina aquí.' : 'La expedición terminará al cerrar este caso.'));
    else parts.push(el('p', {}, el('strong', {}, `Confianza: ${next.confidence}${next.delta === 0 ? '' : next.delta > 0 ? ` (subió ${next.delta})` : ` (bajó ${-next.delta})`}`)));
    const before = Math.max(0, Math.min(100, next.confidence - next.delta));
    const bar = el('progress', { class: `meter${tone(next.confidence)}`, max: 100, value: before, 'aria-hidden': 'true' });
    setTimeout(() => { bar.value = next.confidence; }, 350);
    parts.push(bar);
    if (next.perk) parts.push(el('p', { class: 'row' }, icon('sparkles'), `Tu habilidad «${next.perk}» te ayudó.`));
    return parts;
  }

  function render(state, decide) {
    hud(state);
    act('idle', state.answered % 2 ? 'worry' : 'talk');
    const situation = el('p', { class: 'situation', tabindex: '-1' }, state.step.text);
    const confirm = el('button', { class: 'btn', disabled: true }, 'Confirmar decisión');
    const message = el('div', { 'aria-live': 'polite' });
    const options = choices(state.step.options);
    const choice = selectable(options, () => { confirm.disabled = false; sound.play('tap'); act('think', 'idle'); });
    const form = el('form', {
      class: 'screen',
      onsubmit: async (event) => {
        event.preventDefault();
        if (choice.value === null || confirm.disabled) return;
        confirm.disabled = true;
        choice.lock(true);
        sound.play('confirm');
        message.replaceChildren(busy('Guardando tu decisión…'));
        let next;
        try {
          next = await decide(choice.value);
        } catch (error) {
          if (error.status === 409) { message.replaceChildren(failure(error)); return; }
          message.replaceChildren(notice(error.message));
          confirm.disabled = false;
          choice.lock(false);
          return;
        }
        message.replaceChildren();
        const { type } = next.feedback;
        act(...MOOD[type]);
        if (type === 'bad') shake = performance.now() + 420;
        sound.play(type);
        hud(next, state.answered);
        await wait(850);
        await askCard({ tone: `is-${type}`, content: [outcome(next.feedback, next.achievements, ...effect(next))], actions: [['ok', next.completed ? 'Terminar el caso' : 'Continuar']] });
        flow.show(next);
      },
    }, options, message, el('div', { class: 'row' }, confirm, clue(state)));
    show(talk(situation), form);
    situation.focus({ preventScroll: true });
    status.scrollIntoView({ block: 'start', behavior: 'instant' });
  }

  const flow = caseFlow(data, {
    opened() { intro.hidden = true; game.hidden = false; },
    introFailed(error) { intro.hidden = false; intro.append(notice(error.message)); },
    waiting(state) { hud(state); act('idle', 'think'); show(el('div', { class: 'panel' }, busy('Preparando la siguiente situación…'))); },
    failed: (state, error, retry) => show(failure(error, retry)),
    finished() { sessionStorage.setItem(CLEARED, data.mapUrl.split('/').at(-1)); go(data.mapUrl); },
    step: render,
  });

  async function begin() {
    button.disabled = true;
    sound.play('confirm');
    intro.querySelector('.notice.is-error')?.remove();
    await flow.begin();
    button.disabled = false;
  }
  button.addEventListener('click', begin);
  return () => view.stop();
}

export const screens = { cover, avatar, map, camp, summary, tree, case: play };
