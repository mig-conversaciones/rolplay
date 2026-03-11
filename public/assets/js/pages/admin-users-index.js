(function () {
    const root = document.getElementById('admin-users-page');
    if (!root) {
        return;
    }

    const rawData = document.getElementById('admin-users-data')?.textContent;
    const data = rawData ? JSON.parse(rawData) : {};
    const roleFilter = document.getElementById('filter-role');
    const nameFilter = document.getElementById('search-name');
    const emailFilter = document.getElementById('search-email');
    const rows = Array.from(document.querySelectorAll('#users-table tbody tr'));
    const deleteModal = document.getElementById('delete-modal');
    const deleteForm = document.getElementById('delete-form');
    const deleteUserName = document.getElementById('delete-user-name');

    function applyFilters() {
        const roleValue = (roleFilter?.value || '').toLowerCase();
        const nameValue = (nameFilter?.value || '').toLowerCase();
        const emailValue = (emailFilter?.value || '').toLowerCase();

        rows.forEach(row => {
            const role = String(row.getAttribute('data-role') || '').toLowerCase();
            const name = String(row.getAttribute('data-name') || '').toLowerCase();
            const email = String(row.getAttribute('data-email') || '').toLowerCase();

            const matchesRole = !roleValue || role === roleValue;
            const matchesName = !nameValue || name.includes(nameValue);
            const matchesEmail = !emailValue || email.includes(emailValue);
            row.style.display = matchesRole && matchesName && matchesEmail ? '' : 'none';
        });
    }

    function closeDeleteModal() {
        if (deleteModal) {
            deleteModal.classList.add('hidden');
        }
    }

    function openDeleteModal(userId, userName) {
        if (deleteUserName) {
            deleteUserName.textContent = userName;
        }
        if (deleteForm) {
            deleteForm.action = `${data.deleteBaseUrl || ''}/${userId}/delete`;
        }
        deleteModal?.classList.remove('hidden');
    }

    roleFilter?.addEventListener('change', applyFilters);
    nameFilter?.addEventListener('input', applyFilters);
    emailFilter?.addEventListener('input', applyFilters);

    root.querySelectorAll('[data-delete-user]').forEach(button => {
        button.addEventListener('click', () => {
            openDeleteModal(button.dataset.userId, button.dataset.userName || 'este usuario');
        });
    });

    root.querySelectorAll('[data-close-delete-modal]').forEach(button => {
        button.addEventListener('click', closeDeleteModal);
    });

    deleteModal?.addEventListener('click', event => {
        if (event.target === deleteModal) {
            closeDeleteModal();
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeDeleteModal();
        }
    });
})();
