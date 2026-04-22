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

$assessor_id = $_SESSION['assessor_id'];
$assessor_name = $_SESSION['full_name'] ?? 'Assessor';

// Get assessor's role and profile info
$profile_query = "SELECT assessor_type, department, academic_title, max_students, current_students, available 
                  FROM assessor_profiles WHERE assessor_id = ?";
$profile_stmt = $conn->prepare($profile_query);
$profile_stmt->bind_param("s", $assessor_id);
$profile_stmt->execute();
$profile_result = $profile_stmt->get_result();
$profile = $profile_result->fetch_assoc();

$assessor_role = $profile ? $profile['assessor_type'] : 'Lecturer';
$department = $profile ? $profile['department'] : 'Not specified';
$academic_title = $profile ? $profile['academic_title'] : '';
$max_students = $profile ? $profile['max_students'] : 10;
$current_students = $profile ? $profile['current_students'] : 0;
$available = $profile ? $profile['available'] : 1;

// Get assigned students count based on role
if ($assessor_role === 'Lecturer') {
    $assigned_query = "SELECT COUNT(*) as count FROM internships WHERE lecturer_id = ?";
} else {
    $assigned_query = "SELECT COUNT(*) as count FROM internships WHERE supervisor_id = ?";
}
$assigned_stmt = $conn->prepare($assigned_query);
$assigned_stmt->bind_param("s", $assessor_id);
$assigned_stmt->execute();
$assigned_result = $assigned_stmt->get_result();
$assigned_count = $assigned_result->fetch_assoc()['count'] ?? 0;

// Get graded students count based on role
if ($assessor_role === 'Lecturer') {
    $graded_query = "SELECT COUNT(DISTINCT i.internship_id) as count 
                     FROM internships i 
                     JOIN assessments a ON i.internship_id = a.internship_id 
                     WHERE i.lecturer_id = ? AND a.assessor_role = 'Lecturer' AND a.final_score IS NOT NULL";
} else {
    $graded_query = "SELECT COUNT(DISTINCT i.internship_id) as count 
                     FROM internships i 
                     JOIN assessments a ON i.internship_id = a.internship_id 
                     WHERE i.supervisor_id = ? AND a.assessor_role = 'Supervisor' AND a.final_score IS NOT NULL";
}
$graded_stmt = $conn->prepare($graded_query);
$graded_stmt->bind_param("s", $assessor_id);
$graded_stmt->execute();
$graded_result = $graded_stmt->get_result();
$graded_count = $graded_result->fetch_assoc()['count'] ?? 0;

$remaining_count = $assigned_count - $graded_count;

// Get average score given by this assessor
if ($assessor_role === 'Lecturer') {
    $avg_query = "SELECT AVG(final_score) as avg_score FROM assessments WHERE assessor_id = ? AND assessor_role = 'Lecturer' AND final_score IS NOT NULL";
} else {
    $avg_query = "SELECT AVG(final_score) as avg_score FROM assessments WHERE assessor_id = ? AND assessor_role = 'Supervisor' AND final_score IS NOT NULL";
}
$avg_stmt = $conn->prepare($avg_query);
$avg_stmt->bind_param("s", $assessor_id);
$avg_stmt->execute();
$avg_result = $avg_stmt->get_result();
$avg_score_data = $avg_result->fetch_assoc();
$avg_score = $avg_score_data['avg_score'] ? round($avg_score_data['avg_score'], 2) : 0;

$profile_stmt->close();
$assigned_stmt->close();
$graded_stmt->close();
$avg_stmt->close();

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
    <title>Assessor Dashboard - DIB Group 11</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="style.js"></script>
    <style>
        .admin-role {
            text-align: center;
            margin-top: 20px;
            margin-bottom: 30px;
            color: #004285;
            font-family: 'Times New Roman', serif;
        }
        
        .role-badge {
            display: inline-block;
            background-color: #17a2b8;
            color: white;
            padding: 5px 15px;
            border-radius: 25px;
            font-size: 14px;
            margin-left: 15px;
            vertical-align: middle;
        }
        
        .dashboard-table {
            width: 80%;
            margin: 0 auto 40px auto;
            border-collapse: collapse;
        }
        
        .dashboard-td {
            padding: 15px;
            text-align: center;
        }
        
        .dashboard-link {
            text-decoration: none;
        }
        
        .dashboard-box {
            background: linear-gradient(135deg, #004285 0%, #0c5bad 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            font-weight: bold;
            font-size: 1.1rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            text-align: center;
        }
        
        .dashboard-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 66, 133, 0.3);
        }
        
        .stats-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin: 0 20px 30px 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stats-title {
            text-align: center;
            color: #004285;
            margin-bottom: 25px;
            font-family: 'Times New Roman', serif;
            font-weight: bold;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-label {
            font-size: 14px;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #004285;
        }
        
        .stat-number-warning {
            color: #ffc107;
        }
        
        .stat-number-success {
            color: #28a745;
        }
        
        .profile-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin: 0 20px 30px 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .profile-header {
            background: linear-gradient(135deg, #004285 0%, #0c5bad 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .profile-info {
            padding: 10px;
        }
        
        .profile-label {
            font-weight: bold;
            color: #004285;
            width: 150px;
            display: inline-block;
        }
        
        .password-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin: 0 20px 30px 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .password-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .availability-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-available {
            background-color: #28a745;
            color: white;
        }
        
        .badge-unavailable {
            background-color: #dc3545;
            color: white;
        }
        
        @media (max-width: 768px) {
            .dashboard-table {
                width: 95%;
            }
            
            .dashboard-box {
                font-size: 0.9rem;
                padding: 15px;
            }
            
            .stat-number {
                font-size: 24px;
            }
            
            .stats-section, .profile-card, .password-card {
                margin: 0 10px 20px 10px;
                padding: 15px;
            }
            
            .profile-label {
                width: 100%;
                display: block;
                margin-bottom: 5px;
            }
        }
    </style>
</head>

<body class="background">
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
        
        <h1 class="admin-role">
            Role: <?php echo htmlspecialchars(ucfirst(strtolower($_SESSION['role'] ?? 'user'))); ?>
            <span class="role-badge"><?php echo htmlspecialchars($assessor_role); ?></span>
        </h1>
        
        <!-- Dashboard Menu -->
        <table class="dashboard-table">
            <tr>
                <td class="dashboard-td">
                    <a href="assigned.php" class="dashboard-link">
                        <div class="dashboard-box">👥 My Assigned Students<br><small>(<?php echo $assigned_count; ?> assigned)</small></div>
                    </a>
                </td>
                <td class="dashboard-td">
                    <a href="marks.php" class="dashboard-link">
                        <div class="dashboard-box">📝 Enter Assessment Marks<br><small>(<?php echo $remaining_count; ?> remaining to grade)</small></div>
                    </a>
                </td>
            </tr>
            <tr>
                <td class="dashboard-td">
                    <a href="results.php" class="dashboard-link">
                        <div class="dashboard-box">📊 View Internship Results</div>
                    </a>
                </td>
                <td class="dashboard-td">
                    <button type="button" class="dashboard-box" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; width: 100%;" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                        🔐 Change Password
                    </button>
                </td>
            </tr>
        </table>

        <!-- Statistics Section -->
        <div class="stats-section">
            <h3 class="stats-title">📈 Your Statistics</h3>
            <div class="row g-4">
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-label">Assigned Students</div>
                        <div class="stat-number"><?php echo $assigned_count; ?></div>
                        <div class="stat-label">/ <?php echo $max_students; ?> max capacity</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-label">Graded Students</div>
                        <div class="stat-number stat-number-success"><?php echo $graded_count; ?></div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-label">Remaining to Grade</div>
                        <div class="stat-number <?php echo $remaining_count > 0 ? 'stat-number-warning' : 'stat-number-success'; ?>">
                            <?php echo $remaining_count; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-label">Average Score Given</div>
                        <div class="stat-number"><?php echo $avg_score; ?>%</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Information Section -->
        <div class="profile-card">
            <div class="profile-header">
                <h4 class="mb-0">👤 Your Profile Information</h4>
            </div>
            <div class="profile-info">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <span class="profile-label">Name:</span> 
                        <?php echo htmlspecialchars($assessor_name); ?>
                    </div>
                    <div class="col-md-6">
                        <span class="profile-label">Assessor ID:</span> 
                        <?php echo htmlspecialchars($assessor_id); ?>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <span class="profile-label">Role:</span> 
                        <?php echo htmlspecialchars($assessor_role); ?>
                    </div>
                    <div class="col-md-6">
                        <span class="profile-label">Department:</span> 
                        <?php echo htmlspecialchars($department); ?>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <span class="profile-label">Academic Title:</span> 
                        <?php echo htmlspecialchars($academic_title ?: '—'); ?>
                    </div>
                    <div class="col-md-6">
                        <span class="profile-label">Availability:</span> 
                        <span class="availability-badge <?php echo $available ? 'badge-available' : 'badge-unavailable'; ?>">
                            <?php echo $available ? 'Available' : 'Unavailable'; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Change Password Modal -->
        <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="changePasswordModalLabel">Change Password</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="change_password" class="btn btn-primary">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
