/** Comportamiento común de todas las páginas. */

// Diálogos
document.addEventListener('click', (event) => {
  const opener = event.target.closest('[data-open-dialog]');
  if (opener) document.getElementById(opener.dataset.openDialog)?.showModal();
  if (event.target.closest('[data-close-dialog]')) event.target.closest('dialog')?.close();
  if (event.target.closest('[data-print]')) window.print();
});
if (!('closedBy' in HTMLDialogElement.prototype)) {
  for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
    dialog.addEventListener('click', (event) => {
      if (event.target !== dialog) return;
      const box = dialog.getBoundingClientRect();
      const inside = event.clientX >= box.left && event.clientX <= box.right && event.clientY >= box.top && event.clientY <= box.bottom;
      if (!inside) dialog.close();
    });
  }
}

// Confirmación antes de una acción que no se puede deshacer
const confirmDialog = document.getElementById('confirmar');
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!form.dataset.confirm || !confirmDialog) return;
  event.preventDefault();
  document.getElementById('confirmar-texto').textContent = form.dataset.confirm;
  confirmDialog.querySelector('[data-confirm-ok]').textContent = form.dataset.confirmAction || 'Continuar';
  confirmDialog.returnValue = '';
  confirmDialog.addEventListener('close', () => {
    if (confirmDialog.returnValue === 'ok') form.submit();
  }, { once: true });
  confirmDialog.showModal();
});

// Evita el doble envío. El botón se bloquea después de que el navegador valida y envía.
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!('once' in form.dataset) || event.defaultPrevented) return;
  const button = form.querySelector('button:not([type="button"])');
  setTimeout(() => {
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
  });
});
window.addEventListener('pageshow', (event) => {
  if (!event.persisted) return;
  for (const button of document.querySelectorAll('[aria-busy="true"]')) {
    button.disabled = false;
    button.removeAttribute('aria-busy');
  }
});

// Mostrar u ocultar la contraseña
for (const button of document.querySelectorAll('[data-toggle-password]')) {
  const input = document.getElementById(button.dataset.togglePassword);
  button.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(show));
    const use = button.querySelector('use');
    use.setAttribute('href', use.getAttribute('href').replace(/#.*/, show ? '#eye-off' : '#eye'));
  });
  input.form?.addEventListener('submit', () => { input.type = 'password'; });
}

// Las dos contraseñas deben coincidir
const confirmation = document.querySelector('[name="password_confirmation"]');
const password = confirmation?.form.querySelector('[name="new_password"], [name="password"]');
if (password) {
  const compare = () => confirmation.setCustomValidity(confirmation.value === password.value ? '' : 'Las contraseñas no coinciden.');
  password.addEventListener('change', compare);
  confirmation.addEventListener('input', compare);
}

// Tras un error del servidor, el foco va al primer campo por corregir
document.querySelector('main [aria-invalid="true"]')?.focus();

// Filtro de tarjetas en la misma página
const plain = (text) => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
for (const form of document.querySelectorAll('[data-list-filter]')) {
  const items = [...document.getElementById(form.dataset.listFilter).children];
  const count = form.parentElement.querySelector('[data-list-count]');
  const apply = () => {
    const text = plain(form.elements.text.value.trim());
    const area = form.elements.area.value;
    let visible = 0;
    for (const item of items) {
      item.hidden = !plain(item.textContent).includes(text) || (area !== '' && item.dataset.area !== area);
      visible += item.hidden ? 0 : 1;
    }
    count.textContent = visible === 0 ? 'Ningún escenario coincide. Prueba con otra palabra o área.' : `${visible} ${visible === 1 ? 'escenario' : 'escenarios'}`;
  };
  form.addEventListener('input', apply);
  form.addEventListener('submit', (event) => event.preventDefault());
  apply();
}

// Orden de los escenarios de una ruta
document.querySelector('[data-sortable]')?.addEventListener('click', (event) => {
  const button = event.target.closest('[data-move-up]');
  const item = button?.closest('li');
  if (!item?.previousElementSibling) return;
  item.previousElementSibling.before(item);
  button.focus();
  const status = document.querySelector('[data-sort-status]');
  if (status) status.textContent = `${item.dataset.title}: posición ${[...item.parentElement.children].indexOf(item) + 1} de ${item.parentElement.children.length}.`;
});
