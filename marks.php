<?php
session_start();
// will fix the boundary bug soon (JAE)
// Redirect if not logged in or not an assessor
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'assessor') {
    header('Location: index.php');
    exit();
}

$assessor_id = $_SESSION['user_id'];
$conn = new mysqli("localhost", "root", "root", "comp1044_database");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $internship_id       = $_POST['internship_id'];
    $undertaking_tasks   = floatval($_POST['undertaking_tasks']);
    $health_safety       = floatval($_POST['health_safety']);
    $theory_use          = floatval($_POST['theory_use']);
    $report_presentation = floatval($_POST['report_presentation']);
    $language_clarity    = floatval($_POST['language_clarity']);
    $lifelong_learning   = floatval($_POST['lifelong_learning']);
    $project_management  = floatval($_POST['project_management']);
    $time_management     = floatval($_POST['time_management']);
    $comments            = $conn->real_escape_string($_POST['comments']);

    // Weightages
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

    // max marks should be > , else 10 = fail
    // Also system should alert and not crash if value over/underbound
    $max_marks = [
        'undertaking_tasks'   > 10,
        'health_safety'       > 10,
        'theory_use'          > 10,
        'report_presentation' > 15,
        'language_clarity'    > 10,
        'lifelong_learning'   > 15,
        'project_management'  > 15,
        'time_management'     > 15
    ];

    //marks conversion
    $undertaking_tasks   = $undertaking_tasks   / $max_marks['undertaking_tasks']   * 100;
    $health_safety       = $health_safety       / $max_marks['health_safety']       * 100;
    $theory_use          = $theory_use          / $max_marks['theory_use']          * 100;
    $report_presentation = $report_presentation / $max_marks['report_presentation'] * 100;
    $language_clarity    = $language_clarity    / $max_marks['language_clarity']    * 100;
    $lifelong_learning   = $lifelong_learning   / $max_marks['lifelong_learning']   * 100;
    $project_management  = $project_management  / $max_marks['project_management']  * 100;
    $time_management     = $time_management     / $max_marks['time_management']     * 100;

    $final_score = (
        $undertaking_tasks   * $weights['undertaking_tasks'] +
        $health_safety       * $weights['health_safety'] +
        $theory_use          * $weights['theory_use'] +
        $report_presentation * $weights['report_presentation'] +
        $language_clarity    * $weights['language_clarity'] +
        $lifelong_learning   * $weights['lifelong_learning'] +
        $project_management  * $weights['project_management'] +
        $time_management     * $weights['time_management']
    );
    $final_score = round($final_score, 2);

    $check = $conn->query("SELECT * FROM assessments WHERE internship_id = '$internship_id'");
    if ($check->num_rows > 0) {
        // Update existing
        $conn->query("
            UPDATE assessments SET
                undertaking_tasks='$undertaking_tasks',
                health_safety='$health_safety',
                theory_use='$theory_use',
                report_presentation='$report_presentation',
                language_clarity='$language_clarity',
                lifelong_learning='$lifelong_learning',
                project_management='$project_management',
                time_management='$time_management',
                final_score='$final_score',
                comments='$comments'
            WHERE internship_id='$internship_id'
        ");
    } else {
        // Insert new
        $conn->query("
            INSERT INTO assessments
                (internship_id, undertaking_tasks, health_safety, theory_use, report_presentation,
                 language_clarity, lifelong_learning, project_management, time_management, final_score, comments)
            VALUES
                ('$internship_id', '$undertaking_tasks', '$health_safety', '$theory_use', '$report_presentation',
                 '$language_clarity', '$lifelong_learning', '$project_management', '$time_management', '$final_score', '$comments')
        ");
    }

    $message = "Marks saved successfully!";
}

// Fetch assigned students for dropdown
$students = $conn->query("
    SELECT s.student_name, s.student_id, i.internship_id, i.company_name
    FROM students s
    JOIN internships i ON s.student_id = i.student_id
    WHERE i.assessor_id = '$assessor_id'
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Enter Assessment Marks</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
    <h2 class="page-title">Enter Assessment Marks</h2>

    <?php if(isset($message)) { echo "<div class='alert alert-success'>$message</div>"; } ?>

    <form method="POST" class="mt-4">
        <!-- Select Student -->
        <div class="mb-3">
            <label for="internship_id" class="form-label">Select Student:</label>
            <select class="form-select" name="internship_id" required>
                <option value="">-- Choose Student --</option>
                <?php while($row = $students->fetch_assoc()) { ?>
                    <option value="<?php echo $row['internship_id']; ?>">
                        <?php echo $row['student_name'] . " (" . $row['company_name'] . ")"; ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <!--Assessment Part-->
        <?php
        $components = [
            'undertaking_tasks'   => 'Undertaking Tasks/Projects (10%)',
            'health_safety'       => 'Health and Safety Requirements (10%)',
            'theory_use'          => 'Connectivity and Use of Theoretical Knowledge (10%)',
            'report_presentation' => 'Report Presentation (15%)',
            'language_clarity'    => 'Clarity of Language and Illustration (10%)',
            'lifelong_learning'   => 'Lifelong Learning Activities (15%)',
            'project_management'  => 'Project Management (15%)',
            'time_management'     => 'Time Management (15%)'
        ];

        foreach($components as $key => $label) { ?>
            <div class="mb-3">
                <label class="form-label">
                    <?php echo $label; ?> <span style="color:red">*</span>
                </label>
                <input type="number" name="<?php echo $key; ?>" min="0" max="100" step="0.01" class="form-control" required>
            </div>
        <?php } ?>

        <div class="mb-3">
            <label class="form-label">Comments:</label>
            <textarea name="comments" class="form-control" rows="4" placeholder="Optional comments"></textarea>
        </div>

        <button type="submit" class="btn btn-primary save-btn">Save Marks</button>
    </form>
</div>

</body>
</html>