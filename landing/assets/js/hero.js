(() => {
  'use strict';
  const hero = document.querySelector('[data-hero]');
  const track = hero.querySelector('.hero-track');
  const slides = [...track.children];
  const status = hero.querySelector('[data-hero-status]');
  const play = hero.querySelector('[data-hero-play]');
  const dots = slides.map((slide, index) => {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.setAttribute('aria-label', `Ir a la diapositiva ${index + 1}: ${slide.dataset.name}`);
    dot.addEventListener('click', () => choose(index));
    return dot;
  });
  const PAUSE_MS = 8000;
  let current = 0;
  let target = null; // Diapositiva a la que ya se está yendo: los clics rápidos parten de ella.
  let automatic = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let announce = false;
  let visible = true;
  let timer = 0;

  const nearest = () => Math.min(slides.length - 1, Math.round(track.scrollLeft / track.clientWidth));
  const mark = (index) => dots.forEach((dot, i) => (i === index ? dot.setAttribute('aria-current', 'true') : dot.removeAttribute('aria-current')));
  const show = (index) => {
    target = index;
    mark(index);
    track.scrollTo({ left: index * track.clientWidth });
  };
  // El paso automático se detiene mientras alguien lee con el cursor o el teclado dentro del carrusel.
  const schedule = () => {
    clearTimeout(timer);
    if (!automatic || !visible || document.hidden || hero.matches(':hover') || hero.querySelector(':focus-visible')) return;
    timer = setTimeout(() => show((current + 1) % slides.length), PAUSE_MS);
  };
  const setAutomatic = (on) => {
    automatic = on;
    play.setAttribute('aria-label', on ? 'Pausar el paso automático' : 'Activar el paso automático');
    const use = play.querySelector('use');
    use.setAttribute('href', use.getAttribute('href').replace(/#.*/, on ? '#pause' : '#play'));
    schedule();
  };
  const choose = (index) => {
    setAutomatic(false);
    announce = true;
    show((index + slides.length) % slides.length);
  };
  const settle = () => {
    const index = nearest();
    if (target !== null && target !== index) return;
    target = null;
    mark(index);
    if (announce && index !== current) status.textContent = slides[index].getAttribute('aria-label');
    announce = false;
    current = index;
    schedule();
  };

  hero.querySelector('.hero-dots').append(...dots);
  hero.querySelector('[data-hero-prev]').addEventListener('click', () => choose((target ?? current) - 1));
  hero.querySelector('[data-hero-next]').addEventListener('click', () => choose((target ?? current) + 1));
  play.addEventListener('click', () => setAutomatic(!automatic));
  // Deslizar con el dedo, la rueda o el teclado también es elegir.
  for (const type of ['pointerdown', 'wheel', 'keydown']) {
    track.addEventListener(type, (event) => {
      if (type === 'wheel' && Math.abs(event.deltaX) <= Math.abs(event.deltaY)) return;
      target = null;
      announce = true;
      if (automatic) setAutomatic(false);
    }, { passive: true });
  }
  let frame = 0;
  let quiet = 0;
  track.addEventListener('scroll', () => {
    if (target === null && !frame) frame = requestAnimationFrame(() => { frame = 0; if (target === null) mark(nearest()); });
    if (!('onscrollend' in window)) { clearTimeout(quiet); quiet = setTimeout(settle, 150); }
  }, { passive: true });
  if ('onscrollend' in window) track.addEventListener('scrollend', settle);
  for (const type of ['pointerenter', 'pointerleave', 'focusin']) hero.addEventListener(type, schedule);
  hero.addEventListener('focusout', () => setTimeout(schedule));
  document.addEventListener('visibilitychange', schedule);
  new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; schedule(); }, { threshold: 0.4 }).observe(track);
  // Al girar el celular o cambiar la ventana se conserva la diapositiva, o la que ya estaba en camino.
  let width = track.clientWidth;
  new ResizeObserver(() => {
    if (track.clientWidth === width) return;
    width = track.clientWidth;
    track.scrollTo({ left: (target ?? current) * width, behavior: 'instant' });
    settle();
  }).observe(track);

  mark(0);
  setAutomatic(automatic);
  hero.querySelector('.hero-controls > div').hidden = false;
})();
