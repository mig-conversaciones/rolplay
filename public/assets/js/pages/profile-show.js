(function () {
    const root = document.getElementById('profile-show-page');
    if (!root) {
        return;
    }

    const tabs = Array.from(root.querySelectorAll('[data-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-tab-panel]'));

    function activateTab(tab) {
        const tabId = tab.getAttribute('data-tab');

        tabs.forEach(item => {
            const isActive = item === tab;
            item.classList.toggle('neu-pressed', isActive);
            item.classList.toggle('neu-flat', !isActive);
            item.setAttribute('aria-selected', isActive ? 'true' : 'false');
            item.tabIndex = isActive ? 0 : -1;
        });

        panels.forEach(panel => {
            const isActive = panel.getAttribute('data-tab-panel') === tabId;
            panel.classList.toggle('hidden', !isActive);
            panel.hidden = !isActive;
        });
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', () => activateTab(tab));
        tab.addEventListener('keydown', event => {
            const currentIndex = tabs.indexOf(tab);
            let nextTab = null;

            if (event.key === 'ArrowRight') {
                nextTab = tabs[(currentIndex + 1) % tabs.length];
            } else if (event.key === 'ArrowLeft') {
                nextTab = tabs[(currentIndex - 1 + tabs.length) % tabs.length];
            } else if (event.key === 'Home') {
                nextTab = tabs[0];
            } else if (event.key === 'End') {
                nextTab = tabs[tabs.length - 1];
            }

            if (!nextTab) {
                return;
            }

            event.preventDefault();
            activateTab(nextTab);
            nextTab.focus();
        });
    });

    if (tabs.length > 0) {
        activateTab(tabs[0]);
    }
})();
