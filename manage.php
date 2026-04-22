<?php
session_start();
include 'config.php'; 

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

$message = ""; 
$import_message = "";
$open_import_modal = false;

// Logic to ADD Student
if (isset($_POST['add_student'])) {
    // Map form inputs to variables 
    $uid   = mysqli_real_escape_string($conn, $_POST['user_id']);
    $name  = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $prog_id = mysqli_real_escape_string($conn, $_POST['programme_id']);
    $year  = mysqli_real_escape_string($conn, $_POST['current_year']);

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
        $import_file_name = trim((string)pathinfo($csv_file['name'], PATHINFO_FILENAME));

        if ($import_file_name === '') {
            $import_file_name = 'csv_import';
        }

        if ($extension !== 'csv') {
            $import_message = "<div class='alert alert-danger mb-3'>Invalid file type. Please upload a .csv file.</div>";
        } elseif ((int)$csv_file['size'] <= 0) {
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
                $valid_programmes[(string)$programme_row['programme_id']] = true;
            }

            $seen_student_ids = [];
            $seen_emails = [];
            $row_number = 1;

            // First pass: validate all rows only.
            while (($row = fgetcsv($handle)) !== false) {
                $row_number++;

                // Normalize cells by trimming whitespace.
                $row = array_map(function ($value) {
                    return trim((string)$value);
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
                    if ($current_year_int === false || (int)$current_year_int <= 0) {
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
                    'current_year' => (int)$current_year_raw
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
            $student_id = trim((string)$student_id);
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
            $export_query = "SELECT student_id, email, student_name, programme_id, current_year, import_from_csv, import_file_name
                FROM students
                WHERE student_id IN ({$in_clause})
                ORDER BY student_id ASC";

            $export_result = mysqli_query($conn, $export_query);

            if (!$export_result) {
                $message = "<div class='alert alert-danger'>Database Error: Unable to export selected students.</div>";
            } else {
                $filename = 'selected_students_' . date('Ymd_His') . '.csv';

                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $filename . '"');

                $output = fopen('php://output', 'w');

                fputcsv($output, ['student_id', 'email', 'student_name', 'programme_id', 'current_year', 'import_from_csv', 'import_file_name']);

                while ($row = mysqli_fetch_assoc($export_result)) {
                    fputcsv($output, [
                        $row['student_id'],
                        $row['email'],
                        $row['student_name'],
                        $row['programme_id'],
                        $row['current_year'],
                        $row['import_from_csv'],
                        $row['import_file_name']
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

        if (!$delete_stmt) {
            $message = "<div class='alert alert-danger'>Database Error: Unable to prepare bulk delete.</div>";
        } else {
            $deleted_count = 0;
            mysqli_begin_transaction($conn);
            try {
                foreach ($selected_students as $student_id) {
                    $student_id = trim((string)$student_id);
                    if ($student_id === '') {
                        continue;
                    }

                    $delete_stmt->bind_param('s', $student_id);
                    if (!$delete_stmt->execute()) {
                        throw new Exception($delete_stmt->error);
                    }

                    if ($delete_stmt->affected_rows > 0) {
                        $deleted_count++;
                    }
                }

                mysqli_commit($conn);
                $message = "<div class='alert alert-success'>{$deleted_count} selected student(s) deleted successfully.</div>";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = "<div class='alert alert-danger'>Bulk delete failed: " . htmlspecialchars($e->getMessage()) . "</div>";
            }

            $delete_stmt->close();
        }
    }
}

// Logic to DELETE a Student
if (isset($_GET['delete_student'])) {
    $student_id = mysqli_real_escape_string($conn, $_GET['delete_student']);
    // Delete from 'students' table 
    $sql = "DELETE FROM students WHERE student_id='$student_id'";
    
    if (mysqli_query($conn, $sql)) {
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
    <style>
        .manage-page-container {
            max-width: 80%;
            margin: 0 auto;
        }

        .manage-page-container .results-header-row {
            width: 100%;
            margin: 12px 0;
        }

        .manage-filter-panel {
            width: 100%;
            margin: 0 0 12px;
        }

        .manage-filter-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .manage-filter-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .manage-filter-field label {
            font-size: 13px;
            font-weight: 600;
            color: #16335c;
        }

        .manage-filter-field input,
        .manage-filter-field select {
            border: 1px solid #b7c8e2;
            border-radius: 6px;
            padding: 7px 10px;
            font-size: 14px;
            background-color: #ffffff;
        }

        .manage-filter-actions {
            margin-top: 12px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .manage-filter-btn {
            border: 1px solid #004285;
            background-color: #004285;
            color: #ffffff;
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .manage-filter-btn.reset {
            background-color: #ffffff;
            color: #004285;
        }

        .manage-filter-btn:hover {
            background-color: #0c5bad;
            border-color: #0c5bad;
            color: #ffffff;
        }

        .manage-filter-btn.reset:hover {
            background-color: #eef4ff;
            border-color: #0c5bad;
            color: #004285;
        }

        .section-fold-btn {
            border: 1px solid #004285;
            background-color: #ffffff;
            color: #004285;
            border-radius: 6px;
            width: 36px;
            height: 36px;
            line-height: 1;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
        }

        .section-fold-btn:hover {
            background-color: #eef4ff;
            border-color: #0c5bad;
            color: #0c5bad;
        }

        .csv-sample {
            margin-bottom: 12px;
        }

        .student-table-actions {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-left: auto;
        }

        .manage-bulk-delete-btn {
            display: none;
            border: 1px solid #dc3545;
            background-color: #dc3545;
            color: #ffffff;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .manage-bulk-delete-btn:hover {
            background-color: #c82333;
            border-color: #c82333;
        }

        .manage-bulk-export-btn {
            display: none;
            border: 1px solid #0d6efd;
            background-color: #ffffff;
            color: #0d6efd;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .manage-bulk-export-btn:hover {
            background-color: #edf4ff;
            border-color: #0b5ed7;
            color: #0b5ed7;
        }

        .student-select-cell {
            width: 64px;
            text-align: center;
        }

        .student-select-checkbox,
        #select-all-students {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: #0d6efd;
            vertical-align: middle;
        }

        .student-select-checkbox:focus,
        #select-all-students:focus {
            outline: 2px solid #7db3ff;
            outline-offset: 2px;
        }

        .column-visibility-btn {
            margin-left: 6px;
            color: #6d87aa;
            background: transparent;
            border: 0;
            padding: 0;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            line-height: 1.1;
            user-select: none;
        }

        .column-visibility-btn:hover {
            color: #1b4f90;
        }

        .column-visibility-btn[aria-pressed='true'] {
            color: #ffffff;
            text-shadow: 0 0 8px rgba(255, 255, 255, 0.35);
        }

        .column-head {
            white-space: nowrap;
        }

        .column-header-label {
            vertical-align: middle;
        }

        .data-table.col-hidden-student-id th.col-head-student-id,
        .data-table.col-hidden-student-name th.col-head-student-name,
        .data-table.col-hidden-student-email th.col-head-student-email,
        .data-table.col-hidden-programme-id th.col-head-programme-id,
        .data-table.col-hidden-year th.col-head-year,
        .data-table.col-hidden-import th.col-head-import,
        .data-table.col-hidden-status th.col-head-status {
            width: 34px;
            min-width: 34px;
            max-width: 34px;
            padding-left: 4px;
            padding-right: 4px;
            text-align: center;
        }

        .data-table.col-hidden-student-id th.col-head-student-id .column-header-label,
        .data-table.col-hidden-student-name th.col-head-student-name .column-header-label,
        .data-table.col-hidden-student-email th.col-head-student-email .column-header-label,
        .data-table.col-hidden-programme-id th.col-head-programme-id .column-header-label,
        .data-table.col-hidden-year th.col-head-year .column-header-label,
        .data-table.col-hidden-import th.col-head-import .column-header-label,
        .data-table.col-hidden-status th.col-head-status .column-header-label {
            display: none;
        }

        .data-table.col-hidden-student-id td.col-student-id,
        .data-table.col-hidden-student-name td.col-student-name,
        .data-table.col-hidden-student-email td.col-student-email,
        .data-table.col-hidden-programme-id td.col-programme-id,
        .data-table.col-hidden-year td.col-year,
        .data-table.col-hidden-import td.col-import,
        .data-table.col-hidden-status td.col-status {
            font-size: 0;
            color: transparent;
            min-width: 0;
            max-width: 1px;
            width: 1px;
            overflow: hidden;
            white-space: nowrap;
            padding-left: 0;
            padding-right: 0;
        }

        .data-table.col-hidden-student-id td.col-student-id *,
        .data-table.col-hidden-student-name td.col-student-name *,
        .data-table.col-hidden-student-email td.col-student-email *,
        .data-table.col-hidden-programme-id td.col-programme-id *,
        .data-table.col-hidden-year td.col-year *,
        .data-table.col-hidden-import td.col-import *,
        .data-table.col-hidden-status td.col-status * {
            visibility: hidden;
        }

        .badge-status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-not-assigned {
            background-color: #6c757d;
            color: white;
        }
        
        .badge-assigned {
            background-color: #ffc107;
            color: #212529;
        }

        .badge-partially-graded {
            background-color: #0dcaf0;
            color: #083344;
        }
        
        .badge-graded {
            background-color: #28a745;
            color: white;
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-container .select2-selection--single {
            min-height: 52px;
            border: 1px solid #c7d4e8;
            border-radius: 10px;
            background: #f9fbff;
            display: flex;
            align-items: center;
            padding: 0.85rem 1rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            padding-left: 0;
            padding-right: 1.5rem;
            color: #1d2e4d;
            font-size: 0.98rem;
            line-height: 1.2;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 100%;
            right: 10px;
            top: 0;
        }

        .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .select2-dropdown {
            border-color: #c7d4e8;
        }

        /* Keep CSV filter Select2 visually identical to other filter selects. */
        #csv-file-search-field .select2-container {
            width: 100% !important;
        }

        #csv-file-search-field .select2-container--default .select2-selection--single {
            border: 1px solid #b7c8e2;
            border-radius: 6px;
            background-color: #ffffff;
            min-height: 0;
            height: auto;
            padding: 7px 10px;
            display: block;
        }

        #csv-file-search-field .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #1d2e4d;
            font-size: 14px;
            line-height: 1.2;
            padding-left: 0;
            padding-right: 20px;
        }

        #csv-file-search-field .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 100%;
            right: 10px;
            top: 0;
        }

        #csv-file-search-field .select2-container--default.select2-container--focus .select2-selection--single,
        #csv-file-search-field .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #b7c8e2;
            box-shadow: none;
        }

        #csv-file-search-field .select2-dropdown {
            border: 1px solid #b7c8e2;
            border-radius: 6px;
        }

        #csv-file-search-field .select2-search--dropdown .select2-search__field {
            border: 1px solid #b7c8e2;
            border-radius: 6px;
            padding: 7px 10px;
            min-height: 0;
            font-size: 14px;
            line-height: 1.2;
        }

        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(20, 36, 62, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1200;
            padding: 16px;
        }

        .modal-overlay.open {
            display: flex;
        }

        .modal-dialog {
            width: min(720px, 95vw);
        }

        .modal-content {
            background: #ffffff;
            border-radius: 10px;
            border: 1px solid #cfdcf0;
            overflow: hidden;
            max-height: min(90vh, 1100px);
            display: flex;
            flex-direction: column;
        }

        .modal-header,
        .modal-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border-bottom: 1px solid #e3ecfa;
        }

        .modal-footer {
            border-bottom: 0;
            border-top: 1px solid #e3ecfa;
            justify-content: flex-end;
            gap: 8px;
        }

        .modal-title {
            margin: 0;
            color: #12345c;
        }

        .modal-close-button {
            border: 0;
            background: transparent;
            font-size: 24px;
            line-height: 1;
            color: #45648d;
            cursor: pointer;
        }

        .modal-body {
            padding: 16px;
            overflow-y: auto;
            min-height: 0;
        }

        .import-message-container .alert {
            max-height: min(25vh, 220px);
            overflow-y: auto;
            overflow-x: auto;
            word-break: break-word;
        }

        .import-message-container .alert ul {
            margin-bottom: 0;
        }

        .import-message-container .alert::-webkit-scrollbar {
            width: 10px;
        }

        .import-message-container .alert::-webkit-scrollbar-track {
            background: #f0f4fa;
            border-radius: 8px;
        }

        .import-message-container .alert::-webkit-scrollbar-thumb {
            background: #8ea5c5;
            border-radius: 8px;
            border: 2px solid #f0f4fa;
        }

        .import-message-container .alert {
            scrollbar-width: thin;
            scrollbar-color: #8ea5c5 #f0f4fa;
        }

        @media (max-width: 992px) {
            .manage-filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .manage-filter-grid {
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

<div class="page-container manage-page-container">
    <?php echo $message; ?>

    <div class="results-header-row">
        <a href="admin_dashboard.php" class="header-action-btn back-link-btn">Back</a>
        <h2 class="page-title">Add New Student</h2>
        <div class="header-action-spacer" aria-hidden="true"></div>
    </div>

    <div class="content-card">
        <div class="card-header">
            <button type="button" id="add-student-fold-btn" class="section-fold-btn" aria-expanded="true" aria-controls="add-student-panel" title="Fold/Unfold Add New Student">
                ^
            </button>
            <button type="button" class="button button-outline-primary ms-auto" onclick="openImportModal()">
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
                    while($p_row = mysqli_fetch_assoc($p_res)) {
                        $programme_id = htmlspecialchars((string)$p_row['programme_id'], ENT_QUOTES);
                        $programme_name = htmlspecialchars((string)$p_row['programme_name']);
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

    <div class="modal-overlay" id="importCsvModal" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Import Students from CSV</h5>
                    <button type="button" class="modal-close-button" onclick="closeImportModal()" aria-label="Close">&times;</button>
                </div>
                <form id="importCsvForm" method="POST" action="manage.php" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div id="importMessageContainer" class="import-message-container"><?php echo $import_message; ?></div>

                        <p>
                            Upload a CSV file to import multiple students at once. The header must
                            match the students table format exactly. Download the example CSV file
                            below. If you are using an Excel(.xlsx) file, here is a link for you to convert:
                            <a href="https://cloudconvert.com/xlsx-to-csv" target="_blank">Convert XLSX to CSV</a>
                        </p>

                        <div class="file-group">
                            <a href="Resource/Add_Student_Example.csv" class="button button-outline-secondary button-sm" download>
                                Download Example File
                            </a>
                        </div>

                        <div class="file-group">
                            <input type="file" id="students_csv" name="students_csv" class="form-input" accept=".csv,text/csv" required>
                        </div>

                        <div class="checkbox-group">
                            <label class="checkbox-label" for="skip_existing_students">
                                <input type="checkbox" id="skip_existing_students" name="skip_existing_students" value="1">
                                Skip existing students and import the rest (existing students will not be modified)
                            </label>
                        </div>

                        <div class="csv-sample">
                            <div class="csv-sample-title">Required Header (OPTIONAL VALUE CAN BE BLANK)</div>
                            <code>student_id,email,student_name,programme_id,current_year</code>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="button button-secondary" onclick="closeImportModal()">Cancel</button>
                        <button type="submit" name="import_students_csv" class="button button-primary">Upload & Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="content-card">
        <div class="card-header">
            <h2 class="page-title mb-0">Registered Students</h2>
            <div class="student-table-actions">
                <button type="submit" form="registered-students-form" name="export_selected_students" id="selected-export-btn" class="manage-bulk-export-btn" onclick="return confirm('Do you want to export the selected data as CSV? The file will contain the original values stored in the database.');">
                    Export as CSV
                </button>
                <button type="submit" form="registered-students-form" name="delete_selected_students" id="selected-delete-btn" class="manage-bulk-delete-btn" onclick="return confirm('Delete selected student(s)? This will also remove their internship assignments and assessments.');">
                    Delete Selected
                </button>
                <button type="button" id="student-filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false" aria-controls="student-filter-panel">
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
                            <option value="manual">manual</option>
                            <option value="csv">csv</option>
                        </select>
                    </div>
                    <div class="manage-filter-field" id="csv-file-search-field" hidden>
                        <label for="filter-csv-file-name">CSV File Name</label>
                        <select id="filter-csv-file-name">
                            <option value="all">All CSV Files</option>
                            <?php foreach ($student_csv_sources as $csv_source): ?>
                                <option value="<?php echo htmlspecialchars($csv_source); ?>"><?php echo htmlspecialchars($csv_source); ?></option>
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
                    <button type="button" id="student-filter-reset-btn" class="manage-filter-btn reset">Reset</button>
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
                            <th class="column-head col-head-student-id"><span class="column-header-label">Student ID</span><span class="column-visibility-btn" data-column-key="student-id" aria-pressed="false" aria-label="Toggle Student ID column" role="button" tabindex="0">&lt;&gt;</span></th>
                            <th class="column-head col-head-student-name"><span class="column-header-label">Name</span><span class="column-visibility-btn" data-column-key="student-name" aria-pressed="false" aria-label="Toggle Name column" role="button" tabindex="0">&lt;&gt;</span></th>
                            <th class="column-head col-head-student-email"><span class="column-header-label">Email</span><span class="column-visibility-btn" data-column-key="student-email" aria-pressed="false" aria-label="Toggle Email column" role="button" tabindex="0">&lt;&gt;</span></th>
                            <th class="column-head col-head-programme-id"><span class="column-header-label">Programme ID</span><span class="column-visibility-btn" data-column-key="programme-id" aria-pressed="false" aria-label="Toggle Programme ID column" role="button" tabindex="0">&lt;&gt;</span></th>
                            <th class="column-head col-head-year"><span class="column-header-label">Year</span><span class="column-visibility-btn" data-column-key="year" aria-pressed="false" aria-label="Toggle Year column" role="button" tabindex="0">&lt;&gt;</span></th>
                            <th class="column-head col-head-import"><span class="column-header-label">Import</span><span class="column-visibility-btn" data-column-key="import" aria-pressed="false" aria-label="Toggle Import column" role="button" tabindex="0">&lt;&gt;</span></th>
                            <th class="column-head col-head-status"><span class="column-header-label">Status</span><span class="column-visibility-btn" data-column-key="status" aria-pressed="false" aria-label="Toggle Status column" role="button" tabindex="0">&lt;&gt;</span></th>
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
                            GROUP BY internship_id
                        ) ag ON i.internship_id = ag.internship_id
                        ORDER BY s.student_id ASC";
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

    var modalOverlay = document.getElementById('importCsvModal');
    var importForm = document.getElementById('importCsvForm');
    var messageContainer = document.getElementById('importMessageContainer');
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

    if (!modalOverlay) {
        return;
    }

    modalOverlay.addEventListener('click', function (event) {
        if (event.target === modalOverlay) {
            closeImportModal();
        }
    });

    window.openImportModal = function () {
        modalOverlay.classList.add('open');
        modalOverlay.setAttribute('aria-hidden', 'false');
    };

    window.closeImportModal = function () {
        modalOverlay.classList.remove('open');
        modalOverlay.setAttribute('aria-hidden', 'true');
        if (importForm) {
            importForm.reset();
        }
        if (messageContainer) {
            messageContainer.innerHTML = '';
        }
    };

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
    if (typeof openImportModal === 'function') {
        openImportModal();
    }
});
</script>
<?php endif; ?>

</body>
</html>