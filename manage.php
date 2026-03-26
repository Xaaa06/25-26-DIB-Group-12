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
    // Note: Your 'students' table does not have a 'password' column 
    $prog_id = mysqli_real_escape_string($conn, $_POST['programme_id']);
    $year  = mysqli_real_escape_string($conn, $_POST['current_year']);

    // Check if Student ID already exists in the 'students' table 
    $check = mysqli_query($conn, "SELECT * FROM students WHERE student_id = '$uid'");
    
    if (mysqli_num_rows($check) > 0) {
        $message = "<div class='alert alert-danger'>Error: Student ID $uid already exists!</div>";
    } else {
        // Insert into the correct table 'students' with correct columns 
        $sql = "INSERT INTO students (student_id, email, student_name, programme_id, current_year) 
                VALUES ('$uid', '$email', '$name', '$prog_id', '$year')";
        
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
                    "INSERT INTO students (student_id, email, student_name, programme_id, current_year) VALUES (?, ?, ?, ?, ?)"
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

                            $insert_stmt->bind_param('ssssi', $student_id, $email, $student_name, $programme_id, $current_year);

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
    <link rel="stylesheet" href="style.css">
</head>
<body class="background">

<nav class="navbar navbar-expand-md navbar-dark main-navbar">
    <div class="container-fluid">
        <a class="navbar-brand navbar-home" href="main.php">
            Home
        </a>

        <div class="collapse navbar-collapse" id="navbar">
            <ul class="navbar-nav ms-auto mt-2">
                <li class="nav-item">
                    <a class="nav-link navbar-logout" href="logout.php">
                        Log Out
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <?php echo $message; ?>

    <div class="card p-4 shadow-sm mb-5">
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <h2 class="mb-0">Add New Student</h2>
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#importCsvModal">
                Import CSV
            </button>
        </div>
        <form method="POST" action="manage.php" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Student ID</label>
                <input type="text" name="user_id" class="form-control" placeholder="e.g. 20676720" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Programme</label>
                <select name="programme_id" class="form-select" required>
                    <option value="">-- Select Programme --</option>
                    <?php
                    // Fetch valid programme IDs from the 'programmes' table [cite: 112]
                    $p_res = mysqli_query($conn, "SELECT * FROM programmes ORDER BY programme_name ASC");
                    while($p_row = mysqli_fetch_assoc($p_res)) {
                        echo "<option value='{$p_row['programme_id']}'>{$p_row['programme_name']}</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Current Year</label>
                <input type="number" name="current_year" class="form-control" min="1" max="5" value="1" required>
            </div>
            <div class="col-12 text-end">
                <button type="submit" name="add_student" class="btn btn-primary px-5">Register Student</button>
            </div>
        </form>
    </div>

    <div class="modal fade" id="importCsvModal" tabindex="-1" aria-labelledby="importCsvModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importCsvModalLabel">Import Students from CSV</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="importCsvForm" method="POST" action="manage.php" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div id="importMessageContainer"><?php echo $import_message; ?></div>

                        <p>
                            Upload a CSV file to import multiple students at once. The header must
                            match the students table format exactly. Download the example Excel file
                            below. If needed, convert your Excel file to CSV here:
                            <a href="https://cloudconvert.com/xlsx-to-csv" target="_blank">Convert XLSX to CSV</a>
                        </p>

                        <div class="mb-2">
                            <a href="Resource/Add_Student_Example.xlsx" class="btn btn-outline-secondary btn-sm" download>
                                Download Example File
                            </a>
                        </div>

                        <div class="mb-3">
                            <input type="file" id="students_csv" name="students_csv" class="form-control" accept=".csv,text/csv" required>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="1" id="skip_existing_students" name="skip_existing_students">
                            <label class="form-check-label" for="skip_existing_students">
                                Skip existing students and import the rest (existing students will not be modified)
                            </label>
                        </div>

                        <div class="csv-sample">
                            <div class="csv-sample-title">Required Header</div>
                            <code>student_id,email,student_name,programme_id,current_year</code>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="import_students_csv" class="btn btn-primary">Upload & Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="card p-4 shadow-sm">
        <h2 class="mb-4">Registered Students</h2>
        <table class="table table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Programme</th>
                    <th>Year</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // JOIN with 'programmes' to show the name instead of just the ID [cite: 112]
                $query = "SELECT s.*, p.programme_name 
                          FROM students s 
                          JOIN programmes p ON s.programme_id = p.programme_id 
                          ORDER BY s.student_id ASC";
                $result = mysqli_query($conn, $query);
                
                while ($row = mysqli_fetch_assoc($result)) {
                    echo "<tr>
                            <td>{$row['student_id']}</td>
                            <td>{$row['student_name']}</td>
                            <td>{$row['email']}</td>
                            <td>{$row['programme_name']}</td>
                            <td>{$row['current_year']}</td>
                            <td>
                                <a href='manage.php?delete_student={$row['student_id']}' 
                                   class='btn btn-danger btn-sm' 
                                   onclick=\"return confirm('Delete this student?')\">Delete</a>
                            </td>
                          </tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalElement = document.getElementById('importCsvModal');
    var importForm = document.getElementById('importCsvForm');
    var messageContainer = document.getElementById('importMessageContainer');

    if (!modalElement) {
        return;
    }

    modalElement.addEventListener('hidden.bs.modal', function () {
        if (messageContainer) {
            messageContainer.innerHTML = '';
        }

        if (importForm) {
            importForm.reset();
        }
    });
});
</script>
<?php if ($open_import_modal): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalElement = document.getElementById('importCsvModal');
    if (modalElement) {
        var modalInstance = new bootstrap.Modal(modalElement);
        modalInstance.show();
    }
});
</script>
<?php endif; ?>

</body>
</html>