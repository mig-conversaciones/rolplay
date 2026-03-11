(() => {
    const root = document.getElementById('admin-settings-page');
    if (!root) {
        return;
    }

    const maintenanceToggle = root.querySelector('[data-maintenance-toggle]');
    const maintenanceStatus = root.querySelector('#maintenance-status-text');
    const puterToggle = root.querySelector('[data-puter-toggle]');
    const puterFields = root.querySelector('#puter-settings-fields');

    const syncMaintenanceState = () => {
        if (!maintenanceToggle || !maintenanceStatus) {
            return;
        }

        maintenanceStatus.textContent = maintenanceToggle.checked
            ? 'Mantenimiento activado'
            : 'Sistema operativo normal';
    };

    const syncPuterState = () => {
        if (!puterToggle || !puterFields) {
            return;
        }

        const disabled = !puterToggle.checked;
        puterFields.classList.toggle('opacity-60', disabled);
        puterFields.classList.toggle('pointer-events-none', disabled);
        puterFields.setAttribute('aria-hidden', disabled ? 'true' : 'false');

        puterFields.querySelectorAll('input, select, textarea').forEach(field => {
            field.disabled = disabled;
        });
    };

    maintenanceToggle?.addEventListener('change', syncMaintenanceState);
    puterToggle?.addEventListener('change', syncPuterState);

    syncMaintenanceState();
    syncPuterState();
})();
