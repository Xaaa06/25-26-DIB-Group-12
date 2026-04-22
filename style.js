// CURRENTLY NOT IMPORTANT (JUNBIN)
document.addEventListener('DOMContentLoaded', function() {
    // ===== Flash Message Auto-hide =====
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

    // ===== Assigned Students Filter & Sorting =====
    const filterToggleBtn = document.querySelector('#filter-toggle-btn');
    const filterPanel = document.querySelector('#filter-panel');
    const table = document.querySelector('.assigned-table') || document.querySelector('.results-table');
    const tbody = table ? table.querySelector('tbody') : null;
    const sortableHeaders = table ? table.querySelectorAll('.sortable-mark-header') : [];
    const companySequenceToggle = document.querySelector('#company-sequence-toggle');

    if (!table || !tbody) return;

    // Toggle filter panel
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

    
function initResultsPageFilter() {
    const filterToggleBtn = document.getElementById('filter-toggle-btn');
    const filterPanel = document.getElementById('filter-panel');
    const filterStudentId = document.getElementById('filter-student-id');
    const filterStudentName = document.getElementById('filter-student-name');
    const filterCompany = document.getElementById('filter-company');
    const filterStatus = document.getElementById('filter-status');
    const filterApplyBtn = document.getElementById('filter-apply-btn');
    const filterResetBtn = document.getElementById('filter-reset-btn');
    const resultsTable = document.getElementById('results-table-main');
    
    if (!filterToggleBtn || !filterPanel || !resultsTable) return;
    
    // Toggle filter panel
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
    
    function applyFilters() {
        const idQuery = filterStudentId ? filterStudentId.value.trim().toLowerCase() : '';
        const nameQuery = filterStudentName ? filterStudentName.value.trim().toLowerCase() : '';
        const companyQuery = filterCompany ? filterCompany.value.trim().toLowerCase() : '';
        const statusFilter = filterStatus ? filterStatus.value : 'all';
        
        const matchModeRadio = document.querySelector('input[name="filter-match-mode"]:checked');
        const matchMode = matchModeRadio ? matchModeRadio.value : 'startsWith';
        
        function matches(text, query) {
            if (query === '') return true;
            if (matchMode === 'includes') {
                return text.includes(query);
            }
            return text.startsWith(query);
        }
        
        const rows = resultsTable.querySelectorAll('tbody tr');
        rows.forEach(function(row) {
            const idText = row.querySelector('.id-col')?.textContent.trim().toLowerCase() || '';
            const nameText = row.querySelector('.name-col')?.textContent.trim().toLowerCase() || '';
            const companyText = row.querySelector('.company-col')?.textContent.trim().toLowerCase() || '';
            
            const idMatch = matches(idText, idQuery);
            const nameMatch = matches(nameText, nameQuery);
            const companyMatch = matches(companyText, companyQuery);
            
            let statusMatch = true;
            const lecturerGraded = row.getAttribute('data-lecturer-graded') === '1';
            const supervisorGraded = row.getAttribute('data-supervisor-graded') === '1';
            
            if (statusFilter === 'graded') {
                statusMatch = lecturerGraded && supervisorGraded;
            } else if (statusFilter === 'partial') {
                statusMatch = (lecturerGraded || supervisorGraded) && !(lecturerGraded && supervisorGraded);
            } else if (statusFilter === 'ungraded') {
                statusMatch = !lecturerGraded && !supervisorGraded;
            }
            
            row.style.display = (idMatch && nameMatch && companyMatch && statusMatch) ? '' : 'none';
        });
    }
    
    function resetFilters() {
        if (filterStudentId) filterStudentId.value = '';
        if (filterStudentName) filterStudentName.value = '';
        if (filterCompany) filterCompany.value = '';
        if (filterStatus) filterStatus.value = 'all';
        const startsWithMode = document.querySelector('input[name="filter-match-mode"][value="startsWith"]');
        if (startsWithMode) startsWithMode.checked = true;
        applyFilters();
    }
    
    if (filterApplyBtn) filterApplyBtn.addEventListener('click', applyFilters);
    if (filterResetBtn) filterResetBtn.addEventListener('click', resetFilters);
    
    const matchModeRadios = document.querySelectorAll('input[name="filter-match-mode"]');
    matchModeRadios.forEach(radio => {
        radio.addEventListener('change', applyFilters);
    });
}

if (document.getElementById('results-table-main')) {
    initResultsPageFilter();
}

    // Filter inputs
    const filterStudentIdInput = document.querySelector('#filter-student-id');
    const filterStudentNameInput = document.querySelector('#filter-student-name');
    const filterImportFromSelect = document.querySelector('#filter-import-from');
    const csvFileSelectField = document.querySelector('#csv-file-select-field');
    const filterCsvFileSelect = document.querySelector('#filter-csv-file');
    const filterStatusSelect = document.querySelector('#filter-status');
    const filterApplyBtn = document.querySelector('#filter-apply-btn');
    const filterResetBtn = document.querySelector('#filter-reset-btn');

    // ===== Functions =====
    const restripe = function() {
        let visibleIndex = 0;
        tbody.querySelectorAll('tr').forEach(row => {
            if (row.style.display === 'none') return;
            row.classList.remove('row-odd', 'row-even');
            row.classList.add(visibleIndex % 2 === 0 ? 'row-odd' : 'row-even');
            visibleIndex++;
        });
    };

    const applyFilters = function() {
        const studentIdQuery = filterStudentIdInput ? filterStudentIdInput.value.trim().toLowerCase() : '';
        const studentNameQuery = filterStudentNameInput ? filterStudentNameInput.value.trim().toLowerCase() : '';
        const importFromValue = filterImportFromSelect ? filterImportFromSelect.value : 'all';
        const csvFileValue = filterCsvFileSelect ? filterCsvFileSelect.value : 'all';
        const statusValue = filterStatusSelect ? filterStatusSelect.value : 'all';
        
        // Get selected matching mode (default: startsWith)
        const matchModeRadio = document.querySelector('input[name="filter-match-mode"]:checked');
        const matchMode = matchModeRadio ? matchModeRadio.value : 'startsWith';
        
        // Define matching function based on mode
        const matches = (text, query) => {
            if (query === '') return true;
            if (matchMode === 'includes') {
                return text.includes(query);
            } else {
                return text.startsWith(query);
            }
        };

        tbody.querySelectorAll('tr').forEach(row => {
            const idText = row.querySelector('.id-col')?.textContent.trim().toLowerCase() || '';
            const nameText = row.querySelector('.name-col')?.textContent.trim().toLowerCase() || '';
            const importType = (row.dataset.importType || '').toLowerCase();
            const importSource = (row.dataset.importSource || '').toLowerCase();
            const statusFromRow = (row.dataset.status || '').toLowerCase();
            const statusCell = row.querySelector('.status-col');
            const statusFromCell = statusCell
                ? (statusCell.classList.contains('graded') ? 'graded' : 'ungraded')
                : '';
            const rowStatus = statusFromRow || statusFromCell || 'graded';
            const isGraded = rowStatus === 'graded';

            const idMatch = matches(idText, studentIdQuery);
            const nameMatch = matches(nameText, studentNameQuery);

            let importMatch = true;
            if (importFromValue === 'manual') {
                importMatch = importType === 'manual';
            } else if (importFromValue === 'csv') {
                importMatch = importType === 'csv';
                if (importMatch && csvFileValue !== 'all') {
                    importMatch = importSource === csvFileValue.toLowerCase();
                }
            }

            let statusMatch = true;
            if (statusValue === 'graded') statusMatch = isGraded;
            else if (statusValue === 'ungraded') statusMatch = !isGraded;

            row.style.display = idMatch && nameMatch && importMatch && statusMatch ? '' : 'none';
        });

        restripe();
    };

    const toggleCsvFileSelectField = function() {
        if (!filterImportFromSelect || !csvFileSelectField) {
            return;
        }

        const showCsvField = filterImportFromSelect.value === 'csv';
        csvFileSelectField.hidden = !showCsvField;
    };

    const resetFilters = function() {
        if (filterStudentIdInput) filterStudentIdInput.value = '';
        if (filterStudentNameInput) filterStudentNameInput.value = '';
        if (filterImportFromSelect) filterImportFromSelect.value = 'all';
        if (filterCsvFileSelect) filterCsvFileSelect.value = 'all';
        if (filterStatusSelect) filterStatusSelect.value = 'all';
        toggleCsvFileSelectField();
        applyFilters();
    };

    if (filterApplyBtn) filterApplyBtn.addEventListener('click', applyFilters);
    if (filterResetBtn) filterResetBtn.addEventListener('click', resetFilters);
    
    // Listen for matching mode changes
    const matchModeRadios = document.querySelectorAll('input[name="filter-match-mode"]');
    matchModeRadios.forEach(radio => {
        radio.addEventListener('change', applyFilters);
    });

    [filterStudentIdInput, filterStudentNameInput].forEach(input => {
        if (input) input.addEventListener('keydown', e => {
            if (e.key === 'Enter') applyFilters();
        });
    });

    if (filterImportFromSelect) {
        filterImportFromSelect.addEventListener('change', function() {
            toggleCsvFileSelectField();
            applyFilters();
        });
    }

    if (filterCsvFileSelect) {
        filterCsvFileSelect.addEventListener('change', applyFilters);
    }

    if (filterStatusSelect) filterStatusSelect.addEventListener('change', applyFilters);

    const getCellScore = function(row, columnIndex) {
        const cell = row.cells[columnIndex];
        if (!cell) return null;
        const text = cell.textContent.trim();
        if (text === '-' || text === '') return null;
        const score = parseFloat(text);
        return isNaN(score) ? null : score;
    };

    const clearActiveSort = function() {
        table.querySelectorAll('.sort-btn.active').forEach(button => button.classList.remove('active'));
    };

    const sortRows = function(columnIndex, direction, triggerButton) {
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const indexedRows = rows.map((row, index) => ({
            row,
            score: getCellScore(row, columnIndex),
            originalIndex: index
        }));

        indexedRows.sort((a, b) => {
            if (a.score === null && b.score === null) return a.originalIndex - b.originalIndex;
            if (a.score === null) return 1;
            if (b.score === null) return -1;
            if (a.score === b.score) return a.originalIndex - b.originalIndex;
            return direction === 'desc' ? b.score - a.score : a.score - b.score;
        });

        indexedRows.forEach(item => tbody.appendChild(item.row));
        clearActiveSort();
        triggerButton.classList.add('active');
        restripe();
    };

    const sortCompanySequence = function(unassignedFirst) {
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const indexedRows = rows.map((row, index) => {
            const companyText = row.querySelector('.company-col')?.textContent.trim().toLowerCase() || '';
            const studentName = row.querySelector('.name-col')?.textContent.trim().toLowerCase() || '';
            const isUnassigned = companyText === '' || companyText === 'not assigned';

            return {
                row,
                isUnassigned,
                studentName,
                originalIndex: index
            };
        });

        indexedRows.sort((a, b) => {
            if (a.isUnassigned !== b.isUnassigned) {
                if (unassignedFirst) {
                    return a.isUnassigned ? -1 : 1;
                }
                return a.isUnassigned ? 1 : -1;
            }

            if (a.studentName !== b.studentName) {
                return a.studentName.localeCompare(b.studentName);
            }

            return a.originalIndex - b.originalIndex;
        });

        indexedRows.forEach(item => tbody.appendChild(item.row));
        clearActiveSort();
        if (companySequenceToggle) {
            companySequenceToggle.classList.add('active');
        }
        restripe();
    };

    sortableHeaders.forEach(header => {
        const columnIndex = parseInt(header.dataset.sortCol, 10);
        const sortButtons = header.querySelectorAll('.sort-btn');
        sortButtons.forEach(button => {
            button.addEventListener('click', function() {
                const direction = button.dataset.sortDirection;
                sortRows(columnIndex, direction, button);
            });
        });
    });

    if (companySequenceToggle) {
        companySequenceToggle.addEventListener('click', function() {
            const currentlyUnassignedFirst = companySequenceToggle.dataset.unassignedFirst === 'true';
            const nextUnassignedFirst = !currentlyUnassignedFirst;

            companySequenceToggle.dataset.unassignedFirst = nextUnassignedFirst ? 'true' : 'false';
            companySequenceToggle.setAttribute(
                'aria-label',
                nextUnassignedFirst
                    ? 'Show assigned companies first'
                    : 'Show unassigned companies first'
            );

            sortCompanySequence(nextUnassignedFirst);
        });
    }

    toggleCsvFileSelectField();

    // Initial restripe
    restripe();
});

// ===== Assessment Form Validation (marks.php) =====
function validateField(input, max) {
    const val = parseFloat(input.value);
    if (isNaN(val) || val < 0 || val > max) {
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
        return false;
    } else {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
        return true;
    }
}

function validateForm() {
    let isValid = true;
    
    const internshipSelect = document.getElementById('internship_id');
    if (internshipSelect) {
        if (!internshipSelect.value) {
            internshipSelect.classList.add('is-invalid');
            isValid = false;
        } else {
            internshipSelect.classList.remove('is-invalid');
            internshipSelect.classList.add('is-valid');
        }
    }
    
    // Get all input fields with max attribute (assessment components)
    const assessmentInputs = document.querySelectorAll('input[type="number"][max]');
    assessmentInputs.forEach(input => {
        const val = parseFloat(input.value);
        const max = parseFloat(input.getAttribute('max'));
        
        if (isNaN(val) || input.value === '' || val < 0 || val > max) {
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
            input.classList.add('is-valid');
        }
    });
    
    if (!isValid) {
        alert('Please fill in all required fields with valid values before submitting.');
        return false;
    }
    
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    const internshipSelect = document.getElementById('internship_id');
    if (internshipSelect) {
        internshipSelect.addEventListener('change', function() {
            if (this.value) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            } else {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            }
        });
    }
});

//Analytics Dashboard Chart
function initDashboardChart(labels, data) {
    const chartCanvas = document.getElementById('scoreDistributionChart');
    if (!chartCanvas) return;
    
    const ctx = chartCanvas.getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Number of Students',
                data: data,
                backgroundColor: [
                    'rgba(0, 66, 133, 0.7)',
                    'rgba(0, 66, 133, 0.6)',
                    'rgba(0, 66, 133, 0.5)',
                    'rgba(0, 66, 133, 0.4)',
                    'rgba(0, 66, 133, 0.3)',
                    'rgba(0, 66, 133, 0.5)'
                ],
                borderColor: '#004285',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    title: {
                        display: true,
                        text: 'Number of Students',
                        font: {
                            size: 12
                        }
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Score Range (%)',
                        font: {
                            size: 12
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y + ' student(s)';
                        }
                    }
                }
            }
        }
    });
}
