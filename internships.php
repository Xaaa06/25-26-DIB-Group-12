<?php
session_start();
include 'config.php'; 

$message = "";

// Logic to Assign Internship
if (isset($_POST['assign_internship'])) {
    $sid     = mysqli_real_escape_string($conn, $_POST['student_id']);
    $aid     = mysqli_real_escape_string($conn, $_POST['assessor_id']);
    $company = mysqli_real_escape_string($conn, $_POST['company_name']);
    $start   = mysqli_real_escape_string($conn, $_POST['start_date']);
    $end     = mysqli_real_escape_string($conn, $_POST['end_date']);

    // Check if this student already has an internship assigned
    $check = mysqli_query($conn, "SELECT * FROM internships WHERE student_id = '$sid'");
    
    if (mysqli_num_rows($check) > 0) {
        $message = "<div class='alert alert-danger'>Error: This student is already assigned to an internship.</div>";
    } else {
        // Updated to include start_date and end_date based on your SQL schema
        $sql = "INSERT INTO internships (student_id, assessor_id, company_name, start_date, end_date) 
                VALUES ('$sid', '$aid', '$company', '$start', '$end')";
        
        if (mysqli_query($conn, $sql)) {
            $message = "<div class='alert alert-success'>Internship successfully assigned!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Database Error: " . mysqli_error($conn) . "</div>";
        }
    }
}

// Logic to DELETE Assignment
if (isset($_GET['delete_id'])) {
    $delete_id = mysqli_real_escape_string($conn, $_GET['delete_id']);
    // Primary key is 'internship_id'
    $sql = "DELETE FROM internships WHERE internship_id='$delete_id'";
    if (mysqli_query($conn, $sql)) {
        header("Location: manage_internship.php?msg=deleted");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Internships - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="background">
    
    <nav class="navbar navbar-expand-md navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="admin_dashboard.php">Admin Panel</a>
            <div class="ms-auto">
                <a class="btn btn-outline-warning btn-sm" href="logout.php">Log Out</a>
            </div>
        </div>
    </nav> <div class="container mt-5">
        <?php echo $message; ?>

        <div class="card p-4 shadow-sm mb-5">
            <h2 class="mb-4">Assign Internship Placement</h2>
            <form method="POST" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Select Student</label>
                    <select name="student_id" class="form-select" required>
                        <option value="">-- Select Student --</option>
                        <?php
                        $res = mysqli_query($conn, "SELECT student_id, student_name FROM students ORDER BY student_name ASC");
                        while($row = mysqli_fetch_assoc($res)) {
                            echo "<option value='{$row['student_id']}'>{$row['student_name']} ({$row['student_id']})</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Assign Assessor</label>
                    <select name="assessor_id" class="form-select" required>
                        <option value="">-- Select Assessor --</option>
                        <?php
                        $res = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE role='assessor' ORDER BY full_name ASC");
                        while($row = mysqli_fetch_assoc($res)) {
                            echo "<option value='{$row['user_id']}'>{$row['full_name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-bold">Company Name</label>
                    <input type="text" name="company_name" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Start Date</label>
                    <input type="date" name="start_date" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">End Date</label>
                    <input type="date" name="end_date" class="form-control" required>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" name="assign_internship" class="btn btn-primary px-5">Assign Internship</button>
                </div>
            </form>
        </div>

        <div class="card p-4 shadow-sm">
            <h2 class="mb-4">Active Placements</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Student</th>
                            <th>Assessor</th>
                            <th>Company</th>
                            <th>Duration</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT i.internship_id, s.student_name, u.full_name AS assessor_name, 
                                         i.company_name, i.start_date, i.end_date 
                                  FROM internships i
                                  JOIN students s ON i.student_id = s.student_id
                                  JOIN users u ON i.assessor_id = u.user_id";
                        $result = mysqli_query($conn, $query);

                        if(mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo "<tr>
                                        <td>{$row['student_name']}</td>
                                        <td>{$row['assessor_name']}</td>
                                        <td>{$row['company_name']}</td>
                                        <td>" . date('d M Y', strtotime($row['start_date'])) . " to " . date('d M Y', strtotime($row['end_date'])) . "</td>
                                        <td>
                                            <a href='?delete_id={$row['internship_id']}' class='btn btn-danger btn-sm' onclick=\"return confirm('Delete this assignment?')\">Remove</a>
                                        </td>
                                      </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center text-muted'>No active placements found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>