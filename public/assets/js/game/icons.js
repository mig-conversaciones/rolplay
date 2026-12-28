/** Iconos de 12 × 12 píxeles para las habilidades y las estrellas del resultado. */
const TONES = { k: '#1b1a38', w: '#ffffff', r: '#e2574c', y: '#ffc93c', o: '#e08a1e', g: '#4fb83a', d: '#2b7a2b', b: '#3f8fe0', n: '#8a5334', s: '#f0b48a', p: '#8d62d6', c: '#8fdcff', l: '#c3cbe6' };
const ART = {
  escucha_activa: '....kkkk....|...kssssk...|..ksskkssk..|..ksk..ksk.b|..ksk.ksk..b|..ksskssk.b.|...kssk..b.b|...ksk.kb..b|..ksk.kk...b|..ksskssk.b.|...kssk.....|....kk......',
  buenas_preguntas: '.kkkkkkkkkk.|kwwwwwwwwwwk|kwwwbbbbwwwk|kwwbbwwbbwwk|kwwwwwwbbwwk|kwwwwwbbwwwk|kwwwwbbwwwwk|kwwwwwwwwwwk|kwwwwbbwwwwk|.kkkwwkkkkk.|...kwwk.....|...kkk......',
  leer_ambiente: '............|....kkkk....|..kkwwwwkk..|.kwwwbbwwwk.|kwwwbbbbwwwk|kwwbbkkbbwwk|kwwbbkkbbwwk|kwwwbbbbwwwk|.kwwwbbwwwk.|..kkwwwwkk..|....kkkk....|............',
  serenidad: '......kk....|.....kbbk...|.....kbbk...|....kbbbbk..|...kbbbbbbk.|...kbwbbbbk.|..kbwwbbbbbk|..kbwbbbbbbk|..kbbbbbbbbk|...kbbbbbbk.|....kkbbkk..|......kk....',
  aplomo: '.kkkkkkkkkk.|.kyyyyyyyyk.|.kyrrrwwwyk.|.kyrrrwwwyk.|.kyrrrwwwyk.|.kywwwrrryk.|.kywwwrrryk.|.kywwwrrryk.|..kywwrryk..|...kywryk...|....kyyk....|.....kk.....',
  segunda_oportunidad: '............|.kkkk..kkkk.|krrrrkkrrrrk|krwwrrrrrrrk|krwrrrwwrrrk|krrrrrwwrrrk|krrrwwwwwwrk|.krrwwwwwwk.|..krrrwwrk..|...krrwwk...|....krrk....|.....kk.....',
  apoyo_mutuo: '..kkk..kkk..|.ksssk.sssk.|.ksssk.sssk.|..kkk..kkk..|.kbbbkkgggk.|kbbbbbggggg.|kbsbbbggsggk|kbskssssskgk|kb.kbbgg.kgk|.k.kbbggk.k.|...kbkkgk...|...kk..kk...',
  celebrar_logros: '..kkkkkkkk..|kkkyyyyyokkk|kykywyyyokyk|kykywyyyokyk|kykyyyyyokyk|.kkyyyyyokk.|...kyyyok...|....kyok....|.....kk.....|....kyok....|...kyyyok...|...kkkkkk...',
  relevo: '.......k....|.......kk...|.kkkkkkgkk..|.kgggggggkk.|.kgggggggkk.|.kkkkkkgkk..|...k...kk...|..kk........|.kkpkkkkkkk.|kkpppppppkk.|.kkpkkkkkkk.|..kk........',
  explorar: '....kkkk....|..kkcccckk..|.kccwwccck..|.kcwwccccck.|kccwcccccck.|kccccccccck.|.kcccccccck.|.kkcccccckk.|..kkcccckknk|....kkkk.knk|.........knk|..........kk',
  anticipar: 'kkk...kk..kk|kggkkkyykkbk|kgggkyyyybbk|kgrgkyyyybbk|kgggkyrryybk|kggrkyyyrybk|kgggkyyyybrk|kggdkyyyybbk|kgddkyoyybbk|kddkkkoykkbk|kkk...kk..kk|............',
  plan_b: '.....kk.....|.kkkknnkkkk.|.kyyyyyyyyyk|.kyyyyyyyyyk|.kkkknnkkkk.|....knnk....|kkkkknnkkkk.|kggggggggggk|kkgggggggggk|.kkkknnkkkk.|....knnk....|....kkkk....',
  estrella: '.....kk.....|....kyyk....|....kyyk....|kkkkywyykkkk|kyyywwyyyyyk|.kyywyyyyok.|..kyyyyyok..|..kyyyyyok..|.kyyyooyyok.|.kyyokkoyok.|.kook..kook.|..kk....kk..',
};
ART.vacia = ART.estrella.replace(/[yo]/g, 'l').replace(/w/g, 'l');

/** Pinta el icono indicado en cada lienzo que tenga data-icon. */
export function paintIcons(root) {
  for (const canvas of root.querySelectorAll('canvas[data-icon]')) {
    canvas.width = canvas.height = 12;
    const context = canvas.getContext('2d');
    (ART[canvas.dataset.icon] ?? '').split('|').forEach((row, y) => [...row].forEach((cell, x) => {
      if (cell === '.') return;
      context.fillStyle = TONES[cell];
      context.fillRect(x, y, 1, 1);
    }));
  }
}
