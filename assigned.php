<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Check if user role is assessor
if (strtolower($_SESSION['role']) !== 'assessor') {
    header("Location: main.php");
    exit();
}

$assessor_id = $_SESSION['assessor_id']; // was $_SESSION['user_id']

// Database connection
$conn = new mysqli("localhost", "root", "root", "comp1044_database");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$stmt = $conn->prepare("
    SELECT s.student_id, s.student_name, p.programme_id, p.programme_name, i.company_name
    FROM students s
    JOIN internships i ON s.student_id = i.student_id
    JOIN programmes p ON s.programme_id = p.programme_id
    WHERE i.assessor_id = ?
");
$stmt->bind_param("s", $assessor_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<html>
<head>
    <title>My Assigned Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="style.js"></script>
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

<br>
<div class="results-header-row">
    <a href="assessor_dashboard.php" class="header-action-btn back-link-btn">Back</a>
    <h2 class="page-title">My Assigned Students</h2>
    <button type="button" id="filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false" aria-controls="filter-panel">
        Filter
    </button>
</div>

<!-- Filter Panel -->
<div id="filter-panel" class="filter-panel" hidden>
    <div class="filter-panel-inner">
        <h3 class="filter-title">Filter Options</h3>
        <div class="filter-mode-selector">
            <label class="filter-mode-label">
                <input type="radio" name="filter-match-mode" value="startsWith" checked> Starts with
            </label>
            <label class="filter-mode-label">
                <input type="radio" name="filter-match-mode" value="includes"> Includes
            </label>
        </div>
        <div class="filter-grid">
            <div class="filter-field">
                <label for="filter-student-id">Student ID</label>
                <input type="text" id="filter-student-id" class="filter-input" placeholder="Search Student ID">
            </div>
            <div class="filter-field">
                <label for="filter-student-name">Student Name</label>
                <input type="text" id="filter-student-name" class="filter-input" placeholder="Search Student Name">
            </div>
            <div class="filter-field">
                <label for="filter-company">Company</label>
                <input type="text" id="filter-company" class="filter-input" placeholder="Search Company">
            </div>
        </div>
        <div class="filter-actions">
            <button type="button" id="filter-reset-btn" class="filter-btn reset-btn">Reset</button>
            <button type="button" id="filter-apply-btn" class="filter-btn apply-btn">Apply</button>
        </div>
    </div>
</div>

<!-- Assigned Students Table -->
<div class="table-wrapper">
    <div class="table-responsive">
        <table class="table table-bordered assigned-table assigned-students-table">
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
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="id-col"><?php echo htmlspecialchars($row['student_id']); ?></td>
                        <td class="name-col"><?php echo htmlspecialchars($row['student_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['programme_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['programme_name']); ?></td>
                        <td class="company-col"><?php echo htmlspecialchars($row['company_name']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>