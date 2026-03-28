<?php
session_start();
include 'config.php';

$message = "";
$editingAssessor = null;

// --------------------------------------------------------
// Auto-generate next assessor_id (A001, A002, ...)
// --------------------------------------------------------
function generateNextAssessorId($conn) {
    $result = $conn->query("SELECT assessor_id FROM users WHERE assessor_id IS NOT NULL ORDER BY assessor_id DESC LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $last = $result->fetch_assoc()['assessor_id'];
        $num  = intval(substr($last, 1)) + 1;
    } else {
        $num = 1;
    }
    return 'A' . str_pad($num, 3, '0', STR_PAD_LEFT);
}

// --------------------------------------------------------
// ADD Assessor
// --------------------------------------------------------
if (isset($_POST['add_assessor'])) {
    $email       = trim($_POST['email']);
    $pass        = trim($_POST['password']);
    $name        = trim($_POST['full_name']);
    $department  = trim($_POST['department']);
    $title       = trim($_POST['academic_title']);
    $office_loc  = trim($_POST['office_location']);
    $office_ph   = trim($_POST['office_phone']);
    $specialisation = trim($_POST['specialisation']);
    $max_students   = intval($_POST['max_students']);

    // Check duplicate email
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-danger'>Error: Email <strong>" . htmlspecialchars($email) . "</strong> is already registered.</div>";
    } else {
        $new_assessor_id = generateNextAssessorId($conn);
        $pass = password_hash($pass, PASSWORD_DEFAULT);

        // Insert into users (user_id stays NULL for assessors)
        $stmt = $conn->prepare("INSERT INTO users (user_id, assessor_id, email, password, full_name, role) VALUES (NULL, ?, ?, ?, ?, 'assessor')");
        $stmt->bind_param("ssss", $new_assessor_id, $email, $pass, $name);

        if ($stmt->execute()) {
            // Insert into assessor_profiles
            $prof = $conn->prepare("INSERT INTO assessor_profiles (assessor_id, department, academic_title, office_location, office_phone, specialisation, max_students, available) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
            $prof->bind_param("ssssssi", $new_assessor_id, $department, $title, $office_loc, $office_ph, $specialisation, $max_students);
            $prof->execute();

            $message = "<div class='alert alert-success'>Assessor <strong>" . htmlspecialchars($name) . "</strong> registered with ID <strong>{$new_assessor_id}</strong>.</div>";
        } else {
            $message = "<div class='alert alert-danger'>Database error: " . htmlspecialchars($conn->error) . "</div>";
        }
    }
}

// --------------------------------------------------------
// DELETE Assessor
// --------------------------------------------------------
if (isset($_GET['delete_assessor'])) {
    $del_id = $_GET['delete_assessor'];

    // assessor_profiles has ON DELETE CASCADE from users, so deleting from users is enough
    $stmt = $conn->prepare("DELETE FROM users WHERE assessor_id = ? AND role = 'assessor'");
    $stmt->bind_param("s", $del_id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        header("Location: " . basename(__FILE__) . "?msg=deleted");
        exit();
    }
}

// --------------------------------------------------------
// EDIT / UPDATE Assessor Password
// --------------------------------------------------------
if (isset($_GET['edit_password'])) {
    $edit_id = trim($_GET['edit_password']);
    $stmt = $conn->prepare("SELECT assessor_id, full_name, email FROM users WHERE assessor_id = ? AND role = 'assessor'");
    $stmt->bind_param("s", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $editingAssessor = $result->fetch_assoc();
    } else {
        $message = "<div class='alert alert-danger'>Assessor not found.</div>";
    }
}

if (isset($_POST['update_password'])) {
    $assessor_id = trim($_POST['assessor_id']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if ($new_password === '' || $confirm_password === '') {
        $message = "<div class='alert alert-danger'>Please enter both new password fields.</div>";
    } elseif ($new_password !== $confirm_password) {
        $message = "<div class='alert alert-danger'>Passwords do not match.</div>";
    } else {
        $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE assessor_id = ? AND role = 'assessor'");
        $stmt->bind_param("ss", $hashedPassword, $assessor_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "<div class='alert alert-success'>Password for assessor <strong>" . htmlspecialchars($assessor_id) . "</strong> has been updated.</div>";
            $editingAssessor = null;
        } else {
            $message = "<div class='alert alert-danger'>Unable to update password. Please try again.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Assessors - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="background">

<nav class="main-nav">
    <div class="nav-container">
        <a class="navbar-logo" href="main.php">Home</a>
        <div class="nav-right">
            <a class="logout-btn" href="logout.php">Log Out</a>
        </div>
    </div>
</nav>

<div class="page-container">
    <?php echo $message; ?>
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-info">Assessor removed successfully.</div>
    <?php endif; ?>

    <?php if ($editingAssessor): ?>
        <div class="content-card">
            <h2 class="section-title">Update Password for <?php echo htmlspecialchars($editingAssessor['full_name']); ?> (<?php echo htmlspecialchars($editingAssessor['assessor_id']); ?>)</h2>
            <form method="POST" action="<?php echo basename(__FILE__); ?>" class="form-grid-2">
                <input type="hidden" name="assessor_id" value="<?php echo htmlspecialchars($editingAssessor['assessor_id']); ?>">
                <div class="form-field">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-input" required>
                </div>
                <div class="form-field">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-input" required>
                </div>
                <div class="form-actions2 span-2">
                    <button type="submit" name="update_password" class="button button-primary">Save Password</button>
                    <a href="<?php echo basename(__FILE__); ?>" class="button button-outline">Cancel</a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Register New Assessor -->
    <div class="content-card">
        <h2 class="section-title">Register New Assessor</h2>
        <form method="POST" action="<?php echo basename(__FILE__); ?>" class="form-grid-3">

            <div class="form-field">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-input" placeholder="e.g. Dr. Adam Smith" required>
            </div>
            <div class="form-field">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-input" required>
            </div>
            <div class="form-field">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-input" required>
            </div>
            <div class="form-field">
                <label class="form-label">Academic Title</label>
                <select name="academic_title" class="form-select">
                    <option value="">-- Select --</option>
                    <option value="Dr">Dr</option>
                    <option value="Prof">Prof</option>
                    <option value="Assoc Prof">Assoc Prof</option>
                    <option value="Mr">Mr</option>
                    <option value="Ms">Ms</option>
                    <option value="Mrs">Mrs</option>
                </select>
            </div>
            <div class="form-field span-2">
                <label class="form-label">Department</label>
                <input type="text" name="department" class="form-input" placeholder="e.g. School of Computer Science" required>
            </div>
            <div class="form-field">
                <label class="form-label">Office Location</label>
                <input type="text" name="office_location" class="form-input" placeholder="e.g. Block A, Room 203">
            </div>
            <div class="form-field">
                <label class="form-label">Office Phone</label>
                <input type="text" name="office_phone" class="form-input" placeholder="e.g. +60 3-8924 8000">
            </div>
            <div class="form-field">
                <label class="form-label">Max Students</label>
                <input type="number" name="max_students" class="form-input" value="10" min="1" max="100" required>
            </div>
            <div class="form-field span-3">
                <label class="form-label">Specialisation</label>
                <input type="text" name="specialisation" class="form-input" placeholder="e.g. Data Science, Machine Learning">
            </div>

            <div class="form-actions2">
                <button type="submit" name="add_assessor" class="button button-primary">Register Assessor</button>
            </div>
        </form>
    </div>

    <!-- Current Assessors Table -->
    <div class="content-card">
        <h2 class="section-title">Current Assessors</h2>
        <div class="table-scroll-container">
            <table class="data-table">
                <thead class="table-header">
                    <tr>
                        <th>Assessor ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Title</th>
                        <th>Office</th>
                        <th>Max Students</th>
                        <th>Available</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result = $conn->query("
                        SELECT u.assessor_id, u.full_name, u.email,
                               ap.department, ap.academic_title, ap.office_location,
                               ap.max_students, ap.available
                        FROM users u
                        LEFT JOIN assessor_profiles ap ON u.assessor_id = ap.assessor_id
                        WHERE u.role = 'assessor'
                        ORDER BY u.assessor_id ASC
                    ");
                    while ($row = $result->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['assessor_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['department'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($row['academic_title'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($row['office_location'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($row['max_students'] ?? '—'); ?></td>
                            <td>
                                <?php if ($row['available'] ?? false): ?>
                                    <span class="badge badge-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">No</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo basename(__FILE__); ?>?edit_password=<?php echo urlencode($row['assessor_id']); ?>"
                                   class="button button-outline button-sm">
                                    Reset Password
                                </a>
                                <a href="<?php echo basename(__FILE__); ?>?delete_assessor=<?php echo urlencode($row['assessor_id']); ?>"
                                   class="button button-outline-danger button-sm"
                                   onclick="return confirm('Remove <?php echo htmlspecialchars($row['full_name']); ?>?')">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>