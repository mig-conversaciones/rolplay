(function () {
    const root = document.getElementById('programs-index-page');
    if (!root) {
        return;
    }

    const rawData = document.getElementById('programs-index-data')?.textContent;
    const data = rawData ? JSON.parse(rawData) : {};
    const searchInput = document.getElementById('search-programs');
    const filterStatus = document.getElementById('filter-status');
    const programCards = Array.from(document.querySelectorAll('.program-card'));
    const resultsCount = document.getElementById('results-count');
    const programsGrid = document.getElementById('programs-grid');
    const noResults = document.getElementById('no-results');
    const deleteModal = document.getElementById('delete-modal');
    const deleteForm = document.getElementById('delete-form');

    function closeAllDropdowns() {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.style.display = 'none';
        });
    }

    function toggleDropdown(dropdownId) {
        const menu = document.getElementById(dropdownId);
        if (!menu) {
            return;
        }

        const isVisible = menu.style.display === 'block';
        closeAllDropdowns();
        menu.style.display = isVisible ? 'none' : 'block';
    }

    function applyFilters() {
        const searchTerm = (searchInput?.value || '').toLowerCase();
        const statusValue = filterStatus?.value || '';
        let visibleCount = 0;

        programCards.forEach(card => {
            const title = card.dataset.title || '';
            const code = card.dataset.code || '';
            const status = card.dataset.status || '';
            const matchesSearch = !searchTerm || title.includes(searchTerm) || code.includes(searchTerm);
            const matchesStatus = !statusValue || status === statusValue;

            if (matchesSearch && matchesStatus) {
                card.style.display = '';
                visibleCount += 1;
            } else {
                card.style.display = 'none';
            }
        });

        if (resultsCount) {
            resultsCount.textContent = String(visibleCount);
        }

        if (visibleCount === 0 && programCards.length > 0) {
            programsGrid && (programsGrid.style.display = 'none');
            noResults && (noResults.style.display = 'block');
        } else {
            programsGrid && (programsGrid.style.display = '');
            noResults && (noResults.style.display = 'none');
        }
    }

    function resetFilters() {
        if (searchInput) searchInput.value = '';
        if (filterStatus) filterStatus.value = '';
        applyFilters();
    }

    function openDeleteModal(programId) {
        closeAllDropdowns();
        if (deleteForm) {
            deleteForm.action = `${data.deleteBaseUrl || ''}${programId}/delete`;
        }
        if (deleteModal) {
            deleteModal.style.display = 'flex';
        }
    }

    function closeDeleteModal() {
        if (deleteModal) {
            deleteModal.style.display = 'none';
        }
    }

    searchInput?.addEventListener('input', applyFilters);
    filterStatus?.addEventListener('change', applyFilters);

    root.querySelectorAll('[data-dropdown-toggle]').forEach(button => {
        button.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            toggleDropdown(button.dataset.dropdownToggle);
        });
    });

    root.querySelectorAll('[data-delete-program]').forEach(button => {
        button.addEventListener('click', () => openDeleteModal(button.dataset.deleteProgram));
    });

    root.querySelectorAll('[data-reset-filters]').forEach(button => {
        button.addEventListener('click', resetFilters);
    });

    root.querySelectorAll('[data-close-delete-modal]').forEach(button => {
        button.addEventListener('click', closeDeleteModal);
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('.dropdown-menu')) {
            closeAllDropdowns();
        }
    });

    deleteModal?.addEventListener('click', event => {
        if (event.target === deleteModal) {
            closeDeleteModal();
        }
    });

    const hasAnalyzing = programCards.some(card => card.dataset.status === 'analyzing');
    if (hasAnalyzing) {
        window.setTimeout(() => window.location.reload(), 30000);
    }
})();
