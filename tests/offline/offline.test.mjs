import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { inflateRawSync } from 'node:zlib';
import { checkCases, checkFiles, loadEngine, walk } from '../../scripts/check-offline.mjs';

const engine = loadEngine();
const plain = (value) => JSON.parse(JSON.stringify(value));
const own = ['salud', 'comercio', 'industria', 'agro'];

test('los 24 casos están completos y bien ramificados', () => {
  assert.equal(Object.keys(engine.casos).length, 24);
  assert.deepEqual(checkCases(), []);
});

test('no necesita internet ni archivos que falten', () => assert.deepEqual(checkFiles(), []));

test('cada partida trae cuatro casos propios y uno transversal', () => {
  for (const sector of own) {
    for (let game = 0; game < 200; game++) {
      const { ids } = engine.crearPartida(sector, {});
      const sectors = plain(ids).map((id) => engine.casos[id].sector).sort();
      assert.equal(new Set(ids).size, 5);
      assert.deepEqual(sectors, [sector, sector, sector, sector, 'transversal'].sort());
    }
  }
});

test('una partida nueva prefiere los casos menos jugados', () => {
  const [first, ...rest] = plain(engine.delSector('salud')).map(({ id }) => id);
  const progress = Object.fromEntries(rest.map((id) => [id, { veces: 1, final: 'p' }]));
  for (let game = 0; game < 50; game++) assert.ok(plain(engine.crearPartida('salud', progress).ids).includes(first));
});

test('el orden de las opciones cambia', () => {
  const firsts = new Set(Array.from({ length: 100 }, () => engine.iniciarCaso('sal-turno').orden[0]));
  assert.equal(firsts.size, 3);
});

test('decidir dos veces en el mismo paso cuenta una sola vez', () => {
  const state = engine.iniciarCaso('sal-turno');
  engine.decidir(state, 0);
  const once = plain(state);
  engine.decidir(state, 2);
  assert.deepEqual(plain(state), once);
});

const play = (id, quality) => {
  const state = engine.iniciarCaso(id);
  while (!state.final) {
    engine.decidir(state, engine.casos[id].pasos[state.paso][2].findIndex((option) => option[0] === quality));
    engine.avanzar(state);
    for (const value of Object.values(state.medidas)) assert.ok(value >= 0 && value <= 100);
  }
  return { id, final: state.final, recorrido: state.recorrido, medidas: state.medidas };
};

test('decidir bien logra todos los casos y decidir mal ninguno', () => {
  for (const id of Object.keys(engine.casos)) {
    const good = play(id, 2);
    const bad = play(id, 0);
    assert.equal(good.final, 'l', id);
    assert.equal(bad.final, 'c', id);
    assert.equal(engine.puntuar([good]).total, 100);
    assert.equal(engine.puntuar([bad]).total, 0);
    assert.ok(good.medidas.confianza > bad.medidas.confianza && good.medidas.riesgo < bad.medidas.riesgo, id);
    assert.ok(walk(engine.casos[id]).routes.length >= 9, id);
  }
});

test('las insignias dependen del mejor final guardado', () => {
  const progress = {};
  for (const { id } of engine.delSector('agro')) {
    engine.anotar(progress, id, 'c');
    engine.anotar(progress, id, 'l');
    engine.anotar(progress, id, 'p');
  }
  const badges = plain(engine.insignias({ progreso: progress, partidas: 1, mejor: 95 })).map(({ id }) => id);
  assert.deepEqual(badges, ['primer-caso', 'partida', 'excelencia', 'revancha', 'sector-agro']);
});

test('el ZIP contiene lo mismo que la carpeta web', () => {
  const zip = readFileSync('landing/assets/offline.zip');
  const names = [];
  let offset = 0;
  while (zip.readUInt32LE(offset) === 0x04034b50) {
    const size = zip.readUInt32LE(offset + 18);
    const length = zip.readUInt16LE(offset + 26);
    const start = offset + 30 + length;
    const name = zip.toString('utf8', offset + 30, offset + 30 + length).replace('rolplay-edu-offline/', '');
    if (name !== 'LEEME.txt') assert.ok(inflateRawSync(zip.subarray(start, start + size)).equals(readFileSync(`offline/${name}`)), name);
    names.push(name);
    offset = start + size;
  }
  const { files } = JSON.parse(readFileSync('offline/sw.js', 'utf8').match(/^const BUILD = (.*);$/m)[1]);
  assert.deepEqual(names.filter((name) => name !== 'LEEME.txt').sort(), files.map((file) => (file === './' ? 'index.html' : file)).sort());
});
