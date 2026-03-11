(() => {
    const root = document.getElementById('admin-scenarios-page');
    if (!root) {
        return;
    }

    const areaFilter = root.querySelector('#filter-area');
    const difficultyFilter = root.querySelector('#filter-difficulty');
    const statusFilter = root.querySelector('#filter-status');
    const rows = Array.from(root.querySelectorAll('#scenarios-table tbody tr'));
    const tableWrapper = root.querySelector('#scenarios-table-wrapper');
    const resultsCount = root.querySelector('#scenario-results-count');
    const emptyState = root.querySelector('#scenario-no-results');
    const resetButton = root.querySelector('[data-reset-filters]');

    if (!rows.length) {
        return;
    }

    const applyFilters = () => {
        const areaValue = (areaFilter?.value || '').toLowerCase();
        const difficultyValue = (difficultyFilter?.value || '').toLowerCase();
        const statusValue = statusFilter?.value || '';
        let visibleCount = 0;

        rows.forEach(row => {
            const area = (row.dataset.area || '').toLowerCase();
            const difficulty = (row.dataset.difficulty || '').toLowerCase();
            const status = row.dataset.status || '';
            const matches =
                (!areaValue || area === areaValue) &&
                (!difficultyValue || difficulty === difficultyValue) &&
                (!statusValue || status === statusValue);

            row.classList.toggle('hidden', !matches);
            if (matches) {
                visibleCount += 1;
            }
        });

        if (resultsCount) {
            resultsCount.textContent = String(visibleCount);
        }

        tableWrapper?.classList.toggle('hidden', visibleCount === 0);
        emptyState?.classList.toggle('hidden', visibleCount !== 0);
    };

    const resetFilters = () => {
        if (areaFilter) {
            areaFilter.value = '';
        }
        if (difficultyFilter) {
            difficultyFilter.value = '';
        }
        if (statusFilter) {
            statusFilter.value = '';
        }

        applyFilters();
    };

    areaFilter?.addEventListener('change', applyFilters);
    difficultyFilter?.addEventListener('change', applyFilters);
    statusFilter?.addEventListener('change', applyFilters);
    resetButton?.addEventListener('click', resetFilters);
})();
