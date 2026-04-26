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
$import_message = "";
$open_import_modal = false;
$editingAssessor = null;
$actor_user_id = $_SESSION['user_id'] ?? null;

function generateNextAssessorId($conn)
{
    $result = $conn->query("
        SELECT assessor_id 
        FROM users 
        WHERE assessor_id IS NOT NULL AND assessor_id LIKE 'A%' 
        ORDER BY CAST(SUBSTRING(assessor_id, 2) AS UNSIGNED) DESC 
        LIMIT 1
    ");

    if ($result && $result->num_rows > 0) {
        $last = $result->fetch_assoc()['assessor_id'];
        $num = intval(substr($last, 1)) + 1;
    } else {
        $num = 1;
    }
    return 'A' . str_pad($num, 3, '0', STR_PAD_LEFT);
}

function safe_strlen($value)
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value);
    }
    return strlen($value);
}

// --------------------------------------------------------
// ADD Assessor
// --------------------------------------------------------
if (isset($_POST['add_assessor'])) {
    $email = trim($_POST['email']);
    $pass = trim($_POST['password']);
    $name = trim($_POST['full_name']);
    $department = trim($_POST['department']);
    $title = trim($_POST['academic_title']);
    $specialisation = trim($_POST['specialisation']);
    $max_students = intval($_POST['max_students']);
    $assessor_type = $_POST['assessor_type'];

    // Check duplicate email
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-danger'>Error: Email <strong>" . htmlspecialchars($email) . "</strong> is already registered.</div>";
    } else {
        $new_assessor_id = generateNextAssessorId($conn);
        $pass = password_hash($pass, PASSWORD_DEFAULT);

        // Insert into users (user_id stays NULL for assessors)
        $stmt = $conn->prepare("INSERT INTO users (user_id, assessor_id, email, password, full_name, role) VALUES (NULL, ?, ?, ?, ?, 'assessor')");
        $stmt->bind_param("ssss", $new_assessor_id, $email, $pass, $name);

        if ($stmt->execute()) {
            // Insert into assessor_profiles
            $import_from_csv = 0;
            $import_file_name = null;
            $prof = $conn->prepare("INSERT INTO assessor_profiles (assessor_id, department, academic_title, specialisation, max_students, assessor_type, available) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $prof->bind_param("ssssis", $new_assessor_id, $department, $title, $specialisation, $max_students, $assessor_type);
            $prof->execute();

            $message = "<div class='alert alert-success'>Assessor <strong>" . htmlspecialchars($name) . "</strong> registered with ID <strong>{$new_assessor_id}</strong> as <strong>{$assessor_type}</strong>.</div>";
            logActivity(
                $conn,
                $actor_user_id,
                'Added assessor',
                'assessor',
                $new_assessor_id,
                "Added assessor {$new_assessor_id} - {$name}"
            );
        } else {
            $message = "<div class='alert alert-danger'>Database error: " . htmlspecialchars($conn->error) . "</div>";
        }
    }
}

// --------------------------------------------------------
// IMPORT Assessors from CSV
// --------------------------------------------------------
if (isset($_POST['import_assessors_csv'])) {
    $required_header = ['assessor_id', 'full_name', 'email', 'password', 'department', 'academic_title', 'specialisation', 'max_students', 'assessor_type', 'available'];
    $open_import_modal = true;
    $skip_existing_assessors = isset($_POST['skip_existing_assessors']) && $_POST['skip_existing_assessors'] === '1';

    $validation_errors = [];
    $validated_rows = [];

    if (!isset($_FILES['assessors_csv']) || $_FILES['assessors_csv']['error'] !== UPLOAD_ERR_OK) {
        $import_message = "<div class='alert alert-danger mb-3'>Please select a CSV file to upload.</div>";
    } else {
        $csv_file = $_FILES['assessors_csv'];
        $extension = strtolower(pathinfo($csv_file['name'], PATHINFO_EXTENSION));
        $uploaded_csv_name = trim((string) $csv_file['name']);
        $import_file_name = trim((string) pathinfo($csv_file['name'], PATHINFO_FILENAME));

        if ($uploaded_csv_name === '') {
            $uploaded_csv_name = $import_file_name !== '' ? ($import_file_name . '.csv') : 'assessors.csv';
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
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
                if ($header !== $required_header) {
                    $validation_errors[] = "Row 1: Invalid header. Required header is: assessor_id, full_name, email, password, department, academic_title, specialisation, max_students, assessor_type, available";
                }
            }

            $seen_assessor_ids = [];
            $seen_emails = [];
            $row_number = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $row_number++;

                $row = array_map(function ($value) {
                    return trim((string) $value);
                }, $row);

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

                if (count($row) !== 10) {
                    $validation_errors[] = "Row {$row_number}: Expected exactly 10 columns.";
                    continue;
                }

                $assessor_id = $row[0];
                $full_name = $row[1];
                $email = $row[2];
                $password_plain = $row[3];
                $department = $row[4];
                $academic_title = $row[5];
                $specialisation = $row[6];
                $max_students_raw = $row[7];
                $assessor_type_raw = $row[8];
                $available_raw = $row[9];

                $available = null;
                $assessor_type = '';

                if ($assessor_id === '') {
                    $validation_errors[] = "Row {$row_number}: assessor_id is required.";
                }
                if ($full_name === '') {
                    $validation_errors[] = "Row {$row_number}: full_name is required.";
                }
                if ($email === '') {
                    $validation_errors[] = "Row {$row_number}: email is required.";
                }
                if ($password_plain === '') {
                    $validation_errors[] = "Row {$row_number}: password is required.";
                }
                if ($department === '') {
                    $validation_errors[] = "Row {$row_number}: department is required.";
                }
                if ($max_students_raw === '') {
                    $validation_errors[] = "Row {$row_number}: max_students is required.";
                }
                if ($assessor_type_raw === '') {
                    $validation_errors[] = "Row {$row_number}: assessor_type is required (Lecturer or Industry Supervisor).";
                }
                if ($available_raw === '') {
                    $validation_errors[] = "Row {$row_number}: available is required (0/1).";
                }

                // Validate according to DB column length constraints.
                if ($assessor_id !== '' && safe_strlen($assessor_id) > 20) {
                    $validation_errors[] = "Row {$row_number}: assessor_id exceeds 20 characters.";
                }
                if ($full_name !== '' && safe_strlen($full_name) > 100) {
                    $validation_errors[] = "Row {$row_number}: full_name exceeds 100 characters.";
                }
                if ($email !== '' && safe_strlen($email) > 100) {
                    $validation_errors[] = "Row {$row_number}: email exceeds 100 characters.";
                }
                if ($password_plain !== '' && safe_strlen($password_plain) > 255) {
                    $validation_errors[] = "Row {$row_number}: password exceeds 255 characters.";
                }
                if ($department !== '' && safe_strlen($department) > 150) {
                    $validation_errors[] = "Row {$row_number}: department exceeds 150 characters.";
                }
                if ($academic_title !== '' && safe_strlen($academic_title) > 50) {
                    $validation_errors[] = "Row {$row_number}: academic_title exceeds 50 characters.";
                }
                if ($specialisation !== '' && safe_strlen($specialisation) > 255) {
                    $validation_errors[] = "Row {$row_number}: specialisation exceeds 255 characters.";
                }
                if ($assessor_type_raw !== '' && safe_strlen($assessor_type_raw) > 50) {
                    $validation_errors[] = "Row {$row_number}: assessor_type exceeds 50 characters.";
                }

                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $validation_errors[] = "Row {$row_number}: Invalid email format ({$email}).";
                }

                $max_students = filter_var($max_students_raw, FILTER_VALIDATE_INT);
                if ($max_students === false || (int) $max_students <= 0) {
                    $validation_errors[] = "Row {$row_number}: max_students must be a positive integer.";
                }

                $type_normalized = strtolower(trim((string) $assessor_type_raw));
                if ($type_normalized === 'lecturer') {
                    $assessor_type = 'Lecturer';
                } elseif ($type_normalized === 'industry supervisor' || $type_normalized === 'industry_supervisor') {
                    $assessor_type = 'Industry Supervisor';
                } else {
                    $validation_errors[] = "Row {$row_number}: assessor_type must be Lecturer or Industry Supervisor.";
                }

                $available_normalized = strtolower(trim((string) $available_raw));
                if ($available_normalized === '1' || $available_normalized === 'yes' || $available_normalized === 'true') {
                    $available = 1;
                } elseif ($available_normalized === '0' || $available_normalized === 'no' || $available_normalized === 'false') {
                    $available = 0;
                } else {
                    $validation_errors[] = "Row {$row_number}: available must be 0 or 1 (yes/no and true/false are also accepted).";
                }

                if ($assessor_id !== '') {
                    if (isset($seen_assessor_ids[$assessor_id])) {
                        $validation_errors[] = "Row {$row_number}: Duplicate assessor_id '{$assessor_id}' found in CSV (also in row {$seen_assessor_ids[$assessor_id]}).";
                    } else {
                        $seen_assessor_ids[$assessor_id] = $row_number;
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

                $validated_rows[] = [
                    'row_number' => $row_number,
                    'assessor_id' => $assessor_id,
                    'full_name' => $full_name,
                    'email' => $email,
                    'password_plain' => $password_plain,
                    'academic_title' => $academic_title,
                    'department' => $department,
                    'specialisation' => $specialisation,
                    'max_students' => (int) $max_students,
                    'assessor_type' => $assessor_type,
                    'available' => (int) $available
                ];
            }

            fclose($handle);

            $existing_conflicts = [];
            $rows_to_insert = [];
            $existing_assessor_id_stmt = $conn->prepare("SELECT 1 FROM users WHERE assessor_id = ? LIMIT 1");
            $existing_email_stmt = $conn->prepare("SELECT 1 FROM users WHERE email = ? LIMIT 1");

            if (!$existing_assessor_id_stmt || !$existing_email_stmt) {
                $validation_errors[] = "Database Error: Unable to prepare duplicate checks.";
            } else {
                foreach ($validated_rows as $row_data) {
                    $assessor_id = $row_data['assessor_id'];
                    $email = $row_data['email'];
                    $row_number = $row_data['row_number'];

                    $row_conflicts = [];

                    if ($assessor_id !== '') {
                        $existing_assessor_id_stmt->bind_param('s', $assessor_id);
                        $existing_assessor_id_stmt->execute();
                        $existing_assessor_id_stmt->store_result();
                        if ($existing_assessor_id_stmt->num_rows > 0) {
                            $row_conflicts[] = "assessor_id '{$assessor_id}' already exists";
                        }
                    }

                    $existing_email_stmt->bind_param('s', $email);
                    $existing_email_stmt->execute();
                    $existing_email_stmt->store_result();

                    if ($existing_email_stmt->num_rows > 0) {
                        $row_conflicts[] = "email '{$email}' already exists";
                    }

                    if (!empty($row_conflicts)) {
                        $existing_conflicts[] = "Row {$row_number}: " . implode(' and ', $row_conflicts) . ".";
                        if (!$skip_existing_assessors) {
                            $validation_errors[] = "Row {$row_number}: Existing assessor data found. Tick 'Skip existing assessors and import the rest' to continue.";
                        }
                    } else {
                        $rows_to_insert[] = $row_data;
                    }
                }
                $existing_assessor_id_stmt->close();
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

                if (!empty($existing_conflicts) && !$skip_existing_assessors) {
                    $error_items .= "<li><strong>Existing rows detected:</strong><ul class='mt-1 mb-0'>";
                    foreach ($existing_conflicts as $conflict) {
                        $error_items .= "<li>" . htmlspecialchars($conflict) . "</li>";
                    }
                    $error_items .= "</ul></li>";
                }

                $import_message = "<div class='alert alert-danger mb-3'><strong>Import failed. Please fix the following:</strong><ul class='mb-0 mt-2'>{$error_items}</ul></div>";
            } else {
                if (empty($rows_to_insert)) {
                    $import_message = "<div class='alert alert-success mb-3'><strong>No new rows were inserted.</strong> All uploaded rows already exist and were skipped.</div>";
                    $skipped_existing_count = count($existing_conflicts);
                    logActivity(
                        $conn,
                        $actor_user_id,
                        'Imported assessors CSV',
                        'assessor',
                        null,
                        "Imported 0 assessors from {$uploaded_csv_name}, {$skipped_existing_count} rows skipped"
                    );
                } else {
                    $user_stmt = $conn->prepare("INSERT INTO users (user_id, assessor_id, email, password, full_name, role) VALUES (NULL, ?, ?, ?, ?, 'assessor')");
                    $profile_stmt = $conn->prepare("INSERT INTO assessor_profiles (assessor_id, department, academic_title, specialisation, max_students, assessor_type, available, import_from_csv, import_file_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

                    if (!$user_stmt || !$profile_stmt) {
                        $import_message = "<div class='alert alert-danger mb-3'>Database Error: Unable to prepare import statements.</div>";
                    } else {
                        $inserted_count = 0;
                        $skipped_existing_count = count($existing_conflicts);

                        mysqli_begin_transaction($conn);
                        try {
                            foreach ($rows_to_insert as $row_data) {
                                $assessor_id = $row_data['assessor_id'];

                                $email = $row_data['email'];
                                $password_hashed = password_hash($row_data['password_plain'], PASSWORD_DEFAULT);
                                $full_name = $row_data['full_name'];

                                $user_stmt->bind_param('ssss', $assessor_id, $email, $password_hashed, $full_name);
                                if (!$user_stmt->execute()) {
                                    throw new Exception("User insert failed at row " . $row_data['row_number'] . ": " . $user_stmt->error);
                                }

                                $department = $row_data['department'];
                                $academic_title = $row_data['academic_title'];
                                $specialisation = $row_data['specialisation'];
                                $max_students = $row_data['max_students'];
                                $assessor_type = $row_data['assessor_type'];
                                $available = $row_data['available'];
                                $import_from_csv = 1;

                                $profile_stmt->bind_param('ssssisiis', $assessor_id, $department, $academic_title, $specialisation, $max_students, $assessor_type, $available, $import_from_csv, $import_file_name);
                                if (!$profile_stmt->execute()) {
                                    throw new Exception("Profile insert failed at row " . $row_data['row_number'] . ": " . $profile_stmt->error);
                                }

                                $inserted_count++;
                            }

                            mysqli_commit($conn);
                            if ($skipped_existing_count > 0) {
                                $import_message = "<div class='alert alert-success mb-3'><strong>Import completed with skips.</strong> Inserted: {$inserted_count}. Skipped existing rows: {$skipped_existing_count}.</div>";
                            } else {
                                $import_message = "<div class='alert alert-success mb-3'>CSV import completed successfully. {$inserted_count} assessors inserted.</div>";
                            }

                            logActivity(
                                $conn,
                                $actor_user_id,
                                'Imported assessors CSV',
                                'assessor',
                                null,
                                "Imported {$inserted_count} assessors from {$uploaded_csv_name}, {$skipped_existing_count} rows skipped"
                            );
                        } catch (Exception $e) {
                            mysqli_rollback($conn);
                            $import_message = "<div class='alert alert-danger mb-3'>Import failed: " . htmlspecialchars($e->getMessage()) . "</div>";
                        }

                        $user_stmt->close();
                        $profile_stmt->close();
                    }
                }
            }
        }
    }
}

syncAssessorAvailability($conn);

// --------------------------------------------------------
// EXPORT selected assessors (CSV)
// --------------------------------------------------------
if (isset($_POST['export_selected_assessors'])) {
    $selected_assessors = $_POST['selected_assessors'] ?? [];

    if (!is_array($selected_assessors) || empty($selected_assessors)) {
        $message = "<div class='alert alert-warning'>Please select at least one assessor to export.</div>";
    } else {
        $clean_ids = [];
        foreach ($selected_assessors as $assessor_id) {
            $assessor_id = trim((string) $assessor_id);
            if ($assessor_id !== '') {
                $clean_ids[$assessor_id] = true;
            }
        }

        if (empty($clean_ids)) {
            $message = "<div class='alert alert-warning'>Please select at least one assessor to export.</div>";
        } else {
            $escaped_ids = [];
            foreach (array_keys($clean_ids) as $assessor_id) {
                $escaped_ids[] = "'" . mysqli_real_escape_string($conn, $assessor_id) . "'";
            }

            $in_clause = implode(',', $escaped_ids);
            $export_query = "SELECT u.assessor_id, u.full_name, u.email,
                       ap.department, ap.academic_title, ap.specialisation, ap.max_students, ap.available,
                       ap.assessor_type,
                       CASE
                           WHEN ap.assessor_type = 'Lecturer' THEN COALESCE(lecturer_assignments.assigned_students, 0)
                           WHEN ap.assessor_type = 'Industry Supervisor' THEN COALESCE(supervisor_assignments.assigned_students, 0)
                           ELSE 0
                       END AS assigned_students
                FROM users u
                LEFT JOIN assessor_profiles ap ON ap.assessor_id = u.assessor_id
                LEFT JOIN (
                    SELECT lecturer_id AS assessor_id, COUNT(DISTINCT student_id) AS assigned_students
                    FROM internships
                    WHERE lecturer_id IS NOT NULL AND lecturer_id <> ''
                    GROUP BY lecturer_id
                ) lecturer_assignments ON lecturer_assignments.assessor_id = u.assessor_id
                LEFT JOIN (
                    SELECT supervisor_id AS assessor_id, COUNT(DISTINCT student_id) AS assigned_students
                    FROM internships
                    WHERE supervisor_id IS NOT NULL AND supervisor_id <> ''
                    GROUP BY supervisor_id
                ) supervisor_assignments ON supervisor_assignments.assessor_id = u.assessor_id
                WHERE u.role = 'assessor' AND u.assessor_id IN ({$in_clause})
                ORDER BY u.assessor_id ASC";

            $export_result = mysqli_query($conn, $export_query);

            if (!$export_result) {
                $message = "<div class='alert alert-danger'>Database Error: Unable to export selected assessors.</div>";
            } else {
                $filename = 'selected_assessors_' . date('Ymd_His') . '.csv';

                logActivity(
                    $conn,
                    $actor_user_id,
                    'Exported assessors CSV',
                    'assessor',
                    null,
                    'Exported assessors CSV'
                );

                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $filename . '"');

                $output = fopen('php://output', 'w');
                fputcsv($output, ['assessor_id', 'full_name', 'email', 'department', 'academic_title', 'specialisation', 'assigned', 'max_students', 'assessor_type', 'available']);

                while ($row = mysqli_fetch_assoc($export_result)) {
                    fputcsv($output, [
                        $row['assessor_id'],
                        $row['full_name'],
                        $row['email'],
                        $row['department'],
                        $row['academic_title'],
                        $row['specialisation'],
                        $row['assigned_students'],
                        $row['max_students'],
                        $row['assessor_type'],
                        $row['available']
                    ]);
                }

                fclose($output);
                exit;
            }
        }
    }
}

// --------------------------------------------------------
// DELETE selected assessors (bulk)
// --------------------------------------------------------
if (isset($_POST['delete_selected_assessors'])) {
    $selected_assessors = $_POST['selected_assessors'] ?? [];

    if (!is_array($selected_assessors) || empty($selected_assessors)) {
        $message = "<div class='alert alert-warning'>Please select at least one assessor to delete.</div>";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM users WHERE assessor_id = ? AND role = 'assessor'");
        $assessor_lookup_stmt = $conn->prepare("SELECT full_name FROM users WHERE assessor_id = ? AND role = 'assessor' LIMIT 1");

        if (!$delete_stmt || !$assessor_lookup_stmt) {
            $message = "<div class='alert alert-danger'>Database Error: Unable to prepare bulk delete.</div>";
        } else {
            $deleted_count = 0;
            mysqli_begin_transaction($conn);
            try {
                foreach ($selected_assessors as $assessor_id) {
                    $assessor_id = trim((string) $assessor_id);
                    if ($assessor_id === '') {
                        continue;
                    }

                    $assessor_name = '';
                    $assessor_lookup_stmt->bind_param('s', $assessor_id);
                    $assessor_lookup_stmt->execute();
                    $assessor_lookup_result = $assessor_lookup_stmt->get_result();
                    if ($assessor_lookup_result && $assessor_lookup_result->num_rows > 0) {
                        $assessor_row = $assessor_lookup_result->fetch_assoc();
                        $assessor_name = trim((string) ($assessor_row['full_name'] ?? ''));
                    }

                    $delete_stmt->bind_param('s', $assessor_id);
                    if (!$delete_stmt->execute()) {
                        throw new Exception($delete_stmt->error);
                    }

                    if ($delete_stmt->affected_rows > 0) {
                        $deleted_count++;
                        $description = $assessor_name !== ''
                            ? "Deleted assessor {$assessor_id} - {$assessor_name}"
                            : "Deleted assessor {$assessor_id}";
                        logActivity($conn, $actor_user_id, 'Deleted assessor', 'assessor', $assessor_id, $description);
                    }
                }

                mysqli_commit($conn);
                $message = "<div class='alert alert-success'>{$deleted_count} selected assessor(s) deleted successfully.</div>";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = "<div class='alert alert-danger'>Bulk delete failed: " . htmlspecialchars($e->getMessage()) . "</div>";
            }

            $delete_stmt->close();
            $assessor_lookup_stmt->close();
        }
    }
}

// --------------------------------------------------------
// RESET PASSWORD for selected assessors (bulk)
// --------------------------------------------------------
if (isset($_POST['reset_password_selected_assessors'])) {
    $selected_assessors = $_POST['selected_assessors'] ?? [];

    if (!is_array($selected_assessors) || empty($selected_assessors)) {
        $message = "<div class='alert alert-warning'>Please select at least one assessor to reset password.</div>";
    } else {
        $reset_stmt = $conn->prepare("UPDATE users SET password = ? WHERE assessor_id = ? AND role = 'assessor'");

        if (!$reset_stmt) {
            $message = "<div class='alert alert-danger'>Database Error: Unable to prepare bulk password reset.</div>";
        } else {
            $reset_count = 0;
            mysqli_begin_transaction($conn);
            try {
                foreach ($selected_assessors as $assessor_id) {
                    $assessor_id = trim((string) $assessor_id);
                    if ($assessor_id === '') {
                        continue;
                    }

                    $hashed_password = password_hash($assessor_id, PASSWORD_DEFAULT);
                    $reset_stmt->bind_param('ss', $hashed_password, $assessor_id);
                    if (!$reset_stmt->execute()) {
                        throw new Exception($reset_stmt->error);
                    }

                    if ($reset_stmt->affected_rows > 0) {
                        $reset_count++;
                    }
                }

                mysqli_commit($conn);
                $message = "<div class='alert alert-success'>Password reset completed for {$reset_count} selected assessor(s). Default password is assessor ID.</div>";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = "<div class='alert alert-danger'>Bulk password reset failed: " . htmlspecialchars($e->getMessage()) . "</div>";
            }

            $reset_stmt->close();
        }
    }
}

// --------------------------------------------------------
// DELETE Assessor (single)
// --------------------------------------------------------
if (isset($_GET['delete_assessor'])) {
    $del_id = trim((string) ($_GET['delete_assessor'] ?? ''));
    $assessor_name = '';

    if ($del_id !== '') {
        $lookup_stmt = $conn->prepare("SELECT full_name FROM users WHERE assessor_id = ? AND role = 'assessor' LIMIT 1");
        if ($lookup_stmt) {
            $lookup_stmt->bind_param('s', $del_id);
            $lookup_stmt->execute();
            $lookup_result = $lookup_stmt->get_result();
            if ($lookup_result && $lookup_result->num_rows > 0) {
                $lookup_row = $lookup_result->fetch_assoc();
                $assessor_name = trim((string) ($lookup_row['full_name'] ?? ''));
            }
            $lookup_stmt->close();
        }
    }

    // assessor_profiles has ON DELETE CASCADE from users, so deleting from users is enough
    $stmt = $conn->prepare("DELETE FROM users WHERE assessor_id = ? AND role = 'assessor'");
    $stmt->bind_param("s", $del_id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $description = $assessor_name !== ''
            ? "Deleted assessor {$del_id} - {$assessor_name}"
            : "Deleted assessor {$del_id}";
        logActivity($conn, $actor_user_id, 'Deleted assessor', 'assessor', $del_id, $description);
        header("Location: " . basename(__FILE__) . "?msg=deleted");
        exit();
    }
}

// --------------------------------------------------------
// EDIT / UPDATE Assessor Password
// --------------------------------------------------------
if (isset($_GET['edit_password'])) {
    $edit_id = trim($_GET['edit_password']);
    $stmt = $conn->prepare("SELECT assessor_id, full_name, email FROM users WHERE assessor_id = ? AND role = 'assessor'");
    $stmt->bind_param("s", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $editingAssessor = $result->fetch_assoc();
    } else {
        $message = "<div class='alert alert-danger'>Assessor not found.</div>";
    }
}

if (isset($_POST['update_password'])) {
    $assessor_id = trim($_POST['assessor_id']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if ($new_password === '' || $confirm_password === '') {
        $message = "<div class='alert alert-danger'>Please enter both new password fields.</div>";
    } elseif ($new_password !== $confirm_password) {
        $message = "<div class='alert alert-danger'>Passwords do not match.</div>";
    } else {
        $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE assessor_id = ? AND role = 'assessor'");
        $stmt->bind_param("ss", $hashedPassword, $assessor_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "<div class='alert alert-success'>Password for assessor <strong>" . htmlspecialchars($assessor_id) . "</strong> has been updated.</div>";
            $editingAssessor = null;
        } else {
            $message = "<div class='alert alert-danger'>Unable to update password. Please try again.</div>";
        }
    }
}

$assessor_csv_sources = [];
$assessor_csv_result = $conn->query("SELECT DISTINCT import_file_name FROM assessor_profiles WHERE import_from_csv = 1 AND import_file_name IS NOT NULL AND import_file_name <> '' ORDER BY import_file_name ASC");
if ($assessor_csv_result) {
    while ($csv_row = $assessor_csv_result->fetch_assoc()) {
        $assessor_csv_sources[] = $csv_row['import_file_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Assessors - Admin</title>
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

    <div class="page-container assessors-page-container">
        <?php echo $message; ?>
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-info">Assessor removed successfully.</div>
        <?php endif; ?>

        <div class="results-header-row">
            <a href="admin_dashboard.php" class="header-action-btn back-link-btn">Back</a>
            <h2 class="page-title">Register New Assessor</h2>
            <div class="header-action-spacer" aria-hidden="true"></div>
        </div>

        <?php if ($editingAssessor): ?>
            <div class="content-card">
                <h2 class="section-title">Update Password for <?php echo htmlspecialchars($editingAssessor['full_name']); ?>
                    (<?php echo htmlspecialchars($editingAssessor['assessor_id']); ?>)</h2>
                <form method="POST" action="<?php echo basename(__FILE__); ?>" class="form-grid-2">
                    <input type="hidden" name="assessor_id"
                        value="<?php echo htmlspecialchars($editingAssessor['assessor_id']); ?>">
                    <div class="form-field">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-input" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-input" required>
                    </div>
                    <div class="form-actions2 span-2">
                        <button type="submit" name="update_password" class="button button-primary">Save Password</button>
                        <a href="<?php echo basename(__FILE__); ?>" class="button button-outline">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Register New Assessor -->
        <div class="content-card">
            <div class="card-header">
                <button type="button" id="add-assessor-fold-btn" class="section-fold-btn" aria-expanded="true"
                    aria-controls="add-assessor-panel" title="Fold/Unfold Register New Assessor">
                    ^
                </button>
                <button type="button" class="button button-outline-primary ms-auto" data-bs-toggle="modal" data-bs-target="#importCsvModal">
                    Import CSV
                </button>
            </div>

            <div id="add-assessor-panel">
                <form method="POST" action="<?php echo basename(__FILE__); ?>" class="form-grid-3">

                    <div class="form-field">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-input" placeholder="e.g. Dr. Adam Smith"
                            required>
                    </div>
                    <div class="form-field">
                        <label class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-input" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-input" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label">Academic Title (Optional)</label>
                        <select name="academic_title" class="form-select">
                            <option value="">-- Select --</option>
                            <option value="Dr">Dr</option>
                            <option value="Prof">Prof</option>
                            <option value="Assoc Prof">Assoc Prof</option>
                            <option value="Mr">Mr</option>
                            <option value="Ms">Ms</option>
                            <option value="Mrs">Mrs</option>
                        </select>
                    </div>
                    <div class="form-field span-2">
                        <label class="form-label">Department <span class="text-danger">*</span></label>
                        <input type="text" name="department" class="form-input"
                            placeholder="e.g. School of Computer Science" required>
                    </div>
                    <div class="form-field">
                        <label class="form-label">Max Students <span class="text-danger">*</span></label>
                        <input type="number" name="max_students" class="form-input" value="10" min="1" max="100"
                            required>
                    </div>
                    <div class="form-field span-3">
                        <label class="form-label">Specialisation (Optional)</label>
                        <input type="text" name="specialisation" class="form-input"
                            placeholder="e.g. Data Science, Machine Learning">
                    </div>
                    <div class="form-field">
                        <label class="form-label">Assessor Type <span class="text-danger">*</span></label>
                        <select name="assessor_type" class="form-select" required>
                            <option value="Lecturer">University Lecturer</option>
                            <option value="Industry Supervisor">Industry Supervisor</option>
                        </select>
                    </div>
                    <div class="form-actions2">
                        <button type="submit" name="add_assessor" class="button button-primary">Register
                            Assessor</button>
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
                            Import Assessors from CSV
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="importCsvForm" method="POST" action="<?php echo basename(__FILE__); ?>" enctype="multipart/form-data" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                        <div class="modal-body" style="flex: 1; overflow-y: auto;">

                            <?php if (!empty($import_message)): ?>
                                <div id="importMessageContainer"><?php echo $import_message; ?></div>
                            <?php endif; ?>

                            <p class="text-muted mb-3">
                                Upload a CSV file to import multiple assessors at once. The header must match the assessor table format exactly.
                                If you are using an Excel (.xlsx) file, convert it first:
                                <a href="https://cloudconvert.com/xlsx-to-csv" target="_blank" class="fw-semibold">Convert XLSX to CSV</a>
                            </p>

                            <!-- Download example -->
                            <div class="mb-3">
                                <a href="Resource/Add_Assessor_Example.csv" class="btn btn-outline-secondary btn-sm" download>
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
                                <code class="text-dark">assessor_id, full_name, email, password, department, academic_title, specialisation, max_students, assessor_type, available</code>
                                <div class="small text-muted mt-1">Optional values may be left blank.</div>
                            </div>

                            <!-- File upload -->
                            <div class="mb-3">
                                <label for="assessors_csv" class="form-label fw-semibold">Select CSV File <span class="text-danger">*</span></label>
                                <input type="file" id="assessors_csv" name="assessors_csv" class="form-control" accept=".csv,text/csv" required>
                            </div>

                            <!-- Skip existing checkbox -->
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="skip_existing_assessors" name="skip_existing_assessors" value="1">
                                <label class="form-check-label" for="skip_existing_assessors">
                                    Skip existing assessors and import the rest
                                    <span class="text-muted small d-block">Existing assessors will not be modified.</span>
                                </label>
                            </div>

                        </div>
                        <div class="modal-footer" style="flex-shrink: 0;">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="import_assessors_csv" class="btn btn-primary">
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

        <!-- Current Assessors Table -->
        <div class="content-card">
            <div class="card-header">
                <h2 class="page-title mb-0">Current Assessors</h2>
                <div class="assessor-table-actions">
                    <button type="submit" form="current-assessors-form" name="export_selected_assessors"
                        id="selected-assessor-export-btn" class="manage-bulk-export-btn"
                        onclick="return confirm('Do you want to export the selected data as CSV?');">
                        Export as CSV
                    </button>
                    <button type="submit" form="current-assessors-form" name="reset_password_selected_assessors"
                        id="selected-assessor-reset-btn" class="manage-bulk-reset-btn"
                        onclick="return confirm('Reset password for selected assessor(s) to their assessor ID?');">
                        Reset Password
                    </button>
                    <button type="submit" form="current-assessors-form" name="delete_selected_assessors"
                        id="selected-assessor-delete-btn" class="manage-bulk-delete-btn"
                        onclick="return confirm('Delete selected assessor(s)? This will also remove all their assessment records.');">
                        Delete Selected
                    </button>
                    <button type="button" id="assessor-filter-toggle-btn" class="filter-toggle-btn"
                        aria-expanded="false" aria-controls="assessor-filter-panel">
                        Filter
                    </button>
                </div>
            </div>

            <div id="assessor-filter-panel" class="filter-panel manage-filter-panel" hidden>
                <div class="filter-panel-inner">
                    <h3 class="filter-title">Filter Options</h3>
                    <div class="filter-mode-selector">
                        <label class="filter-mode-label">
                            <input type="radio" name="assessor-filter-match-mode" value="startsWith" checked> Starts
                            with
                        </label>
                        <label class="filter-mode-label">
                            <input type="radio" name="assessor-filter-match-mode" value="includes"> Includes
                        </label>
                    </div>

                    <div class="manage-filter-grid">
                        <div class="manage-filter-field">
                            <label for="filter-assessor-id">Assessor ID</label>
                            <input type="text" id="filter-assessor-id" placeholder="Search Assessor ID">
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-assessor-name">Name</label>
                            <input type="text" id="filter-assessor-name" placeholder="Search Name">
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-assessor-email">Email</label>
                            <input type="text" id="filter-assessor-email" placeholder="Search Email">
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-assessor-department">Department</label>
                            <input type="text" id="filter-assessor-department" placeholder="Search Department">
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-assessor-title">Title</label>
                            <input type="text" id="filter-assessor-title" placeholder="Search Title">
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-assessor-type">Type</label>
                            <select id="filter-assessor-type">
                                <option value="all">All</option>
                                <option value="lecturer">Lecturer</option>
                                <option value="industry_supervisor">Industry Supervisor</option>
                            </select>
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-assessor-available">Available</label>
                            <select id="filter-assessor-available">
                                <option value="all">All</option>
                                <option value="yes">Yes</option>
                                <option value="no">No</option>
                            </select>
                        </div>
                        <div class="manage-filter-field">
                            <label for="filter-assessor-import">Import</label>
                            <select id="filter-assessor-import">
                                <option value="all">All</option>
                                <option value="manual">manual</option>
                                <option value="csv">csv</option>
                            </select>
                        </div>
                        <div class="manage-filter-field" id="assessor-csv-file-search-field" hidden>
                            <label for="filter-assessor-csv-file-name">CSV File Name</label>
                            <select id="filter-assessor-csv-file-name">
                                <option value="all">All CSV Files</option>
                                <?php foreach ($assessor_csv_sources as $csv_source): ?>
                                    <option value="<?php echo htmlspecialchars($csv_source); ?>">
                                        <?php echo htmlspecialchars($csv_source); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="manage-filter-actions">
                        <button type="button" id="assessor-filter-reset-btn"
                            class="manage-filter-btn reset">Reset</button>
                        <button type="button" id="assessor-filter-apply-btn" class="manage-filter-btn">Apply</button>
                    </div>
                </div>
            </div>

            <form id="current-assessors-form" method="POST" action="<?php echo basename(__FILE__); ?>">
                <div class="table-scroll-container">
                    <table class="data-table" id="current-assessors-table">
                        <thead class="table-header">
                            <tr>
                                <th class="assessor-select-cell">
                                    <input type="checkbox" id="select-all-assessors" aria-label="Select all assessors">
                                </th>
                                <th>No.</th>
                                <th class="column-head col-head-assessor-id"><span class="column-header-label">Assessor
                                        ID</span><span class="column-visibility-btn" data-column-key="assessor-id"
                                        aria-pressed="false" aria-label="Toggle Assessor ID column" role="button"
                                        tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-assessor-name"><span
                                        class="column-header-label">Name</span><span class="column-visibility-btn"
                                        data-column-key="assessor-name" aria-pressed="false"
                                        aria-label="Toggle Name column" role="button" tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-assessor-email"><span
                                        class="column-header-label">Email</span><span class="column-visibility-btn"
                                        data-column-key="assessor-email" aria-pressed="false"
                                        aria-label="Toggle Email column" role="button" tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-assessor-department"><span
                                        class="column-header-label">Department</span><span class="column-visibility-btn"
                                        data-column-key="assessor-department" aria-pressed="false"
                                        aria-label="Toggle Department column" role="button" tabindex="0">&lt;&gt;</span>
                                </th>
                                <th class="column-head col-head-assessor-title"><span
                                        class="column-header-label">Title</span><span class="column-visibility-btn"
                                        data-column-key="assessor-title" aria-pressed="false"
                                        aria-label="Toggle Title column" role="button" tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-assessor-assigned-students"><span
                                        class="column-header-label">Assigned</span><span
                                        class="column-visibility-btn" data-column-key="assessor-assigned-students"
                                        aria-pressed="false" aria-label="Toggle Assigned Students column" role="button"
                                        tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-assessor-max-students"><span
                                        class="column-header-label">Max Students</span><span
                                        class="column-visibility-btn" data-column-key="assessor-max-students"
                                        aria-pressed="false" aria-label="Toggle Max Students column" role="button"
                                        tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-assessor-type"><span
                                        class="column-header-label">Role</span><span class="column-visibility-btn"
                                        data-column-key="assessor-type" aria-pressed="false"
                                        aria-label="Toggle Type column" role="button" tabindex="0">&lt;&gt;</span></th>
                                <th class="column-head col-head-assessor-import"><span
                                        class="column-header-label">Import</span><span class="column-visibility-btn"
                                        data-column-key="assessor-import" aria-pressed="false"
                                        aria-label="Toggle Import column" role="button" tabindex="0">&lt;&gt;</span>
                                </th>
                                <th class="column-head col-head-assessor-available"><span
                                        class="column-header-label">Available</span><span class="column-visibility-btn"
                                        data-column-key="assessor-available" aria-pressed="false"
                                        aria-label="Toggle Available column" role="button" tabindex="0">&lt;&gt;</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="current-assessors-body">
                            <?php
                            $display_index = 1;
                            $result = $conn->query("SELECT u.assessor_id, u.full_name, u.email, ap.department, ap.academic_title, ap.max_students, ap.available, ap.assessor_type, ap.import_from_csv, ap.import_file_name,
                            CASE
                                WHEN ap.assessor_type = 'Lecturer' THEN COALESCE(lecturer_assignments.assigned_students, 0)
                                WHEN ap.assessor_type = 'Industry Supervisor' THEN COALESCE(supervisor_assignments.assigned_students, 0)
                                ELSE 0
                            END AS assigned_students
                        FROM users u
                        LEFT JOIN assessor_profiles ap ON u.assessor_id = ap.assessor_id
                        LEFT JOIN (
                            SELECT lecturer_id AS assessor_id, COUNT(DISTINCT student_id) AS assigned_students
                            FROM internships
                            WHERE lecturer_id IS NOT NULL AND lecturer_id <> ''
                            GROUP BY lecturer_id
                        ) lecturer_assignments ON lecturer_assignments.assessor_id = u.assessor_id
                        LEFT JOIN (
                            SELECT supervisor_id AS assessor_id, COUNT(DISTINCT student_id) AS assigned_students
                            FROM internships
                            WHERE supervisor_id IS NOT NULL AND supervisor_id <> ''
                            GROUP BY supervisor_id
                        ) supervisor_assignments ON supervisor_assignments.assessor_id = u.assessor_id
                        WHERE u.role = 'assessor'
                        ORDER BY COALESCE(ap.available, 0) DESC, u.assessor_id ASC");

                            while ($row = $result->fetch_assoc()):
                                ?>
                                <tr data-import-type="<?php echo !empty($row['import_from_csv']) ? 'csv' : 'manual'; ?>"
                                    data-import-source="<?php echo htmlspecialchars($row['import_file_name'] ?? 'manual'); ?>">
                                    <td class="assessor-select-cell"><input type="checkbox" class="assessor-select-checkbox"
                                            name="selected_assessors[]"
                                            value="<?php echo htmlspecialchars($row['assessor_id'], ENT_QUOTES); ?>"
                                            aria-label="Select assessor <?php echo htmlspecialchars($row['assessor_id']); ?>">
                                    </td>
                                    <td class="assessor-row-number"><strong><?php echo $display_index; ?></strong></td>
                                    <td class="col-assessor-id"><?php echo htmlspecialchars($row['assessor_id']); ?></td>
                                    <td class="col-assessor-name"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td class="col-assessor-email"><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td class="col-assessor-department">
                                        <?php echo htmlspecialchars($row['department'] ?? '—'); ?></td>
                                    <td class="col-assessor-title">
                                        <?php echo htmlspecialchars($row['academic_title'] ?? '—'); ?></td>
                                    <td class="col-assessor-assigned-students">
                                        <?php echo htmlspecialchars($row['assigned_students'] ?? 0); ?></td>
                                    <td class="col-assessor-max-students">
                                        <?php echo htmlspecialchars($row['max_students'] ?? '—'); ?></td>
                                    <td class="col-assessor-type">
                                        <span
                                            class="<?php echo ($row['assessor_type'] == 'Lecturer') ? 'badge-primary' : 'badge-info'; ?>">
                                            <?php echo htmlspecialchars($row['assessor_type']); ?>
                                        </span>
                                    </td>
                                    <td class="col-assessor-import">
                                        <?php echo htmlspecialchars(!empty($row['import_file_name']) ? $row['import_file_name'] : 'manual'); ?>
                                    </td>
                                    <td class="col-assessor-available">
                                        <?php if ($row['available'] ?? false): ?>
                                            <span class="badge-success">Yes</span>
                                        <?php else: ?>
                                            <span class="badge-secondary">No</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php $display_index++; ?>
                            <?php endwhile; ?>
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
            var addAssessorFoldBtn = document.getElementById('add-assessor-fold-btn');
            var addAssessorPanel = document.getElementById('add-assessor-panel');
            var assessorFilterToggleBtn = document.getElementById('assessor-filter-toggle-btn');
            var assessorFilterPanel = document.getElementById('assessor-filter-panel');
            var assessorFilterApplyBtn = document.getElementById('assessor-filter-apply-btn');
            var assessorFilterResetBtn = document.getElementById('assessor-filter-reset-btn');
            var assessorsTableBody = document.getElementById('current-assessors-body');
            var assessorsTable = document.getElementById('current-assessors-table');
            var assessorColumnVisibilityButtons = document.querySelectorAll('.column-visibility-btn');
            var selectedAssessorDeleteBtn = document.getElementById('selected-assessor-delete-btn');
            var selectedAssessorExportBtn = document.getElementById('selected-assessor-export-btn');
            var selectedAssessorResetBtn = document.getElementById('selected-assessor-reset-btn');
            var selectAllAssessors = document.getElementById('select-all-assessors');
            var assessorImportSelect = document.getElementById('filter-assessor-import');
            var assessorCsvFileSearchField = document.getElementById('assessor-csv-file-search-field');
            var assessorCsvFileNameSelect = document.getElementById('filter-assessor-csv-file-name');

            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2 && assessorCsvFileNameSelect) {
                window.jQuery(assessorCsvFileNameSelect).select2({
                    width: '100%'
                });
            }

            // Reset form when modal is closed
            var importModalEl = document.getElementById('importCsvModal');
            if (importModalEl) {
                importModalEl.addEventListener('hidden.bs.modal', function () {
                    var importForm = document.getElementById('importCsvForm');
                    if (importForm) importForm.reset();
                });
            }

            if (addAssessorFoldBtn && addAssessorPanel) {
                addAssessorFoldBtn.addEventListener('click', function () {
                    var isExpanded = addAssessorFoldBtn.getAttribute('aria-expanded') === 'true';
                    addAssessorPanel.hidden = isExpanded;
                    addAssessorFoldBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
                    addAssessorFoldBtn.textContent = isExpanded ? 'v' : '^';
                });
            }

            function getAssessorMatchMode() {
                var checked = document.querySelector('input[name="assessor-filter-match-mode"]:checked');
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

            function toggleAssessorCsvSearchField() {
                if (!assessorImportSelect || !assessorCsvFileSearchField) {
                    return;
                }

                assessorCsvFileSearchField.hidden = assessorImportSelect.value !== 'csv';
            }

            function applyAssessorTableFilter() {
                if (!assessorsTableBody) {
                    return;
                }

                var matchMode = getAssessorMatchMode();
                var idFilter = document.getElementById('filter-assessor-id').value;
                var nameFilter = document.getElementById('filter-assessor-name').value;
                var emailFilter = document.getElementById('filter-assessor-email').value;
                var departmentFilter = document.getElementById('filter-assessor-department').value;
                var titleFilter = document.getElementById('filter-assessor-title').value;
                var typeFilter = document.getElementById('filter-assessor-type').value;
                var importFilter = document.getElementById('filter-assessor-import').value;
                var csvFileNameFilter = document.getElementById('filter-assessor-csv-file-name').value;
                var availableFilter = document.getElementById('filter-assessor-available').value;

                var rows = assessorsTableBody.querySelectorAll('tr');
                rows.forEach(function (row) {
                    var cells = row.querySelectorAll('td');
                    if (cells.length < 12) {
                        return;
                    }

                    var idValue = cells[2].textContent;
                    var nameValue = cells[3].textContent;
                    var emailValue = cells[4].textContent;
                    var departmentValue = cells[5].textContent;
                    var titleValue = cells[6].textContent;
                    var typeValue = normalizeText(cells[9].textContent);
                    var importValue = normalizeText(cells[10].textContent);
                    var availableValue = normalizeText(cells[11].textContent);
                    var importSourceValue = normalizeText(row.getAttribute('data-import-source'));

                    var textPass =
                        textMatches(idValue, idFilter, matchMode) &&
                        textMatches(nameValue, nameFilter, matchMode) &&
                        textMatches(emailValue, emailFilter, matchMode) &&
                        textMatches(departmentValue, departmentFilter, matchMode) &&
                        textMatches(titleValue, titleFilter, matchMode);

                    var typePass = true;
                    if (typeFilter === 'lecturer') {
                        typePass = typeValue === 'lecturer';
                    } else if (typeFilter === 'industry_supervisor') {
                        typePass = typeValue.indexOf('supervisor') !== -1;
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

                    var availablePass = true;
                    if (availableFilter === 'yes') {
                        availablePass = availableValue === 'yes';
                    } else if (availableFilter === 'no') {
                        availablePass = availableValue === 'no';
                    }

                    var isVisible = textPass && typePass && importPass && availablePass;
                    row.style.display = isVisible ? '' : 'none';

                    if (!isVisible) {
                        var rowCheckbox = row.querySelector('.assessor-select-checkbox');
                        if (rowCheckbox) {
                            rowCheckbox.checked = false;
                        }
                    }
                });

                renumberVisibleAssessorRows();
                refreshSelectionState();
            }

            function renumberVisibleAssessorRows() {
                if (!assessorsTableBody) {
                    return;
                }

                var rows = assessorsTableBody.querySelectorAll('tr');
                var counter = 1;

                rows.forEach(function (row) {
                    if (row.style.display === 'none') {
                        return;
                    }

                    var numberCell = row.querySelector('.assessor-row-number');
                    if (!numberCell) {
                        return;
                    }

                    numberCell.innerHTML = '<strong>' + counter + '</strong>';
                    counter++;
                });
            }

            function getVisibleRowCheckboxes() {
                if (!assessorsTableBody) {
                    return [];
                }

                var allCheckboxes = assessorsTableBody.querySelectorAll('.assessor-select-checkbox');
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
                var visibleCheckboxes = getVisibleRowCheckboxes();
                var checkedCount = 0;

                visibleCheckboxes.forEach(function (checkbox) {
                    if (checkbox.checked) {
                        checkedCount++;
                    }
                });

                if (selectedAssessorDeleteBtn) {
                    selectedAssessorDeleteBtn.style.display = checkedCount > 0 ? 'inline-flex' : 'none';
                }

                if (selectedAssessorExportBtn) {
                    selectedAssessorExportBtn.style.display = checkedCount > 0 ? 'inline-flex' : 'none';
                }

                if (selectedAssessorResetBtn) {
                    selectedAssessorResetBtn.style.display = checkedCount > 0 ? 'inline-flex' : 'none';
                }

                if (selectAllAssessors) {
                    if (visibleCheckboxes.length === 0) {
                        selectAllAssessors.checked = false;
                        selectAllAssessors.indeterminate = false;
                    } else if (checkedCount === 0) {
                        selectAllAssessors.checked = false;
                        selectAllAssessors.indeterminate = false;
                    } else if (checkedCount === visibleCheckboxes.length) {
                        selectAllAssessors.checked = true;
                        selectAllAssessors.indeterminate = false;
                    } else {
                        selectAllAssessors.checked = false;
                        selectAllAssessors.indeterminate = true;
                    }
                }
            }

            function resetAssessorTableFilter() {
                document.getElementById('filter-assessor-id').value = '';
                document.getElementById('filter-assessor-name').value = '';
                document.getElementById('filter-assessor-email').value = '';
                document.getElementById('filter-assessor-department').value = '';
                document.getElementById('filter-assessor-title').value = '';
                document.getElementById('filter-assessor-type').value = 'all';
                document.getElementById('filter-assessor-import').value = 'all';
                document.getElementById('filter-assessor-csv-file-name').value = 'all';
                if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                    window.jQuery('#filter-assessor-csv-file-name').trigger('change.select2');
                }
                document.getElementById('filter-assessor-available').value = 'all';

                var startsWith = document.querySelector('input[name="assessor-filter-match-mode"][value="startsWith"]');
                if (startsWith) {
                    startsWith.checked = true;
                }

                toggleAssessorCsvSearchField();
                applyAssessorTableFilter();
            }

            function updateColumnButtonState(button, isHidden) {
                if (!button) {
                    return;
                }

                button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            }

            if (assessorsTable && assessorColumnVisibilityButtons.length > 0) {
                assessorColumnVisibilityButtons.forEach(function (button) {
                    function toggleColumn() {
                        var columnKey = button.getAttribute('data-column-key');
                        if (!columnKey) {
                            return;
                        }

                        var tableClassName = 'col-hidden-' + columnKey;
                        var isHidden = assessorsTable.classList.toggle(tableClassName);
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

            if (assessorFilterToggleBtn && assessorFilterPanel) {
                assessorFilterToggleBtn.addEventListener('click', function () {
                    var isHidden = assessorFilterPanel.hidden;
                    assessorFilterPanel.hidden = !isHidden;
                    assessorFilterToggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                });
            }

            if (assessorFilterApplyBtn) {
                assessorFilterApplyBtn.addEventListener('click', applyAssessorTableFilter);
            }

            if (assessorFilterResetBtn) {
                assessorFilterResetBtn.addEventListener('click', resetAssessorTableFilter);
            }

            if (assessorImportSelect) {
                assessorImportSelect.addEventListener('change', function () {
                    toggleAssessorCsvSearchField();
                    applyAssessorTableFilter();
                });
            }

            if (assessorCsvFileNameSelect) {
                assessorCsvFileNameSelect.addEventListener('change', applyAssessorTableFilter);
            }

            if (assessorsTableBody) {
                assessorsTableBody.addEventListener('change', function (event) {
                    if (event.target && event.target.classList.contains('assessor-select-checkbox')) {
                        refreshSelectionState();
                    }
                });
            }

            if (selectAllAssessors) {
                selectAllAssessors.addEventListener('change', function () {
                    var checked = selectAllAssessors.checked;
                    var visibleCheckboxes = getVisibleRowCheckboxes();

                    visibleCheckboxes.forEach(function (checkbox) {
                        checkbox.checked = checked;
                    });

                    refreshSelectionState();
                });
            }

            toggleAssessorCsvSearchField();
            renumberVisibleAssessorRows();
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
