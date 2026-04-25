// ===== Flash Message Auto-hide =====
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
});

// ===== Results Page Filter (results.php) =====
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
    
    filterToggleBtn.addEventListener('click', function(e) {
        e.preventDefault();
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
    
        if (filterApplyBtn) filterApplyBtn.addEventListener('click', function(e) {
        e.preventDefault();
        applyFilters();
    });
    // Prevent the button from being triggered by Enter key
    if (filterApplyBtn) {
        filterApplyBtn.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    }
    if (filterResetBtn) filterResetBtn.addEventListener('click', function(e) {
        e.preventDefault();
        resetFilters();
    });
    
    const matchModeRadios = document.querySelectorAll('input[name="filter-match-mode"]');
    matchModeRadios.forEach(radio => {
        radio.addEventListener('change', applyFilters);
    });
}

// Initialize results page filter only if on results page
if (document.getElementById('results-table-main')) {
    initResultsPageFilter();
}

// ===== Assigned Students Page Filter (assigned.php) =====
function initAssignedPageFilter() {
    const filterToggleBtn = document.getElementById('filter-toggle-btn');
    const filterPanel = document.getElementById('filter-panel');
    const filterStudentId = document.getElementById('filter-student-id');
    const filterStudentName = document.getElementById('filter-student-name');
    const filterCompany = document.getElementById('filter-company');
    const filterImportFrom = document.getElementById('filter-import-from');
    const filterCsvFile = document.getElementById('filter-csv-file');
    const filterApplyBtn = document.getElementById('filter-apply-btn');
    const filterResetBtn = document.getElementById('filter-reset-btn');
    const csvFileSelectField = document.getElementById('csv-file-select-field');
    const tableBody = document.querySelector('.assigned-students-table tbody');
    
    if (!filterToggleBtn || !filterPanel) return;
    
    filterToggleBtn.addEventListener('click', function(e) {
        e.preventDefault();
        const isHidden = filterPanel.hasAttribute('hidden');
        if (isHidden) {
            filterPanel.removeAttribute('hidden');
            filterToggleBtn.setAttribute('aria-expanded', 'true');
        } else {
            filterPanel.setAttribute('hidden', 'hidden');
            filterToggleBtn.setAttribute('aria-expanded', 'false');
        }
    });
    
    function toggleCsvFileField() {
        if (filterImportFrom && csvFileSelectField) {
            csvFileSelectField.hidden = filterImportFrom.value !== 'csv';
        }
    }
    
    function getMatchMode() {
        const checked = document.querySelector('input[name="filter-match-mode"]:checked');
        return checked ? checked.value : 'startsWith';
    }
    
    function normalizeText(value) {
        return (value || '').toString().trim().toLowerCase();
    }
    
    function textMatches(cellValue, filterValue, matchMode) {
        if (!filterValue) return true;
        const source = normalizeText(cellValue);
        const filter = normalizeText(filterValue);
        if (matchMode === 'includes') {
            return source.indexOf(filter) !== -1;
        }
        return source.indexOf(filter) === 0;
    }
    
    function applyFilters() {
        if (!tableBody) return;
        
        const matchMode = getMatchMode();
        const idQuery = filterStudentId ? filterStudentId.value.trim() : '';
        const nameQuery = filterStudentName ? filterStudentName.value.trim() : '';
        const companyQuery = filterCompany ? filterCompany.value.trim() : '';
        const importFromValue = filterImportFrom ? filterImportFrom.value : 'all';
        const csvFileValue = filterCsvFile ? filterCsvFile.value : 'all';
        
        const rows = tableBody.querySelectorAll('tr');
        rows.forEach(function(row) {
            if (row.querySelector('td[colspan]')) return;
            
            const idText = row.querySelector('.id-col')?.textContent || '';
            const nameText = row.querySelector('.name-col')?.textContent || '';
            const companyText = row.querySelector('.company-col')?.textContent || '';
            const importType = row.getAttribute('data-import-type') || '';
            const importSource = row.getAttribute('data-import-source') || '';
            
            const idMatch = textMatches(idText, idQuery, matchMode);
            const nameMatch = textMatches(nameText, nameQuery, matchMode);
            const companyMatch = textMatches(companyText, companyQuery, matchMode);
            
            let importMatch = true;
            if (importFromValue === 'manual') {
                importMatch = importType === 'manual';
            } else if (importFromValue === 'csv') {
                importMatch = importType === 'csv';
                if (importMatch && csvFileValue !== 'all') {
                    importMatch = importSource === csvFileValue;
                }
            }
            
            row.style.display = (idMatch && nameMatch && companyMatch && importMatch) ? '' : 'none';
        });
    }
    
    function resetFilters() {
        if (filterStudentId) filterStudentId.value = '';
        if (filterStudentName) filterStudentName.value = '';
        if (filterCompany) filterCompany.value = '';
        if (filterImportFrom) filterImportFrom.value = 'all';
        if (filterCsvFile) filterCsvFile.value = 'all';
        
        const startsWithMode = document.querySelector('input[name="filter-match-mode"][value="startsWith"]');
        if (startsWithMode) startsWithMode.checked = true;
        
        toggleCsvFileField();
        applyFilters();
    }
    
    if (filterApplyBtn) filterApplyBtn.addEventListener('click', function(e) {
        e.preventDefault();
        applyFilters();
    });
    if (filterResetBtn) filterResetBtn.addEventListener('click', function(e) {
        e.preventDefault();
        resetFilters();
    });
    
    if (filterImportFrom) {
        filterImportFrom.addEventListener('change', function() {
            toggleCsvFileField();
            applyFilters();
        });
    }
    if (filterCsvFile) {
        filterCsvFile.addEventListener('change', applyFilters);
    }
    
    const matchModeRadios = document.querySelectorAll('input[name="filter-match-mode"]');
    matchModeRadios.forEach(radio => {
        radio.addEventListener('change', applyFilters);
    });
    
    // ===== ENTER KEY SUPPORT =====
    const textInputs = [filterStudentId, filterStudentName, filterCompany];
    textInputs.forEach(function(input) {
        if (input) {
            input.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Enter pressed, applying filters...');
                    applyFilters();
                    return false;
                }
            });
        }
    });
    
    toggleCsvFileField();
    applyFilters();
} 

// Initialize assigned page filter only if on assigned page
if (document.querySelector('.assigned-students-table')) {
    initAssignedPageFilter();
}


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

// ===== Analytics Dashboard Chart (admin_dashboard.php) =====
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

if (document.getElementById('results-table-main')) {
    initResultsPageFilter();
}