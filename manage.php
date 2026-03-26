<?php
session_start();
include 'config.php'; 

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

$message = ""; 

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

<nav class="main-nav">
    <div class="nav-container">
        <a class="navbar-logo" href="admin_dashboard.php">Admin Panel</a>
        <div class="nav-right">
            <a class="logout-btn" href="logout.php">Log Out</a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <?php echo $message; ?>

    <div class="card p-4 shadow-sm mb-5">
        <h2 class="mb-4">Add New Student</h2>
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

    <div class="card p-4 shadow-sm">
        <h2 class="mb-4">Registered Students</h2>

        <div class="table-scroll-container">
            <table class="table table-hover align-middle mb-0">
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
                                    class='btn btn-outline-danger btn-sm' 
                                    onclick=\"return confirm('Delete this student?')\">Delete</a>
                                </td>
                            </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>