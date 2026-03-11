(function () {
    const root = document.getElementById('achievements-manage-page');
    if (!root) {
        return;
    }

    const categoryFilter = document.getElementById('filter-category');
    const statusFilter = document.getElementById('filter-status');
    const titleFilter = document.getElementById('search-title');
    const deleteModal = document.getElementById('delete-modal');
    const deleteTitle = document.getElementById('delete-achievement-title');
    const deleteForm = document.getElementById('delete-form');

    function applyFilters() {
        const categoryValue = (categoryFilter?.value || '').toLowerCase();
        const statusValue = statusFilter?.value || '';
        const titleValue = (titleFilter?.value || '').toLowerCase();

        document.querySelectorAll('#achievements-table tbody tr').forEach(row => {
            const category = String(row.dataset.category || '').toLowerCase();
            const status = String(row.dataset.status || '');
            const title = String(row.dataset.title || '').toLowerCase();

            const matchesCategory = !categoryValue || category === categoryValue;
            const matchesStatus = !statusValue || status === statusValue;
            const matchesTitle = !titleValue || title.includes(titleValue);

            row.style.display = matchesCategory && matchesStatus && matchesTitle ? '' : 'none';
        });
    }

    function openDeleteModal(button) {
        if (!button || !deleteModal || !deleteTitle || !deleteForm) {
            return;
        }

        deleteTitle.textContent = button.dataset.achievementTitle || '';
        deleteForm.action = button.dataset.deleteAction || '';
        deleteModal.classList.remove('hidden');
    }

    function closeDeleteModal() {
        deleteModal?.classList.add('hidden');
    }

    categoryFilter?.addEventListener('change', applyFilters);
    statusFilter?.addEventListener('change', applyFilters);
    titleFilter?.addEventListener('input', applyFilters);

    document.querySelectorAll('[data-action="open-achievement-delete"]').forEach(button => {
        button.addEventListener('click', () => openDeleteModal(button));
    });

    document.querySelectorAll('[data-action="close-achievement-delete"]').forEach(button => {
        button.addEventListener('click', closeDeleteModal);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeDeleteModal();
        }
    });
})();
