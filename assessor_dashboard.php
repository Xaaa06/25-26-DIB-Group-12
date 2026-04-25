<?php
session_start();
include 'config.php';
include_once 'includes/activity_log.php';
include_once 'includes/assessor_availability.php';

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

syncAssessorAvailability($conn);

// Get assessor's role and profile info
$profile_query = "SELECT assessor_type, department, academic_title, max_students, available
                  FROM assessor_profiles WHERE assessor_id = ?";
$profile_stmt = $conn->prepare($profile_query);
$profile_stmt->bind_param("s", $assessor_id);
$profile_stmt->execute();
$profile_result = $profile_stmt->get_result();
$profile = $profile_result->fetch_assoc();

$assessor_role = $profile ? $profile['assessor_type'] : 'Lecturer';
$department = $profile ? $profile['department'] : 'Not specified';
$academic_title = $profile ? $profile['academic_title'] : '';
$max_students = $profile ? (int) $profile['max_students'] : 10;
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_max_students'])) {
    $minimum_max_students = (int) $assigned_count;
    $new_max_students = filter_var($_POST['max_students'] ?? null, FILTER_VALIDATE_INT);

    if ($new_max_students === false) {
        $message = '<div class="alert alert-danger">Max student must be a whole number.</div>';
    } elseif ($new_max_students < $minimum_max_students) {
        $message = '<div class="alert alert-danger">Max student cannot be below your current assigned student count (' . htmlspecialchars($assigned_count) . ').</div>';
    } elseif ($new_max_students > 999) {
        $message = '<div class="alert alert-danger">Max student cannot be more than 999.</div>';
    } else {
        $update_max_stmt = $conn->prepare("UPDATE assessor_profiles SET max_students = ? WHERE assessor_id = ?");

        if (!$update_max_stmt) {
            $message = '<div class="alert alert-danger">Unable to update max student. Please try again later.</div>';
        } else {
            $update_max_stmt->bind_param("is", $new_max_students, $assessor_id);
        }

        if ($update_max_stmt && $update_max_stmt->execute()) {
            $max_students = $new_max_students;
            syncAssessorAvailability($conn);
            $available = $assigned_count < $max_students ? 1 : 0;
            logActivity($conn, $_SESSION['user_id'] ?? null, 'Updated own max student', 'assessor', (string) $assessor_id, "Updated own max student to {$max_students}");
            $message = '<div class="alert alert-success">Max student has been updated successfully.</div>';
        } elseif ($update_max_stmt) {
            $message = '<div class="alert alert-danger">Unable to update max student. Please try again later.</div>';
        }

        if ($update_max_stmt) {
            $update_max_stmt->close();
        }
    }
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
                    logActivity($conn, $_SESSION['user_id'] ?? null, 'Changed own password', 'user', (string) ($_SESSION['user_id'] ?? ''), 'Changed own password');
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
                        <a class="nav-link navbar-history" href="history_log.php">
                            History Log
                        </a>
                    </li>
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
                        <div class="dashboard-box">👥 My Assigned Students<br><small>(<?php echo $assigned_count; ?>
                                assigned)</small></div>
                    </a>
                </td>
                <td class="dashboard-td">
                    <a href="marks.php" class="dashboard-link">
                        <div class="dashboard-box">📝 Enter Assessment Marks<br><small>(<?php echo $remaining_count; ?>
                                remaining to grade)</small></div>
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
                    <button type="button" class="dashboard-box"
                        style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; width: 100%;"
                        data-bs-toggle="modal" data-bs-target="#changePasswordModal">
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
                    <div class="stat-card2">
                        <div class="stat-label">Graded Students</div>
                        <div class="stat-number stat-number-success"><?php echo $graded_count; ?></div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card2">
                        <div class="stat-label">Remaining to Grade</div>
                        <div
                            class="stat-number <?php echo $remaining_count > 0 ? 'stat-number-warning' : 'stat-number-success'; ?>">
                            <?php echo $remaining_count; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card2">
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
                        <span
                            class="availability-badge <?php echo $available ? 'badge-available' : 'badge-unavailable'; ?>">
                            <?php echo $available ? 'Available' : 'Unavailable'; ?>
                        </span>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <span class="profile-label">Max student:</span>
                        <?php echo htmlspecialchars($max_students); ?>
                        <button type="button" class="btn btn-outline-primary btn-sm ms-2 py-0"
                            data-bs-toggle="modal" data-bs-target="#editMaxStudentsModal">
                            Edit
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Max Student Modal -->
        <div class="modal fade" id="editMaxStudentsModal" tabindex="-1" aria-labelledby="editMaxStudentsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editMaxStudentsModalLabel">Edit Max Student</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="max_students" class="form-label">Max student</label>
                                <input type="number" class="form-control" id="max_students" name="max_students"
                                    value="<?php echo htmlspecialchars($max_students); ?>"
                                    min="<?php echo htmlspecialchars((int) $assigned_count); ?>" max="999" required>
                            </div>
                            <div class="text-muted small">
                                Current assigned students: <?php echo htmlspecialchars($assigned_count); ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="update_max_students" class="btn btn-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Change Password Modal -->
        <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel"
            aria-hidden="true">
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
                                <input type="password" class="form-control" id="current_password"
                                    name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password"
                                    required>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password"
                                    name="confirm_password" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="change_password" class="btn btn-primary">Update
                                Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
