/* Small, dependency-free interactions for the local PHP prototype. */
document.addEventListener('DOMContentLoaded', () => {
    const statusFilter = document.querySelector('#status-filter');
    const sidebar = document.querySelector('#main-navigation');
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const backdrop = document.querySelector('.sidebar-backdrop');
    const clock = document.querySelector('#live-clock');

    // Add sorting and pagination to each data table.
    document.querySelectorAll('table[data-enhanced-table]').forEach((table) => {
        const body = table.tBodies[0];
        if (!body) return;

        const rows = Array.from(body.rows);
        const pageSize = 10;
        let page = 0;
        let sortColumn = -1;
        let sortDirection = 1;

        const pager = document.createElement('div');
        pager.className = 'table-pagination';
        pager.innerHTML = '<span class="pagination-summary" aria-live="polite"></span>' +
            '<div class="pagination-actions"><button type="button" data-page="previous" aria-label="Previous page">Previous</button>' +
            '<button type="button" data-page="next" aria-label="Next page">Next</button></div>';
        table.closest('.table-wrap')?.after(pager);

        const visibleRows = () => rows.filter((row) => {
            const matchesStatus = !statusFilter || !row.dataset.status ||
                statusFilter.value === '' || row.dataset.status === statusFilter.value;
            return matchesStatus;
        });

        const render = () => {
            const matches = visibleRows();
            const pageCount = Math.max(1, Math.ceil(matches.length / pageSize));
            page = Math.min(page, pageCount - 1);
            const first = page * pageSize;
            const pageRows = new Set(matches.slice(first, first + pageSize));

            rows.forEach((row) => { row.hidden = !pageRows.has(row); });
            pager.querySelector('.pagination-summary').textContent = matches.length
                ? `Showing ${first + 1}–${Math.min(first + pageSize, matches.length)} of ${matches.length}`
                : 'No matching records';
            pager.querySelector('[data-page="previous"]').disabled = page === 0;
            pager.querySelector('[data-page="next"]').disabled = page >= pageCount - 1;
            pager.hidden = rows.length <= pageSize;
        };

        pager.addEventListener('click', (event) => {
            const button = event.target.closest('[data-page]');
            if (!button) return;
            page += button.dataset.page === 'next' ? 1 : -1;
            render();
        });

        table.querySelectorAll('thead th').forEach((heading, index) => {
            heading.tabIndex = 0;
            heading.setAttribute('aria-label', `${heading.textContent.trim()}, activate to sort`);
            const sort = () => {
                sortDirection = sortColumn === index ? -sortDirection : 1;
                sortColumn = index;
                rows.sort((left, right) => {
                    const a = left.cells[index]?.textContent.trim().toLocaleLowerCase() ?? '';
                    const b = right.cells[index]?.textContent.trim().toLocaleLowerCase() ?? '';
                    return a.localeCompare(b, undefined, { numeric: true }) * sortDirection;
                });
                rows.forEach((row) => body.append(row));
                table.querySelectorAll('thead th').forEach((cell) => cell.removeAttribute('aria-sort'));
                heading.setAttribute('aria-sort', sortDirection === 1 ? 'ascending' : 'descending');
                page = 0;
                render();
            };
            heading.addEventListener('click', sort);
            heading.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    sort();
                }
            });
        });

        statusFilter?.addEventListener('change', () => { page = 0; render(); });
        render();
    });

    const closeNavigation = () => {
        document.body.classList.remove('navigation-open');
        sidebarToggle?.setAttribute('aria-expanded', 'false');
        backdrop?.setAttribute('hidden', '');
    };

    sidebarToggle?.addEventListener('click', () => {
        if (window.matchMedia('(max-width: 760px)').matches) {
            const isOpen = document.body.classList.toggle('navigation-open');
            sidebarToggle.setAttribute('aria-expanded', String(isOpen));
            backdrop?.toggleAttribute('hidden', !isOpen);
            return;
        }
        const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
        sidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
    });

    backdrop?.addEventListener('click', closeNavigation);
    sidebar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeNavigation));

    if (clock) {
        const updateClock = () => {
            clock.textContent = new Intl.DateTimeFormat('en-GB', {
                hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Colombo',
            }).format(new Date());
        };
        updateClock();
        window.setInterval(updateClock, 30_000);
    }
});
