<?php
include 'config.php'; 

$message = "";

// Logic to Assign Internship
if (isset($_POST['assign_internship'])) {
    $sid     = mysqli_real_escape_string($conn, $_POST['student_id']);
    $aid     = mysqli_real_escape_string($conn, $_POST['assessor_id']);
    $company = mysqli_real_escape_string($conn, $_POST['company_name']);
    $details = mysqli_real_escape_string($conn, $_POST['details']);

    // Prevent assigning a student to themselves
    if ($sid == $aid) {
        $message = "<div class='alert alert-danger'>Error: Student and Assessor cannot be the same person.</div>";
    } else {
        $sql = "INSERT INTO internships (student_id, assessor_id, company_name, internship_details) 
                VALUES ('$sid', '$aid', '$company', '$details')";
        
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
    $sql = "DELETE FROM internships WHERE intern_id='$delete_id'";
    if (mysqli_query($conn, $sql)) {
        echo "<script>window.location='manage_internship.php';</script>";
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
        <div class="ms-auto"><a class="btn btn-outline-warning btn-sm" href="logout.php">Log Out</a></div>
    </div>
</nav>

<div class="container mt-5">
    <?php echo $message; ?>

    <div class="card p-4 shadow-sm mb-5 border-0">
        <h2 class="mb-4" style="color: #040e1c;">Assign Internship Placement</h2>
        <form method="POST" class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-bold">Select Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">-- Select Student --</option>
                    <?php
                    $res = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE role='student'");
                    while($row = mysqli_fetch_assoc($res)) {
                        echo "<option value='{$row['user_id']}'>{$row['full_name']} ({$row['user_id']})</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Assign Assessor</label>
                <select name="assessor_id" class="form-select" required>
                    <option value="">-- Select Assessor --</option>
                    <?php
                    $res = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE role='assessor'");
                    while($row = mysqli_fetch_assoc($res)) {
                        echo "<option value='{$row['user_id']}'>{$row['full_name']}</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-12">
                <label class="form-label fw-bold">Company Name</label>
                <input type="text" name="company_name" class="form-control" placeholder="e.g. Intel Malaysia" required>
            </div>
            <div class="col-md-12">
                <label class="form-label fw-bold">Placement Details</label>
                <textarea name="details" class="form-control" rows="2" placeholder="Briefly describe the internship role..."></textarea>
            </div>
            <div class="col-12 text-end">
                <button type="submit" name="assign_internship" class="btn btn-primary px-5">Assign Internship</button>
            </div>
        </form>
    </div>

    <div class="card p-4 shadow-sm border-0">
        <h2 class="mb-4" style="color: #040e1c;">Active Placements</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Student Name</th>
                        <th>Assigned Assessor</th>
                        <th>Company</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT i.intern_id, i.student_id, i.company_name, 
                                     u1.full_name AS s_name, u2.full_name AS a_name 
                              FROM internships i
                              JOIN users u1 ON i.student_id = u1.user_id
                              JOIN users u2 ON i.assessor_id = u2.user_id";
                    $result = mysqli_query($conn, $query);

                    if(mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            echo "<tr>
                                    <td><strong>{$row['s_name']}</strong><br><small class='text-muted'>ID: {$row['student_id']}</small></td>
                                    <td>{$row['a_name']}</td>
                                    <td>{$row['company_name']}</td>
                                    <td>
                                        <a href='manage_internship.php?delete_id={$row['intern_id']}' 
                                           class='btn btn-outline-danger btn-sm' 
                                           onclick=\"return confirm('Remove this assignment?')\">Remove</a>
                                    </td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' class='text-center text-muted'>No internships assigned yet.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>