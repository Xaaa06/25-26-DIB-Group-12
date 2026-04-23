<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Check if user role is assessor
if (strtolower($_SESSION['role']) !== 'assessor') {
    header("Location: main.php");
    exit();
}

$assessor_id = $_SESSION['assessor_id'];

// Database connection
$conn = new mysqli("localhost", "root", "root", "comp1044_database");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// First, get the assessor's role from assessor_profiles
$role_query = "SELECT assessor_type FROM assessor_profiles WHERE assessor_id = ?";
$role_stmt = $conn->prepare($role_query);
$role_stmt->bind_param("s", $assessor_id);
$role_stmt->execute();
$role_result = $role_stmt->get_result();
$assessor_role_row = $role_result->fetch_assoc();
$assessor_role = $assessor_role_row ? $assessor_role_row['assessor_type'] : 'Lecturer';
$role_stmt->close();

// Query based on assessor role
if ($assessor_role === 'Lecturer') {
    $stmt = $conn->prepare("
        SELECT s.student_id, s.student_name, s.import_from_csv, s.import_file_name,
               p.programme_id, p.programme_name, i.company_name,
               i.start_date, i.end_date
        FROM students s
        JOIN internships i ON s.student_id = i.student_id
        JOIN programmes p ON s.programme_id = p.programme_id
        WHERE i.lecturer_id = ?
        ORDER BY s.student_name ASC
    ");
} else {
    $stmt = $conn->prepare("
        SELECT s.student_id, s.student_name, s.import_from_csv, s.import_file_name,
               p.programme_id, p.programme_name, i.company_name,
               i.start_date, i.end_date
        FROM students s
        JOIN internships i ON s.student_id = i.student_id
        JOIN programmes p ON s.programme_id = p.programme_id
        WHERE i.supervisor_id = ?
        ORDER BY s.student_name ASC
    ");
}

$stmt->bind_param("s", $assessor_id);
$stmt->execute();
$result = $stmt->get_result();

$assigned_rows = [];
$csv_sources = [];
while ($row = $result->fetch_assoc()) {
    $is_csv = isset($row['import_from_csv']) && (int)$row['import_from_csv'] === 1;
    $source_name = trim((string)($row['import_file_name'] ?? ''));

    $row['import_type'] = $is_csv ? 'csv' : 'manual';
    $row['import_source'] = $is_csv ? ($source_name !== '' ? $source_name : 'csv_import') : 'manual';

    if ($is_csv) {
        $csv_sources[$row['import_source']] = true;
    }

    $assigned_rows[] = $row;
}

$csv_source_list = array_keys($csv_sources);
sort($csv_source_list, SORT_NATURAL | SORT_FLAG_CASE);
?>

<html>
<head>
    <title>My Assigned Students - <?php echo htmlspecialchars($assessor_role); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .assigned-students-table th,
        .assigned-students-table td {
            vertical-align: middle;
        }
        
        .role-badge {
            background-color: #004285;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
            margin-left: 15px;
            display: inline-block;
        }
        
        .duration-col {
            white-space: nowrap;
        }
        
        .filter-panel {
            margin-bottom: 20px;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-field {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .filter-field label {
            font-weight: 600;
            font-size: 13px;
            color: #16335c;
        }
        
        .filter-field input,
        .filter-field select {
            padding: 8px 12px;
            border: 1px solid #b7c8e2;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .filter-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 10px;
        }
        
        .filter-btn {
            padding: 6px 16px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            border: none;
        }
        
        .apply-btn {
            background-color: #004285;
            color: white;
        }
        
        .reset-btn {
            background-color: #e9ecef;
            color: #495057;
        }
        
        .filter-toggle-btn {
            background-color: #004285;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .filter-mode-selector {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e3ecfa;
        }
        
        .filter-mode-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="background">

<!-- Navbar -->
<nav class="navbar navbar-expand-md navbar-dark main-navbar">
    <div class="container-fluid">
        <a class="navbar-brand navbar-home" href="main.php">Home</a>
        <div class="collapse navbar-collapse" id="navbar">
            <ul class="navbar-nav ms-auto mt-2">
                <li class="nav-item">
                    <a class="nav-link navbar-logout" href="logout.php">Log Out</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<br>
<div class="results-header-row">
    <a href="assessor_dashboard.php" class="header-action-btn back-link-btn">Back</a>
    <h2 class="page-title">
        My Assigned Students 
        <span class="role-badge"><?php echo htmlspecialchars($assessor_role); ?></span>
    </h2>
    <div class="header-action-spacer" aria-hidden="true"></div>
</div>

<!-- Filter Panel -->
<div id="filter-panel" class="filter-panel" hidden>
    <div class="filter-panel-inner">
        <h3 class="filter-title">Filter Options</h3>
        <div class="filter-mode-selector">
            <label class="filter-mode-label">
                <input type="radio" name="filter-match-mode" value="startsWith" checked> Starts with
            </label>
            <label class="filter-mode-label">
                <input type="radio" name="filter-match-mode" value="includes"> Includes
            </label>
        </div>
        <div class="filter-grid">
            <div class="filter-field">
                <label for="filter-student-id">Student ID</label>
                <input type="text" id="filter-student-id" class="filter-input" placeholder="Search Student ID">
            </div>
            <div class="filter-field">
                <label for="filter-student-name">Student Name</label>
                <input type="text" id="filter-student-name" class="filter-input" placeholder="Search Student Name">
            </div>
            <div class="filter-field">
                <label for="filter-company">Company</label>
                <input type="text" id="filter-company" class="filter-input" placeholder="Search Company">
            </div>
            <div class="filter-field">
                <label for="filter-import-from">Import From</label>
                <select id="filter-import-from" class="filter-input">
                    <option value="all">All</option>
                    <option value="manual">manual</option>
                    <option value="csv">csv</option>
                </select>
            </div>
            <div class="filter-field" id="csv-file-select-field" hidden>
                <label for="filter-csv-file">CSV File</label>
                <select id="filter-csv-file" class="filter-input">
                    <option value="all">All CSV Files</option>
                    <?php foreach ($csv_source_list as $csv_file): ?>
                        <option value="<?php echo htmlspecialchars($csv_file); ?>"><?php echo htmlspecialchars($csv_file); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="filter-actions">
            <button type="button" id="filter-reset-btn" class="filter-btn reset-btn">Reset</button>
            <button type="button" id="filter-apply-btn" class="filter-btn apply-btn">Apply</button>
        </div>
    </div>
</div>

<!-- Assigned Students Table -->
<div class="table-wrapper">
    <div class="d-flex justify-content-end mb-2">
        <button type="button" id="filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false" aria-controls="filter-panel">
            Filter
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered assigned-table assigned-students-table" id="assigned-table">
            <thead class="table-dark">
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Programme ID</th>
                    <th>Programme Name</th>
                    <th>Company</th>
                    <th>Duration</th>
                </tr>
            </thead>
            <tbody id="assigned-table-body">
                <?php if (empty($assigned_rows)): ?>
                    <tr id="no-data-row">
                        <td colspan="6" class="text-center text-muted">
                            No students assigned to you as <?php echo htmlspecialchars($assessor_role); ?>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($assigned_rows as $row): ?>
                        <tr data-import-type="<?php echo htmlspecialchars($row['import_type']); ?>" 
                            data-import-source="<?php echo htmlspecialchars($row['import_source']); ?>">
                            <td class="id-col"><?php echo htmlspecialchars($row['student_id']); ?></td>
                            <td class="name-col"><?php echo htmlspecialchars($row['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['programme_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['programme_name']); ?></td>
                            <td class="company-col"><?php echo htmlspecialchars($row['company_name']); ?></td>
                            <td class="duration-col">
                                <?php 
                                if (!empty($row['start_date']) && !empty($row['end_date'])) {
                                    echo date('d M Y', strtotime($row['start_date'])) . ' - ' . date('d M Y', strtotime($row['end_date']));
                                } else {
                                    echo '—';
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Self-contained filter functionality for assigned.php
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded - initializing filters');
    
    // Get all filter elements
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
    const tableBody = document.getElementById('assigned-table-body');
    
    if (!filterToggleBtn || !filterPanel) {
        console.log('Filter elements not found');
        return;
    }
    
    // Toggle filter panel visibility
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
    
    // Toggle CSV file field visibility
    function toggleCsvFileField() {
        if (filterImportFrom && csvFileSelectField) {
            csvFileSelectField.hidden = filterImportFrom.value !== 'csv';
        }
    }
    
    // Get match mode (startsWith or includes)
    function getMatchMode() {
        const checked = document.querySelector('input[name="filter-match-mode"]:checked');
        return checked ? checked.value : 'startsWith';
    }
    
    // Normalize text for comparison
    function normalizeText(value) {
        return (value || '').toString().trim().toLowerCase();
    }
    
    // Check if text matches filter
    function textMatches(cellValue, filterValue, matchMode) {
        if (!filterValue) return true;
        const source = normalizeText(cellValue);
        const filter = normalizeText(filterValue);
        if (matchMode === 'includes') {
            return source.indexOf(filter) !== -1;
        }
        return source.indexOf(filter) === 0;
    }
    
    // Apply all filters
    function applyFilters() {
        if (!tableBody) return;
        
        const matchMode = getMatchMode();
        const idQuery = filterStudentId ? filterStudentId.value.trim() : '';
        const nameQuery = filterStudentName ? filterStudentName.value.trim() : '';
        const companyQuery = filterCompany ? filterCompany.value.trim() : '';
        const importFromValue = filterImportFrom ? filterImportFrom.value : 'all';
        const csvFileValue = filterCsvFile ? filterCsvFile.value : 'all';
        
        const rows = tableBody.querySelectorAll('tr');
        let visibleCount = 0;
        
        rows.forEach(function(row) {

            if (row.id === 'no-data-row') {
                return;
            }
            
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
            
            const shouldShow = (idMatch && nameMatch && companyMatch && importMatch);
            row.style.display = shouldShow ? '' : 'none';
            if (shouldShow) visibleCount++;
        });
        
        const noDataRow = document.getElementById('no-data-row');
        if (noDataRow) {
            noDataRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }
    
    // Reset all filters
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
    
    // Event listeners for buttons
    if (filterApplyBtn) {
        filterApplyBtn.addEventListener('click', function(e) {
            e.preventDefault();
            applyFilters();
        });
    }
    
    if (filterResetBtn) {
        filterResetBtn.addEventListener('click', function(e) {
            e.preventDefault();
            resetFilters();
        });
    }
    
    // Event listeners for dropdown changes
    if (filterImportFrom) {
        filterImportFrom.addEventListener('change', function() {
            toggleCsvFileField();
            applyFilters();
        });
    }
    
    if (filterCsvFile) {
        filterCsvFile.addEventListener('change', applyFilters);
    }
    
    // Event listeners for radio buttons
    const matchModeRadios = document.querySelectorAll('input[name="filter-match-mode"]');
    matchModeRadios.forEach(radio => {
        radio.addEventListener('change', applyFilters);
    });
    
    const textInputs = [filterStudentId, filterStudentName, filterCompany];
    textInputs.forEach(function(input) {
        if (input) {
            input.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    applyFilters();
                }
            });
        }
    });
    
    toggleCsvFileField();
    applyFilters();
    
    console.log('Filter initialization complete');
});
</script>

</body>
</html>