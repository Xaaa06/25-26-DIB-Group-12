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
    <style>
        .main-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: bold;
            color: #004285;
            margin-top: 50px;
            margin-bottom: 30px;
            font-family: 'Times New Roman', serif;
        }
        
        .button-wrap {
            text-align: center;
            margin: 40px 0;
        }
        
        .main-redirect {
            background-color: #004285;
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 1.2rem;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .main-redirect:hover {
            background-color: #0c5bad;
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(0, 66, 133, 0.3);
        }
        
        .main-bridge {
            text-align: center;
            margin-top: 30px;
        }
        
        .center-bridge {
            max-width: 80%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .role-badge {
            display: inline-block;
            background-color: #17a2b8;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-left: 10px;
            vertical-align: middle;
        }
        
        @media (max-width: 768px) {
            .main-title {
                font-size: 1.8rem;
                margin-top: 30px;
            }
            
            .main-redirect {
                padding: 12px 30px;
                font-size: 1rem;
            }
            
            .center-bridge {
                max-width: 95%;
            }
        }
    </style>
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
