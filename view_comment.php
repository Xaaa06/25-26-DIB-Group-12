<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: index.php');
    exit;
}

$role = $_SESSION['role'];
$selected_internship_id = isset($_GET['internship_id']) ? (int) $_GET['internship_id'] : 0;
$selected_assessor_role = isset($_GET['role']) ? $_GET['role'] : null;

if ($role === 'admin') {
    // Default to Lecturer comments unless Supervisor is explicitly requested.
    if ($selected_assessor_role !== 'Supervisor') {
        $selected_assessor_role = 'Lecturer';
    }
}

if ($role === 'admin') {
    // For admin: Show comments for one selected assessor role only.
    $sql = "SELECT
                students.student_id,
                students.student_name,
                internships.internship_id,
                assessments.assessor_role,
                assessments.final_score,
                assessments.comments
            FROM students
            LEFT JOIN internships
                ON students.student_id = internships.student_id
            LEFT JOIN assessments
                ON internships.internship_id = assessments.internship_id
            WHERE assessments.comments IS NOT NULL
            AND assessments.comments != ''
            AND assessments.assessor_role = ?
            ORDER BY
                CASE WHEN internships.internship_id = ? THEN 0 ELSE 1 END,
                students.student_name ASC,
                assessments.assessor_role ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $selected_assessor_role, $selected_internship_id);

} elseif ($role === 'assessor') {
    $assessor_id = $_SESSION['assessor_id'];
    
    // First, get the assessor's role
    $role_query = "SELECT assessor_type FROM assessor_profiles WHERE assessor_id = ?";
    $role_stmt = $conn->prepare($role_query);
    $role_stmt->bind_param("s", $assessor_id);
    $role_stmt->execute();
    $role_result = $role_stmt->get_result();
    $assessor_role_row = $role_result->fetch_assoc();
    $assessor_role = $assessor_role_row ? $assessor_role_row['assessor_type'] : 'Lecturer';
    $role_stmt->close();
    
    // For assessor: Show only their own assessments
    if ($assessor_role === 'Lecturer') {
        $sql = "SELECT
                    students.student_id,
                    students.student_name,
                    internships.internship_id,
                    assessments.assessor_role,
                    assessments.final_score,
                    assessments.comments
                FROM students
                INNER JOIN internships
                    ON students.student_id = internships.student_id
                LEFT JOIN assessments
                    ON internships.internship_id = assessments.internship_id AND assessments.assessor_role = 'Lecturer'
                WHERE internships.lecturer_id = ?
                AND (assessments.comments IS NOT NULL AND assessments.comments != '')
                ORDER BY
                    CASE WHEN internships.internship_id = ? THEN 0 ELSE 1 END,
                    students.student_name ASC";
    } else {
        $sql = "SELECT
                    students.student_id,
                    students.student_name,
                    internships.internship_id,
                    assessments.assessor_role,
                    assessments.final_score,
                    assessments.comments
                FROM students
                INNER JOIN internships
                    ON students.student_id = internships.student_id
                LEFT JOIN assessments
                    ON internships.internship_id = assessments.internship_id AND assessments.assessor_role = 'Supervisor'
                WHERE internships.supervisor_id = ?
                AND (assessments.comments IS NOT NULL AND assessments.comments != '')
                ORDER BY
                    CASE WHEN internships.internship_id = ? THEN 0 ELSE 1 END,
                    students.student_name ASC";
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $assessor_id, $selected_internship_id);
} else {
    die('Access denied.');
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Comments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="style.js"></script>
    <style>
        .comment-view-table th,
        .comment-view-table td {
            vertical-align: middle;
        }
        
        .comment-text-col {
            max-width: 500px;
            word-wrap: break-word;
            white-space: normal;
        }
        
        .role-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
        }
        
        .role-badge-lecturer {
            background-color: #004285;
            color: white;
        }
        
        .role-badge-supervisor {
            background-color: #17a2b8;
            color: white;
        }
        
        .filter-grid-three {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
        
        .filter-panel {
            margin-bottom: 20px;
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
        
        .sortable-mark-header {
            cursor: pointer;
            user-select: none;
        }
        
        .sortable-mark-header .sort-label {
            display: inline-block;
            margin-right: 8px;
        }
        
        .sort-btn {
            background: none;
            border: none;
            font-size: 12px;
            cursor: pointer;
            padding: 0 3px;
            color: #6c757d;
        }
        
        .sort-btn:hover {
            color: #004285;
        }
        
        .comment-empty-row {
            text-align: center;
            color: #6c757d;
            padding: 40px;
        }

        .comment-view-table {
            table-layout: fixed;
        }

        .comment-view-table .id-col {
            width: 14%;
            min-width: 130px;
        }

        .comment-view-table .name-col {
            width: 24%;
            min-width: 220px;
            max-width: none;
        }

        .comment-view-table .total-col {
            width: 12%;
            min-width: 120px;
        }

        .comment-view-table th.total-col,
        .comment-view-table td.total-col {
            text-align: center;
            white-space: nowrap;
        }

        .comment-view-table th.total-col .sort-label {
            white-space: nowrap;
        }

        .comment-view-table .comment-text-col {
            width: 50%;
            min-width: 420px;
        }

        .comment-view-table.comment-view-admin .id-col {
            width: 12%;
            min-width: 120px;
        }

        .comment-view-table.comment-view-admin .name-col {
            width: 20%;
            min-width: 180px;
        }

        .comment-view-table.comment-view-admin .role-col {
            width: 16%;
            min-width: 150px;
            text-align: center;
        }

        .comment-view-table.comment-view-admin .total-col {
            width: 12%;
            min-width: 120px;
        }

        .comment-view-table.comment-view-admin .comment-text-col {
            width: 40%;
            min-width: 320px;
        }
        
        @media (max-width: 768px) {
            .filter-grid-three {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="background">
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
        <?php if ($role === 'admin'): ?>
            <a href="results.php" class="header-action-btn back-link-btn">Back to Results</a>
        <?php else: ?>
            <a href="assessor_dashboard.php" class="header-action-btn back-link-btn">Back to Dashboard</a>
        <?php endif; ?>
        <h2 class="page-title">Assessment Comments</h2>
        <button type="button" id="filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false" aria-controls="filter-panel">
            Filter
        </button>
    </div>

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
            <div class="filter-grid-three">
                <div class="filter-field">
                    <label class="filter-label" for="filter-student-id">Student ID</label>
                    <input type="text" id="filter-student-id" class="filter-input" placeholder="Search Student ID">
                </div>
                <div class="filter-field">
                    <label class="filter-label" for="filter-student-name">Student Name</label>
                    <input type="text" id="filter-student-name" class="filter-input" placeholder="Search Student Name">
                </div>
                <div class="filter-field">
                    <label class="filter-label" for="filter-status">Status</label>
                    <select id="filter-status" class="filter-select">
                        <option value="all">All</option>
                        <option value="graded">Graded</option>
                        <option value="ungraded">Ungraded</option>
                    </select>
                </div>
                <?php if ($role === 'admin'): ?>
                <div class="filter-field">
                    <label class="filter-label" for="filter-assessor-role">Assessor Role</label>
                    <select id="filter-assessor-role" class="filter-select">
                        <option value="Lecturer" <?php echo $selected_assessor_role === 'Lecturer' ? 'selected' : ''; ?>>Lecturer</option>
                        <option value="Supervisor" <?php echo $selected_assessor_role === 'Supervisor' ? 'selected' : ''; ?>>Supervisor</option>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            <div class="filter-actions">
                <button type="button" id="filter-reset-btn" class="filter-btn reset-btn">Reset</button>
                <button type="button" id="filter-apply-btn" class="filter-btn apply-btn">Apply</button>
            </div>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="results-table comment-view-table <?php echo $role === 'admin' ? 'comment-view-admin' : ''; ?>">
            <thead>
                <tr>
                    <th class="id-col sortable-header" data-sort-col="0">Student ID</th>
                    <th class="name-col sortable-header" data-sort-col="1">Student Name</th>
                    <?php if ($role === 'admin'): ?>
                        <th class="role-col sortable-header" data-sort-col="2">Assessor Role</th>
                    <?php endif; ?>
                    <th class="num-col total-col sortable-mark-header" data-sort-col="<?php echo $role === 'admin' ? '3' : '2'; ?>">
                        <span class="sort-label">Total Marks</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort total marks highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort total marks lowest first">▼</button>
                    </th>
                    <th class="comment-text-col">Comment</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <?php
                        $hasScore    = !is_null($row['final_score']);
                        $commentText = trim((string) ($row['comments'] ?? ''));
                        $assessorRole = $row['assessor_role'] ?? '';
                        ?>
                        <tr data-status="<?php echo $hasScore ? 'graded' : 'ungraded'; ?>"
                            data-assessor-role="<?php echo htmlspecialchars($assessorRole); ?>"
                            data-student-id="<?php echo htmlspecialchars($row['student_id']); ?>"
                            data-student-name="<?php echo htmlspecialchars($row['student_name']); ?>">
                            <td class="id-col"><?php echo htmlspecialchars($row['student_id']); ?></td>
                            <td class="name-col" title="<?php echo htmlspecialchars($row['student_name']); ?>">
                                <?php echo htmlspecialchars($row['student_name']); ?>
                            </td>
                            <?php if ($role === 'admin'): ?>
                                <td class="role-col">
                                    <?php if ($assessorRole === 'Lecturer'): ?>
                                        <span class="role-badge role-badge-lecturer">Lecturer</span>
                                    <?php elseif ($assessorRole === 'Supervisor'): ?>
                                        <span class="role-badge role-badge-supervisor">Supervisor</span>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td class="num-col total-col">
                                <?php echo $hasScore ? htmlspecialchars(number_format((float) $row['final_score'], 2)) : '-'; ?>
                            </td>
                            <td class="comment-text-col">
                                <?php echo $commentText !== '' ? nl2br(htmlspecialchars($commentText)) : '-'; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?php echo $role === 'admin' ? '5' : '4'; ?>" class="comment-empty-row">
                            No assessment comments found.
                            <?php if ($role === 'assessor'): ?>
                                <br><small>You haven't submitted any comments for your assigned students yet.</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var isAdminView = <?php echo $role === 'admin' ? 'true' : 'false'; ?>;
    var currentAssessorRole = <?php echo json_encode($selected_assessor_role); ?>;
    var selectedInternshipId = <?php echo (int)$selected_internship_id; ?>;
    var filterToggleBtn = document.getElementById('filter-toggle-btn');
    var filterPanel = document.getElementById('filter-panel');
    var filterStudentId = document.getElementById('filter-student-id');
    var filterStudentName = document.getElementById('filter-student-name');
    var filterStatus = document.getElementById('filter-status');
    var filterAssessorRole = document.getElementById('filter-assessor-role');
    var filterApplyBtn = document.getElementById('filter-apply-btn');
    var filterResetBtn = document.getElementById('filter-reset-btn');
    var tableBody = document.querySelector('.comment-view-table tbody');
    var sortableHeaders = document.querySelectorAll('.sortable-header, .sortable-mark-header');
    
    function getMatchMode() {
        var checked = document.querySelector('input[name="filter-match-mode"]:checked');
        return checked ? checked.value : 'startsWith';
    }
    
    function normalizeText(value) {
        return (value || '').toString().trim().toLowerCase();
    }
    
    function textMatches(cellValue, filterValue, matchMode) {
        if (!filterValue) return true;
        var source = normalizeText(cellValue);
        var filter = normalizeText(filterValue);
        if (matchMode === 'includes') {
            return source.indexOf(filter) !== -1;
        }
        return source.indexOf(filter) === 0;
    }

    function redirectToAssessorRole(roleValue) {
        var targetRole = roleValue === 'Supervisor' ? 'Supervisor' : 'Lecturer';
        var targetUrl = 'view_comment.php?role=' + encodeURIComponent(targetRole);
        if (selectedInternshipId > 0) {
            targetUrl += '&internship_id=' + encodeURIComponent(String(selectedInternshipId));
        }
        window.location.href = targetUrl;
    }
    
    function applyFilters() {
        if (!tableBody) return;
        
        var matchMode = getMatchMode();
        var idQuery = filterStudentId ? filterStudentId.value.trim() : '';
        var nameQuery = filterStudentName ? filterStudentName.value.trim() : '';
        var statusFilter = filterStatus ? filterStatus.value : 'all';
        var assessorRoleFilter = filterAssessorRole ? filterAssessorRole.value : currentAssessorRole;

        if (isAdminView && assessorRoleFilter !== currentAssessorRole) {
            redirectToAssessorRole(assessorRoleFilter);
            return;
        }
        
        var rows = tableBody.querySelectorAll('tr');
        rows.forEach(function(row) {
            // Skip the "no data" message row
            if (row.querySelector('.comment-empty-row')) {
                return;
            }
            
            var idText = row.getAttribute('data-student-id') || row.querySelector('.id-col')?.textContent || '';
            var nameText = row.getAttribute('data-student-name') || row.querySelector('.name-col')?.textContent || '';
            var rowStatus = row.getAttribute('data-status') || '';
            var rowAssessorRole = row.getAttribute('data-assessor-role') || '';
            
            var idMatch = textMatches(idText, idQuery, matchMode);
            var nameMatch = textMatches(nameText, nameQuery, matchMode);
            
            var statusMatch = true;
            if (statusFilter === 'graded') {
                statusMatch = rowStatus === 'graded';
            } else if (statusFilter === 'ungraded') {
                statusMatch = rowStatus === 'ungraded';
            }
            
            var roleMatch = true;
            if (!isAdminView && assessorRoleFilter !== 'all') {
                roleMatch = rowAssessorRole === assessorRoleFilter;
            }
            
            row.style.display = (idMatch && nameMatch && statusMatch && roleMatch) ? '' : 'none';
        });
    }
    
    function resetFilters() {
        if (filterStudentId) filterStudentId.value = '';
        if (filterStudentName) filterStudentName.value = '';
        if (filterStatus) filterStatus.value = 'all';
        if (filterAssessorRole) filterAssessorRole.value = isAdminView ? currentAssessorRole : 'all';
        
        var startsWithMode = document.querySelector('input[name="filter-match-mode"][value="startsWith"]');
        if (startsWithMode) startsWithMode.checked = true;
        
        applyFilters();
    }
    
    // Sorting functionality
    function sortTable(columnIndex, sortDirection, isNumeric = false) {
        if (!tableBody) return;
        
        var rows = Array.from(tableBody.querySelectorAll('tr')).filter(function(row) {
            return !row.querySelector('.comment-empty-row');
        });
        
        rows.sort(function(rowA, rowB) {
            var cellA, cellB;
            
            if (columnIndex === 0) { // Student ID
                cellA = rowA.querySelector('.id-col')?.textContent.trim() || '';
                cellB = rowB.querySelector('.id-col')?.textContent.trim() || '';
            } else if (columnIndex === 1) { // Student Name
                cellA = rowA.querySelector('.name-col')?.textContent.trim() || '';
                cellB = rowB.querySelector('.name-col')?.textContent.trim() || '';
            } else if (columnIndex === 2 && <?php echo $role === 'admin' ? 'true' : 'false'; ?>) { // Assessor Role (admin only)
                cellA = rowA.querySelector('.role-col')?.textContent.trim() || '';
                cellB = rowB.querySelector('.role-col')?.textContent.trim() || '';
            } else { // Total Marks column
                var totalCellA = rowA.querySelector('.total-col');
                var totalCellB = rowB.querySelector('.total-col');
                cellA = totalCellA?.textContent.trim() === '-' ? -1 : parseFloat(totalCellA?.textContent) || 0;
                cellB = totalCellB?.textContent.trim() === '-' ? -1 : parseFloat(totalCellB?.textContent) || 0;
                isNumeric = true;
            }
            
            if (isNumeric) {
                return sortDirection === 'asc' ? cellA - cellB : cellB - cellA;
            } else {
                var comparison = cellA.localeCompare(cellB);
                return sortDirection === 'asc' ? comparison : -comparison;
            }
        });
        
        rows.forEach(function(row) {
            tableBody.appendChild(row);
        });
    }
    
    if (sortableHeaders.length > 0) {
        sortableHeaders.forEach(function(header, index) {
            var sortCol = parseInt(header.getAttribute('data-sort-col'));
            if (isNaN(sortCol)) return;
            
            var sortUpBtn = header.querySelector('.sort-up');
            var sortDownBtn = header.querySelector('.sort-down');
            
            if (sortUpBtn) {
                sortUpBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    sortTable(sortCol, 'desc', true);
                });
            }
            
            if (sortDownBtn) {
                sortDownBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    sortTable(sortCol, 'asc', true);
                });
            }
        });
    }
    
    if (filterToggleBtn && filterPanel) {
        filterToggleBtn.addEventListener('click', function() {
            var isHidden = filterPanel.hasAttribute('hidden');
            if (isHidden) {
                filterPanel.removeAttribute('hidden');
                filterToggleBtn.setAttribute('aria-expanded', 'true');
            } else {
                filterPanel.setAttribute('hidden', 'hidden');
                filterToggleBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }
    
    if (filterApplyBtn) {
        filterApplyBtn.addEventListener('click', applyFilters);
    }
    
    if (filterResetBtn) {
        filterResetBtn.addEventListener('click', resetFilters);
    }

    if (isAdminView && filterAssessorRole) {
        filterAssessorRole.addEventListener('change', function() {
            var nextRole = filterAssessorRole.value;
            if (nextRole !== currentAssessorRole) {
                redirectToAssessorRole(nextRole);
            }
        });
    }
    
    var matchModeRadios = document.querySelectorAll('input[name="filter-match-mode"]');
    matchModeRadios.forEach(function(radio) {
        radio.addEventListener('change', applyFilters);
    });
    
    // Initialize
    applyFilters();
});
</script>
</html>