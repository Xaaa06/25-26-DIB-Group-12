<?php
include 'config.php'; 

// 1. Enable error reporting so you can see the exact line causing trouble
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 2. Start session MUST be the first thing
session_start();

include 'connection.php'; // Use connection.php as it matches your other files' DB name

// Logic to ADD Student
if (isset($_POST['add_student'])) {
    $uid   = mysqli_real_escape_string($conn, $_POST['user_id']);
    $name  = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass  = mysqli_real_escape_string($conn, $_POST['password']);
    $prog  = mysqli_real_escape_string($conn, $_POST['programme']);
    $role  = 'student'; // Force the role to student

    $sql = "INSERT INTO users (user_id, full_name, email, password, role, programme) 
            VALUES ('$uid', '$name', '$email', '$pass', '$role', '$prog')";
    
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Student added successfully'); window.location='student.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// Logic to DELETE a Student
if (isset($_GET['delete_student'])) {
    $user_id = mysqli_real_escape_string($conn, $_GET['delete_student']);
    $sql = "DELETE FROM users WHERE user_id='$user_id' AND role='student'"; // Security: only delete if they are a student
    
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Student deleted successfully'); window.location='student.php';</script>";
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

<nav class="navbar navbar-expand-md navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="admin_dashboard.php">Admin Panel</a>
        <div class="ms-auto">
            <a class="btn btn-outline-warning" href="logout.php">Log Out</a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <div class="card p-4 shadow-sm mb-5">
        <h2 class="mb-4">Add New Student</h2>
        <form method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Student ID</label>
                <input type="text" name="user_id" class="form-control" placeholder="e.g. 20xxxxxx" required>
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
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Programme</label>
                <input type="text" name="programme" class="form-control" placeholder="e.g. Computer Science" required>
            </div>
            <div class="col-12 text-end">
<button type="submit" name="add_student" class="btn btn-primary px-5">Register Student</button>            </div>
        </form>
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
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // We only pull users where role = 'student'
                $result = mysqli_query($conn, "SELECT * FROM users WHERE role='student' ORDER BY user_id ASC");
                while ($row = mysqli_fetch_assoc($result)) {
                    echo "<tr>
                            <td>{$row['user_id']}</td>
                            <td>{$row['full_name']}</td>
                            <td>{$row['email']}</td>
                            <td>{$row['programme']}</td>
                            <td>
                                <a href='student.php?delete_student={$row['user_id']}' 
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

</body>
</html>