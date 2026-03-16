// CURRENTLY NOT IMPORTANT (JUNBIN)
document.addEventListener('DOMContentLoaded', function() {
    const flashContainer = document.querySelector('.flash-container');
    if (flashContainer) {
        setTimeout(() => {
            flashContainer.classList.add('fade-out');
            setTimeout(() => {
                flashContainer.style.display = 'none';
            }, 300);
        }, 5000);

        const closeBtn = flashContainer.querySelector('.flash-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                flashContainer.classList.add('fade-out');
                setTimeout(() => {
                    flashContainer.style.display = 'none';
                }, 300);
            });
        }
    }

    const filterToggleBtn = document.querySelector('#filter-toggle-btn');
    const filterPanel = document.querySelector('#filter-panel');
    if (filterToggleBtn && filterPanel) {
        filterToggleBtn.addEventListener('click', function() {
            const isHidden = filterPanel.hasAttribute('hidden');

            if (isHidden) {
                filterPanel.removeAttribute('hidden');
                filterToggleBtn.setAttribute('aria-expanded', 'true');
            } else {
                filterPanel.setAttribute('hidden', 'hidden');
                filterToggleBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    const restripeAll = function(table) {
        if (!table) {
            return;
        }
        let visibleIndex = 0;
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(function(row) {
            row.classList.remove('row-odd', 'row-even');
            row.classList.add(visibleIndex % 2 === 0 ? 'row-odd' : 'row-even');
            visibleIndex++;
        });
    };

    const resultsTable = document.querySelector('.results-table');
    if (!resultsTable) {
        return;
    }

    restripeAll(resultsTable);

    const filterStudentIdInput = document.querySelector('#filter-student-id');
    const filterStudentNameInput = document.querySelector('#filter-student-name');
    const filterCompanyInput = document.querySelector('#filter-company');
    const filterStatusSelect = document.querySelector('#filter-status');
    const filterApplyBtn = document.querySelector('#filter-apply-btn');
    const filterResetBtn = document.querySelector('#filter-reset-btn');

    const tbody = resultsTable.querySelector('tbody');
    const sortableHeaders = resultsTable.querySelectorAll('.sortable-mark-header');
    if (!tbody) {
        return;
    }

    const restripe = function() {
        let visibleIndex = 0;
        const rows = tbody.querySelectorAll('tr');
        rows.forEach(function(row) {
            if (row.style.display === 'none') {
                return;
            }
            row.classList.remove('row-odd', 'row-even');
            row.classList.add(visibleIndex % 2 === 0 ? 'row-odd' : 'row-even');
            visibleIndex++;
        });
    };

    const applyFilters = function() {
        const studentIdQuery = filterStudentIdInput ? filterStudentIdInput.value.trim().toLowerCase() : '';
        const studentNameQuery = filterStudentNameInput ? filterStudentNameInput.value.trim().toLowerCase() : '';
        const companyQuery = filterCompanyInput ? filterCompanyInput.value.trim().toLowerCase() : '';
        const statusValue = filterStatusSelect ? filterStatusSelect.value : 'all';

        const rows = tbody.querySelectorAll('tr');
        rows.forEach(function(row) {
            const idText = row.querySelector('.id-col') ? row.querySelector('.id-col').textContent.trim().toLowerCase() : '';
            const nameText = row.querySelector('.name-col') ? row.querySelector('.name-col').textContent.trim().toLowerCase() : '';
            const companyText = row.querySelector('.company-col') ? row.querySelector('.company-col').textContent.trim().toLowerCase() : '';
            const statusCell = row.querySelector('.status-col');
            const totalCell = row.querySelector('.total-col');
            const totalText = totalCell ? totalCell.textContent.trim() : '';
            const isGraded = statusCell ? statusCell.classList.contains('graded') : totalText !== '-' && totalText !== '';

            const idMatch = studentIdQuery === '' || idText.startsWith(studentIdQuery);
            const nameMatch = studentNameQuery === '' || nameText.startsWith(studentNameQuery);
            const companyMatch = companyQuery === '' || companyText.startsWith(companyQuery);

            let statusMatch = true;
            if (statusValue === 'graded') {
                statusMatch = isGraded;
            } else if (statusValue === 'ungraded') {
                statusMatch = !isGraded;
            }

            row.style.display = idMatch && nameMatch && companyMatch && statusMatch ? '' : 'none';
        });

        restripe();
    };

    const resetFilters = function() {
        if (filterStudentIdInput) {
            filterStudentIdInput.value = '';
        }
        if (filterStudentNameInput) {
            filterStudentNameInput.value = '';
        }
        if (filterCompanyInput) {
            filterCompanyInput.value = '';
        }
        if (filterStatusSelect) {
            filterStatusSelect.value = 'all';
        }

        applyFilters();
    };

    if (filterApplyBtn) {
        filterApplyBtn.addEventListener('click', applyFilters);
    }

    if (filterResetBtn) {
        filterResetBtn.addEventListener('click', resetFilters);
    }

    [filterStudentIdInput, filterStudentNameInput, filterCompanyInput].forEach(function(input) {
        if (input) {
            input.addEventListener('keydown', function(event) {
                if (event.key === 'Enter') {
                    applyFilters();
                }
            });
        }
    });

    if (filterStatusSelect) {
        filterStatusSelect.addEventListener('change', applyFilters);
    }

    const getCellScore = function(row, columnIndex) {
        const cell = row.cells[columnIndex];
        if (!cell) {
            return null;
        }

        const text = cell.textContent.trim();
        if (text === '-' || text === '') {
            return null;
        }

        const score = Number.parseFloat(text);
        return Number.isNaN(score) ? null : score;
    };

    const clearActiveSort = function() {
        const activeButtons = resultsTable.querySelectorAll('.sort-btn.active');
        activeButtons.forEach(function(button) {
            button.classList.remove('active');
        });
    };

    const sortRows = function(columnIndex, direction, triggerButton) {
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const indexedRows = rows.map(function(row, index) {
            return {
                row: row,
                score: getCellScore(row, columnIndex),
                originalIndex: index
            };
        });

        indexedRows.sort(function(a, b) {
            if (a.score === null && b.score === null) {
                return a.originalIndex - b.originalIndex;
            }
            if (a.score === null) {
                return 1;
            }
            if (b.score === null) {
                return -1;
            }

            if (a.score === b.score) {
                return a.originalIndex - b.originalIndex;
            }

            return direction === 'desc' ? b.score - a.score : a.score - b.score;
        });

        indexedRows.forEach(function(item) {
            tbody.appendChild(item.row);
        });

        clearActiveSort();
        triggerButton.classList.add('active');
        restripe();
    };

    sortableHeaders.forEach(function(header) {
        const columnIndex = Number.parseInt(header.dataset.sortCol, 10);
        const sortButtons = header.querySelectorAll('.sort-btn');

        sortButtons.forEach(function(button) {
            button.addEventListener('click', function() {
                const direction = button.dataset.sortDirection;
                sortRows(columnIndex, direction, button);
            });
        });
    });
});