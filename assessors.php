<?php
session_start();
include 'config.php'; // Ensure $conn is defined here

$message = "";

// Logic to ADD Assessor
if (isset($_POST['add_assessor'])) {
    $user  = mysqli_real_escape_string($conn, $_POST['user_id']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass  = mysqli_real_escape_string($conn, $_POST['password']);
    $name  = mysqli_real_escape_string($conn, $_POST['full_name']);
    $role  = 'assessor'; 

    // Check if Email already exists
    $check = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
    
    if (mysqli_num_rows($check) > 0) {
        $message = "<div class='alert alert-danger'>Error: Email $email is already registered!</div>";
    } else {
// Removed 'programme' column to match your specific database requirements
        $sql = "INSERT INTO users (full_name, email, password, role) 
                VALUES ('$name', '$email', '$pass', '$role')";
        
        if (mysqli_query($conn, $sql)) {
            $message = "<div class='alert alert-success'>Assessor registered successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Database Error: " . mysqli_error($conn) . "</div>";
        }
    }
}

// Logic to DELETE an Assessor
if (isset($_GET['delete_assessor'])) {
    $user_id = mysqli_real_escape_string($conn, $_GET['delete_assessor']);
    $sql = "DELETE FROM users WHERE user_id='$user_id' AND role='assessor'"; 
    
    if (mysqli_query($conn, $sql)) {
        header("Location: " . basename(__FILE__) . "?msg=deleted");
        exit();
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
        <div class="ms-auto"><a class="btn btn-outline-warning btn-sm" href="logout.php">Log Out</a></div>
    </div>
</nav>

<div class="container mt-5">
    <?php echo $message; ?>
    <?php if(isset($_GET['msg'])) echo "<div class='alert alert-info'>Assessor removed successfully.</div>"; ?>

    <div class="card p-4 shadow-sm mb-5 border-0">
        <h2 class="mb-4" style="color: #070c2b;">Register New Assessor</h2>
        <form method="POST" action="<?php echo basename(__FILE__); ?>" class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-bold">Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="e.g. Dr. Adam Smith" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Email Address</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-12 text-end">
                <button type="submit" name="add_assessor" class="btn btn-primary px-5">Register Assessor</button>
            </div>
        </form>
    </div>

    <div class="card p-4 shadow-sm border-0">
        <h2 class="mb-4" style="color: #040e1c;">Current Assessors</h2>
        <table class="table table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $result = mysqli_query($conn, "SELECT * FROM users WHERE role='assessor' ORDER BY user_id ASC");
                while ($row = mysqli_fetch_assoc($result)) {
                    echo "<tr>
                            <td>#{$row['user_id']}</td>
                            <td>{$row['full_name']}</td>
                            <td>{$row['email']}</td>
                            <td>
                                <a href='" . basename(__FILE__) . "?delete_assessor={$row['user_id']}' 
                                   class='btn btn-outline-danger btn-sm' 
                                   onclick=\"return confirm('Remove this staff member?')\">Delete</a>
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