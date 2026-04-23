<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: index.php');
    exit;
}

$role = $_SESSION['role'];
$selected_internship_id = isset($_GET['internship_id']) ? (int) $_GET['internship_id'] : 0;
$selected_assessor_role = isset($_GET['role']) ? $_GET['role'] : null;

// If no internship_id is provided, redirect back
if ($selected_internship_id <= 0) {
    if ($role === 'admin') {
        header('Location: results.php');
    } else {
        header('Location: assessor_dashboard.php');
    }
    exit;
}

if ($role === 'admin') {
    // Default to Lecturer comments unless Supervisor is explicitly requested
    if ($selected_assessor_role !== 'Supervisor') {
        $selected_assessor_role = 'Lecturer';
    }
    
    // For admin: Show comment for the specific internship and role
    $sql = "SELECT
                students.student_id,
                students.student_name,
                internships.internship_id,
                assessments.assessor_role,
                assessments.final_score,
                assessments.comments
            FROM students
            LEFT JOIN internships
                ON students.student_id = internships.student_id
            LEFT JOIN assessments
                ON internships.internship_id = assessments.internship_id
            WHERE internships.internship_id = ?
            AND assessments.assessor_role = ?
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $selected_internship_id, $selected_assessor_role);
} elseif ($role === 'assessor') {
    $assessor_id = $_SESSION['assessor_id'];
    
    // First, get the assessor's role
    $role_query = "SELECT assessor_type FROM assessor_profiles WHERE assessor_id = ?";
    $role_stmt = $conn->prepare($role_query);
    $role_stmt->bind_param("s", $assessor_id);
    $role_stmt->execute();
    $role_result = $role_stmt->get_result();
    $assessor_role_row = $role_result->fetch_assoc();
    $assessor_role = $assessor_role_row ? $assessor_role_row['assessor_type'] : 'Lecturer';
    $role_stmt->close();
    
    // Convert Industry Supervisor to Supervisor for assessment role matching
    $assessment_role = ($assessor_role === 'Industry Supervisor') ? 'Supervisor' : $assessor_role;
    
    // For assessor: Show only their own assessment for this student
    if ($assessment_role === 'Lecturer') {
        $sql = "SELECT
                    students.student_id,
                    students.student_name,
                    internships.internship_id,
                    assessments.assessor_role,
                    assessments.final_score,
                    assessments.comments
                FROM students
                INNER JOIN internships
                    ON students.student_id = internships.student_id
                LEFT JOIN assessments
                    ON internships.internship_id = assessments.internship_id AND assessments.assessor_role = 'Lecturer'
                WHERE internships.lecturer_id = ?
                AND internships.internship_id = ?
                LIMIT 1";
    } else {
        $sql = "SELECT
                    students.student_id,
                    students.student_name,
                    internships.internship_id,
                    assessments.assessor_role,
                    assessments.final_score,
                    assessments.comments
                FROM students
                INNER JOIN internships
                    ON students.student_id = internships.student_id
                LEFT JOIN assessments
                    ON internships.internship_id = assessments.internship_id AND assessments.assessor_role = 'Supervisor'
                WHERE internships.supervisor_id = ?
                AND internships.internship_id = ?
                LIMIT 1";
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $assessor_id, $selected_internship_id);
} else {
    die('Access denied.');
}

$stmt->execute();
$result = $stmt->get_result();
$comment_row = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Comment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .comment-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .results-header-row {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            width: 100%;
        }

        .results-header-row .back-link-btn {
            margin: 0;
        }

        .comment-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .comment-header {
            background: linear-gradient(135deg, #004285 0%, #0c5bad 100%);
            color: white;
            padding: 20px;
        }
        .comment-body {
            padding: 25px;
        }
        .comment-label {
            font-weight: 600;
            color: #004285;
            margin-bottom: 5px;
        }
        .comment-text {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 10px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .score-badge {
            font-size: 24px;
            font-weight: bold;
            color: #004285;
        }
        .role-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .role-lecturer {
            background-color: #004285;
            color: white;
        }
        .role-supervisor {
            background-color: #17a2b8;
            color: white;
        }
    </style>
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

<br>
<div class="container comment-container">
    <div class="results-header-row">
        <?php if ($role === 'admin'): ?>
            <a href="results.php" class="header-action-btn back-link-btn">← Back to Results</a>
        <?php else: ?>
            <a href="assessor_dashboard.php" class="header-action-btn back-link-btn">← Back to Dashboard</a>
        <?php endif; ?>
    </div>

    <?php if ($comment_row && !empty($comment_row['comments'])): ?>
        <div class="comment-card mt-3">
            <div class="comment-header">
                <h3 class="mb-2">Assessment Comment</h3>
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Student:</strong> <?php echo htmlspecialchars($comment_row['student_name']); ?> 
                        (<?php echo htmlspecialchars($comment_row['student_id']); ?>)
                    </div>
                    <?php if ($role === 'admin'): ?>
                        <span class="role-badge <?php echo $comment_row['assessor_role'] === 'Lecturer' ? 'role-lecturer' : 'role-supervisor'; ?>">
                            <?php echo htmlspecialchars($comment_row['assessor_role']); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="comment-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="comment-label">Final Score</div>
                        <div class="score-badge">
                            <?php echo $comment_row['final_score'] ? number_format((float)$comment_row['final_score'], 2) . '%' : 'Not graded'; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="comment-label">Internship ID</div>
                        <div><?php echo htmlspecialchars($comment_row['internship_id']); ?></div>
                    </div>
                </div>
                <div class="comment-label">Comment</div>
                <div class="comment-text">
                    <?php echo nl2br(htmlspecialchars($comment_row['comments'])); ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-warning text-center mt-5">
            <h4>No Comment Found</h4>
            <p>No assessment comment exists for this student.</p>
            <?php if ($role === 'admin'): ?>
                <a href="results.php" class="btn btn-primary">Return to Results</a>
            <?php else: ?>
                <a href="assessor_dashboard.php" class="btn btn-primary mt-3">Return to Dashboard</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>