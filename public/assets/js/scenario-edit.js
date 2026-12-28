/** Agrega y quita decisiones, opciones y competencias. Sin este archivo, el formulario permite editar lo que ya existe. */
const form = document.getElementById('editar');
const list = form.querySelector('[data-decisions]');
const status = form.querySelector('[data-edit-status]');
const skillInput = document.getElementById('nueva-competencia');
const limits = { decisions: Number(form.dataset.maxDecisions), options: Number(form.dataset.maxOptions), skills: Number(form.dataset.maxSkills) };
const added = [];
let next = 100; // Índice de lo nuevo: solo debe ser distinto; el servidor usa el orden de la página.
let dirty = form.querySelector('[aria-invalid="true"]') !== null;

/** Copia una plantilla y sustituye sus marcas de posición en los atributos. */
function copy(id, marks) {
  const node = document.getElementById(id).content.firstElementChild.cloneNode(true);
  for (const item of [node, ...node.querySelectorAll('*')]) {
    for (const attribute of item.attributes) {
      attribute.value = attribute.value.replace(/__([ijk])__/g, (mark, key) => marks[key] ?? mark);
    }
  }
  return node;
}

function addScore(option, decision, { k, name }) {
  const field = copy('plantilla-puntos', { i: decision.dataset.decision, j: option.dataset.optionIndex, k });
  field.querySelector('label').textContent = name;
  option.querySelector('[data-scores]').append(field);
}

function addOption(decision) {
  const option = copy('plantilla-opcion', { i: decision.dataset.decision, j: next++ });
  for (const skill of added) addScore(option, decision, skill);
  decision.querySelector('[data-options]').append(option);
  return option;
}

/** Numera de nuevo y oculta lo que no se puede hacer: siempre quedan una decisión y dos opciones. */
function refresh() {
  const decisions = [...list.children];
  decisions.forEach((decision, i) => {
    decision.querySelector('[data-number]').textContent = i + 1;
    decision.querySelector('[data-remove-decision]').hidden = decisions.length < 2;
    const options = [...decision.querySelector('[data-options]').children];
    options.forEach((option, j) => {
      option.querySelector('[data-letter]').textContent = String.fromCharCode(65 + j);
      option.querySelector('[data-remove-option]').parentElement.hidden = options.length < 3;
    });
    decision.querySelector('[data-add-option]').parentElement.hidden = options.length >= limits.options;
  });
  form.querySelector('[data-add-decision]').parentElement.hidden = decisions.length >= limits.decisions;
}

function addSkill() {
  const name = skillInput.value.trim();
  const names = [...form.querySelectorAll('input[name^="skills["]')].map((input) => input.dataset.label ?? input.value);
  const shown = [...(list.querySelector('[data-scores]')?.querySelectorAll('label') ?? [])].map((label) => label.textContent);
  const same = (other) => other.localeCompare(name, 'es', { sensitivity: 'base' }) === 0;
  if (name === '') {
    skillInput.focus();
    return;
  }
  if ([...names, ...shown].some(same)) {
    status.textContent = `${name} ya está en el caso.`;
    skillInput.select();
    return;
  }
  if (names.length >= limits.skills) {
    status.textContent = `El caso admite hasta ${limits.skills} competencias.`;
    return;
  }
  const skill = { k: next++, name };
  const input = document.createElement('input');
  Object.assign(input, { type: 'hidden', name: `skills[${skill.k}]`, value: name });
  form.elements.complete.before(input);
  added.push(skill);
  for (const option of list.querySelectorAll('[data-option-index]')) addScore(option, option.closest('[data-decision]'), skill);
  skillInput.value = '';
  status.textContent = `${name} quedó agregada a todas las opciones.`;
}

form.addEventListener('click', (event) => {
  const button = event.target.closest('button[type="button"]');
  if (!button) return;
  const decision = button.closest('[data-decision]');
  if ('addSkill' in button.dataset) {
    addSkill();
  } else if ('addDecision' in button.dataset) {
    const created = copy('plantilla-decision', { i: next++ });
    list.append(created);
    for (let n = 0; n < 3; n++) addOption(created);
    refresh();
    created.querySelector('textarea').focus();
  } else if ('addOption' in button.dataset) {
    const created = addOption(decision);
    refresh();
    created.querySelector('textarea').focus();
  } else if ('removeOption' in button.dataset) {
    button.closest('[data-option-index]').remove();
    refresh();
    status.textContent = 'Opción quitada.';
    decision.querySelector('h2').focus();
  } else if ('removeDecision' in button.dataset) {
    const near = decision.previousElementSibling ?? decision.nextElementSibling;
    decision.remove();
    refresh();
    status.textContent = 'Decisión quitada.';
    near.querySelector('h2').focus();
  } else {
    return;
  }
  dirty = true;
});

skillInput.addEventListener('keydown', (event) => {
  if (event.key !== 'Enter') return;
  event.preventDefault();
  addSkill();
});
form.addEventListener('input', () => { dirty = true; });
form.addEventListener('submit', () => { dirty = false; });
window.addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });

const reveal = (root) => { for (const node of root.querySelectorAll('[data-needs-js]')) node.hidden = false; };
for (const id of ['plantilla-decision', 'plantilla-opcion']) reveal(document.getElementById(id).content);
reveal(form);
refresh();
