/** Lienzo decorativo: escala entera para que el píxel se vea nítido y pausa cuando nadie lo mira. */
export const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

export class Stage {
  #frame = 0;
  #still;
  #stops = [];

  /**
   * @param {HTMLCanvasElement} canvas
   * @param {{height: number, paint: (g: CanvasRenderingContext2D, w: number, h: number) => void, draw: (g: CanvasRenderingContext2D, w: number, h: number, time: number) => void}} scene
   */
  constructor(canvas, scene) {
    this.canvas = canvas;
    this.context = canvas.getContext('2d');
    this.scene = scene;
    this.visible = true;
    const resize = new ResizeObserver(() => this.#resize());
    resize.observe(canvas.parentElement);
    const view = new IntersectionObserver(([entry]) => { this.visible = entry.isIntersecting; this.#wake(); });
    view.observe(canvas);
    const wake = () => this.#wake();
    document.addEventListener('visibilitychange', wake);
    calm.addEventListener('change', wake);
    this.#stops.push(() => resize.disconnect(), () => view.disconnect(), () => document.removeEventListener('visibilitychange', wake), () => calm.removeEventListener('change', wake));
    this.#resize();
  }

  #resize() {
    const box = this.canvas.parentElement.getBoundingClientRect();
    if (box.width < 1 || box.height < 1) return;
    const ratio = window.devicePixelRatio || 1;
    const scale = Math.max(1, Math.round(box.height * ratio / this.scene.height));
    this.w = Math.ceil(box.width * ratio / scale);
    this.h = Math.ceil(box.height * ratio / scale);
    this.canvas.width = this.w;
    this.canvas.height = this.h;
    this.canvas.style.width = `${this.w * scale / ratio}px`;
    this.canvas.style.height = `${this.h * scale / ratio}px`;
    this.repaint();
  }

  /** Vuelve a pintar el fondo fijo, que solo cambia con el tamaño o la escena. */
  repaint() {
    this.#still = document.createElement('canvas');
    this.#still.width = this.w;
    this.#still.height = this.h;
    this.scene.paint(this.#still.getContext('2d'), this.w, this.h);
    this.refresh();
    this.#wake();
  }

  refresh() {
    if (!this.#still) return;
    this.context.drawImage(this.#still, 0, 0);
    this.scene.draw(this.context, this.w, this.h, calm.matches ? 0 : performance.now());
  }

  #wake() {
    cancelAnimationFrame(this.#frame);
    if (!this.canvas.isConnected || calm.matches || document.hidden || !this.visible) return;
    let last = 0;
    const loop = (now) => {
      if (!this.canvas.isConnected) { this.stop(); return; }
      this.#frame = requestAnimationFrame(loop);
      if (now - last < 48) return; // Unos 20 cuadros por segundo: basta para pixel art y cuida la batería.
      last = now;
      this.refresh();
    };
    this.#frame = requestAnimationFrame(loop);
  }

  stop() {
    cancelAnimationFrame(this.#frame);
    for (const stop of this.#stops.splice(0)) stop();
  }
}

/** Avance de 0 a 1 en el tiempo indicado. Con movimiento reducido termina de inmediato. */
export function tween(duration) {
  const start = performance.now();
  return () => (calm.matches ? 1 : Math.min(1, (performance.now() - start) / duration));
}

export const wait = (ms) => new Promise((done) => { setTimeout(done, calm.matches ? 0 : ms); });
