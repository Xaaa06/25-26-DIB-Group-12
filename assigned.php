<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if (strtolower($_SESSION['role']) !== 'assessor') {
    header("Location: main.php");
    exit();
}

$assessor_id = $_SESSION['user_id'];

$conn = new mysqli("localhost", "root", "root", "comp1044_database");

$query = "
SELECT s.student_id, s.student_name, p.programme_id, p.programme_name, i.company_name
FROM students s
JOIN internships i ON s.student_id = i.student_id
JOIN programmes p ON s.programme_id = p.programme_id
WHERE i.assessor_id = '$assessor_id'
";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Assigned Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="background">

<!-- Navbar -->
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

<div class="container mt-5">
    <h2 class="page-title">My Assigned Students</h2>
    <div class="table-responsive">
        <table class="table table-bordered assigned-table">
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Programme ID</th>
                    <th>Programme Name</th>
                    <th>Company</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo $row['student_id']; ?></td>
                    <td><?php echo $row['student_name']; ?></td>
                    <td><?php echo $row['programme_id']; ?></td>
                    <td><?php echo $row['programme_name'];?></td>
                    <td><?php echo $row['company_name']; ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>