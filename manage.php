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

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

$message = "";
$import_message = "";
$open_import_modal = false;
$actor_user_id = $_SESSION['user_id'] ?? null;

// Logic to ADD Student
if (isset($_POST['add_student'])) {
    // Map form inputs to variables 
    $uid = mysqli_real_escape_string($conn, $_POST['user_id']);
    $name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $prog_id = mysqli_real_escape_string($conn, $_POST['programme_id']);
    $year = mysqli_real_escape_string($conn, $_POST['current_year']);

    // Check if Student ID already exists in the 'students' table 
    $check = mysqli_query($conn, "SELECT * FROM students WHERE student_id = '$uid'");

    if (mysqli_num_rows($check) > 0) {
        $message = "<div class='alert alert-danger'>Error: Student ID $uid already exists!</div>";
    } else {
        // Insert into the correct table 'students' with correct columns 
        $sql = "INSERT INTO students (student_id, email, student_name, programme_id, current_year, import_from_csv, import_file_name) 
            VALUES ('$uid', '$email', '$name', '$prog_id', '$year', 0, NULL)";

        if (mysqli_query($conn, $sql)) {
            $message = "<div class='alert alert-success'>Student registered successfully!</div>";
            logActivity(
                $conn,
                $actor_user_id,
                'Added student',
                'student',
                $uid,
                "Added student {$uid} - {$name}"
            );
        } else {
            $message = "<div class='alert alert-danger'>Database Error: " . mysqli_error($conn) . "</div>";
        }
    }
}

// Logic to IMPORT Students from CSV
if (isset($_POST['import_students_csv'])) {
    $open_import_modal = true;
    $required_header = ['student_id', 'email', 'student_name', 'programme_id', 'current_year'];
    $skip_existing_students = isset($_POST['skip_existing_students']) && $_POST['skip_existing_students'] === '1';

    $validation_errors = [];
    $validated_rows = [];

    if (!isset($_FILES['students_csv']) || $_FILES['students_csv']['error'] !== UPLOAD_ERR_OK) {
        $import_message = "<div class='alert alert-danger mb-3'>Please select a CSV file to upload.</div>";
    } else {
        $csv_file = $_FILES['students_csv'];
        $extension = strtolower(pathinfo($csv_file['name'], PATHINFO_EXTENSION));
        $uploaded_csv_name = trim((string) $csv_file['name']);
        $import_file_name = trim((string) pathinfo($csv_file['name'], PATHINFO_FILENAME));

        if ($uploaded_csv_name === '') {
            $uploaded_csv_name = $import_file_name !== '' ? ($import_file_name . '.csv') : 'students.csv';
        }

        if ($import_file_name === '') {
            $import_file_name = 'csv_import';
        }

        if ($extension !== 'csv') {
            $import_message = "<div class='alert alert-danger mb-3'>Invalid file type. Please upload a .csv file.</div>";
        } elseif ((int) $csv_file['size'] <= 0) {
            $import_message = "<div class='alert alert-danger mb-3'>The uploaded file is empty.</div>";
        } elseif (($handle = fopen($csv_file['tmp_name'], 'r')) === false) {
            $import_message = "<div class='alert alert-danger mb-3'>Unable to read uploaded file.</div>";
        } else {
            $header = fgetcsv($handle);

            if ($header === false) {
                $validation_errors[] = "Row 1: Missing header row.";
            } else {
                // Remove UTF-8 BOM from first header cell if present.
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

                if ($header !== $required_header) {
                    $validation_errors[] = "Row 1: Invalid header. Required header is: student_id, email, student_name, programme_id, current_year";
                }
            }

            // Build valid programme lookup for programme_id validation.
            $valid_programmes = [];
            $programme_result = mysqli_query($conn, "SELECT programme_id FROM programmes");
            while ($programme_row = mysqli_fetch_assoc($programme_result)) {
                $valid_programmes[(string) $programme_row['programme_id']] = true;
            }

            $seen_student_ids = [];
            $seen_emails = [];
            $row_number = 1;

            // First pass: validate all rows only.
            while (($row = fgetcsv($handle)) !== false) {
                $row_number++;

                // Normalize cells by trimming whitespace.
                $row = array_map(function ($value) {
                    return trim((string) $value);
                }, $row);

                // Ignore fully blank rows.
                $is_blank_row = true;
                foreach ($row as $cell) {
                    if ($cell !== '') {
                        $is_blank_row = false;
                        break;
                    }
                }
                if ($is_blank_row) {
                    continue;
                }

                if (count($row) !== 5) {
                    $validation_errors[] = "Row {$row_number}: Expected exactly 5 columns.";
                    continue;
                }

                $student_id = $row[0];
                $email = $row[1];
                $student_name = $row[2];
                $programme_id_raw = $row[3];
                $current_year_raw = $row[4];

                if ($student_id === '') {
                    $validation_errors[] = "Row {$row_number}: student_id is required.";
                }
                if ($email === '') {
                    $validation_errors[] = "Row {$row_number}: email is required.";
                }
                if ($student_name === '') {
                    $validation_errors[] = "Row {$row_number}: student_name is required.";
                }
                if ($current_year_raw === '') {
                    $validation_errors[] = "Row {$row_number}: current_year is required.";
                }

                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $validation_errors[] = "Row {$row_number}: Invalid email format ({$email}).";
                }

                if ($current_year_raw !== '') {
                    $current_year_int = filter_var($current_year_raw, FILTER_VALIDATE_INT);
                    if ($current_year_int === false || (int) $current_year_int <= 0) {
                        $validation_errors[] = "Row {$row_number}: current_year must be a positive integer.";
                    }
                }

                if ($student_id !== '') {
                    if (isset($seen_student_ids[$student_id])) {
                        $validation_errors[] = "Row {$row_number}: Duplicate student_id '{$student_id}' found in CSV (also in row {$seen_student_ids[$student_id]}).";
                    } else {
                        $seen_student_ids[$student_id] = $row_number;
                    }
                }

                if ($email !== '') {
                    $email_key = strtolower($email);
                    if (isset($seen_emails[$email_key])) {
                        $validation_errors[] = "Row {$row_number}: Duplicate email '{$email}' found in CSV (also in row {$seen_emails[$email_key]}).";
                    } else {
                        $seen_emails[$email_key] = $row_number;
                    }
                }

                if ($programme_id_raw !== '' && !isset($valid_programmes[$programme_id_raw])) {
                    $validation_errors[] = "Row {$row_number}: programme_id '{$programme_id_raw}' does not exist.";
                }

                $validated_rows[] = [
                    'row_number' => $row_number,
                    'student_id' => $student_id,
                    'email' => $email,
                    'student_name' => $student_name,
                    'programme_id' => ($programme_id_raw === '' ? null : $programme_id_raw),
                    'current_year' => (int) $current_year_raw
                ];
            }

            fclose($handle);

            // Validate duplicates against existing database records.
            $existing_conflicts = [];
            $rows_to_insert = [];
            $existing_id_stmt = $conn->prepare("SELECT 1 FROM students WHERE student_id = ? LIMIT 1");
            $existing_email_stmt = $conn->prepare("SELECT 1 FROM students WHERE email = ? LIMIT 1");

            if (!$existing_id_stmt || !$existing_email_stmt) {
                $validation_errors[] = "Database Error: Unable to prepare duplicate checks.";
            } else {
                foreach ($validated_rows as $row_data) {
                    $student_id = $row_data['student_id'];
                    $email = $row_data['email'];
                    $row_number = $row_data['row_number'];
                    $row_conflicts = [];

                    if ($student_id !== '') {
                        $existing_id_stmt->bind_param('s', $student_id);
                        $existing_id_stmt->execute();
                        $existing_id_stmt->store_result();
                        if ($existing_id_stmt->num_rows > 0) {
                            $row_conflicts[] = "student_id '{$student_id}' already exists";
                        }
                    }

                    if ($email !== '') {
                        $existing_email_stmt->bind_param('s', $email);
                        $existing_email_stmt->execute();
                        $existing_email_stmt->store_result();
                        if ($existing_email_stmt->num_rows > 0) {
                            $row_conflicts[] = "email '{$email}' already exists";
                        }
                    }

                    if (!empty($row_conflicts)) {
                        $existing_conflicts[] = "Row {$row_number}: " . implode(' and ', $row_conflicts) . ".";

                        if (!$skip_existing_students) {
                            $validation_errors[] = "Row {$row_number}: Existing student data found. Tick 'Skip existing students and import the rest' to continue.";
                        }
                    } else {
                        $rows_to_insert[] = $row_data;
                    }
                }

                $existing_id_stmt->close();
                $existing_email_stmt->close();
            }

            if (empty($validated_rows)) {
                $validation_errors[] = "No valid data rows found in file.";
            }

            if (!empty($validation_errors)) {
                $error_items = '';
                foreach ($validation_errors as $err) {
                    $error_items .= "<li>" . htmlspecialchars($err) . "</li>";
                }

                if (!empty($existing_conflicts) && !$skip_existing_students) {
                    $error_items .= "<li><strong>Existing rows detected:</strong><ul class='mt-1 mb-0'>";
                    foreach ($existing_conflicts as $conflict) {
                        $error_items .= "<li>" . htmlspecialchars($conflict) . "</li>";
                    }
                    $error_items .= "</ul></li>";
                }

                $import_message = "<div class='alert alert-danger mb-3'><strong>Import failed. Please fix the following:</strong><ul class='mb-0 mt-2'>{$error_items}</ul></div>";
            } else {
                // Second pass: insert only when all validations pass.
                $insert_stmt = $conn->prepare(
                    "INSERT INTO students (student_id, email, student_name, programme_id, current_year, import_from_csv, import_file_name) VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                if (!$insert_stmt) {
                    $import_message = "<div class='alert alert-danger mb-3'>Database Error: " . mysqli_error($conn) . "</div>";
                } else {
                    $inserted_count = 0;
                    $skipped_existing_count = count($existing_conflicts);

                    if (empty($rows_to_insert)) {
                        if ($skipped_existing_count > 0) {
                            if ($skip_existing_students) {
                                $import_message = "<div class='alert alert-success mb-3'><strong>No new rows were inserted.</strong> All uploaded rows already exist and were skipped.</div>";
                            } else {
                                $warning_items = '';
                                foreach ($existing_conflicts as $conflict) {
                                    $warning_items .= "<li>" . htmlspecialchars($conflict) . "</li>";
                                }
                                $import_message = "<div class='alert alert-success mb-3'><strong>No new rows were inserted.</strong> All uploaded rows already exist and were skipped.<ul class='mb-0 mt-2'>{$warning_items}</ul></div>";
                            }

                            logActivity(
                                $conn,
                                $actor_user_id,
                                'Imported students CSV',
                                'student',
                                null,
                                "Imported 0 students from {$uploaded_csv_name}, {$skipped_existing_count} rows skipped"
                            );
                        } else {
                            $import_message = "<div class='alert alert-success mb-3'>No rows were inserted.</div>";
                        }
                        $insert_stmt->close();
                        goto import_done;
                    }

                    mysqli_begin_transaction($conn);
                    try {
                        foreach ($rows_to_insert as $row_data) {
                            $student_id = $row_data['student_id'];
                            $email = $row_data['email'];
                            $student_name = $row_data['student_name'];
                            $programme_id = $row_data['programme_id'];
                            $current_year = $row_data['current_year'];
                            $import_from_csv = 1;

                            $insert_stmt->bind_param('ssssiis', $student_id, $email, $student_name, $programme_id, $current_year, $import_from_csv, $import_file_name);

                            if (!$insert_stmt->execute()) {
                                throw new Exception("Insert failed at row " . $row_data['row_number'] . ": " . $insert_stmt->error);
                            }
                            $inserted_count++;
                        }

                        mysqli_commit($conn);
                        if ($skipped_existing_count > 0) {
                            if ($skip_existing_students) {
                                $import_message = "<div class='alert alert-success mb-3'><strong>Import completed with skips.</strong> Inserted: {$inserted_count}. Skipped existing rows: {$skipped_existing_count}.</div>";
                            } else {
                                $warning_items = '';
                                foreach ($existing_conflicts as $conflict) {
                                    $warning_items .= "<li>" . htmlspecialchars($conflict) . "</li>";
                                }

                                $import_message = "<div class='alert alert-success mb-3'><strong>Import completed with skips.</strong> Inserted: {$inserted_count}. Skipped existing rows: {$skipped_existing_count}.<ul class='mb-0 mt-2'>{$warning_items}</ul></div>";
                            }
                        } else {
                            $import_message = "<div class='alert alert-success mb-3'>CSV import completed successfully. {$inserted_count} students inserted.</div>";
                        }

                        logActivity(
                            $conn,
                            $actor_user_id,
                            'Imported students CSV',
                            'student',
                            null,
                            "Imported {$inserted_count} students from {$uploaded_csv_name}, {$skipped_existing_count} rows skipped"
                        );
                    } catch (Exception $e) {
                        mysqli_rollback($conn);
                        $import_message = "<div class='alert alert-danger mb-3'>Import failed: " . htmlspecialchars($e->getMessage()) . "</div>";
                    }

                    $insert_stmt->close();
                }
            }
        }
    }
}

import_done:

$student_csv_sources = [];
$student_csv_result = mysqli_query($conn, "SELECT DISTINCT import_file_name FROM students WHERE import_from_csv = 1 AND import_file_name IS NOT NULL AND import_file_name <> '' ORDER BY import_file_name ASC");
if ($student_csv_result) {
    while ($csv_row = mysqli_fetch_assoc($student_csv_result)) {
        $student_csv_sources[] = $csv_row['import_file_name'];
    }
}

// Logic to EXPORT selected students (CSV)
if (isset($_POST['export_selected_students'])) {
    $selected_students = $_POST['selected_students'] ?? [];

    if (!is_array($selected_students) || empty($selected_students)) {
        $message = "<div class='alert alert-warning'>Please select at least one student to export.</div>";
    } else {
        $clean_ids = [];
        foreach ($selected_students as $student_id) {
            $student_id = trim((string) $student_id);
            if ($student_id !== '') {
                $clean_ids[$student_id] = true;
            }
        }

        if (empty($clean_ids)) {
            $message = "<div class='alert alert-warning'>Please select at least one student to export.</div>";
        } else {
            $escaped_ids = [];
            foreach (array_keys($clean_ids) as $student_id) {
                $escaped_ids[] = "'" . mysqli_real_escape_string($conn, $student_id) . "'";
            }

            $in_clause = implode(',', $escaped_ids);
            $export_query = "SELECT s.student_id, s.email, s.student_name, s.programme_id, s.current_year, s.import_from_csv, s.import_file_name,
                    CASE
                        WHEN i.internship_id IS NULL THEN 'Not Assigned'
                        WHEN COALESCE(ag.graded_role_count, 0) >= 2 THEN 'Graded'
                        WHEN COALESCE(ag.graded_role_count, 0) = 1 THEN 'Partially Graded'
                        ELSE 'Assigned'
                    END AS student_status,
                    CASE
                        WHEN i.internship_id IS NULL THEN 'not_assigned'
                        WHEN COALESCE(ag.graded_role_count, 0) >= 2 THEN 'graded'
                        WHEN COALESCE(ag.graded_role_count, 0) = 1 THEN 'partially_graded'
                        ELSE 'assigned'
                    END AS status_sort
                FROM students s
                LEFT JOIN internships i ON s.student_id = i.student_id
                LEFT JOIN (
                    SELECT internship_id, COUNT(DISTINCT assessor_role) AS graded_role_count
                    FROM assessments
                    WHERE final_score IS NOT NULL
                    GROUP BY internship_id
                ) ag ON i.internship_id = ag.internship_id
                WHERE s.student_id IN ({$in_clause})
                ORDER BY
                    CASE status_sort
                        WHEN 'graded' THEN 0
                        WHEN 'partially_graded' THEN 1
                        WHEN 'assigned' THEN 2
                        ELSE 3
                    END,
                    s.student_id ASC";

            $export_result = mysqli_query($conn, $export_query);

            if (!$export_result) {
                $message = "<div class='alert alert-danger'>Database Error: Unable to export selected students.</div>";
            } else {
                $filename = 'selected_students_' . date('Ymd_His') . '.csv';

                logActivity(
                    $conn,
                    $actor_user_id,
                    'Exported students CSV',
                    'student',
                    null,
                    'Exported students CSV'
                );

                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $filename . '"');

                $output = fopen('php://output', 'w');

                fputcsv($output, ['student_id', 'email', 'student_name', 'programme_id', 'current_year', 'import_from_csv', 'import_file_name', 'status']);

                while ($row = mysqli_fetch_assoc($export_result)) {
                    fputcsv($output, [
                        $row['student_id'],
                        $row['email'],
                        $row['student_name'],
                        $row['programme_id'],
                        $row['current_year'],
                        $row['import_from_csv'],
                        $row['import_file_name'],
                        $row['student_status']
                    ]);
                }

                fclose($output);
                exit;
            }
        }
    }
}

// Logic to DELETE selected students (bulk)
if (isset($_POST['delete_selected_students'])) {
    $selected_students = $_POST['selected_students'] ?? [];

    if (!is_array($selected_students) || empty($selected_students)) {
        $message = "<div class='alert alert-warning'>Please select at least one student to delete.</div>";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM students WHERE student_id = ?");
        $student_lookup_stmt = $conn->prepare("SELECT student_name FROM students WHERE student_id = ? LIMIT 1");

        if (!$delete_stmt || !$student_lookup_stmt) {
            $message = "<div class='alert alert-danger'>Database Error: Unable to prepare bulk delete.</div>";
        } else {
            $deleted_count = 0;
            mysqli_begin_transaction($conn);
            try {
                foreach ($selected_students as $student_id) {
                    $student_id = trim((string) $student_id);
                    if ($student_id === '') {
                        continue;
                    }

                    $student_name = '';
                    $student_lookup_stmt->bind_param('s', $student_id);
                    $student_lookup_stmt->execute();
                    $student_lookup_result = $student_lookup_stmt->get_result();
                    if ($student_lookup_result && $student_lookup_result->num_rows > 0) {
                        $student_row = $student_lookup_result->fetch_assoc();
                        $student_name = trim((string) ($student_row['student_name'] ?? ''));
                    }

                    $delete_stmt->bind_param('s', $student_id);
                    if (!$delete_stmt->execute()) {
                        throw new Exception($delete_stmt->error);
                    }

                    if ($delete_stmt->affected_rows > 0) {
                        $deleted_count++;
                        $description = $student_name !== ''
                            ? "Deleted student {$student_id} - {$student_name}"
                            : "Deleted student {$student_id}";
                        logActivity($conn, $actor_user_id, 'Deleted student', 'student', $student_id, $description);
                    }
                }

                mysqli_commit($conn);
                $message = "<div class='alert alert-success'>{$deleted_count} selected student(s) deleted successfully.</div>";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = "<div class='alert alert-danger'>Bulk delete failed: " . htmlspecialchars($e->getMessage()) . "</div>";
            }

            $delete_stmt->close();
            $student_lookup_stmt->close();
        }
    }
}

// Logic to DELETE a Student
if (isset($_GET['delete_student'])) {
    $student_id = trim((string) ($_GET['delete_student'] ?? ''));
    $student_name = '';

    if ($student_id !== '') {
        $lookup_stmt = $conn->prepare("SELECT student_name FROM students WHERE student_id = ? LIMIT 1");
        if ($lookup_stmt) {
            $lookup_stmt->bind_param('s', $student_id);
            $lookup_stmt->execute();
            $lookup_result = $lookup_stmt->get_result();
            if ($lookup_result && $lookup_result->num_rows > 0) {
                $lookup_row = $lookup_result->fetch_assoc();
                $student_name = trim((string) ($lookup_row['student_name'] ?? ''));
            }
            $lookup_stmt->close();
        }
    }

    $delete_single_stmt = $conn->prepare("DELETE FROM students WHERE student_id = ?");
    if ($delete_single_stmt) {
        $delete_single_stmt->bind_param('s', $student_id);
        $deleted = $delete_single_stmt->execute() && $delete_single_stmt->affected_rows > 0;
        $delete_single_stmt->close();
    } else {
        $deleted = false;
    }

    if ($deleted) {
        $description = $student_name !== ''
            ? "Deleted student {$student_id} - {$student_name}"
            : "Deleted student {$student_id}";
        logActivity($conn, $actor_user_id, 'Deleted student', 'student', $student_id, $description);
        echo "<script>alert('Student deleted successfully'); window.location='manage.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Students - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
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

    <div class="page-container manage-page-container">
        <?php echo $message; ?>

        <div class="results-header-row">
            <a href="admin_dashboard.php" class="header-action-btn back-link-btn">Back</a>
            <h2 class="page-title">Add New Student</h2>
            <div class="header-action-spacer" aria-hidden="true"></div>
        </div>

        <div class="content-card">
            <div class="card-header">
                <button type="button" id="add-student-fold-btn" class="section-fold-btn" aria-expanded="true"
                    aria-controls="add-student-panel" title="Fold/Unfold Add New Student">
                    ^
                </button>
                <button type="button" class="button button-outline-primary ms-auto" data-bs-toggle="modal" data-bs-target="#importCsvModal">
                    Import CSV
                </button>
            </div>
            <div id="add-student-panel">
                <form method="POST" action="manage.php" class="form-grid">
                    <div class="form-field">
                        <label class="form-label">Student ID <span class="text-danger">*</span></label>
                        <input type="text" name="user_id" class="form-input" placeholder="e.g. 20676720" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-input" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-input" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label">Programme <span class="text-danger">*</span></label>
                        <select name="programme_id" id="programme-select" class="form-select" required>
                            <option value="">-- Select Programme --</option>
                            <?php
                            $p_res = mysqli_query($conn, "SELECT * FROM programmes ORDER BY programme_name ASC");
                            while ($p_row = mysqli_fetch_assoc($p_res)) {
                                $programme_id = htmlspecialchars((string) $p_row['programme_id'], ENT_QUOTES);
                                $programme_name = htmlspecialchars((string) $p_row['programme_name']);
                                echo "<option value='{$programme_id}'>{$programme_name} ({$programme_id})</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label class="form-label">Current Year <span class="text-danger">*</span></label>
                        <input type="number" name="current_year" class="form-input" min="1" max="5" value="1" required>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="add_student" class="button button-primary">Register Student</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bootstrap 5 Import CSV Modal -->
<div class="modal fade" id="importCsvModal" tabindex="-1" aria-labelledby="importCsvModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="max-height: 90vh; display: flex; flex-direction: column;">
            <div class="modal-header">
                <h5 class="modal-title" id="importCsvModalLabel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="me-2 mb-1" viewBox="0 0 16 16">
                        <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                        <path d="M7.646 1.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1-.708.708L8.5 2.707V11.5a.5.5 0 0 1-1 0V2.707L5.354 4.854a.5.5 0 1 1-.708-.708l3-3z"/>
                    </svg>
                    Import Students from CSV
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="importCsvForm" method="POST" action="manage.php" enctype="multipart/form-data" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                <div class="modal-body" style="flex: 1; overflow-y: auto;">
                    
                    <?php if (!empty($import_message)): ?>
                        <div id="importMessageContainer"><?php echo $import_message; ?></div>
                    <?php endif; ?>
                    
                    <p class="text-muted mb-3">
                        Upload a CSV file to import multiple students at once. The header must match the students table format exactly.
                        If you are using an Excel (.xlsx) file, convert it first:
                        <a href="https://cloudconvert.com/xlsx-to-csv" target="_blank" class="fw-semibold">Convert XLSX to CSV</a>
                    </p>
                    
                    <!-- Download example -->
                    <div class="mb-3">
                        <a href="Resource/Add_Student_Example.csv" class="btn btn-outline-secondary btn-sm" download>
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="me-1 mb-1" viewBox="0 0 16 16">
                                <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                                <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
                            </svg>
                            Download Example CSV
                        </a>
                    </div>
                    
                    <!-- Required header info -->
                    <div class="alert alert-light border mb-3 py-2 px-3">
                        <div class="small fw-semibold text-muted mb-1">Required CSV Header</div>
                        <code class="text-dark">student_id, email, student_name, programme_id, current_year</code>
                        <div class="small text-muted mt-1">Optional values may be left blank.</div>
                    </div>
                    
                    <!-- File upload -->
                    <div class="mb-3">
                        <label for="students_csv" class="form-label fw-semibold">Select CSV File <span class="text-danger">*</span></label>
                        <input type="file" id="students_csv" name="students_csv" class="form-control" accept=".csv,text/csv" required>
                    </div>
                    
                    <!-- Skip existing checkbox -->
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="skip_existing_students" name="skip_existing_students" value="1">
                        <label class="form-check-label" for="skip_existing_students">
                            Skip existing students and import the rest
                            <span class="text-muted small d-block">Existing students will not be modified.</span>
                        </label>
                    </div>
                    
                </div>
                <div class="modal-footer" style="flex-shrink: 0;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="import_students_csv" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="me-1 mb-1" viewBox="0 0 16 16">
                            <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                            <path d="M7.646 1.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1-.708.708L8.5 2.707V11.5a.5.5 0 0 1-1 0V2.707L5.354 4.854a.5.5 0 1 1-.708-.708l3-3z"/>
                        </svg>
                        Upload &amp; Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

        <div class="content-card">
            <div class="card-header">
                <h2 class="page-title mb-0">Registered Students</h2>
                <div class="student-table-actions">
                    <button type="submit" form="registered-students-form" name="export_selected_students"
                        id="selected-export-btn" class="manage-bulk-export-btn"
                        onclick="return confirm('Do you want to export the selected data as CSV?');">
                        Export as CSV
                    </button>
                    <button type="submit" form="registered-students-form" name="delete_selected_students"
                        id="selected-delete-btn" class="manage-bulk-delete-btn"
                        onclick="return confirm('Delete selected student(s)? Students with existing internship records, cannot be deleted. Please remove their internship records if tend to delete them.');">
                        Delete Selected
                    </button>
                    <button type="button" id="student-filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false"
                        aria-controls="student-filter-panel">
                        Filter
                    </button>
                </div>
            </div>

            <div id="student-filter-panel" class="filter-panel manage-filter-panel" hidden>
                <div class="filter-panel-inner">
                    <h3 class="filter-title">Filter Options</h3>
                    <div class="filter-mode-selector">
                        <label class="filter-mode-label">
                            <input type="radio" name="student-filter-match-mode" value="startsWith" checked> Starts with
                        </label>
                        <label class="filter-mode-label">
                            <input type="radio" name="student-filter-match-mode" value="includes"> Includes
                        </label>
                    </div>

                    <div class="manage-filter-grid">
                        <div class="manage-filter-field">
                            <label for="filter-student-id">Student ID</label>
                            <input type="text" id="filter-student-id" placeholder="Search Student ID">
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-student-name">Name</label>
                            <input type="text" id="filter-student-name" placeholder="Search Name">
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-student-email">Email</label>
                            <input type="text" id="filter-student-email" placeholder="Search Email">
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-student-programme">Programme ID</label>
                            <input type="text" id="filter-student-programme" placeholder="Search Programme ID">
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-student-year">Year</label>
                            <select id="filter-student-year">
                                <option value="all">All</option>
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="4">4</option>
                                <option value="5">5</option>
                            </select>
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-student-import">Import</label>
                            <select id="filter-student-import">
                                <option value="all">All</option>
                                <option value="manual">Manual</option>
                                <option value="csv">CSV</option>
                            </select>
                        </div>
                        <div class="manage-filter-field" id="csv-file-search-field" hidden>
                            <label for="filter-csv-file-name">CSV File Name</label>
                            <select id="filter-csv-file-name">
                                <option value="all">All CSV Files</option>
                                <?php foreach ($student_csv_sources as $csv_source): ?>
                                    <option value="<?php echo htmlspecialchars($csv_source); ?>">
                                        <?php echo htmlspecialchars($csv_source); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-student-status">Status</label>
                            <select id="filter-student-status">
                                <option value="all">All</option>
                                <option value="not_assigned">Not Assigned</option>
                                <option value="assigned">Assigned</option>
                                <option value="partially_graded">Partially Graded</option>
                                <option value="graded">Graded</option>
                            </select>
                        </div>
                    </div>

                    <div class="manage-filter-actions">
                        <button type="button" id="student-filter-reset-btn"
                            class="manage-filter-btn reset">Reset</button>
                        <button type="button" id="student-filter-apply-btn" class="manage-filter-btn">Apply</button>
                    </div>
                </div>
            </div>

            <form id="registered-students-form" method="POST" action="manage.php">
                <div class="table-scroll-container">
                    <table class="data-table">
                        <thead class="table-header">
                            <tr>
                                <th class="student-select-cell">
                                    <input type="checkbox" id="select-all-students" aria-label="Select all students">
                                </th>
                                <th>No.</th>
                                <th class="column-head col-head-student-id"><span class="column-header-label">Student
                                        ID</span><span class="column-visibility-btn" data-column-key="student-id"
                                        aria-pressed="false" aria-label="Toggle Student ID column" role="button"
                                        tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-student-name"><span
                                        class="column-header-label">Name</span><span class="column-visibility-btn"
                                        data-column-key="student-name" aria-pressed="false"
                                        aria-label="Toggle Name column" role="button" tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-student-email"><span
                                        class="column-header-label">Email</span><span class="column-visibility-btn"
                                        data-column-key="student-email" aria-pressed="false"
                                        aria-label="Toggle Email column" role="button" tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-programme-id"><span
                                        class="column-header-label">Programme ID</span><span
                                        class="column-visibility-btn" data-column-key="programme-id"
                                        aria-pressed="false" aria-label="Toggle Programme ID column" role="button"
                                        tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-year"><span class="column-header-label">Year</span><span
                                        class="column-visibility-btn" data-column-key="year" aria-pressed="false"
                                        aria-label="Toggle Year column" role="button" tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-import"><span
                                        class="column-header-label">Import</span><span class="column-visibility-btn"
                                        data-column-key="import" aria-pressed="false" aria-label="Toggle Import column"
                                        role="button" tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-status"><span
                                        class="column-header-label">Status</span><span class="column-visibility-btn"
                                        data-column-key="status" aria-pressed="false" aria-label="Toggle Status column"
                                        role="button" tabindex="0">&lt;&gt;</span></th>
                            </tr>
                        </thead>
                        <tbody id="registered-students-body">
                            <?php
                            // Determine status from number of assessor roles that have graded each internship.
                            $query = "SELECT s.*,
                        i.internship_id,
                        i.lecturer_id,
                        i.supervisor_id,
                        COALESCE(ag.graded_role_count, 0) AS graded_role_count,
                        CASE
                            WHEN i.internship_id IS NULL THEN 'not_assigned'
                            WHEN COALESCE(ag.graded_role_count, 0) >= 2 THEN 'graded'
                            WHEN COALESCE(ag.graded_role_count, 0) = 1 THEN 'partially_graded'
                            ELSE 'assigned'
                        END AS student_status
                        FROM students s
                        LEFT JOIN internships i ON s.student_id = i.student_id
                        LEFT JOIN (
                            SELECT internship_id, COUNT(DISTINCT assessor_role) AS graded_role_count
                            FROM assessments
                            WHERE final_score IS NOT NULL
                            GROUP BY internship_id
                        ) ag ON i.internship_id = ag.internship_id
                        ORDER BY
                            CASE student_status
                                WHEN 'graded' THEN 0
                                WHEN 'partially_graded' THEN 1
                                WHEN 'assigned' THEN 2
                                ELSE 3
                            END,
                            s.student_id ASC";
                            $result = mysqli_query($conn, $query);
                            $display_index = 1;

                            while ($row = mysqli_fetch_assoc($result)) {
                                $import_label = 'manual';
                                if (!empty($row['import_file_name'])) {
                                    $import_label = $row['import_file_name'];
                                }

                                $status_label = $row['student_status'];

                                // Set badge class based on status
                                $badge_class = '';
                                if ($status_label === 'graded') {
                                    $badge_class = 'badge-graded';
                                    $display_status = 'Graded';
                                } elseif ($status_label === 'partially_graded') {
                                    $badge_class = 'badge-partially-graded';
                                    $display_status = 'Partially Graded';
                                } elseif ($status_label === 'assigned') {
                                    $badge_class = 'badge-assigned';
                                    $display_status = 'Assigned';
                                } else {
                                    $badge_class = 'badge-not-assigned';
                                    $display_status = 'Not Assigned';
                                }

                                echo "<tr data-student-status='{$status_label}' data-import-source='" . htmlspecialchars($import_label, ENT_QUOTES) . "'>
                            <td class='student-select-cell'><input type='checkbox' class='student-select-checkbox' name='selected_students[]' value='" . htmlspecialchars($row['student_id'], ENT_QUOTES) . "' aria-label='Select student {$row['student_id']}'></td>
                            <td class='student-row-number'><strong>{$display_index}</strong></td>
                            <td class='col-student-id'>{$row['student_id']}</td>
                            <td class='col-student-name'>{$row['student_name']}</td>
                            <td class='col-student-email'>{$row['email']}</td>
                            <td class='col-programme-id'>{$row['programme_id']}</td>
                            <td class='col-year'>{$row['current_year']}</td>
                            <td class='col-import'>" . htmlspecialchars($import_label) . "</td>
                            <td class='col-status'><span class='badge-status {$badge_class}'>{$display_status}</span></td>
                        </tr>";

                                $display_index++;
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                window.jQuery('#programme-select').select2({
                    width: '100%',
                    placeholder: '-- Select Programme --'
                });

                window.jQuery('#filter-csv-file-name').select2({
                    width: '100%'
                });
            }

            var filterToggleBtn = document.getElementById('student-filter-toggle-btn');
            var filterPanel = document.getElementById('student-filter-panel');
            var filterApplyBtn = document.getElementById('student-filter-apply-btn');
            var filterResetBtn = document.getElementById('student-filter-reset-btn');
            var csvImportSelect = document.getElementById('filter-student-import');
            var csvFileSearchField = document.getElementById('csv-file-search-field');
            var rowsContainer = document.getElementById('registered-students-body');
            var studentsTable = rowsContainer ? rowsContainer.closest('table') : null;
            var columnVisibilityButtons = document.querySelectorAll('.column-visibility-btn');
            var selectedExportBtn = document.getElementById('selected-export-btn');
            var selectAllStudents = document.getElementById('select-all-students');
            var selectedDeleteBtn = document.getElementById('selected-delete-btn');
            var addStudentFoldBtn = document.getElementById('add-student-fold-btn');
            var addStudentPanel = document.getElementById('add-student-panel');

            // Reset the import form when modal is closed
            var importModalEl = document.getElementById('importCsvModal');
            if (importModalEl) {
                importModalEl.addEventListener('hidden.bs.modal', function () {
                    var importForm = document.getElementById('importCsvForm');
                    if (importForm) importForm.reset();
                });
            }

            if (addStudentFoldBtn && addStudentPanel) {
                addStudentFoldBtn.addEventListener('click', function () {
                    var isExpanded = addStudentFoldBtn.getAttribute('aria-expanded') === 'true';
                    addStudentPanel.hidden = isExpanded;
                    addStudentFoldBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
                    addStudentFoldBtn.textContent = isExpanded ? 'v' : '^';
                });
            }

            if (!filterPanel || !filterApplyBtn || !filterResetBtn || !rowsContainer) {
                return;
            }

            function getMatchMode() {
                var checked = document.querySelector('input[name="student-filter-match-mode"]:checked');
                return checked ? checked.value : 'startsWith';
            }

            function normalizeText(value) {
                return (value || '').toString().trim().toLowerCase();
            }

            function textMatches(cellValue, filterValue, matchMode) {
                if (!filterValue) {
                    return true;
                }

                var source = normalizeText(cellValue);
                var filter = normalizeText(filterValue);

                if (matchMode === 'includes') {
                    return source.indexOf(filter) !== -1;
                }

                return source.indexOf(filter) === 0;
            }

            function toggleCsvSearchField() {
                if (!csvImportSelect || !csvFileSearchField) {
                    return;
                }

                var showCsvSearch = csvImportSelect.value === 'csv';
                csvFileSearchField.hidden = !showCsvSearch;
            }

            function applyStudentTableFilter() {
                var matchMode = getMatchMode();
                var studentIdFilter = document.getElementById('filter-student-id').value;
                var nameFilter = document.getElementById('filter-student-name').value;
                var emailFilter = document.getElementById('filter-student-email').value;
                var programmeFilter = document.getElementById('filter-student-programme').value;
                var yearFilter = document.getElementById('filter-student-year').value;
                var importFilter = document.getElementById('filter-student-import').value;
                var statusFilter = document.getElementById('filter-student-status').value;
                var csvFileNameFilter = document.getElementById('filter-csv-file-name').value;

                var rows = rowsContainer.querySelectorAll('tr');
                rows.forEach(function (row) {
                    var cells = row.querySelectorAll('td');
                    if (cells.length < 9) {
                        return;
                    }

                    var studentId = cells[2].textContent;
                    var studentName = cells[3].textContent;
                    var email = cells[4].textContent;
                    var programme = cells[5].textContent;
                    var year = normalizeText(cells[6].textContent);
                    var importValue = normalizeText(cells[7].textContent);
                    var statusValue = row.getAttribute('data-student-status') || normalizeText(cells[8].textContent);
                    var importSourceValue = normalizeText(row.getAttribute('data-import-source'));

                    var textPass =
                        textMatches(studentId, studentIdFilter, matchMode) &&
                        textMatches(studentName, nameFilter, matchMode) &&
                        textMatches(email, emailFilter, matchMode) &&
                        textMatches(programme, programmeFilter, matchMode);

                    var yearPass = yearFilter === 'all' || year === normalizeText(yearFilter);

                    var statusPass = true;
                    if (statusFilter !== 'all') {
                        statusPass = statusValue === statusFilter;
                    }

                    var importPass = true;
                    if (importFilter === 'manual') {
                        importPass = importValue === 'manual';
                    } else if (importFilter === 'csv') {
                        importPass = importValue !== 'manual';
                        if (importPass && csvFileNameFilter !== 'all') {
                            importPass = importSourceValue === normalizeText(csvFileNameFilter);
                        }
                    }

                    var isVisible = textPass && yearPass && statusPass && importPass;
                    row.style.display = isVisible ? '' : 'none';

                    if (!isVisible) {
                        var rowCheckbox = row.querySelector('.student-select-checkbox');
                        if (rowCheckbox) {
                            rowCheckbox.checked = false;
                        }
                    }
                });

                renumberVisibleStudentRows();
                refreshSelectionState();
            }

            function renumberVisibleStudentRows() {
                if (!rowsContainer) {
                    return;
                }

                var rows = rowsContainer.querySelectorAll('tr');
                var counter = 1;

                rows.forEach(function (row) {
                    if (row.style.display === 'none') {
                        return;
                    }

                    var numberCell = row.querySelector('.student-row-number');
                    if (!numberCell) {
                        return;
                    }

                    numberCell.innerHTML = '<strong>' + counter + '</strong>';
                    counter++;
                });
            }

            function getVisibleRowCheckboxes() {
                var allCheckboxes = rowsContainer.querySelectorAll('.student-select-checkbox');
                var visibleCheckboxes = [];

                allCheckboxes.forEach(function (checkbox) {
                    var row = checkbox.closest('tr');
                    if (row && row.style.display !== 'none') {
                        visibleCheckboxes.push(checkbox);
                    }
                });

                return visibleCheckboxes;
            }

            function refreshSelectionState() {
                if (!selectedDeleteBtn && !selectedExportBtn) {
                    return;
                }

                var visibleCheckboxes = getVisibleRowCheckboxes();
                var checkedCount = 0;

                visibleCheckboxes.forEach(function (checkbox) {
                    if (checkbox.checked) {
                        checkedCount++;
                    }
                });

                if (selectedDeleteBtn) {
                    selectedDeleteBtn.style.display = checkedCount > 0 ? 'inline-flex' : 'none';
                }

                if (selectedExportBtn) {
                    selectedExportBtn.style.display = checkedCount > 0 ? 'inline-flex' : 'none';
                }

                if (selectAllStudents) {
                    if (visibleCheckboxes.length === 0) {
                        selectAllStudents.checked = false;
                        selectAllStudents.indeterminate = false;
                    } else if (checkedCount === 0) {
                        selectAllStudents.checked = false;
                        selectAllStudents.indeterminate = false;
                    } else if (checkedCount === visibleCheckboxes.length) {
                        selectAllStudents.checked = true;
                        selectAllStudents.indeterminate = false;
                    } else {
                        selectAllStudents.checked = false;
                        selectAllStudents.indeterminate = true;
                    }
                }
            }

            function resetStudentTableFilter() {
                document.getElementById('filter-student-id').value = '';
                document.getElementById('filter-student-name').value = '';
                document.getElementById('filter-student-email').value = '';
                document.getElementById('filter-student-programme').value = '';
                document.getElementById('filter-student-year').value = 'all';
                document.getElementById('filter-student-import').value = 'all';
                document.getElementById('filter-csv-file-name').value = 'all';
                if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                    window.jQuery('#filter-csv-file-name').trigger('change.select2');
                }
                document.getElementById('filter-student-status').value = 'all';

                var startsWith = document.querySelector('input[name="student-filter-match-mode"][value="startsWith"]');
                if (startsWith) {
                    startsWith.checked = true;
                }

                toggleCsvSearchField();
                applyStudentTableFilter();
            }

            function updateColumnButtonState(button, isHidden) {
                if (!button) {
                    return;
                }

                button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            }

            if (studentsTable && columnVisibilityButtons.length > 0) {
                columnVisibilityButtons.forEach(function (button) {
                    function toggleColumn() {
                        var columnKey = button.getAttribute('data-column-key');
                        if (!columnKey) {
                            return;
                        }

                        var tableClassName = 'col-hidden-' + columnKey;
                        var isHidden = studentsTable.classList.toggle(tableClassName);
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

            if (filterToggleBtn) {
                filterToggleBtn.addEventListener('click', function () {
                    var isHidden = filterPanel.hidden;
                    filterPanel.hidden = !isHidden;
                    filterToggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                });
            }

            if (csvImportSelect) {
                csvImportSelect.addEventListener('change', function () {
                    toggleCsvSearchField();
                    applyStudentTableFilter();
                });
            }

            if (rowsContainer) {
                rowsContainer.addEventListener('change', function (event) {
                    if (event.target && event.target.classList.contains('student-select-checkbox')) {
                        refreshSelectionState();
                    }
                });
            }

            if (selectAllStudents) {
                selectAllStudents.addEventListener('change', function () {
                    var checked = selectAllStudents.checked;
                    var visibleCheckboxes = getVisibleRowCheckboxes();

                    visibleCheckboxes.forEach(function (checkbox) {
                        checkbox.checked = checked;
                    });

                    refreshSelectionState();
                });
            }

            var csvFileNameSelect = document.getElementById('filter-csv-file-name');
            if (csvFileNameSelect) {
                csvFileNameSelect.addEventListener('change', applyStudentTableFilter);
            }

            if (filterApplyBtn) {
                filterApplyBtn.addEventListener('click', applyStudentTableFilter);
            }

            if (filterResetBtn) {
                filterResetBtn.addEventListener('click', resetStudentTableFilter);
            }

            toggleCsvSearchField();
            renumberVisibleStudentRows();
            refreshSelectionState();
        });
    </script>
    <?php if ($open_import_modal): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modalEl = document.getElementById('importCsvModal');
                if (modalEl && window.bootstrap) {
                    var modal = new bootstrap.Modal(modalEl);
                    modal.show();
                }
            });
        </script>
    <?php endif; ?>

</body>

</html>
