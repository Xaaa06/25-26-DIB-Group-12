<?php
include 'config.php'; 

// Logic to ADD Assessor
if (isset($_POST['add_assessor'])) {
    $uid   = mysqli_real_escape_string($conn, $_POST['user_id']);
    $name  = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass  = mysqli_real_escape_string($conn, $_POST['password']);
    $dept  = mysqli_real_escape_string($conn, $_POST['department']);
    $role  = 'assessor'; // Force the role to assessor

    $sql = "INSERT INTO users (user_id, full_name, email, password, role, programme) 
            VALUES ('$uid', '$name', '$email', '$pass', '$role', '$dept')";
    
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Assessor added successfully'); window.location='assessor.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// Logic to DELETE an Assessor
if (isset($_GET['delete_assessor'])) {
    $user_id = mysqli_real_escape_string($conn, $_GET['delete_assessor']);
    $sql = "DELETE FROM users WHERE user_id='$user_id' AND role='assessor'"; 
    
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Assessor deleted successfully'); window.location='assessor.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Assessors - Admin</title>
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
        <h2 class="mb-4">Add New Assessor (Staff)</h2>
        <form method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Staff ID</label>
                <input type="text" name="user_id" class="form-control" placeholder="e.g. STF999" required>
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
                <label class="form-label">Department / Faculty</label>
                <input type="text" name="department" class="form-control" placeholder="e.g. Faculty of Computing" required>
            </div>
            <div class="col-12 text-end">
                <button type="submit" name="add_assessor" class="btn btn-primary px-5">Register Assessor</button>
            </div>
        </form>
    </div>

    <div class="card p-4 shadow-sm">
        <h2 class="mb-4">Active Assessors List</h2>
        <table class="table table-hover">
            <thead class="table-info">
                <tr>
                    <th>Staff ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Filter specifically for assessors
                $result = mysqli_query($conn, "SELECT * FROM users WHERE role='assessor' ORDER BY full_name ASC");
                while ($row = mysqli_fetch_assoc($result)) {
                    echo "<tr>
                            <td>{$row['user_id']}</td>
                            <td>{$row['full_name']}</td>
                            <td>{$row['email']}</td>
                            <td>" . ($row['programme'] ?: 'N/A') . "</td>
                            <td>
                                <a href='assessor.php?delete_assessor={$row['user_id']}' 
                                   class='btn btn-outline-danger btn-sm' 
                                   onclick=\"return confirm('Are you sure you want to remove this staff member?')\">Remove</a>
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