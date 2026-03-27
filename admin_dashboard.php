<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

if (strtolower($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: main.php');
    exit();
}

$conn = new mysqli("localhost", "root", "root", "comp1044_database");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$stats_query = "
    SELECT 
        COUNT(DISTINCT a.internship_id) as total_assessed,
        AVG(a.final_score) as avg_score,
        SUM(CASE WHEN a.final_score >= 50 THEN 1 ELSE 0 END) as passed_count,
        SUM(CASE WHEN a.final_score < 50 THEN 1 ELSE 0 END) as failed_count
    FROM assessments a
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

$total_assessed = $stats['total_assessed'] ?? 0;
$avg_score = $stats['avg_score'] ? round($stats['avg_score'], 2) : 0;
$passed = $stats['passed_count'] ?? 0;
$failed = $stats['failed_count'] ?? 0;
$pass_rate = $total_assessed > 0 ? round(($passed / $total_assessed) * 100, 1) : 0;

$top_students_query = "
    SELECT 
        s.student_name,
        s.student_id,
        i.company_name,
        a.final_score,
        a.comments
    FROM assessments a
    JOIN internships i ON a.internship_id = i.internship_id
    JOIN students s ON i.student_id = s.student_id
    ORDER BY a.final_score DESC
    LIMIT 5
";
$top_students = $conn->query($top_students_query);

$distribution_query = "
    SELECT 
        CASE 
            WHEN final_score >= 90 THEN '90-100'
            WHEN final_score >= 80 THEN '80-89'
            WHEN final_score >= 70 THEN '70-79'
            WHEN final_score >= 60 THEN '60-69'
            WHEN final_score >= 50 THEN '50-59'
            ELSE 'Below 50'
        END as score_range,
        COUNT(*) as count
    FROM assessments
    GROUP BY score_range
    ORDER BY 
        CASE score_range
            WHEN '90-100' THEN 1
            WHEN '80-89' THEN 2
            WHEN '70-79' THEN 3
            WHEN '60-69' THEN 4
            WHEN '50-59' THEN 5
            ELSE 6
        END
";
$distribution = $conn->query($distribution_query);

$labels = [];
$data = [];
while ($row = $distribution->fetch_assoc()) {
    $labels[] = $row['score_range'];
    $data[] = $row['count'];
}

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - DIB Group 11</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                        <a class="nav-link navbar-logout" href="logout.php">
                            Log Out
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <h1 class="admin-role"> Role: <?php echo htmlspecialchars(ucfirst(strtolower($_SESSION['role'] ?? 'user'))); ?> </h1>
    
    <!-- Existing Dashboard Menu -->
    <table class="dashboard-table">
        <tr>
            <td class="dashboard-td">
                <a href="manage.php" class="no-decoration">
                    <div class="dashboard-box">Manage Students</div>
                </a>
            </td>
            <td class="dashboard-td">
                <a href="assessors.php" class="no-decoration">
                    <div class="dashboard-box">Manage Assessors</div>
                </a>
            </td>
        </tr>
        <tr>
            <td class="dashboard-td">
                <a href="internships.php" class="no-decoration">
                    <div class="dashboard-box">Manage Internships</div>
                </a>
            </td>
            <td class="dashboard-td">
                <a href="results.php" class="no-decoration">
                    <div class="dashboard-box">View Internship Results</div>
                </a>
            </td>
        </tr>
    </table>

    <!-- NEW: Analytics Dashboard Section -->
    <div class="analytics-section">
        <h2 class="analytics-title">Analytics Dashboard</h2>
        
        <!-- Statistics Cards Row -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-label">Total Assessments</div>
                    <div class="stat-number"><?php echo $total_assessed; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-label">Average Score</div>
                    <div class="stat-number"><?php echo $avg_score; ?>%</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-label">Pass Rate</div>
                    <div class="stat-number pass-rate"><?php echo $pass_rate; ?>%</div>
                    <div class="stat-label">(<?php echo $passed; ?> Passed / <?php echo $failed; ?> Failed)</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-label">Fail Rate</div>
                    <div class="stat-number fail-rate"><?php echo $total_assessed > 0 ? round(100 - $pass_rate, 1) : 0; ?>%</div>
                </div>
            </div>
        </div>

        <!-- Chart and Top Students Row -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="chart-container">
                    <h4>Score Distribution</h4>
                    <canvas id="scoreDistributionChart" class="chart-canvas"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="top-student-table">
                    <div class="p-3 top-student-header">
                        <h4 class="mb-0">Top 5 Students</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Student Name</th>
                                    <th>Company</th>
                                    <th>Score</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rank = 1;
                                while ($student = $top_students->fetch_assoc()): 
                                    $status = $student['final_score'] >= 50 ? 'Pass' : 'Fail';
                                    $badge_class = $student['final_score'] >= 50 ? 'badge-pass' : 'badge-fail';
                                ?>
                                    <tr>
                                        <td>
                                            <?php 
                                            if ($rank == 1) echo "🥇";
                                            elseif ($rank == 2) echo "🥈";
                                            elseif ($rank == 3) echo "🥉";
                                            else echo "#" . $rank;
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['company_name']); ?></td>
                                        <td class="score-highlight"><?php echo $student['final_score']; ?>%</td>
                                        <td><span class="<?php echo $badge_class; ?>"><?php echo $status; ?></span></td>
                                    </tr>
                                <?php 
                                $rank++;
                                endwhile; 
                                if ($rank == 1): 
                                ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            No assessment data available yet.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        initDashboardChart(<?php echo json_encode($labels); ?>, <?php echo json_encode($data); ?>);
    </script>
</body>
</html>