<?php
session_start();
include 'config.php';

// redirect to login if not authenticated
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role === 'admin') {
    $dashboard_link = 'admin_dashboard.php';
    $sql = "SELECT
                students.student_id,
                students.student_name,
                students.email,
                internships.internship_id,
                internships.company_name,

                assessments.undertaking_tasks,
                assessments.health_safety,
                assessments.theory_use,
                assessments.report_presentation,
                assessments.language_clarity,
                assessments.lifelong_learning,
                assessments.project_management,
                assessments.time_management,
                assessments.final_score,
                assessments.comments

            FROM students
            LEFT JOIN internships
                ON students.student_id = internships.student_id
            LEFT JOIN assessments
                ON internships.internship_id = assessments.internship_id
            ORDER BY
                CASE
                    WHEN internships.company_name IS NULL OR internships.company_name = '' THEN 1
                    ELSE 0
                END,
                students.student_name ASC";

    $stmt = $conn->prepare($sql);
} elseif ($role === 'assessor') {
    $dashboard_link = 'assessor_dashboard.php';
    $sql = "SELECT
                students.student_id,
                students.student_name,
                students.email,
                internships.internship_id,
                internships.company_name,

                assessments.undertaking_tasks,
                assessments.health_safety,
                assessments.theory_use,
                assessments.report_presentation,
                assessments.language_clarity,
                assessments.lifelong_learning,
                assessments.project_management,
                assessments.time_management,
                assessments.final_score,
                assessments.comments

            FROM students
            INNER JOIN internships
                ON students.student_id = internships.student_id
            LEFT JOIN assessments
                ON internships.internship_id = assessments.internship_id
            WHERE internships.assessor_id = ?
            ORDER BY
                CASE
                    WHEN internships.company_name IS NULL OR internships.company_name = '' THEN 1
                    ELSE 0
                END,
                students.student_name ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
} else {
    die("Access denied.");
}

$stmt->execute();
$result = $stmt->get_result();

// Define max marks for each component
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Main</title>
    <!--Connect to external website for styling (unique solution maybe :/, JUN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="style.js"></script>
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

    <br>
    <div class="results-header-row">
        <a href="<?php echo htmlspecialchars($dashboard_link); ?>" class="header-action-btn back-link-btn">Back</a>
        <h2 class="page-title">Assessment Results</h2>
        <button type="button" id="filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false" aria-controls="filter-panel">
            Filter
        </button>
    </div>

    <div id="filter-panel" class="filter-panel" hidden>
        <div class="filter-panel-inner">
            <h3 class="filter-title">Filter Options</h3>
            <div class="filter-grid">
                <div class="filter-field">
                    <label class="filter-label" for="filter-student-id">Student ID</label>
                    <input type="text" id="filter-student-id" class="filter-input" placeholder="Search Student ID">
                </div>

                <div class="filter-field">
                    <label class="filter-label" for="filter-student-name">Student Name</label>
                    <input type="text" id="filter-student-name" class="filter-input" placeholder="Search Student Name">
                </div>

                <div class="filter-field">
                    <label class="filter-label" for="filter-company">Company</label>
                    <input type="text" id="filter-company" class="filter-input" placeholder="Search Company">
                </div>

                <div class="filter-field">
                    <label class="filter-label" for="filter-status">Status</label>
                    <select id="filter-status" class="filter-select">
                        <option value="all">All</option>
                        <option value="graded">Graded</option>
                        <option value="ungraded">Ungraded</option>
                    </select>
                </div>
            </div>

            <div class="filter-actions">
                <button type="button" id="filter-reset-btn" class="filter-btn reset-btn">Reset</button>
                <button type="button" id="filter-apply-btn" class="filter-btn apply-btn">Apply</button>
            </div>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="results-table">
            <thead>
                <tr>
                    <th class="id-col">Student ID</th>
                    <th class="name-col">Student Name</th>
                    <th class="company-col">
                        <span class="sort-label">Company</span>
                        <button
                            type="button"
                            id="company-sequence-toggle"
                            class="sort-btn"
                            data-unassigned-first="false"
                            aria-label="Toggle company sequence"
                        >
                            ⇅
                        </button>
                    </th>
                    <th class="num-col sortable-mark-header" data-sort-col="3">
                        <span class="sort-label">Undertaking (10%)</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort undertaking highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort undertaking lowest first">▼</button>
                    </th>
                    <th class="num-col sortable-mark-header" data-sort-col="4">
                        <span class="sort-label">Health (10%)</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort health highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort health lowest first">▼</button>
                    </th>
                    <th class="num-col sortable-mark-header" data-sort-col="5">
                        <span class="sort-label">Theory (10%)</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort theory highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort theory lowest first">▼</button>
                    </th>
                    <th class="num-col sortable-mark-header" data-sort-col="6">
                        <span class="sort-label">Report (15%)</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort report highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort report lowest first">▼</button>
                    </th>
                    <th class="num-col sortable-mark-header" data-sort-col="7">
                        <span class="sort-label">Language (10%)</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort language highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort language lowest first">▼</button>
                    </th>
                    <th class="num-col sortable-mark-header" data-sort-col="8">
                        <span class="sort-label">Lifelong (15%)</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort lifelong highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort lifelong lowest first">▼</button>
                    </th>
                    <th class="num-col sortable-mark-header" data-sort-col="9">
                        <span class="sort-label">Project (15%)</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort project highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort project lowest first">▼</button>
                    </th>
                    <th class="num-col sortable-mark-header" data-sort-col="10">
                        <span class="sort-label">Time (15%)</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort time highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort time lowest first">▼</button>
                    </th>
                    <th class="num-col sortable-mark-header" data-sort-col="11">
                        <span class="sort-label">Total (100%)</span>
                        <button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort total highest first">▲</button>
                        <button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort total lowest first">▼</button>
                    </th>
                    <th class="status-col">Status</th>
                    <th class="comment-col">Comment</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php $isGraded = !is_null($row['final_score']); ?>
                    <tr>
                        <td class="id-col"><?php echo htmlspecialchars($row['student_id']); ?></td>
                        <td class="name-col" title="<?php echo htmlspecialchars($row['student_name']); ?>">
                            <?php echo htmlspecialchars($row['student_name']); ?>
                        </td>
                        <td class="company-col"><?php echo htmlspecialchars($row['company_name'] ?? 'Not assigned'); ?></td>

                        <td class="num-col">
                            <?php 
                            if ($isGraded) {
                                $percentage = $row['undertaking_tasks'];
                                $raw_value = ($percentage / 100) * $max_marks['undertaking_tasks'];
                                echo htmlspecialchars(number_format($raw_value, 2));
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td class="num-col">
                            <?php 
                            if ($isGraded) {
                                $percentage = $row['health_safety'];
                                $raw_value = ($percentage / 100) * $max_marks['health_safety'];
                                echo htmlspecialchars(number_format($raw_value, 2));
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td class="num-col">
                            <?php 
                            if ($isGraded) {
                                $percentage = $row['theory_use'];
                                $raw_value = ($percentage / 100) * $max_marks['theory_use'];
                                echo htmlspecialchars(number_format($raw_value, 2));
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td class="num-col">
                            <?php 
                            if ($isGraded) {
                                $percentage = $row['report_presentation'];
                                $raw_value = ($percentage / 100) * $max_marks['report_presentation'];
                                echo htmlspecialchars(number_format($raw_value, 2));
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td class="num-col">
                            <?php 
                            if ($isGraded) {
                                $percentage = $row['language_clarity'];
                                $raw_value = ($percentage / 100) * $max_marks['language_clarity'];
                                echo htmlspecialchars(number_format($raw_value, 2));
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td class="num-col">
                            <?php 
                            if ($isGraded) {
                                $percentage = $row['lifelong_learning'];
                                $raw_value = ($percentage / 100) * $max_marks['lifelong_learning'];
                                echo htmlspecialchars(number_format($raw_value, 2));
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td class="num-col">
                            <?php 
                            if ($isGraded) {
                                $percentage = $row['project_management'];
                                $raw_value = ($percentage / 100) * $max_marks['project_management'];
                                echo htmlspecialchars(number_format($raw_value, 2));
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td class="num-col">
                            <?php 
                            if ($isGraded) {
                                $percentage = $row['time_management'];
                                $raw_value = ($percentage / 100) * $max_marks['time_management'];
                                echo htmlspecialchars(number_format($raw_value, 2));
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>

                        <td class="num-col">
                            <?php echo $isGraded ? htmlspecialchars(number_format($row['final_score'], 2)) : '-'; ?>
                        </td>

                        <td class="status-col <?php echo $isGraded ? 'graded' : 'not-graded'; ?>">
                            <?php echo $isGraded ? 'Graded' : 'Not Graded'; ?>
                        </td>

                        <td class="comment-col">
                            <?php if ($isGraded): ?>
                                <a href="view_comment.php?internship_id=<?php echo urlencode($row['internship_id']); ?>">
                                    View
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>