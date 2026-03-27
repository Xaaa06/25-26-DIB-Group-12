<?php
session_start();
include 'config.php';

$message = "";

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Assessors - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="background">

<nav class="navbar navbar-expand-md navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="admin_dashboard.php">Admin Panel</a>
        <div class="ms-auto">
            <a class="btn btn-outline-warning btn-sm" href="logout.php">Log Out</a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <?php echo $message; ?>
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-info">Assessor removed successfully.</div>
    <?php endif; ?>

    <!-- Register New Assessor -->
    <div class="card p-4 shadow-sm mb-5 border-0">
        <h2 class="mb-4" style="color: #070c2b;">Register New Assessor</h2>
        <form method="POST" action="<?php echo basename(__FILE__); ?>" class="row g-3">

            <div class="col-md-4">
                <label class="form-label fw-bold">Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="e.g. Dr. Adam Smith" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Email Address</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Academic Title</label>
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
            <div class="col-md-8">
                <label class="form-label fw-bold">Department</label>
                <input type="text" name="department" class="form-control" placeholder="e.g. School of Computer Science" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Office Location</label>
                <input type="text" name="office_location" class="form-control" placeholder="e.g. Block A, Room 203">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Office Phone</label>
                <input type="text" name="office_phone" class="form-control" placeholder="e.g. +60 3-8924 8000">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Max Students</label>
                <input type="number" name="max_students" class="form-control" value="10" min="1" max="100" required>
            </div>
            <div class="col-md-12">
                <label class="form-label fw-bold">Specialisation</label>
                <input type="text" name="specialisation" class="form-control" placeholder="e.g. Data Science, Machine Learning">
            </div>

            <div class="col-12 text-end">
                <button type="submit" name="add_assessor" class="btn btn-primary px-5">Register Assessor</button>
            </div>
        </form>
    </div>

    <!-- Current Assessors Table -->
    <div class="card p-4 shadow-sm border-0">
        <h2 class="mb-4" style="color: #040e1c;">Current Assessors</h2>
        <table class="table table-hover align-middle">
            <thead class="table-dark">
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
                                <span class="badge bg-success">Yes</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">No</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?php echo basename(__FILE__); ?>?delete_assessor=<?php echo urlencode($row['assessor_id']); ?>"
                               class="btn btn-outline-danger btn-sm"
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

</body>
</html>