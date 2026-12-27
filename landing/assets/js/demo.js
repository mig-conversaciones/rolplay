(() => {
  'use strict';
  const RESULTS = [
    { tone: 'is-bad', title: 'El cliente sube más la voz', text: 'Aunque sea cierto, buscar un culpable no resuelve su problema. Siente que nadie se hace cargo.' },
    { tone: 'is-good', title: 'El cliente baja el tono', text: 'Se sintió escuchado y ahora puede darte los datos que necesitas. Todavía hay que cumplirle, pero ya trabajan juntos.' },
    { tone: 'is-neutral', title: 'Acepta, pero sigue molesto', text: 'El descuento alivia el momento. Sin una fecha de entrega, mañana volverá con la misma queja.' },
  ];
  const options = [...document.querySelectorAll('#demo .option')];
  const result = document.getElementById('demo-resultado');
  options.forEach((option, index) => {
    option.addEventListener('click', () => {
      options.forEach((other) => other.setAttribute('aria-pressed', String(other === option)));
      const { tone, title, text } = RESULTS[index];
      const box = document.createElement('div');
      box.className = `outcome ${tone}`;
      const heading = document.createElement('p');
      heading.className = 'outcome-title';
      heading.textContent = title;
      const body = document.createElement('p');
      body.textContent = text;
      const hint = document.createElement('p');
      const link = document.createElement('a');
      link.href = 'offline/';
      link.textContent = 'Practica un caso completo';
      hint.append(index === 1 ? 'Buena decisión. ' : 'Prueba otra opción. ', link);
      box.append(heading, body, hint);
      result.replaceChildren(box);
    });
  });
})();
