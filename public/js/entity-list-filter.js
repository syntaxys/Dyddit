document.addEventListener('DOMContentLoaded', () => {
    const list = document.querySelector('.entity-list');
    const items = Array.from(document.querySelectorAll('[data-filter-item]'));
    if (!list || items.length === 0) return;

    const tabButtons = Array.from(document.querySelectorAll('[data-filter-tab]'));
    const searchInput = document.getElementById('entity-search-input');
    const sortSelect = document.getElementById('entity-sort-select');
    const countActiveEl = document.querySelector('[data-count-active]');
    const countArchiveEl = document.querySelector('[data-count-archive]');

    let currentTab = 'active';

    const updateCounts = () => {
        const activeCount = items.filter((el) => el.dataset.archived !== '1').length;
        const archiveCount = items.filter((el) => el.dataset.archived === '1').length;
        if (countActiveEl) countActiveEl.textContent = String(activeCount);
        if (countArchiveEl) countArchiveEl.textContent = String(archiveCount);
    };

    const applyFilterAndSort = () => {
        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const sortBy = sortSelect ? sortSelect.value : 'newest';

        const sorted = [...items].sort((a, b) => {
            if (sortBy === 'oldest') {
                return Number(a.dataset.created || 0) - Number(b.dataset.created || 0);
            }
            if (sortBy === 'name_asc') {
                return (a.dataset.name || '').localeCompare(b.dataset.name || '');
            }
            if (sortBy === 'name_desc') {
                return (b.dataset.name || '').localeCompare(a.dataset.name || '');
            }
            return Number(b.dataset.created || 0) - Number(a.dataset.created || 0);
        });

        sorted.forEach((el) => {
            list.appendChild(el);
            const isArchived = el.dataset.archived === '1';
            const matchesTab = currentTab === 'archive' ? isArchived : !isArchived;
            const matchesSearch = query === '' || (el.dataset.search || '').includes(query);
            el.style.display = (matchesTab && matchesSearch) ? '' : 'none';
        });
    };

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentTab = btn.dataset.filterTab || 'active';
            tabButtons.forEach((b) => {
                b.classList.toggle('btn--secondary', b !== btn);
            });
            applyFilterAndSort();
        });
    });

    if (searchInput) searchInput.addEventListener('input', applyFilterAndSort);
    if (sortSelect) sortSelect.addEventListener('change', applyFilterAndSort);

    updateCounts();
    applyFilterAndSort();
});
