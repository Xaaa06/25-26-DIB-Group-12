<?php
session_start();
include 'config.php';
include_once 'includes/activity_log.php';

// 1. Access Control
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

// 2. Combined Password Update Logic (Using Prepared Statements for Professional Security)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current_pass = trim($_POST['current_password']);
    $new_pass = trim($_POST['new_password']);
    $confirm_pass = trim($_POST['confirm_password']);

    if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
        $message = "<div class='alert alert-warning shadow-sm'>Please fill in all password fields.</div>";
    } elseif ($new_pass !== $confirm_pass) {
        $message = "<div class='alert alert-danger shadow-sm'>New passwords do not match!</div>";
    } elseif (strlen($new_pass) < 8) {
        $message = "<div class='alert alert-warning shadow-sm'>New password must be at least 8 characters long.</div>";
    } else {
        // Fetch current hash using Prepared Statement
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($current_pass, $user['password'])) {
            if (password_verify($new_pass, $user['password'])) {
                $message = "<div class='alert alert-primary shadow-sm'>The new password is the same as your current password.</div>";
            } else {
                $new_hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->bind_param("si", $new_hashed_pass, $userId);

                if ($update->execute()) {
                    if (($role ?? '') === 'assessor') {
                        logActivity($conn, $userId, 'Changed own password', 'user', (string) $userId, 'Changed own password');
                    }
                    $message = "<div class='alert alert-success shadow-sm'>✔ Password updated successfully!</div>";
                } else {
                    $message = "<div class='alert alert-danger shadow-sm'>Database Error. Please try again.</div>";
                }
                $update->close();
            }
        } else {
            $message = "<div class='alert alert-danger shadow-sm'>Current password is incorrect.</div>";
        }
        $stmt->close();
    }
}

// 3. Fetch Comprehensive Profile Data (User + Assessor Specifics)
$query = "SELECT u.full_name, u.email, u.role, u.assessor_id,
                 ap.* 
          FROM users u 
          LEFT JOIN assessor_profiles ap ON u.assessor_id = ap.assessor_id 
          WHERE u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Calculate current students count for this assessor
$current_students = 0;
if ($role === 'assessor' && isset($profile['assessor_id'])) {
    $assessor_id = $profile['assessor_id'];
    $assessor_type = $profile['assessor_type'] ?? 'Lecturer';

    if ($assessor_type === 'Lecturer') {
        $count_query = "SELECT COUNT(*) as count FROM internships WHERE lecturer_id = ?";
    } else {
        $count_query = "SELECT COUNT(*) as count FROM internships WHERE supervisor_id = ?";
    }
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param("s", $assessor_id);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $current_students = $count_result->fetch_assoc()['count'] ?? 0;
    $count_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Internship Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
</head>

<body class="background">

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
        <?php echo $message; ?>

        <div class="row">
            <!-- Left Column - Profile Card -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm border-0 text-center p-4 h-100 info-card">
                    <div class="card-body">
                        <div class="bg-light rounded-circle d-inline-block p-4 mb-3 border">
                            <i class="bi bi-person-bounding-box" style="font-size: 3.5rem; color: #040e1c;"></i>
                        </div>
                        <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($profile['full_name']); ?></h4>
                        <div class="mb-3">
                            <span
                                class="badge bg-secondary text-uppercase"><?php echo htmlspecialchars($profile['role']); ?></span>
                            <?php if ($role === 'assessor' && isset($profile['assessor_type'])): ?>
                                <span class="role-badge"><?php echo htmlspecialchars($profile['assessor_type']); ?></span>
                            <?php endif; ?>
                        </div>

                        <hr class="my-4">

                        <div class="text-start">
                            <p class="small text-muted text-uppercase fw-bold mb-1">Assessor ID</p>
                            <p class="mb-3 border-bottom pb-2">
                                <?php echo htmlspecialchars($profile['assessor_id'] ?? '—'); ?></p>

                            <p class="small text-muted text-uppercase fw-bold mb-1">Email</p>
                            <p class="mb-3 border-bottom pb-2"><?php echo htmlspecialchars($profile['email']); ?></p>

                            <?php if ($role === 'assessor'): ?>
                                <p class="small text-muted text-uppercase fw-bold mb-1">Department</p>
                                <p class="mb-3 border-bottom pb-2">
                                    <?php echo htmlspecialchars($profile['department'] ?? 'Not Set'); ?></p>

                                <p class="small text-muted text-uppercase fw-bold mb-1">Office Location</p>
                                <p class="mb-0">
                                    <?php echo htmlspecialchars($profile['office_location'] ?? 'Not Assigned'); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Professional Details and Security -->
            <div class="col-md-8">
                <?php if ($role === 'assessor'): ?>
                    <!-- Professional Details Card -->
                    <div class="card shadow-sm border-0 mb-4 info-card">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-bold" style="color: #040e1c;"><i
                                    class="bi bi-briefcase me-2"></i>Professional Details</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="text-muted small">Academic Title</label>
                                    <p class="fw-bold mb-0">
                                        <?php echo htmlspecialchars($profile['academic_title'] ?? '—'); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small">Assessor Type</label>
                                    <p class="fw-bold mb-0">
                                        <span
                                            class="badge <?php echo ($profile['assessor_type'] == 'Lecturer') ? 'bg-primary' : 'bg-info'; ?>">
                                            <?php echo htmlspecialchars($profile['assessor_type'] ?? '—'); ?>
                                        </span>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small">Specialisation</label>
                                    <p class="fw-bold mb-0">
                                        <?php echo htmlspecialchars($profile['specialisation'] ?? '—'); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small">Office Phone</label>
                                    <p class="fw-bold mb-0"><?php echo htmlspecialchars($profile['office_phone'] ?? '—'); ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small">Max Students Capacity</label>
                                    <p class="fw-bold mb-0"><?php echo htmlspecialchars($profile['max_students'] ?? '0'); ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small">Currently Assigned</label>
                                    <p class="fw-bold mb-0"><?php echo $current_students; ?> students</p>
                                    <?php
                                    $max_capacity = $profile['max_students'] ?? 10;
                                    $capacity_percent = $max_capacity > 0 ? ($current_students / $max_capacity) * 100 : 0;
                                    $fill_class = '';
                                    if ($capacity_percent >= 90)
                                        $fill_class = 'danger';
                                    elseif ($capacity_percent >= 70)
                                        $fill_class = 'warning';
                                    ?>
                                    <div class="capacity-bar">
                                        <div class="capacity-fill <?php echo $fill_class; ?>"
                                            style="width: <?php echo min($capacity_percent, 100); ?>%"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small">Availability Status</label>
                                    <p>
                                        <span
                                            class="badge <?php echo ($profile['available'] ?? false) ? 'bg-success' : 'bg-danger'; ?>">
                                            <i
                                                class="bi <?php echo ($profile['available'] ?? false) ? 'bi-check-circle' : 'bi-x-circle'; ?> me-1"></i>
                                            <?php echo ($profile['available'] ?? false) ? 'Accepting Students' : 'Full / Unavailable'; ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Security Settings Card -->
                <div class="card shadow-sm border-0 info-card">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="mb-0 fw-bold" style="color: #040e1c;">
                            <i class="bi bi-shield-lock-fill me-2"></i>
                            Security Settings
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <div class="mb-4">
                                <label class="form-label fw-bold text-secondary">Current Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                    <input type="password" name="current_password" class="form-control"
                                        placeholder="Required to authorize changes" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold text-secondary" for="new_password">
                                        New Password
                                        <span id="newPasswordLight" class="password-light" aria-hidden="true"></span>
                                    </label>
                                    <input type="password" id="new_password" name="new_password" class="form-control"
                                        placeholder="Min. 8 characters" required>
                                    <small id="newPasswordHint" class="text-primary password-hint-hidden">Must be at
                                        least 8 characters.</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold text-secondary" for="confirm_password">
                                        Confirm New Password
                                        <span id="confirmPasswordLight" class="password-light"
                                            aria-hidden="true"></span>
                                    </label>
                                    <input type="password" id="confirm_password" name="confirm_password"
                                        class="form-control" placeholder="Re-type new password" required>
                                </div>
                            </div>

                            <div class="mt-4 d-flex justify-content-between align-items-center">
                                <small class="text-muted"><i class="bi bi-info-circle"></i> Password must be at least 8
                                    characters.</small>
                                <button type="submit" name="update_password" class="btn btn-primary px-5 shadow-sm">
                                    Update Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Navigation Links -->
                <div class="mt-4 text-center">
                    <a href="assessor_dashboard.php" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                    <a href="assigned.php" class="btn btn-outline-primary">
                        <i class="bi bi-people"></i> View Assigned Students
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var newPasswordInput = document.getElementById('new_password');
            var confirmPasswordInput = document.getElementById('confirm_password');
            var newPasswordLight = document.getElementById('newPasswordLight');
            var confirmPasswordLight = document.getElementById('confirmPasswordLight');
            var newPasswordHint = document.getElementById('newPasswordHint');

            if (!newPasswordInput || !confirmPasswordInput || !newPasswordLight || !confirmPasswordLight) {
                return;
            }

            function setInputState(input, isValid) {
                input.classList.remove('password-input-valid', 'password-input-invalid');
                input.classList.add(isValid ? 'password-input-valid' : 'password-input-invalid');
            }

            function setLightState(light, state) {
                if (state === null) {
                    light.style.backgroundColor = '#adb5bd';
                    return;
                }
                light.style.backgroundColor = state ? '#198754' : '#0d6efd';
            }

            function validatePasswords() {
                var newPassword = newPasswordInput.value;
                var confirmPassword = confirmPasswordInput.value;
                var hasNewPasswordInput = newPassword.length > 0;
                var hasConfirmPasswordInput = confirmPassword.length > 0;

                var isLengthValid = newPassword.length >= 8;
                var isConfirmValid = hasConfirmPasswordInput && confirmPassword === newPassword;

                if (!hasNewPasswordInput) {
                    newPasswordInput.classList.remove('password-input-valid', 'password-input-invalid');
                    setLightState(newPasswordLight, null);
                    if (newPasswordHint) {
                        newPasswordHint.classList.add('password-hint-hidden');
                    }
                } else {
                    setInputState(newPasswordInput, isLengthValid);
                    setLightState(newPasswordLight, isLengthValid);
                    if (newPasswordHint) {
                        if (isLengthValid) {
                            newPasswordHint.classList.add('password-hint-hidden');
                        } else {
                            newPasswordHint.classList.remove('password-hint-hidden');
                        }
                    }
                }

                if (!hasConfirmPasswordInput) {
                    confirmPasswordInput.classList.remove('password-input-valid', 'password-input-invalid');
                    setLightState(confirmPasswordLight, null);
                } else {
                    setInputState(confirmPasswordInput, isConfirmValid);
                    setLightState(confirmPasswordLight, isConfirmValid);
                }
            }

            newPasswordInput.addEventListener('input', validatePasswords);
            confirmPasswordInput.addEventListener('input', validatePasswords);

            validatePasswords();
        });
    </script>

</body>

</html>