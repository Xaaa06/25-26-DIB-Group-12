<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'assessor') {
    header('Location: index.php');
    exit();
}

$assessor_id = $_SESSION['assessor_id']; // was $_SESSION['user_id']
$conn = new mysqli("localhost", "root", "root", "comp1044_database");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$weights = [
    'undertaking_tasks'   => 0.10,
    'health_safety'       => 0.10,
    'theory_use'          => 0.10,
    'report_presentation' => 0.15,
    'language_clarity'    => 0.10,
    'lifelong_learning'   => 0.15,
    'project_management'  => 0.15,
    'time_management'     => 0.15
];

$max_marks = [
    'undertaking_tasks'   => 10,
    'health_safety'       => 10,
    'theory_use'          => 10,
    'report_presentation' => 15,
    'language_clarity'    => 10,
    'lifelong_learning'   => 15,
    'project_management'  => 15,
    'time_management'     => 15
];

$components = [
    'undertaking_tasks'   => 'Undertaking Tasks/Projects',
    'health_safety'       => 'Health and Safety Requirements',
    'theory_use'          => 'Connectivity and Use of Theoretical Knowledge',
    'report_presentation' => 'Report Presentation',
    'language_clarity'    => 'Clarity of Language and Illustration',
    'lifelong_learning'   => 'Lifelong Learning Activities',
    'project_management'  => 'Project Management',
    'time_management'     => 'Time Management'
];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $internship_id = $_POST['internship_id'];
    
    if (empty($internship_id)) {
        $errors[] = "Please select a student.";
    }

    $scores = [];
    $missing_fields = [];
    
    // Check each component is filled
    foreach ($components as $key => $label) {
        if (!isset($_POST[$key]) || $_POST[$key] === '') {
            $missing_fields[] = htmlspecialchars($label);
        } else {
            $val = floatval($_POST[$key]);
            $max = $max_marks[$key];

            if ($val < 0 || $val > $max) {
                $errors[] = "Invalid value for <strong>" . htmlspecialchars($components[$key]) . "</strong>: must be between 0 and $max.";
            }
            $scores[$key] = $val;
        }
    }
    
    if (!empty($missing_fields)) {
        $errors[] = "Please fill in all assessment components: " . implode(", ", $missing_fields);
    }

    $comments = $conn->real_escape_string($_POST['comments']);

    if (empty($errors)) {
        $final_score = 0;
        foreach ($components as $key => $_) {
            $final_score += ($scores[$key] / $max_marks[$key]) * $weights[$key];
        }
        $final_score = round($final_score * 100, 2); // as % out of 100

        $check = $conn->query("SELECT * FROM assessments WHERE internship_id = '$internship_id'");
        if ($check->num_rows > 0) {
            $set_clauses = implode(', ', array_map(
                fn($k) => "$k='{$scores[$k]}'", array_keys($scores)
            ));
            $conn->query("
                UPDATE assessments SET
                    $set_clauses,
                    final_score='$final_score',
                    comments='$comments'
                WHERE internship_id='$internship_id'
            ");
        } else {
            $keys   = implode(', ', array_keys($scores));
            $values = implode(', ', array_map(fn($v) => "'$v'", array_values($scores)));
            $conn->query("
                INSERT INTO assessments
                    (internship_id, $keys, final_score, comments)
                VALUES
                    ('$internship_id', $values, '$final_score', '$comments')
            ");
        }

        $message = "Marks saved successfully!";
        
        unset($_POST);
    }
}

$stmt = $conn->prepare("
    SELECT s.student_name, s.student_id, i.internship_id, i.company_name
    FROM students s
    JOIN internships i ON s.student_id = i.student_id
    WHERE i.assessor_id = ?
");
$stmt->bind_param("s", $assessor_id); 
$stmt->execute();
$students = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Enter Assessment Marks</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="style.js"></script>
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
    <h2 class="page-title">Enter Assessment Marks</h2>

    <?php if (isset($message)): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?php echo $e; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" class="mt-4" id="assessmentForm" novalidate>
        <!-- Select Student -->
        <div class="mb-3">
            <label for="internship_id" class="form-label">Select Student: <span style="color:red">*</span></label>
            <select class="form-select" name="internship_id" id="internship_id" required>
                <option value="">-- Choose Student --</option>
                <?php while ($row = $students->fetch_assoc()): ?>
                    <option value="<?php echo $row['internship_id']; ?>"
                        <?php echo (isset($_POST['internship_id']) && $_POST['internship_id'] == $row['internship_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($row['student_name']) . " (" . htmlspecialchars($row['company_name']) . ")"; ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <div class="invalid-feedback" id="internshipError">
                Please select a student.
            </div>
        </div>

        <!-- Assessment Components -->
        <?php foreach ($components as $key => $label):
            $max  = $max_marks[$key];
            $pct  = intval($weights[$key] * 100);
            $prev = isset($_POST[$key]) ? htmlspecialchars($_POST[$key]) : '';
        ?>
            <div class="mb-3">
                <label class="form-label">
                    <?php echo htmlspecialchars($label); ?>
                    <span class="text-muted">(<?php echo $pct; ?>%)</span>
                    <span style="color:red">*</span>
                </label>
                <input
                    type="number"
                    name="<?php echo $key; ?>"
                    id="<?php echo $key; ?>"
                    min="0"
                    max="<?php echo $max; ?>"
                    step="0.01"
                    class="form-control"
                    value="<?php echo $prev; ?>"
                    required
                    oninput="validateField(this, <?php echo $max; ?>)"
                >
                <div class="invalid-feedback">
                    Please enter a value between 0 and <?php echo $max; ?>.
                </div>
            </div>
        <?php endforeach; ?>

        <div class="mb-3">
            <label class="form-label">Comments:</label>
            <textarea name="comments" class="form-control" rows="4" placeholder="Optional comments"><?php echo isset($_POST['comments']) ? htmlspecialchars($_POST['comments']) : ''; ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary save-btn" onclick="return validateForm()">Save Marks</button>
    </form>
</div>

</body>
</html>