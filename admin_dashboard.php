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

// Updated query to calculate statistics based on AVERAGE of both assessors (Lecturer + Supervisor)
$stats_query = "
    SELECT 
        COUNT(DISTINCT i.internship_id) as total_internships,
        COUNT(DISTINCT CASE 
            WHEN a_l.assessment_id IS NOT NULL OR a_s.assessment_id IS NOT NULL 
            THEN i.internship_id 
        END) as total_assessed,
        AVG(
            CASE 
                WHEN a_l.final_score IS NOT NULL AND a_s.final_score IS NOT NULL 
                THEN (a_l.final_score + a_s.final_score) / 2
                WHEN a_l.final_score IS NOT NULL THEN a_l.final_score
                WHEN a_s.final_score IS NOT NULL THEN a_s.final_score
                ELSE NULL
            END
        ) as avg_score,
        SUM(CASE 
            WHEN a_l.final_score IS NOT NULL AND a_s.final_score IS NOT NULL 
                 AND ((a_l.final_score + a_s.final_score) / 2) >= 50 
            THEN 1
            WHEN a_l.final_score IS NOT NULL AND a_s.final_score IS NULL 
                 AND a_l.final_score >= 50 THEN 1
            WHEN a_l.final_score IS NULL AND a_s.final_score IS NOT NULL 
                 AND a_s.final_score >= 50 THEN 1
            ELSE 0
        END) as passed_count,
        SUM(CASE 
            WHEN a_l.final_score IS NOT NULL AND a_s.final_score IS NOT NULL 
                 AND ((a_l.final_score + a_s.final_score) / 2) < 50 
            THEN 1
            WHEN a_l.final_score IS NOT NULL AND a_s.final_score IS NULL 
                 AND a_l.final_score < 50 THEN 1
            WHEN a_l.final_score IS NULL AND a_s.final_score IS NOT NULL 
                 AND a_s.final_score < 50 THEN 1
            ELSE 0
        END) as failed_count
    FROM internships i
    LEFT JOIN assessments a_l ON i.internship_id = a_l.internship_id AND a_l.assessor_role = 'Lecturer'
    LEFT JOIN assessments a_s ON i.internship_id = a_s.internship_id AND a_s.assessor_role = 'Supervisor'
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

$total_internships = $stats['total_internships'] ?? 0;
$total_assessed = $stats['total_assessed'] ?? 0;
$avg_score = $stats['avg_score'] ? round($stats['avg_score'], 2) : 0;
$passed = $stats['passed_count'] ?? 0;
$failed = $stats['failed_count'] ?? 0;
$pass_rate = $total_assessed > 0 ? round(($passed / $total_assessed) * 100, 1) : 0;

// Updated query for top students based on AVERAGE score from both assessors
$top_students_query = "
    SELECT 
        s.student_name,
        s.student_id,
        i.company_name,
        ROUND(
            CASE 
                WHEN a_l.final_score IS NOT NULL AND a_s.final_score IS NOT NULL 
                THEN (a_l.final_score + a_s.final_score) / 2
                WHEN a_l.final_score IS NOT NULL THEN a_l.final_score
                WHEN a_s.final_score IS NOT NULL THEN a_s.final_score
                ELSE NULL
            END, 2
        ) as final_score,
        a_l.comments as lecturer_comments,
        a_s.comments as supervisor_comments,
        a_l.final_score as lecturer_score,
        a_s.final_score as supervisor_score
    FROM internships i
    JOIN students s ON i.student_id = s.student_id
    LEFT JOIN assessments a_l ON i.internship_id = a_l.internship_id AND a_l.assessor_role = 'Lecturer'
    LEFT JOIN assessments a_s ON i.internship_id = a_s.internship_id AND a_s.assessor_role = 'Supervisor'
    WHERE a_l.final_score IS NOT NULL OR a_s.final_score IS NOT NULL
    ORDER BY final_score DESC
    LIMIT 5
";
$top_students = $conn->query($top_students_query);

// Updated distribution query based on AVERAGE score
$distribution_query = "
    SELECT 
        CASE 
            WHEN a_l.final_score IS NOT NULL AND a_s.final_score IS NOT NULL 
            THEN (a_l.final_score + a_s.final_score) / 2
            WHEN a_l.final_score IS NOT NULL THEN a_l.final_score
            WHEN a_s.final_score IS NOT NULL THEN a_s.final_score
            ELSE NULL
        END as avg_score
    FROM internships i
    LEFT JOIN assessments a_l ON i.internship_id = a_l.internship_id AND a_l.assessor_role = 'Lecturer'
    LEFT JOIN assessments a_s ON i.internship_id = a_s.internship_id AND a_s.assessor_role = 'Supervisor'
    HAVING avg_score IS NOT NULL
";
$distribution_result = $conn->query($distribution_query);

$distribution_data = [
    '90-100' => 0,
    '80-89' => 0,
    '70-79' => 0,
    '60-69' => 0,
    '50-59' => 0,
    'Below 50' => 0
];

while ($row = $distribution_result->fetch_assoc()) {
    $score = $row['avg_score'];
    if ($score >= 90) $distribution_data['90-100']++;
    elseif ($score >= 80) $distribution_data['80-89']++;
    elseif ($score >= 70) $distribution_data['70-79']++;
    elseif ($score >= 60) $distribution_data['60-69']++;
    elseif ($score >= 50) $distribution_data['50-59']++;
    else $distribution_data['Below 50']++;
}

$labels = array_keys($distribution_data);
$data = array_values($distribution_data);

// Get additional stats for the dashboard
$students_count_query = "SELECT COUNT(*) as total FROM students";
$students_result = $conn->query($students_count_query);
$total_students = $students_result->fetch_assoc()['total'] ?? 0;

$assessors_count_query = "SELECT COUNT(*) as total FROM users WHERE role = 'assessor'";
$assessors_result = $conn->query($assessors_count_query);
$total_assessors = $assessors_result->fetch_assoc()['total'] ?? 0;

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
    <style>
        .admin-role {
            text-align: center;
            margin-top: 20px;
            margin-bottom: 30px;
            color: #004285;
            font-family: 'Times New Roman', serif;
        }
        
        .dashboard-table {
            width: 80%;
            margin: 0 auto 40px auto;
            border-collapse: collapse;
        }
        
        .dashboard-td {
            padding: 15px;
            text-align: center;
        }
        
        .no-decoration {
            text-decoration: none;
        }
        
        .dashboard-box {
            background: linear-gradient(135deg, #004285 0%, #0c5bad 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            font-weight: bold;
            font-size: 1.1rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            text-align: center;
        }
        
        .dashboard-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 66, 133, 0.3);
        }
        
        .analytics-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin: 0 20px 30px 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .analytics-title {
            text-align: center;
            color: #004285;
            margin-bottom: 25px;
            font-family: 'Times New Roman', serif;
            font-weight: bold;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-label {
            font-size: 14px;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #004285;
        }
        
        .pass-rate {
            color: #28a745;
        }
        
        .fail-rate {
            color: #dc3545;
        }
        
        .chart-container {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }
        
        .chart-container h4 {
            color: #004285;
            margin-bottom: 20px;
        }
        
        .chart-canvas {
            max-height: 300px;
            width: 100%;
        }
        
        .top-student-table {
            background: #f8f9fa;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .top-student-header {
            background: linear-gradient(135deg, #004285 0%, #0c5bad 100%);
            color: white;
        }
        
        .top-student-header h4 {
            font-weight: bold;
        }
        
        .score-highlight {
            font-weight: bold;
            color: #004285;
        }
        
        .badge-pass {
            background-color: #28a745;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-fail {
            background-color: #dc3545;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .info-card {
            background: #e7f3ff;
            border-left: 4px solid #004285;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .dashboard-table {
                width: 95%;
            }
            
            .dashboard-box {
                font-size: 0.9rem;
                padding: 15px;
            }
            
            .stat-number {
                font-size: 24px;
            }
            
            .analytics-section {
                margin: 0 10px 20px 10px;
                padding: 15px;
            }
        }
    </style>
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

    <h1 class="admin-role">Role: <?php echo htmlspecialchars(ucfirst(strtolower($_SESSION['role'] ?? 'user'))); ?> </h1>
    
    <!-- Dashboard Menu -->
    <table class="dashboard-table">
        <tr>
            <td class="dashboard-td">
                <a href="manage.php" class="no-decoration">
                    <div class="dashboard-box">📚 Manage Students<br><small>(<?php echo $total_students; ?> registered)</small></div>
                </a>
            </td>
            <td class="dashboard-td">
                <a href="assessors.php" class="no-decoration">
                    <div class="dashboard-box">👥 Manage Assessors<br><small>(<?php echo $total_assessors; ?> assessors)</small></div>
                </a>
            </td>
        </tr>
        <tr>
            <td class="dashboard-td">
                <a href="internships.php" class="no-decoration">
                    <div class="dashboard-box">📋 Manage Internships<br><small>(<?php echo $total_internships; ?> internships)</small></div>
                </a>
            </td>
            <td class="dashboard-td">
                <a href="results.php" class="no-decoration">
                    <div class="dashboard-box">📊 View Internship Results<br><small>(<?php echo $total_assessed; ?> assessed)</small></div>
                </a>
            </td>
        </tr>
    </table>

    <!-- Analytics Dashboard Section -->
    <div class="analytics-section">
        <h2 class="analytics-title">📈 Analytics Dashboard</h2>
        
        <!-- Statistics Cards Row -->
        <div class="row g-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-label">Total Internships</div>
                    <div class="stat-number"><?php echo $total_internships; ?></div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-label">Assessments Completed</div>
                    <div class="stat-number"><?php echo $total_assessed; ?></div>
                    <div class="stat-label">(out of <?php echo $total_internships; ?> internships)</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-label">Average Score</div>
                    <div class="stat-number"><?php echo $avg_score; ?>%</div>
                    <div class="stat-label">(Lecturer + Supervisor avg)</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-label">Pass Rate</div>
                    <div class="stat-number pass-rate"><?php echo $pass_rate; ?>%</div>
                    <div class="stat-label">(<?php echo $passed; ?> Passed / <?php echo $failed; ?> Failed)</div>
                </div>
            </div>
        </div>

        <!-- Additional Info Card -->
        <div class="row mt-3">
            <div class="col-12">
                <div class="info-card p-3">
                    <small class="text-muted">
                        ℹ️ Scores shown are the <strong>average of Lecturer and Supervisor assessments</strong> when both are available.
                        If only one assessor has submitted, that score is used.
                    </small>
                </div>
            </div>
        </div>

        <!-- Chart and Top Students Row -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="chart-container">
                    <h4>Score Distribution (Average)</h4>
                    <canvas id="scoreDistributionChart" class="chart-canvas"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="top-student-table">
                    <div class="p-3 top-student-header">
                        <h4 class="mb-0">🏆 Top 5 Students</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Student Name</th>
                                    <th>Company</th>
                                    <th>Avg Score</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rank = 1;
                                $has_data = false;
                                while ($student = $top_students->fetch_assoc()): 
                                    $has_data = true;
                                    $status = $student['final_score'] >= 50 ? 'Pass' : 'Fail';
                                    $badge_class = $student['final_score'] >= 50 ? 'badge-pass' : 'badge-fail';
                                    $tooltip = '';
                                    if ($student['lecturer_score'] && $student['supervisor_score']) {
                                        $tooltip = "Lecturer: {$student['lecturer_score']}% | Supervisor: {$student['supervisor_score']}%";
                                    } elseif ($student['lecturer_score']) {
                                        $tooltip = "Lecturer: {$student['lecturer_score']}% (Supervisor not yet graded)";
                                    } elseif ($student['supervisor_score']) {
                                        $tooltip = "Supervisor: {$student['supervisor_score']}% (Lecturer not yet graded)";
                                    }
                                ?>
                                    <tr title="<?php echo htmlspecialchars($tooltip); ?>">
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
                                if (!$has_data): 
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
