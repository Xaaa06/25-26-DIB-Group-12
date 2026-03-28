<?php
session_start();
include 'config.php';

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
    $new_pass     = trim($_POST['new_password']);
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
            $new_hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->bind_param("si", $new_hashed_pass, $userId);
            
            if ($update->execute()) {
                $message = "<div class='alert alert-success shadow-sm'>✔ Password updated successfully!</div>";
            } else {
                $message = "<div class='alert alert-danger shadow-sm'>Database Error. Please try again.</div>";
            }
            $update->close();
        } else {
            $message = "<div class='alert alert-danger shadow-sm'>Current password is incorrect.</div>";
        }
        $stmt->close();
    }
}

// 3. Fetch Comprehensive Profile Data (User + Assessor Specifics)
$query = "SELECT u.full_name, u.email, u.role, ap.* FROM users u 
          LEFT JOIN assessor_profiles ap ON u.assessor_id = ap.assessor_id 
          WHERE u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="background">

<nav class="main-nav">
    <div class="nav-container">
        <a class="navbar-logo" href="main.php">My Profile</a>
        <div class="nav-right">
            <a class="logout-btn" href="logout.php">Log Out</a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <?php echo $message; ?>
    
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-0 text-center p-4 h-100">
                <div class="card-body">
                    <div class="bg-light rounded-circle d-inline-block p-4 mb-3 border">
                        <i class="bi bi-person-bounding-box" style="font-size: 3.5rem; color: #040e1c;"></i>
                    </div>
                    <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($profile['full_name']); ?></h4>
                    <span class="badge bg-secondary mb-3 text-uppercase"><?php echo htmlspecialchars($profile['role']); ?></span>
                    
                    <hr class="my-4">
                    
                    <div class="text-start">
                        <p class="small text-muted text-uppercase fw-bold mb-1">Email</p>
                        <p class="mb-3 border-bottom pb-2"><?php echo htmlspecialchars($profile['email']); ?></p>
                        
                        <?php if($role === 'assessor'): ?>
                            <p class="small text-muted text-uppercase fw-bold mb-1">Department</p>
                            <p class="mb-3 border-bottom pb-2"><?php echo htmlspecialchars($profile['department'] ?? 'Not Set'); ?></p>
                            
                            <p class="small text-muted text-uppercase fw-bold mb-1">Office</p>
                            <p class="mb-0"><?php echo htmlspecialchars($profile['office_location'] ?? 'Not Assigned'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <?php if($role === 'assessor'): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold" style="color: #040e1c;"><i class="bi bi-briefcase me-2"></i>Professional Details</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="text-muted small">Academic Title</label>
                            <p class="fw-bold"><?php echo htmlspecialchars($profile['academic_title'] ?? '—'); ?></p>
                        </div>
                        <div class="col-6">
                            <label class="text-muted small">Specialisation</label>
                            <p class="fw-bold"><?php echo htmlspecialchars($profile['specialisation'] ?? '—'); ?></p>
                        </div>
                        <div class="col-6">
                            <label class="text-muted small">Max Students</label>
                            <p class="fw-bold"><?php echo htmlspecialchars($profile['max_students'] ?? '0'); ?></p>
                        </div>
                        <div class="col-6">
                            <label class="text-muted small">Availability</label>
                            <p><span class="badge <?php echo ($profile['available'] ?? false) ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ($profile['available'] ?? false) ? 'Accepting Students' : 'Full / Unavailable'; ?>
                            </span></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0">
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
                                <input type="password" name="current_password" class="form-control" placeholder="Required to authorize changes" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-secondary">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="Min. 8 characters" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-secondary">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Re-type new password" required>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-between align-items-center">
                            <small class="text-muted"><i class="bi bi-info-circle"></i> Password must be at least 8 characters.</small>
                            <button type="submit" name="update_password" class="btn btn-primary px-5 shadow-sm">
                                Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>