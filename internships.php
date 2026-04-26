<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

if (strtolower($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: main.php');
    exit();
}

include 'config.php';
include_once 'includes/activity_log.php';
include_once 'includes/assessor_availability.php';

$message = "";
$actor_user_id = $_SESSION['user_id'] ?? null;

function getAssessorNameById($conn, $assessor_id)
{
    $assessor_id = trim((string) $assessor_id);
    if ($assessor_id === '') {
        return '';
    }

    $stmt = $conn->prepare("SELECT full_name FROM users WHERE assessor_id = ? LIMIT 1");
    if (!$stmt) {
        return '';
    }

    $stmt->bind_param('s', $assessor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $name = '';

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $name = trim((string) ($row['full_name'] ?? ''));
    }

    $stmt->close();
    return $name;
}

function normalizeNullableId($value)
{
    $value = trim((string) $value);
    return $value === '' ? null : $value;
}

// Logic to Assign selected internships
if (isset($_POST['assign_selected_internships'])) {
    $lecturer_id = normalizeNullableId($_POST['lecturer_id'] ?? '');
    $supervisor_id = normalizeNullableId($_POST['supervisor_id'] ?? '');
    $selected_students = $_POST['selected_students'] ?? [];
    $company_rows = $_POST['company_name'] ?? [];
    $start_rows = $_POST['start_date'] ?? [];
    $end_rows = $_POST['end_date'] ?? [];

    if ($lecturer_id === null && $supervisor_id === null) {
        $message = "<div class='alert alert-danger'>Please select at least one assessor.</div>";
    } elseif (!is_array($selected_students) || empty($selected_students)) {
        $message = "<div class='alert alert-danger'>Please select at least one student to assign.</div>";
    } else {
        $check_stmt = $conn->prepare("SELECT internship_id, lecturer_id, supervisor_id, company_name, start_date, end_date FROM internships WHERE student_id = ? LIMIT 1");
        $student_stmt = $conn->prepare("SELECT student_name FROM students WHERE student_id = ? LIMIT 1");
        $insert_stmt = $conn->prepare("INSERT INTO internships (student_id, lecturer_id, supervisor_id, company_name, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?)");
        $update_stmt = $conn->prepare("UPDATE internships SET lecturer_id = ?, supervisor_id = ?, company_name = ?, start_date = ?, end_date = ? WHERE internship_id = ?");

        $lecturer_name = getAssessorNameById($conn, $lecturer_id);
        $supervisor_name = getAssessorNameById($conn, $supervisor_id);

        if (!$check_stmt || !$student_stmt || !$insert_stmt || !$update_stmt) {
            $message = "<div class='alert alert-danger'>Database Error: Unable to prepare assignment statements.</div>";
        } else {
            $inserted_count = 0;
            $updated_count = 0;
            $skipped_count = 0;

            mysqli_begin_transaction($conn);
            try {
                foreach ($selected_students as $student_id_raw) {
                    $student_id = trim((string) $student_id_raw);
                    if ($student_id === '') {
                        continue;
                    }

                    $company = trim((string) ($company_rows[$student_id] ?? ''));
                    $start_date = trim((string) ($start_rows[$student_id] ?? ''));
                    $end_date = trim((string) ($end_rows[$student_id] ?? ''));

                    $student_name = '';
                    $student_stmt->bind_param('s', $student_id);
                    $student_stmt->execute();
                    $student_result = $student_stmt->get_result();
                    if ($student_result && $student_result->num_rows > 0) {
                        $student_row = $student_result->fetch_assoc();
                        $student_name = trim((string) ($student_row['student_name'] ?? ''));
                    }

                    $check_stmt->bind_param('s', $student_id);
                    $check_stmt->execute();
                    $existing_result = $check_stmt->get_result();
                    $existing_assignment = $existing_result ? $existing_result->fetch_assoc() : null;

                    if ($existing_assignment) {
                        $existing_lecturer_id = normalizeNullableId($existing_assignment['lecturer_id'] ?? '');
                        $existing_supervisor_id = normalizeNullableId($existing_assignment['supervisor_id'] ?? '');
                        $internship_id = (int) $existing_assignment['internship_id'];
                        $existing_company = trim((string) ($existing_assignment['company_name'] ?? ''));
                        $existing_start_date = trim((string) ($existing_assignment['start_date'] ?? ''));
                        $existing_end_date = trim((string) ($existing_assignment['end_date'] ?? ''));

                        $new_lecturer_id = $lecturer_id ?? $existing_lecturer_id;
                        $new_supervisor_id = $supervisor_id ?? $existing_supervisor_id;
                        $new_company = $company !== '' ? $company : $existing_company;
                        $new_start_date = $start_date !== '' ? $start_date : $existing_start_date;
                        $new_end_date = $end_date !== '' ? $end_date : $existing_end_date;

                        if ($new_company === '' || $new_start_date === '' || $new_end_date === '') {
                            throw new Exception("Please complete company, start date and end date for student {$student_id}.");
                        }

                        if ($new_start_date > $new_end_date) {
                            throw new Exception("End date must be on or after start date for student {$student_id}.");
                        }

                        $has_changed = ($existing_lecturer_id !== $new_lecturer_id)
                            || ($existing_supervisor_id !== $new_supervisor_id)
                            || ($existing_company !== $new_company)
                            || ($existing_start_date !== $new_start_date)
                            || ($existing_end_date !== $new_end_date);
                        if (!$has_changed) {
                            $skipped_count++;
                            continue;
                        }

                        $existing_lecturer_name = getAssessorNameById($conn, $existing_lecturer_id);
                        $existing_supervisor_name = getAssessorNameById($conn, $existing_supervisor_id);
                        $new_lecturer_name = getAssessorNameById($conn, $new_lecturer_id);
                        $new_supervisor_name = getAssessorNameById($conn, $new_supervisor_id);

                        $update_stmt->bind_param('sssssi', $new_lecturer_id, $new_supervisor_id, $new_company, $new_start_date, $new_end_date, $internship_id);
                        if (!$update_stmt->execute()) {
                            throw new Exception($update_stmt->error);
                        }

                        if ($update_stmt->affected_rows > 0) {
                            $updated_count++;

                            $old_left = $existing_lecturer_name !== '' ? $existing_lecturer_name : ($existing_lecturer_id ?? 'not assigned');
                            $old_right = $existing_supervisor_name !== '' ? $existing_supervisor_name : ($existing_supervisor_id ?? 'not assigned');
                            $new_left = $new_lecturer_name !== '' ? $new_lecturer_name : ($new_lecturer_id ?? 'not assigned');
                            $new_right = $new_supervisor_name !== '' ? $new_supervisor_name : ($new_supervisor_id ?? 'not assigned');

                            $description = "Changed supervisors for student {$student_id}";
                            if ($student_name !== '') {
                                $description = "Changed supervisors for student {$student_id} - {$student_name}";
                            }
                            $description .= " from {$old_left} and {$old_right} to {$new_left} and {$new_right}";

                            logActivity($conn, $actor_user_id, 'Changed supervisors', 'student', $student_id, $description);
                        }

                        continue;
                    }

                    if ($company === '' || $start_date === '' || $end_date === '') {
                        throw new Exception("Please complete company, start date and end date for student {$student_id}.");
                    }

                    if ($start_date > $end_date) {
                        throw new Exception("End date must be on or after start date for student {$student_id}.");
                    }

                    $insert_stmt->bind_param('ssssss', $student_id, $lecturer_id, $supervisor_id, $company, $start_date, $end_date);
                    if (!$insert_stmt->execute()) {
                        throw new Exception($insert_stmt->error);
                    }

                    $inserted_count++;

                    $left_name = $lecturer_name !== '' ? $lecturer_name : ($lecturer_id ?? 'not assigned');
                    $right_name = $supervisor_name !== '' ? $supervisor_name : ($supervisor_id ?? 'not assigned');

                    $description = "Assigned student {$student_id}";
                    if ($student_name !== '') {
                        $description = "Assigned student {$student_id} - {$student_name}";
                    }
                    $description .= " to supervisors {$left_name} and {$right_name}";

                    logActivity($conn, $actor_user_id, 'Assigned student', 'student', $student_id, $description);
                }

                mysqli_commit($conn);
                $message = "<div class='alert alert-success'>Assignment completed. Inserted: {$inserted_count}. Reassigned: {$updated_count}. Skipped unchanged: {$skipped_count}.</div>";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = "<div class='alert alert-danger'>Assignment failed: " . htmlspecialchars($e->getMessage()) . "</div>";
            }

            $check_stmt->close();
            $student_stmt->close();
            $insert_stmt->close();
            $update_stmt->close();
        }
    }
}

// Logic to DELETE selected placements
if (isset($_POST['delete_selected_placements'])) {
    $selected_internships = $_POST['selected_internships'] ?? [];

    if (!is_array($selected_internships) || empty($selected_internships)) {
        $message = "<div class='alert alert-warning'>Please select at least one placement to delete.</div>";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM internships WHERE internship_id = ?");

        if (!$delete_stmt) {
            $message = "<div class='alert alert-danger'>Database Error: Unable to prepare bulk delete.</div>";
        } else {
            $deleted_count = 0;
            mysqli_begin_transaction($conn);
            try {
                foreach ($selected_internships as $internship_id_raw) {
                    $internship_id = trim((string) $internship_id_raw);
                    if ($internship_id === '' || !ctype_digit($internship_id)) {
                        continue;
                    }

                    $internship_id_int = (int) $internship_id;
                    $delete_stmt->bind_param('i', $internship_id_int);
                    if (!$delete_stmt->execute()) {
                        throw new Exception($delete_stmt->error);
                    }

                    if ($delete_stmt->affected_rows > 0) {
                        $deleted_count++;
                    }
                }

                mysqli_commit($conn);
                $message = "<div class='alert alert-success'>{$deleted_count} placement(s) deleted successfully.</div>";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = "<div class='alert alert-danger'>Bulk delete failed: " . htmlspecialchars($e->getMessage()) . "</div>";
            }

            $delete_stmt->close();
        }
    }
}

syncAssessorAvailability($conn);

$unassigned_students = [];
$unassigned_csv_sources_map = [];

$unassigned_query = "SELECT s.student_id, s.student_name, s.import_from_csv, s.import_file_name,
                            i.internship_id, i.lecturer_id, i.supervisor_id,
                            l.full_name AS lecturer_name,
                            sup.full_name AS supervisor_name,
                            i.company_name, i.start_date, i.end_date
                     FROM students s
                     LEFT JOIN internships i ON s.student_id = i.student_id
                     LEFT JOIN users l ON i.lecturer_id = l.assessor_id
                     LEFT JOIN users sup ON i.supervisor_id = sup.assessor_id
                     WHERE i.student_id IS NULL
                        OR i.lecturer_id IS NULL
                        OR i.lecturer_id = ''
                        OR i.supervisor_id IS NULL
                        OR i.supervisor_id = ''
                     ORDER BY s.student_name ASC";
$unassigned_result = mysqli_query($conn, $unassigned_query);

if ($unassigned_result) {
    while ($student = mysqli_fetch_assoc($unassigned_result)) {
        $is_csv = isset($student['import_from_csv']) && (int) $student['import_from_csv'] === 1;
        $source_name = trim((string) ($student['import_file_name'] ?? ''));

        $student['import_type'] = $is_csv ? 'csv' : 'manual';
        $student['import_source'] = $is_csv ? ($source_name !== '' ? $source_name : 'csv_import') : 'manual';

        if ($is_csv) {
            $unassigned_csv_sources_map[$student['import_source']] = true;
        }

        $unassigned_students[] = $student;
    }
}

$unassigned_csv_sources = array_keys($unassigned_csv_sources_map);
sort($unassigned_csv_sources, SORT_NATURAL | SORT_FLAG_CASE);

$assigned_placements = [];
$assigned_csv_sources_map = [];

// Updated query to show lecturer and supervisor names
$assigned_query = "SELECT i.internship_id, s.student_name, s.import_from_csv, s.import_file_name,
                          l.full_name AS lecturer_name, 
                          sup.full_name AS supervisor_name,
                          i.company_name, i.start_date, i.end_date,
                          MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.final_score END) AS lecturer_final_score,
                          MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.final_score END) AS supervisor_final_score
                   FROM internships i
                   JOIN students s ON i.student_id = s.student_id
                   LEFT JOIN users l ON i.lecturer_id = l.assessor_id
                   LEFT JOIN users sup ON i.supervisor_id = sup.assessor_id
                   LEFT JOIN assessments a ON i.internship_id = a.internship_id
                   WHERE i.lecturer_id IS NOT NULL
                     AND i.lecturer_id <> ''
                     AND i.supervisor_id IS NOT NULL
                     AND i.supervisor_id <> ''
                   GROUP BY i.internship_id, s.student_name, s.import_from_csv, s.import_file_name,
                            l.full_name, sup.full_name, i.company_name, i.start_date, i.end_date
                   ORDER BY
                       CASE
                           WHEN MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.final_score END) IS NOT NULL
                                AND MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.final_score END) IS NOT NULL THEN 0
                           WHEN MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.final_score END) IS NOT NULL
                                OR MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.final_score END) IS NOT NULL THEN 1
                           ELSE 2
                       END,
                       s.student_name ASC";
$assigned_result = mysqli_query($conn, $assigned_query);

if ($assigned_result) {
    while ($placement = mysqli_fetch_assoc($assigned_result)) {
        $is_csv = isset($placement['import_from_csv']) && (int) $placement['import_from_csv'] === 1;
        $source_name = trim((string) ($placement['import_file_name'] ?? ''));

        $placement['import_type'] = $is_csv ? 'csv' : 'manual';
        $placement['import_source'] = $is_csv ? ($source_name !== '' ? $source_name : 'csv_import') : 'manual';

        if ($is_csv) {
            $assigned_csv_sources_map[$placement['import_source']] = true;
        }

        $assigned_placements[] = $placement;
    }
}

$assigned_csv_sources = array_keys($assigned_csv_sources_map);
sort($assigned_csv_sources, SORT_NATURAL | SORT_FLAG_CASE);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Internships - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">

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

    <div class="internships-page-shell">
        <div class="internships-page-container" style="margin-top: 12px;">
            <?php echo $message; ?>

            <div class="results-header-row">
                <a href="admin_dashboard.php" class="header-action-btn back-link-btn">Back</a>
                <h2 class="page-title">Manage Internship</h2>
                <div class="header-action-spacer" aria-hidden="true"></div>
            </div>

            <div class="card p-4 shadow-sm mb-5">
                <form method="POST" action="internships.php" id="assign-internships-form">
                    <div class="assign-header-row">
                        <div class="assign-header-left">
                            <button type="button" id="assign-table-fold-btn" class="section-fold-btn"
                                aria-expanded="true" aria-controls="assign-table-panel"
                                title="Fold/Unfold Assign Table">
                                ^
                            </button>
                            <h2 class="page-title internship-section-title assign-assessor-title">Assign Assessors</h2>
                        </div>
                        <div class="assign-header-right">
                            <button type="submit" name="assign_selected_internships" id="assign-selected-btn"
                                class="btn btn-primary px-4" style="display:none;">
                                Assign Selected
                            </button>
                            <button type="button" id="assign-filter-toggle-btn" class="filter-toggle-btn"
                                aria-expanded="false" aria-controls="assign-filter-panel">
                                Filter
                            </button>
                        </div>
                    </div>

                    <!-- TWO DROPDOWNS: Lecturer and Supervisor -->
                    <div class="assessor-dropdowns-container">
                        <div class="assessor-dropdown-group">
                            <label for="lecturer-select">Select Lecturer</label>
                            <select name="lecturer_id" id="lecturer-select" class="form-select">
                                <option value="">-- Select Lecturer --</option>
                                <?php
                                $lecturer_query = "
                                    SELECT u.assessor_id, u.full_name,
                                           GREATEST(ap.max_students - COUNT(DISTINCT i.student_id), 0) AS remaining_slots
                                    FROM users u
                                    JOIN assessor_profiles ap ON u.assessor_id = ap.assessor_id
                                    LEFT JOIN internships i ON i.lecturer_id = u.assessor_id
                                    WHERE u.role = 'assessor'
                                      AND ap.assessor_type = 'Lecturer'
                                    GROUP BY u.assessor_id, u.full_name, ap.max_students
                                    HAVING remaining_slots > 0
                                    ORDER BY u.full_name ASC
                                ";
                                $lecturer_res = mysqli_query($conn, $lecturer_query);
                                while ($row = mysqli_fetch_assoc($lecturer_res)) {
                                    echo "<option value='" . htmlspecialchars($row['assessor_id'], ENT_QUOTES) . "'>" . htmlspecialchars($row['full_name']) . " (" . htmlspecialchars($row['assessor_id']) . ") - " . htmlspecialchars($row['remaining_slots']) . " student slots remaining</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="assessor-dropdown-group">
                            <label for="supervisor-select">Select Supervisor</label>
                            <select name="supervisor_id" id="supervisor-select" class="form-select">
                                <option value="">-- Select Supervisor --</option>
                                <?php
                                $supervisor_query = "
                                    SELECT u.assessor_id, u.full_name,
                                           GREATEST(ap.max_students - COUNT(DISTINCT i.student_id), 0) AS remaining_slots
                                    FROM users u
                                    JOIN assessor_profiles ap ON u.assessor_id = ap.assessor_id
                                    LEFT JOIN internships i ON i.supervisor_id = u.assessor_id
                                    WHERE u.role = 'assessor'
                                      AND ap.assessor_type = 'Industry Supervisor'
                                    GROUP BY u.assessor_id, u.full_name, ap.max_students
                                    HAVING remaining_slots > 0
                                    ORDER BY u.full_name ASC
                                ";
                                $supervisor_res = mysqli_query($conn, $supervisor_query);
                                while ($row = mysqli_fetch_assoc($supervisor_res)) {
                                    echo "<option value='" . htmlspecialchars($row['assessor_id'], ENT_QUOTES) . "'>" . htmlspecialchars($row['full_name']) . " (" . htmlspecialchars($row['assessor_id']) . ") - " . htmlspecialchars($row['remaining_slots']) . " student slots remaining</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div id="assign-filter-panel" class="filter-panel manage-filter-panel" hidden>
                        <div class="filter-panel-inner">
                            <h3 class="filter-title">Filter Options</h3>
                            <div class="filter-mode-selector">
                                <label class="filter-mode-label">
                                    <input type="radio" name="assign-filter-match-mode" value="startsWith" checked>
                                    Starts with
                                </label>
                                <label class="filter-mode-label">
                                    <input type="radio" name="assign-filter-match-mode" value="includes"> Includes
                                </label>
                            </div>
                            <div class="manage-filter-grid">
                                <div class="manage-filter-field">
                                    <label for="assign-filter-student-id">Student ID</label>
                                    <input type="text" id="assign-filter-student-id" placeholder="Search Student ID">
                                </div>
                                <div class="manage-filter-field">
                                    <label for="assign-filter-student-name">Student Name</label>
                                    <input type="text" id="assign-filter-student-name"
                                        placeholder="Search Student Name">
                                </div>
                                <div class="manage-filter-field">
                                    <label for="assign-filter-import-from">Import From</label>
                                    <select id="assign-filter-import-from">
                                        <option value="all">All</option>
                                        <option value="manual">manual</option>
                                        <option value="csv">csv</option>
                                    </select>
                                </div>
                                <div class="manage-filter-field">
                                    <label for="assign-filter-assignment-status">Assignment Status</label>
                                    <select id="assign-filter-assignment-status">
                                        <option value="all">All</option>
                                        <option value="unassigned">Unassigned</option>
                                        <option value="lecturer_only">Lecturer Only</option>
                                        <option value="supervisor_only">Supervisor Only</option>
                                    </select>
                                </div>
                                <div class="manage-filter-field" id="assign-csv-source-field" hidden>
                                    <label for="assign-filter-csv-source">CSV File</label>
                                    <select id="assign-filter-csv-source">
                                        <option value="all">All CSV Files</option>
                                        <?php foreach ($unassigned_csv_sources as $csv_source): ?>
                                            <option value="<?php echo htmlspecialchars($csv_source); ?>">
                                                <?php echo htmlspecialchars($csv_source); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="manage-filter-actions">
                                <button type="button" id="assign-filter-reset-btn"
                                    class="manage-filter-btn reset">Reset</button>
                                <button type="button" id="assign-filter-apply-btn"
                                    class="manage-filter-btn">Apply</button>
                            </div>
                        </div>
                    </div>

                    <div id="assign-table-panel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="assign-unassigned-table">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="selection-cell"><input type="checkbox" id="select-all-unassigned"
                                                aria-label="Select all unassigned students"></th>
                                        <th class="column-head col-head-assign-no"><span
                                                class="column-header-label">No.</span></th>
                                        <th class="column-head col-head-assign-student-id"><span
                                                class="column-header-label">Student ID</span><span
                                                class="column-visibility-btn assign-column-toggle"
                                                data-column-key="assign-student-id" aria-pressed="false"
                                                aria-label="Toggle Student ID column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                        <th class="column-head col-head-assign-student-name"><span
                                                class="column-header-label">Student Name</span><span
                                                class="column-visibility-btn assign-column-toggle"
                                                data-column-key="assign-student-name" aria-pressed="false"
                                                aria-label="Toggle Student Name column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                        <th class="column-head col-head-assign-company"><span
                                                class="column-header-label">Company</span><span
                                                class="column-visibility-btn assign-column-toggle"
                                                data-column-key="assign-company" aria-pressed="false"
                                                aria-label="Toggle Company column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                        <th class="column-head col-head-assign-start-date"><span
                                                class="column-header-label">Start Date</span><span
                                                class="column-visibility-btn assign-column-toggle"
                                                data-column-key="assign-start-date" aria-pressed="false"
                                                aria-label="Toggle Start Date column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                        <th class="column-head col-head-assign-end-date"><span
                                                class="column-header-label">End Date</span><span
                                                class="column-visibility-btn assign-column-toggle"
                                                data-column-key="assign-end-date" aria-pressed="false"
                                                aria-label="Toggle End Date column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if (!empty($unassigned_students)) {
                                        $no = 1;
                                        foreach ($unassigned_students as $student) {
                                            $student_id_escaped = htmlspecialchars($student['student_id'], ENT_QUOTES);
                                            $student_name_escaped = htmlspecialchars($student['student_name']);
                                            $import_type_escaped = htmlspecialchars($student['import_type']);
                                            $import_source_escaped = htmlspecialchars($student['import_source']);
                                            $company_value = htmlspecialchars((string) ($student['company_name'] ?? ''), ENT_QUOTES);
                                            $start_date_value = htmlspecialchars((string) ($student['start_date'] ?? ''), ENT_QUOTES);
                                            $end_date_value = htmlspecialchars((string) ($student['end_date'] ?? ''), ENT_QUOTES);
                                            $lecturer_id_value = trim((string) ($student['lecturer_id'] ?? ''));
                                            $supervisor_id_value = trim((string) ($student['supervisor_id'] ?? ''));
                                            $has_lecturer = $lecturer_id_value !== '';
                                            $has_supervisor = $supervisor_id_value !== '';
                                            $assignment_status = 'unassigned';
                                            if ($has_lecturer && !$has_supervisor) {
                                                $assignment_status = 'lecturer_only';
                                            } elseif (!$has_lecturer && $has_supervisor) {
                                                $assignment_status = 'supervisor_only';
                                            }
                                            $warning_html = '';

                                            if ($has_lecturer xor $has_supervisor) {
                                                if ($has_lecturer) {
                                                    $assigned_name = trim((string) ($student['lecturer_name'] ?? ''));
                                                    $assigned_text = 'Lecturer: ' . ($assigned_name !== '' ? $assigned_name : $lecturer_id_value);
                                                } else {
                                                    $assigned_name = trim((string) ($student['supervisor_name'] ?? ''));
                                                    $assigned_text = 'Supervisor: ' . ($assigned_name !== '' ? $assigned_name : $supervisor_id_value);
                                                }

                                                $warning_title = htmlspecialchars($assigned_text, ENT_QUOTES);
                                                $warning_html = " <span class='tooltip-icon partial-assignment-warning' title='{$warning_title}' aria-label='{$warning_title}'>&#9888;&#65039;</span>";
                                            }

                                            $assignment_status_escaped = htmlspecialchars($assignment_status, ENT_QUOTES);
                                            $lecturer_id_escaped = htmlspecialchars($lecturer_id_value, ENT_QUOTES);
                                            $supervisor_id_escaped = htmlspecialchars($supervisor_id_value, ENT_QUOTES);

                                            echo "<tr data-import-type='{$import_type_escaped}' data-import-source='{$import_source_escaped}' data-assignment-status='{$assignment_status_escaped}' data-lecturer-id='{$lecturer_id_escaped}' data-supervisor-id='{$supervisor_id_escaped}'>";
                                            echo "<td class='selection-cell'><input type='checkbox' class='selection-checkbox select-unassigned-student' name='selected_students[]' value='{$student_id_escaped}' aria-label='Select student {$student_id_escaped}'></td>";
                                            echo "<td class='assign-row-number col-assign-no'><strong>{$no}</strong></td>";
                                            echo "<td class='assign-student-id col-assign-student-id'>{$student_id_escaped}</td>";
                                            echo "<td class='assign-student-name col-assign-student-name'>{$student_name_escaped}{$warning_html}</td>";
                                            echo "<td class='col-assign-company'><input type='text' name='company_name[{$student_id_escaped}]' class='form-control form-control-sm' placeholder='Company name' value='{$company_value}'></td>";
                                            echo "<td class='col-assign-start-date'><input type='date' name='start_date[{$student_id_escaped}]' class='form-control form-control-sm' value='{$start_date_value}'></td>";
                                            echo "<td class='col-assign-end-date'><input type='date' name='end_date[{$student_id_escaped}]' class='form-control form-control-sm' value='{$end_date_value}'></td>";
                                            echo "</tr>";

                                            $no++;
                                        }
                                    } else {
                                        echo "<tr><td colspan='7' class='text-center text-muted'>All students have fully assigned assessors.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card p-4 shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-4 assigned-header-tight">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="assigned-table-fold-btn" class="section-fold-btn" aria-expanded="true"
                            aria-controls="assigned-table-panel" title="Fold/Unfold Assigned Internships Table">
                            ^
                        </button>
                        <h2
                            class="page-title internship-title-compact assigned-title-tight internship-section-title mb-0">
                            Assigned Internships</h2>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" form="active-placements-form" name="delete_selected_placements"
                            id="delete-selected-placements-btn" class="manage-bulk-delete-btn"
                            onclick="return confirm('Delete selected placement(s)?');">
                            Delete Selected
                        </button>
                        <button type="button" id="assigned-filter-toggle-btn" class="filter-toggle-btn"
                            aria-expanded="false" aria-controls="assigned-filter-panel">
                            Filter
                        </button>
                    </div>
                </div>

                <div id="assigned-filter-panel" class="filter-panel manage-filter-panel" hidden>
                    <div class="filter-panel-inner">
                        <h3 class="filter-title">Filter Options</h3>
                        <div class="filter-mode-selector">
                            <label class="filter-mode-label">
                                <input type="radio" name="assigned-filter-match-mode" value="startsWith" checked> Starts
                                with
                            </label>
                            <label class="filter-mode-label">
                                <input type="radio" name="assigned-filter-match-mode" value="includes"> Includes
                            </label>
                        </div>
                        <div class="manage-filter-grid">
                            <div class="manage-filter-field">
                                <label for="assigned-filter-student">Student</label>
                                <input type="text" id="assigned-filter-student" placeholder="Search Student">
                            </div>
                            <div class="manage-filter-field">
                                <label for="assigned-filter-lecturer">Lecturer</label>
                                <input type="text" id="assigned-filter-lecturer" placeholder="Search Lecturer">
                            </div>
                            <div class="manage-filter-field">
                                <label for="assigned-filter-supervisor">Supervisor</label>
                                <input type="text" id="assigned-filter-supervisor" placeholder="Search Supervisor">
                            </div>
                            <div class="manage-filter-field">
                                <label for="assigned-filter-company">Company</label>
                                <input type="text" id="assigned-filter-company" placeholder="Search Company">
                            </div>
                            <div class="manage-filter-field">
                                <label for="assigned-filter-status">Status</label>
                                <select id="assigned-filter-status">
                                    <option value="all">All</option>
                                    <option value="graded">Graded (Both Assessors)</option>
                                    <option value="partial">Partially Graded</option>
                                    <option value="ungraded">Ungraded</option>
                                </select>
                            </div>
                            <div class="manage-filter-field">
                                <label for="assigned-filter-import-from">Import From</label>
                                <select id="assigned-filter-import-from">
                                    <option value="all">All</option>
                                    <option value="manual">manual</option>
                                    <option value="csv">csv</option>
                                </select>
                            </div>
                            <div class="manage-filter-field" id="assigned-csv-source-field" hidden>
                                <label for="assigned-filter-csv-source">CSV File</label>
                                <select id="assigned-filter-csv-source">
                                    <option value="all">All CSV Files</option>
                                    <?php foreach ($assigned_csv_sources as $csv_source): ?>
                                        <option value="<?php echo htmlspecialchars($csv_source); ?>">
                                            <?php echo htmlspecialchars($csv_source); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="manage-filter-actions">
                            <button type="button" id="assigned-filter-reset-btn"
                                class="manage-filter-btn reset">Reset</button>
                            <button type="button" id="assigned-filter-apply-btn"
                                class="manage-filter-btn">Apply</button>
                        </div>
                    </div>
                </div>

                <form method="POST" action="internships.php" id="active-placements-form">
                    <div id="assigned-table-panel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="assigned-placements-table">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="selection-cell"><input type="checkbox" id="select-all-placements"
                                                aria-label="Select all placements"></th>
                                        <th class="column-head col-head-placement-no"><span
                                                class="column-header-label">No.</span></th>
                                        <th class="column-head col-head-placement-student"><span
                                                class="column-header-label">Student</span><span
                                                class="column-visibility-btn placement-column-toggle"
                                                data-column-key="placement-student" aria-pressed="false"
                                                aria-label="Toggle Student column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                        <th class="column-head col-head-placement-lecturer"><span
                                                class="column-header-label">Lecturer</span><span
                                                class="column-visibility-btn placement-column-toggle"
                                                data-column-key="placement-lecturer" aria-pressed="false"
                                                aria-label="Toggle Lecturer column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                        <th class="column-head col-head-placement-supervisor"><span
                                                class="column-header-label">Supervisor</span><span
                                                class="column-visibility-btn placement-column-toggle"
                                                data-column-key="placement-supervisor" aria-pressed="false"
                                                aria-label="Toggle Supervisor column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                        <th class="column-head col-head-placement-company"><span
                                                class="column-header-label">Company</span><span
                                                class="column-visibility-btn placement-column-toggle"
                                                data-column-key="placement-company" aria-pressed="false"
                                                aria-label="Toggle Company column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                        <th class="column-head col-head-placement-duration"><span
                                                class="column-header-label">Duration</span><span
                                                class="column-visibility-btn placement-column-toggle"
                                                data-column-key="placement-duration" aria-pressed="false"
                                                aria-label="Toggle Duration column" role="button"
                                                tabindex="0">&lt;&gt;</span></th>
                                        <th class="column-head col-head-placement-status text-center"><span
                                                class="column-header-label">Status</span></th>
                                    </tr>
                                </thead>
                                <tbody id="assigned-placements-body">
                                    <?php
                                    if (!empty($assigned_placements)) {
                                        $no = 1;
                                        foreach ($assigned_placements as $row) {
                                            $placement_id = (int) $row['internship_id'];
                                            $student_name = htmlspecialchars($row['student_name']);
                                            $lecturer_name = htmlspecialchars($row['lecturer_name'] ?? 'Not Assigned');
                                            $supervisor_name = htmlspecialchars($row['supervisor_name'] ?? 'Not Assigned');
                                            $company_name = htmlspecialchars($row['company_name']);
                                            $import_type = htmlspecialchars($row['import_type']);
                                            $import_source = htmlspecialchars($row['import_source']);
                                            $lecturer_graded = !is_null($row['lecturer_final_score']);
                                            $supervisor_graded = !is_null($row['supervisor_final_score']);
                                            $both_graded = $lecturer_graded && $supervisor_graded;
                                            $partial_graded = ($lecturer_graded || $supervisor_graded) && !$both_graded;

                                            if ($both_graded) {
                                                $status = 'Both Graded';
                                                $status_class = 'graded';
                                            } elseif ($partial_graded) {
                                                $status = 'Partially Graded';
                                                $status_class = 'partial-graded';
                                            } else {
                                                $status = 'Not Graded';
                                                $status_class = 'not-graded';
                                            }

                                            echo "<tr data-lecturer-graded='" . ($lecturer_graded ? '1' : '0') . "' data-supervisor-graded='" . ($supervisor_graded ? '1' : '0') . "'>
                                            <td class='selection-cell'><input type='checkbox' class='selection-checkbox select-placement' name='selected_internships[]' value='{$placement_id}' aria-label='Select placement {$placement_id}'></td>
                                            <td class='assigned-row-number col-placement-no'><strong>{$no}</strong></td>
                                            <td class='assigned-student col-placement-student' data-import-type='{$import_type}' data-import-source='{$import_source}'>{$student_name}</td>
                                            <td class='assigned-lecturer col-placement-lecturer'>{$lecturer_name}</td>
                                            <td class='assigned-supervisor col-placement-supervisor'>{$supervisor_name}</td>
                                            <td class='assigned-company col-placement-company'>{$company_name}</td>
                                            <td class='col-placement-duration'>" . date('d M Y', strtotime($row['start_date'])) . " to " . date('d M Y', strtotime($row['end_date'])) . "</td>
                                            <td class='assigned-status col-placement-status status-col {$status_class}'>{$status}</td>
                                          </tr>";
                                            $no++;
                                        }
                                    } else {
                                        echo "<tr><td colspan='8' class='text-center text-muted'>No active placements found.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Initialize Select2 for both dropdowns
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                window.jQuery('#lecturer-select').select2({
                    width: '100%',
                    placeholder: '-- Select Lecturer --'
                });
                window.jQuery('#supervisor-select').select2({
                    width: '100%',
                    placeholder: '-- Select Supervisor --'
                });

                window.jQuery('#assign-filter-csv-source').select2({
                    width: '100%',
                    minimumResultsFor: 0
                });

                window.jQuery('#assigned-filter-csv-source').select2({
                    width: '100%',
                    minimumResultsFor: 0
                });
            }

            var assignFilterToggleBtn = document.getElementById('assign-filter-toggle-btn');
            var assignFilterPanel = document.getElementById('assign-filter-panel');
            var assignFilterStudentIdInput = document.getElementById('assign-filter-student-id');
            var assignFilterStudentNameInput = document.getElementById('assign-filter-student-name');
            var assignFilterImportFrom = document.getElementById('assign-filter-import-from');
            var assignFilterAssignmentStatus = document.getElementById('assign-filter-assignment-status');
            var assignCsvSourceField = document.getElementById('assign-csv-source-field');
            var assignFilterCsvSource = document.getElementById('assign-filter-csv-source');
            var assignFilterApplyBtn = document.getElementById('assign-filter-apply-btn');
            var assignFilterResetBtn = document.getElementById('assign-filter-reset-btn');
            var assignTable = document.getElementById('assign-unassigned-table');
            var assignColumnToggleButtons = document.querySelectorAll('.assign-column-toggle');
            var assignTableFoldBtn = document.getElementById('assign-table-fold-btn');
            var assignTablePanel = document.getElementById('assign-table-panel');

            var selectAllUnassigned = document.getElementById('select-all-unassigned');
            var assignSelectedBtn = document.getElementById('assign-selected-btn');
            var unassignedCheckboxes = document.querySelectorAll('.select-unassigned-student');
            var unassignedTableBody = document.querySelector('#assign-unassigned-table tbody');

            var selectAllPlacements = document.getElementById('select-all-placements');
            var deleteSelectedPlacementsBtn = document.getElementById('delete-selected-placements-btn');
            var placementCheckboxes = document.querySelectorAll('.select-placement');
            var assignedFilterToggleBtn = document.getElementById('assigned-filter-toggle-btn');
            var assignedFilterPanel = document.getElementById('assigned-filter-panel');
            var assignedFilterStudentInput = document.getElementById('assigned-filter-student');
            var assignedFilterLecturerInput = document.getElementById('assigned-filter-lecturer');
            var assignedFilterSupervisorInput = document.getElementById('assigned-filter-supervisor');
            var assignedFilterCompanyInput = document.getElementById('assigned-filter-company');
            var assignedFilterStatus = document.getElementById('assigned-filter-status');
            var assignedFilterImportFrom = document.getElementById('assigned-filter-import-from');
            var assignedCsvSourceField = document.getElementById('assigned-csv-source-field');
            var assignedFilterCsvSource = document.getElementById('assigned-filter-csv-source');
            var assignedFilterApplyBtn = document.getElementById('assigned-filter-apply-btn');
            var assignedFilterResetBtn = document.getElementById('assigned-filter-reset-btn');
            var assignedPlacementsBody = document.getElementById('assigned-placements-body');
            var assignedPlacementsTable = document.getElementById('assigned-placements-table');
            var placementColumnToggleButtons = document.querySelectorAll('.placement-column-toggle');
            var assignedTableFoldBtn = document.getElementById('assigned-table-fold-btn');
            var assignedTablePanel = document.getElementById('assigned-table-panel');

            function updateColumnButtonState(button, isHidden) {
                if (!button) {
                    return;
                }

                button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            }

            function setupColumnToggles(tableElement, buttons) {
                if (!tableElement || !buttons || buttons.length === 0) {
                    return;
                }

                buttons.forEach(function (button) {
                    function toggleColumn() {
                        var columnKey = button.getAttribute('data-column-key');
                        if (!columnKey) {
                            return;
                        }

                        var tableClassName = 'col-hidden-' + columnKey;
                        var isHidden = tableElement.classList.toggle(tableClassName);
                        updateColumnButtonState(button, isHidden);
                    }

                    button.addEventListener('click', function () {
                        toggleColumn();
                    });

                    button.addEventListener('keydown', function (event) {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            toggleColumn();
                        }
                    });
                });
            }

            function refreshAssignButtonState() {
                var checkedCount = 0;
                unassignedCheckboxes.forEach(function (checkbox) {
                    if (checkbox.checked) {
                        checkedCount++;
                    }
                });

                if (assignSelectedBtn) {
                    assignSelectedBtn.style.display = checkedCount > 0 ? 'inline-block' : 'none';
                }

                if (selectAllUnassigned) {
                    if (checkedCount === 0) {
                        selectAllUnassigned.checked = false;
                        selectAllUnassigned.indeterminate = false;
                    } else if (checkedCount === unassignedCheckboxes.length) {
                        selectAllUnassigned.checked = true;
                        selectAllUnassigned.indeterminate = false;
                    } else {
                        selectAllUnassigned.checked = false;
                        selectAllUnassigned.indeterminate = true;
                    }
                }
            }

            function refreshDeleteButtonState() {
                var checkedCount = 0;
                var visibleCheckboxes = getVisiblePlacementCheckboxes();

                visibleCheckboxes.forEach(function (checkbox) {
                    if (checkbox.checked) {
                        checkedCount++;
                    }
                });

                if (deleteSelectedPlacementsBtn) {
                    deleteSelectedPlacementsBtn.style.display = checkedCount > 0 ? 'inline-block' : 'none';
                }

                if (selectAllPlacements) {
                    if (visibleCheckboxes.length === 0 || checkedCount === 0) {
                        selectAllPlacements.checked = false;
                        selectAllPlacements.indeterminate = false;
                    } else if (checkedCount === visibleCheckboxes.length) {
                        selectAllPlacements.checked = true;
                        selectAllPlacements.indeterminate = false;
                    } else {
                        selectAllPlacements.checked = false;
                        selectAllPlacements.indeterminate = true;
                    }
                }
            }

            function getVisiblePlacementCheckboxes() {
                var visible = [];

                if (!assignedPlacementsBody) {
                    placementCheckboxes.forEach(function (checkbox) {
                        visible.push(checkbox);
                    });
                    return visible;
                }

                placementCheckboxes.forEach(function (checkbox) {
                    var row = checkbox.closest('tr');
                    if (row && row.style.display !== 'none') {
                        visible.push(checkbox);
                    }
                });

                return visible;
            }

            function renumberVisibleAssignedRows() {
                if (!assignedPlacementsBody) {
                    return;
                }

                var rows = assignedPlacementsBody.querySelectorAll('tr');
                var counter = 1;

                rows.forEach(function (row) {
                    if (row.style.display === 'none') {
                        return;
                    }

                    var numberCell = row.querySelector('.assigned-row-number');
                    if (numberCell) {
                        numberCell.innerHTML = '<strong>' + counter + '</strong>';
                        counter++;
                    }
                });
            }

            function toggleAssignedCsvSourceField() {
                if (!assignedFilterImportFrom || !assignedCsvSourceField) {
                    return;
                }

                assignedCsvSourceField.hidden = assignedFilterImportFrom.value !== 'csv';
            }

            function applyAssignedTableFilter() {
                if (!assignedPlacementsBody) {
                    return;
                }

                var matchModeChecked = document.querySelector('input[name="assigned-filter-match-mode"]:checked');
                var matchMode = matchModeChecked ? matchModeChecked.value : 'startsWith';

                var studentQuery = (assignedFilterStudentInput ? assignedFilterStudentInput.value : '').trim().toLowerCase();
                var lecturerQuery = (assignedFilterLecturerInput ? assignedFilterLecturerInput.value : '').trim().toLowerCase();
                var supervisorQuery = (assignedFilterSupervisorInput ? assignedFilterSupervisorInput.value : '').trim().toLowerCase();
                var companyQuery = (assignedFilterCompanyInput ? assignedFilterCompanyInput.value : '').trim().toLowerCase();
                var statusFilter = assignedFilterStatus ? assignedFilterStatus.value : 'all';
                var importFromValue = assignedFilterImportFrom ? assignedFilterImportFrom.value : 'all';
                var csvSourceValue = assignedFilterCsvSource ? assignedFilterCsvSource.value : 'all';

                function textMatches(textValue, queryValue) {
                    if (queryValue === '') {
                        return true;
                    }

                    if (matchMode === 'includes') {
                        return textValue.indexOf(queryValue) !== -1;
                    }

                    return textValue.indexOf(queryValue) === 0;
                }

                var rows = assignedPlacementsBody.querySelectorAll('tr');
                rows.forEach(function (row) {
                    var studentCell = row.querySelector('.assigned-student');
                    var lecturerCell = row.querySelector('.assigned-lecturer');
                    var supervisorCell = row.querySelector('.assigned-supervisor');
                    var companyCell = row.querySelector('.assigned-company');

                    var studentText = studentCell ? studentCell.textContent.trim().toLowerCase() : '';
                    var lecturerText = lecturerCell ? lecturerCell.textContent.trim().toLowerCase() : '';
                    var supervisorText = supervisorCell ? supervisorCell.textContent.trim().toLowerCase() : '';
                    var companyText = companyCell ? companyCell.textContent.trim().toLowerCase() : '';
                    var importType = studentCell ? (studentCell.dataset.importType || '').toLowerCase() : '';
                    var importSource = studentCell ? (studentCell.dataset.importSource || '').toLowerCase() : '';

                    var studentMatch = textMatches(studentText, studentQuery);
                    var lecturerMatch = textMatches(lecturerText, lecturerQuery);
                    var supervisorMatch = textMatches(supervisorText, supervisorQuery);
                    var companyMatch = textMatches(companyText, companyQuery);

                    var lecturerGraded = row.getAttribute('data-lecturer-graded') === '1';
                    var supervisorGraded = row.getAttribute('data-supervisor-graded') === '1';
                    var statusMatch = true;
                    if (statusFilter === 'graded') {
                        statusMatch = lecturerGraded && supervisorGraded;
                    } else if (statusFilter === 'partial') {
                        statusMatch = (lecturerGraded || supervisorGraded) && !(lecturerGraded && supervisorGraded);
                    } else if (statusFilter === 'ungraded') {
                        statusMatch = !lecturerGraded && !supervisorGraded;
                    }

                    var importMatch = true;
                    if (importFromValue === 'manual') {
                        importMatch = importType === 'manual';
                    } else if (importFromValue === 'csv') {
                        importMatch = importType === 'csv';
                        if (importMatch && csvSourceValue !== 'all') {
                            importMatch = importSource === csvSourceValue.toLowerCase();
                        }
                    }

                    var isVisible = studentMatch && lecturerMatch && supervisorMatch && companyMatch && statusMatch && importMatch;
                    row.style.display = isVisible ? '' : 'none';

                    if (!isVisible) {
                        var rowCheckbox = row.querySelector('.select-placement');
                        if (rowCheckbox) {
                            rowCheckbox.checked = false;
                        }
                    }
                });

                renumberVisibleAssignedRows();
                refreshDeleteButtonState();
            }

            function resetAssignedTableFilter() {
                if (assignedFilterStudentInput) {
                    assignedFilterStudentInput.value = '';
                }
                if (assignedFilterLecturerInput) {
                    assignedFilterLecturerInput.value = '';
                }
                if (assignedFilterSupervisorInput) {
                    assignedFilterSupervisorInput.value = '';
                }
                if (assignedFilterCompanyInput) {
                    assignedFilterCompanyInput.value = '';
                }
                if (assignedFilterStatus) {
                    assignedFilterStatus.value = 'all';
                }
                if (assignedFilterImportFrom) {
                    assignedFilterImportFrom.value = 'all';
                }
                if (assignedFilterCsvSource) {
                    assignedFilterCsvSource.value = 'all';
                    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                        window.jQuery('#assigned-filter-csv-source').trigger('change.select2');
                    }
                }

                var startsWithMode = document.querySelector('input[name="assigned-filter-match-mode"][value="startsWith"]');
                if (startsWithMode) {
                    startsWithMode.checked = true;
                }

                toggleAssignedCsvSourceField();
                applyAssignedTableFilter();
            }

            if (selectAllUnassigned) {
                selectAllUnassigned.addEventListener('change', function () {
                    unassignedCheckboxes.forEach(function (checkbox) {
                        checkbox.checked = selectAllUnassigned.checked;
                    });
                    refreshAssignButtonState();
                });
            }

            function renumberVisibleAssignRows() {
                if (!unassignedTableBody) {
                    return;
                }

                var rows = unassignedTableBody.querySelectorAll('tr');
                var counter = 1;

                rows.forEach(function (row) {
                    if (row.style.display === 'none') {
                        return;
                    }

                    var numberCell = row.querySelector('.assign-row-number');
                    if (numberCell) {
                        numberCell.innerHTML = '<strong>' + counter + '</strong>';
                        counter++;
                    }
                });
            }

            function applyAssignTableFilter() {
                if (!unassignedTableBody) {
                    return;
                }

                var matchModeChecked = document.querySelector('input[name="assign-filter-match-mode"]:checked');
                var matchMode = matchModeChecked ? matchModeChecked.value : 'startsWith';
                var idQuery = (assignFilterStudentIdInput ? assignFilterStudentIdInput.value : '').trim().toLowerCase();
                var nameQuery = (assignFilterStudentNameInput ? assignFilterStudentNameInput.value : '').trim().toLowerCase();
                var importFromValue = assignFilterImportFrom ? assignFilterImportFrom.value : 'all';
                var assignmentStatusValue = assignFilterAssignmentStatus ? assignFilterAssignmentStatus.value : 'all';
                var csvSourceValue = assignFilterCsvSource ? assignFilterCsvSource.value : 'all';

                function textMatches(textValue, queryValue) {
                    if (queryValue === '') {
                        return true;
                    }

                    if (matchMode === 'includes') {
                        return textValue.indexOf(queryValue) !== -1;
                    }

                    return textValue.indexOf(queryValue) === 0;
                }

                var rows = unassignedTableBody.querySelectorAll('tr');
                rows.forEach(function (row) {
                    var idText = (row.querySelector('.assign-student-id') ? row.querySelector('.assign-student-id').textContent : '').trim().toLowerCase();
                    var nameText = (row.querySelector('.assign-student-name') ? row.querySelector('.assign-student-name').textContent : '').trim().toLowerCase();
                    var importType = (row.dataset.importType || '').toLowerCase();
                    var importSource = (row.dataset.importSource || '').toLowerCase();
                    var assignmentStatus = (row.dataset.assignmentStatus || '').toLowerCase();

                    var idMatch = textMatches(idText, idQuery);
                    var nameMatch = textMatches(nameText, nameQuery);

                    var importMatch = true;
                    if (importFromValue === 'manual') {
                        importMatch = importType === 'manual';
                    } else if (importFromValue === 'csv') {
                        importMatch = importType === 'csv';
                        if (importMatch && csvSourceValue !== 'all') {
                            importMatch = importSource === csvSourceValue.toLowerCase();
                        }
                    }

                    var assignmentStatusMatch = assignmentStatusValue === 'all' || assignmentStatus === assignmentStatusValue;
                    var isVisible = idMatch && nameMatch && importMatch && assignmentStatusMatch;

                    row.style.display = isVisible ? '' : 'none';
                    if (!isVisible) {
                        var rowCheckbox = row.querySelector('.select-unassigned-student');
                        if (rowCheckbox) {
                            rowCheckbox.checked = false;
                        }
                    }
                });

                renumberVisibleAssignRows();
                refreshAssignButtonState();
            }

            function toggleAssignCsvSourceField() {
                if (!assignFilterImportFrom || !assignCsvSourceField) {
                    return;
                }

                assignCsvSourceField.hidden = assignFilterImportFrom.value !== 'csv';
            }

            function resetAssignTableFilter() {
                if (assignFilterStudentIdInput) {
                    assignFilterStudentIdInput.value = '';
                }
                if (assignFilterStudentNameInput) {
                    assignFilterStudentNameInput.value = '';
                }
                var startsWithMode = document.querySelector('input[name="assign-filter-match-mode"][value="startsWith"]');
                if (startsWithMode) {
                    startsWithMode.checked = true;
                }
                if (assignFilterImportFrom) {
                    assignFilterImportFrom.value = 'all';
                }
                if (assignFilterAssignmentStatus) {
                    assignFilterAssignmentStatus.value = 'all';
                }
                if (assignFilterCsvSource) {
                    assignFilterCsvSource.value = 'all';
                    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                        window.jQuery('#assign-filter-csv-source').trigger('change.select2');
                    }
                }
                toggleAssignCsvSourceField();
                applyAssignTableFilter();
            }

            if (assignFilterToggleBtn && assignFilterPanel) {
                assignFilterToggleBtn.addEventListener('click', function () {
                    var isHidden = assignFilterPanel.hidden;
                    assignFilterPanel.hidden = !isHidden;
                    assignFilterToggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                });
            }

            if (assignTableFoldBtn && assignTablePanel) {
                assignTableFoldBtn.addEventListener('click', function () {
                    var isExpanded = assignTableFoldBtn.getAttribute('aria-expanded') === 'true';
                    assignTablePanel.hidden = isExpanded;
                    assignTableFoldBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
                    assignTableFoldBtn.textContent = isExpanded ? 'v' : '^';
                });
            }

            if (assignFilterApplyBtn) {
                assignFilterApplyBtn.addEventListener('click', applyAssignTableFilter);
            }

            if (assignFilterResetBtn) {
                assignFilterResetBtn.addEventListener('click', resetAssignTableFilter);
            }

            if (assignFilterImportFrom) {
                assignFilterImportFrom.addEventListener('change', function () {
                    toggleAssignCsvSourceField();
                    applyAssignTableFilter();
                });
            }

            if (assignFilterAssignmentStatus) {
                assignFilterAssignmentStatus.addEventListener('change', applyAssignTableFilter);
            }

            if (assignFilterCsvSource) {
                assignFilterCsvSource.addEventListener('change', applyAssignTableFilter);
            }

            var assignMatchModeRadios = document.querySelectorAll('input[name="assign-filter-match-mode"]');
            assignMatchModeRadios.forEach(function (radio) {
                radio.addEventListener('change', applyAssignTableFilter);
            });

            unassignedCheckboxes.forEach(function (checkbox) {
                checkbox.addEventListener('change', refreshAssignButtonState);
            });

            if (selectAllPlacements) {
                selectAllPlacements.addEventListener('change', function () {
                    var visibleCheckboxes = getVisiblePlacementCheckboxes();
                    visibleCheckboxes.forEach(function (checkbox) {
                        checkbox.checked = selectAllPlacements.checked;
                    });
                    refreshDeleteButtonState();
                });
            }

            placementCheckboxes.forEach(function (checkbox) {
                checkbox.addEventListener('change', refreshDeleteButtonState);
            });

            setupColumnToggles(assignTable, assignColumnToggleButtons);
            setupColumnToggles(assignedPlacementsTable, placementColumnToggleButtons);

            if (assignedFilterToggleBtn && assignedFilterPanel) {
                assignedFilterToggleBtn.addEventListener('click', function () {
                    var isHidden = assignedFilterPanel.hidden;
                    assignedFilterPanel.hidden = !isHidden;
                    assignedFilterToggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                });
            }

            if (assignedTableFoldBtn && assignedTablePanel) {
                assignedTableFoldBtn.addEventListener('click', function () {
                    var isExpanded = assignedTableFoldBtn.getAttribute('aria-expanded') === 'true';
                    assignedTablePanel.hidden = isExpanded;
                    assignedTableFoldBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
                    assignedTableFoldBtn.textContent = isExpanded ? 'v' : '^';
                });
            }

            if (assignedFilterApplyBtn) {
                assignedFilterApplyBtn.addEventListener('click', applyAssignedTableFilter);
            }

            if (assignedFilterResetBtn) {
                assignedFilterResetBtn.addEventListener('click', resetAssignedTableFilter);
            }

            if (assignedFilterImportFrom) {
                assignedFilterImportFrom.addEventListener('change', function () {
                    toggleAssignedCsvSourceField();
                    applyAssignedTableFilter();
                });
            }

            if (assignedFilterCsvSource) {
                assignedFilterCsvSource.addEventListener('change', applyAssignedTableFilter);
            }

            if (assignedFilterStatus) {
                assignedFilterStatus.addEventListener('change', applyAssignedTableFilter);
            }

            var assignedMatchModeRadios = document.querySelectorAll('input[name="assigned-filter-match-mode"]');
            assignedMatchModeRadios.forEach(function (radio) {
                radio.addEventListener('change', applyAssignedTableFilter);
            });

            renumberVisibleAssignRows();
            renumberVisibleAssignedRows();
            toggleAssignCsvSourceField();
            toggleAssignedCsvSourceField();
            refreshAssignButtonState();
            refreshDeleteButtonState();
        });
    </script>
</body>

</html>
