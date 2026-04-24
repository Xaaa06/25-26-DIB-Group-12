<?php
session_start();

// redirect to login if not authenticated 
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$fullName = $_SESSION['full_name'] ?? 'User';
$role = strtolower($_SESSION['role'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Main - Internship Management System</title>
    <!--Connect to external website for styling (unique solution maybe :/, JUN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="style.js"></script>
</head>

<body class="background">
    <!-- navbar with logout button ONLY (13/3/26, JUN) -->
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
    
    <div class="main-title">
        Welcome back, <?php echo htmlspecialchars($fullName); ?>!
        <?php if ($role === 'admin'): ?>
            <span class="role-badge">Administrator</span>
        <?php elseif ($role === 'assessor'): ?>
            <span class="role-badge">Assessor</span>
        <?php endif; ?>
    </div>

    <div class="button-wrap">
        <?php
            if ($role === 'admin') {
                $dashboard = 'admin_dashboard.php';
                $button_text = 'Go to Admin Dashboard';
            } elseif ($role === 'assessor') {
                $dashboard = 'assessor_dashboard.php';
                $button_text = 'Go to Assessor Dashboard';
            } else {
                $dashboard = 'index.php';
                $button_text = 'Return to Login';
            }
        ?>
        <form action="<?php echo htmlspecialchars($dashboard); ?>" method="get">
            <button class="main-redirect"><?php echo htmlspecialchars($button_text); ?> →</button>
        </form>
    </div>

    <div class="main-bridge">
        <img src="Static/bridge.png" class="center-bridge" alt="Bridge Image">
    </div>
</body>
</html>