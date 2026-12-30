/* Small, dependency-free interactions for the local PHP prototype. */
(function () {
    // Run page setup after the HTML elements are available.
    document.addEventListener('DOMContentLoaded', initializePage);

    function initializePage() {
        const statusFilter = document.querySelector('#status-filter');
        const sidebar = document.querySelector('#main-navigation');
        const sidebarToggle = document.querySelector('.sidebar-toggle');
        const backdrop = document.querySelector('.sidebar-backdrop');
        const clock = document.querySelector('#live-clock');
        const tables = document.querySelectorAll('table[data-enhanced-table]');

        for (const table of tables) {
            addTableControls(table, statusFilter);
        }

        setupSidebar(sidebar, sidebarToggle, backdrop);
        setupClock(clock);
    }

    function addTableControls(table, statusFilter) {
        const body = table.tBodies[0];
        if (!body) {
            return;
        }

        const rows = [];
        for (const row of body.rows) {
            rows.push(row);
        }
        // Keep every row in this list so sorting can restore rows hidden by the pager.

        const pageSize = 10;
        let currentPage = 0;
        let sortColumn = -1;
        let sortDirection = 1;

        const pager = document.createElement('div');
        pager.className = 'table-pagination';
        pager.innerHTML =
            '<span class="pagination-summary" aria-live="polite"></span>' +
            '<div class="pagination-actions">' +
            '<button type="button" data-page="previous" aria-label="Previous page">Previous</button>' +
            '<button type="button" data-page="next" aria-label="Next page">Next</button>' +
            '</div>';

        const tableWrap = table.closest('.table-wrap');
        if (tableWrap) {
            tableWrap.after(pager);
        }

        function getMatchingRows() {
            const matchingRows = [];

            for (const row of rows) {
                let matchesSelectedStatus = true;
                if (statusFilter && row.dataset.status && statusFilter.value !== '') {
                    matchesSelectedStatus = row.dataset.status === statusFilter.value;
                }

                if (matchesSelectedStatus) {
                    matchingRows.push(row);
                }
            }

            return matchingRows;
        }

        function updatePager() {
            const matchingRows = getMatchingRows();
            const pageCount = Math.max(1, Math.ceil(matchingRows.length / pageSize));
            currentPage = Math.min(currentPage, pageCount - 1);

            const firstRowIndex = currentPage * pageSize;
            const lastRowIndex = firstRowIndex + pageSize;
            const visibleRows = new Set();

            for (let index = firstRowIndex; index < lastRowIndex; index += 1) {
                if (matchingRows[index]) {
                    visibleRows.add(matchingRows[index]);
                }
            }

            for (const row of rows) {
                row.hidden = !visibleRows.has(row);
            }

            const summary = pager.querySelector('.pagination-summary');
            if (matchingRows.length > 0) {
                const lastVisibleIndex = Math.min(lastRowIndex, matchingRows.length);
                summary.textContent =
                    `Showing ${firstRowIndex + 1}–${lastVisibleIndex} of ${matchingRows.length}`;
            } else {
                summary.textContent = 'No matching records';
            }

            const previousButton = pager.querySelector('[data-page="previous"]');
            const nextButton = pager.querySelector('[data-page="next"]');
            previousButton.disabled = currentPage === 0;
            nextButton.disabled = currentPage >= pageCount - 1;
            pager.hidden = rows.length <= pageSize;
        }

        function sortByColumn(heading, columnIndex) {
            if (sortColumn === columnIndex) {
                sortDirection = -sortDirection;
            } else {
                sortDirection = 1;
            }
            sortColumn = columnIndex;

            rows.sort(function (leftRow, rightRow) {
                const leftCell = leftRow.cells[columnIndex];
                const rightCell = rightRow.cells[columnIndex];
                let leftText = '';
                let rightText = '';
                if (leftCell) {
                    leftText = leftCell.textContent.trim().toLocaleLowerCase();
                }
                if (rightCell) {
                    rightText = rightCell.textContent.trim().toLocaleLowerCase();
                }
                return leftText.localeCompare(rightText, undefined, { numeric: true }) * sortDirection;
            });

            for (const row of rows) {
                body.append(row);
            }

            const headings = table.querySelectorAll('thead th');
            for (const cell of headings) {
                cell.removeAttribute('aria-sort');
            }

            if (sortDirection === 1) {
                heading.setAttribute('aria-sort', 'ascending');
            } else {
                heading.setAttribute('aria-sort', 'descending');
            }

            currentPage = 0;
            updatePager();
        }

        // Move between table pages when either pager button is clicked.
        pager.addEventListener('click', function (event) {
            const button = event.target.closest('[data-page]');
            if (!button) {
                return;
            }

            if (button.dataset.page === 'next') {
                currentPage += 1;
            } else {
                currentPage -= 1;
            }

            updatePager();
        });

        const headings = table.querySelectorAll('thead th');
        for (let index = 0; index < headings.length; index += 1) {
            const heading = headings[index];
            heading.tabIndex = 0;
            heading.setAttribute('aria-label', `${heading.textContent.trim()}, activate to sort`);

            // Sort the table by this column when its heading is clicked.
            heading.addEventListener('click', function () {
                sortByColumn(heading, index);
            });

            // Allow keyboard users to sort with Enter or Space.
            heading.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    sortByColumn(heading, index);
                }
            });
        }

        if (statusFilter) {
            // Reapply the table filter when the selected status changes.
            statusFilter.addEventListener('change', function () {
                currentPage = 0;
                updatePager();
            });
        }

        updatePager();
    }

    function setupSidebar(sidebar, sidebarToggle, backdrop) {
        if (!sidebarToggle) {
            return;
        }

        function closeNavigation() {
            document.body.classList.remove('navigation-open');
            sidebarToggle.setAttribute('aria-expanded', 'false');
            if (backdrop) {
                backdrop.setAttribute('hidden', '');
            }
        }

        // Open or collapse navigation when the menu button is pressed.
        sidebarToggle.addEventListener('click', function () {
            if (window.matchMedia('(max-width: 760px)').matches) {
                const isOpen = document.body.classList.toggle('navigation-open');
                sidebarToggle.setAttribute('aria-expanded', String(isOpen));

                if (backdrop) {
                    backdrop.toggleAttribute('hidden', !isOpen);
                }
                return;
            }

            const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
            sidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
        });

        if (backdrop) {
            // Close the mobile navigation when the user taps outside it.
            backdrop.addEventListener('click', closeNavigation);
        }

        if (sidebar) {
            const navigationLinks = sidebar.querySelectorAll('a');
            for (const link of navigationLinks) {
                // Close the mobile navigation after a page link is selected.
                link.addEventListener('click', closeNavigation);
            }
        }
    }

    function setupClock(clock) {
        if (!clock) {
            return;
        }

        function updateClock() {
            const currentTime = new Intl.DateTimeFormat('en-GB', {
                hour: '2-digit',
                minute: '2-digit',
                timeZone: 'Asia/Colombo',
            }).format(new Date());
            clock.textContent = currentTime;
        }

        updateClock();
        window.setInterval(updateClock, 30_000);
    }
})();
