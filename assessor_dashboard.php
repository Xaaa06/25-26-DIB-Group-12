<?php
session_start();
include 'config.php';

$message = "";

// redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
// redirect to main if not an assessor
if (strtolower($_SESSION['role'] ?? '') !== 'assessor') {
    header('Location: main.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if ($current_password === '' || $new_password === '' || $confirm_password === '') {
        $message = '<div class="alert alert-danger">Please fill in all password fields.</div>';
    } elseif ($new_password !== $confirm_password) {
        $message = '<div class="alert alert-danger">New password and confirmation do not match.</div>';
    } else {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ? AND role = 'assessor'");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $storedPassword = $user['password'];
            $isValid = false;

            if (password_verify($current_password, $storedPassword)) {
                $isValid = true;
            } elseif ($current_password === $storedPassword) {
                $isValid = true;
            }

            if ($isValid) {
                $newHash = password_hash($new_password, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->bind_param("si", $newHash, $_SESSION['user_id']);
                if ($update->execute()) {
                    $message = '<div class="alert alert-success">Your password has been updated successfully.</div>';
                } else {
                    $message = '<div class="alert alert-danger">Unable to update password. Please try again later.</div>';
                }
                $update->close();
            } else {
                $message = '<div class="alert alert-danger">Current password is incorrect.</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">Unable to verify your account.</div>';
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Log in Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="style.js"></script>

</head>

<body class="background">
<!-- navbar with logout button ONLY (currently 13/3/26, JUN) -->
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
    <div class="page-container">
        <?php echo $message; ?>
        <h1 class=admin-role> Role: <?php echo htmlspecialchars(ucfirst(strtolower($_SESSION['role'] ?? 'user'))); ?> </h1>
        <table class="dashboard-table">
            <tr>
                <td class = "dashboard-td">
                    <a href="assigned.php" class="dashboard-link">
                        <div class="dashboard-box">My Assigned Students</div>
                    </a>
                </td>

                <td class = "dashboard-td">
                    <a href="marks.php" style="text-decoration: none;">
                        <div class="dashboard-box">Enter Assessment Marks</div>
                    </a>
                </td>             
            </tr>
            <tr>
                <td class = "dashboard-td" rowspan="2">
                    <a href="results.php" style="text-decoration: none;">
                        <div class="dashboard-box">View Internship Results</div>
                    </a>
                </td>

                <td class="dashboard-td" colspan="2">
                    <a href="assessor_profile.php" style="text-decoration: none;">
                        <div class="dashboard-box">View Profile</div>
                    </a>
                </td>   
            </tr>    
        </table>
    </div>

</body>
</html>