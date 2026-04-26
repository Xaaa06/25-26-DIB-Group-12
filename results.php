<?php
session_start();
include 'config.php';
include_once 'includes/activity_log.php';

// redirect to login if not authenticated
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$page_message = '';
$actor_user_id = $_SESSION['user_id'] ?? null;

if ($role === 'admin') {
    $dashboard_link = 'admin_dashboard.php';
    // For admin: Show all students with their average score from both assessors
    $sql = "SELECT
                students.student_id,
                students.student_name,
                students.email,
                internships.internship_id,
                internships.company_name,
                internships.lecturer_id,
                internships.supervisor_id,
                
                -- Lecturer assessment scores
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.undertaking_tasks END) AS lecturer_undertaking_tasks,
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.health_safety END) AS lecturer_health_safety,
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.theory_use END) AS lecturer_theory_use,
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.report_presentation END) AS lecturer_report_presentation,
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.language_clarity END) AS lecturer_language_clarity,
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.lifelong_learning END) AS lecturer_lifelong_learning,
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.project_management END) AS lecturer_project_management,
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.time_management END) AS lecturer_time_management,
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.final_score END) AS lecturer_final_score,
                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.comments END) AS lecturer_comments,
                
                -- Supervisor assessment scores
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.undertaking_tasks END) AS supervisor_undertaking_tasks,
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.health_safety END) AS supervisor_health_safety,
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.theory_use END) AS supervisor_theory_use,
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.report_presentation END) AS supervisor_report_presentation,
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.language_clarity END) AS supervisor_language_clarity,
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.lifelong_learning END) AS supervisor_lifelong_learning,
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.project_management END) AS supervisor_project_management,
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.time_management END) AS supervisor_time_management,
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.final_score END) AS supervisor_final_score,
                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.comments END) AS supervisor_comments

            FROM students
            LEFT JOIN internships
                ON students.student_id = internships.student_id
            LEFT JOIN assessments a
                ON internships.internship_id = a.internship_id
            GROUP BY students.student_id, students.student_name, students.email, 
                     internships.internship_id, internships.company_name,
                     internships.lecturer_id, internships.supervisor_id
            ORDER BY
                CASE
                    WHEN MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.final_score END) IS NOT NULL
                         AND MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.final_score END) IS NOT NULL THEN 0
                    WHEN MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.final_score END) IS NOT NULL
                         OR MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.final_score END) IS NOT NULL THEN 1
                    ELSE 2
                END,
                CASE
                    WHEN internships.company_name IS NULL OR internships.company_name = '' THEN 1
                    ELSE 0
                END,
                students.student_name ASC";

    $stmt = $conn->prepare($sql);
} elseif ($role === 'assessor') {
    $dashboard_link = 'assessor_dashboard.php';
    $assessor_id = $_SESSION['assessor_id'];

    // First get the assessor's role
    $role_query = "SELECT assessor_type FROM assessor_profiles WHERE assessor_id = ?";
    $role_stmt = $conn->prepare($role_query);
    $role_stmt->bind_param("s", $assessor_id);
    $role_stmt->execute();
    $role_result = $role_stmt->get_result();
    $assessor_role_row = $role_result->fetch_assoc();
    $assessor_role = $assessor_role_row ? $assessor_role_row['assessor_type'] : 'Lecturer';
    $role_stmt->close();

    // For assessor: Show only their assigned students with their own assessment scores
    if ($assessor_role === 'Lecturer') {
        $sql = "SELECT
                    students.student_id,
                    students.student_name,
                    students.email,
                    internships.internship_id,
                    internships.company_name,
                    
                    -- Only this assessor's scores (as Lecturer)
                    a.undertaking_tasks,
                    a.health_safety,
                    a.theory_use,
                    a.report_presentation,
                    a.language_clarity,
                    a.lifelong_learning,
                    a.project_management,
                    a.time_management,
                    a.final_score,
                    a.comments

                FROM students
                INNER JOIN internships
                    ON students.student_id = internships.student_id
                LEFT JOIN assessments a
                    ON internships.internship_id = a.internship_id AND a.assessor_role = 'Lecturer'
                WHERE internships.lecturer_id = ?
                ORDER BY
                    CASE
                        WHEN a.final_score IS NULL THEN 1
                        ELSE 0
                    END,
                    CASE
                        WHEN internships.company_name IS NULL OR internships.company_name = '' THEN 1
                        ELSE 0
                    END,
                    students.student_name ASC";
    } else {
        $sql = "SELECT
                    students.student_id,
                    students.student_name,
                    students.email,
                    internships.internship_id,
                    internships.company_name,
                    
                    -- Only this assessor's scores (as Supervisor)
                    a.undertaking_tasks,
                    a.health_safety,
                    a.theory_use,
                    a.report_presentation,
                    a.language_clarity,
                    a.lifelong_learning,
                    a.project_management,
                    a.time_management,
                    a.final_score,
                    a.comments

                FROM students
                INNER JOIN internships
                    ON students.student_id = internships.student_id
                LEFT JOIN assessments a
                    ON internships.internship_id = a.internship_id AND a.assessor_role = 'Supervisor'
                WHERE internships.supervisor_id = ?
                ORDER BY
                    CASE
                        WHEN a.final_score IS NULL THEN 1
                        ELSE 0
                    END,
                    CASE
                        WHEN internships.company_name IS NULL OR internships.company_name = '' THEN 1
                        ELSE 0
                    END,
                    students.student_name ASC";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $assessor_id);
} else {
    die("Access denied.");
}

$stmt->execute();
$result = $stmt->get_result();

// Max marks per component — used only for display (e.g. tooltip or label)
$max_marks = [
    'undertaking_tasks' => 10,
    'health_safety' => 10,
    'theory_use' => 10,
    'report_presentation' => 15,
    'language_clarity' => 10,
    'lifelong_learning' => 15,
    'project_management' => 15,
    'time_management' => 15
];

// Column key order — matches table columns
$components = [
    'undertaking_tasks',
    'health_safety',
    'theory_use',
    'report_presentation',
    'language_clarity',
    'lifelong_learning',
    'project_management',
    'time_management',
];

function result_row_key(array $row): string
{
    return (string) ($row['student_id'] ?? '') . '|' . (string) ($row['internship_id'] ?? '');
}

function csv_normalize_value($value)
{
    if (!is_string($value)) {
        return $value;
    }

    $replacements = [
        hex2bin('efbbbf') => '',
        hex2bin('e2808b') => '',
        hex2bin('c2a0') => ' ',
        hex2bin('e2809c') => '"',
        hex2bin('e2809d') => '"',
        hex2bin('e28098') => "'",
        hex2bin('e28099') => "'",
        hex2bin('e28093') => '-',
        hex2bin('e28094') => '-',
        hex2bin('e280a6') => '...',
        hex2bin('c3a2e282acc593') => '"',
        hex2bin('c3a2e282acc29d') => '"',
        hex2bin('c3a2e282accb9c') => "'",
        hex2bin('c3a2e282ace284a2') => "'",
        hex2bin('c3a2e282ace2809c') => '-',
        hex2bin('c3a2e282ace2809d') => '-',
        hex2bin('c3a2e282acc2a6') => '...',
        hex2bin('c3a2e282ace280b9') => '',
        hex2bin('c382') => '',
    ];

    return strtr($value, $replacements);
}

function csv_write_row($output, array $row): void
{
    fputcsv($output, array_map('csv_normalize_value', $row));
}

function sorted_export_rows(mysqli_result $export_result, array $selected_row_order, array $selected_student_order, bool $has_row_key_selection): array
{
    $rows = [];
    while ($row = $export_result->fetch_assoc()) {
        $row_key = result_row_key($row);
        $student_id = (string) ($row['student_id'] ?? '');

        if ($has_row_key_selection && !isset($selected_row_order[$row_key])) {
            continue;
        }

        if (!$has_row_key_selection && !isset($selected_student_order[$student_id])) {
            continue;
        }

        $rows[] = $row;
    }

    usort($rows, function ($a, $b) use ($selected_row_order, $selected_student_order, $has_row_key_selection) {
        if ($has_row_key_selection) {
            return ($selected_row_order[result_row_key($a)] ?? PHP_INT_MAX) <=> ($selected_row_order[result_row_key($b)] ?? PHP_INT_MAX);
        }

        return ($selected_student_order[(string) ($a['student_id'] ?? '')] ?? PHP_INT_MAX) <=> ($selected_student_order[(string) ($b['student_id'] ?? '')] ?? PHP_INT_MAX);
    });

    return $rows;
}

if (isset($_POST['export_selected_results'])) {
    $selected_results = $_POST['selected_results'] ?? [];
    if (!is_array($selected_results) || empty($selected_results)) {
        $page_message = "<div class='alert alert-warning'>Please select at least one row to export.</div>";
    } else {
        $clean_student_ids = [];
        $selected_row_order = [];
        $selected_student_order = [];
        $has_row_key_selection = false;

        foreach ($selected_results as $index => $selected_value) {
            $selected_value = trim((string) $selected_value);
            $parts = explode('|', $selected_value, 2);
            $student_id = trim($parts[0] ?? '');
            $internship_id = trim($parts[1] ?? '');

            if ($student_id !== '') {
                if (count($parts) === 2) {
                    $has_row_key_selection = true;
                    $selected_row_order[$student_id . '|' . $internship_id] = count($selected_row_order);
                }

                $clean_student_ids[$student_id] = true;
                if (!isset($selected_student_order[$student_id])) {
                    $selected_student_order[$student_id] = count($selected_student_order);
                }
            }
        }

        if (!empty($clean_student_ids)) {
            $student_ids = array_keys($clean_student_ids);
            $placeholders = implode(',', array_fill(0, count($student_ids), '?'));

            if ($role === 'admin') {
                $export_sql = "SELECT
                                students.student_id,
                                students.student_name,
                                internships.internship_id,
                                internships.company_name,
                                internships.lecturer_id,
                                internships.supervisor_id,

                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.undertaking_tasks END) AS lecturer_undertaking_tasks,
                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.health_safety END) AS lecturer_health_safety,
                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.theory_use END) AS lecturer_theory_use,
                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.report_presentation END) AS lecturer_report_presentation,
                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.language_clarity END) AS lecturer_language_clarity,
                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.lifelong_learning END) AS lecturer_lifelong_learning,
                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.project_management END) AS lecturer_project_management,
                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.time_management END) AS lecturer_time_management,
                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.final_score END) AS lecturer_final_score,
                                MAX(CASE WHEN a.assessor_role = 'Lecturer' THEN a.comments END) AS lecturer_comments,

                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.undertaking_tasks END) AS supervisor_undertaking_tasks,
                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.health_safety END) AS supervisor_health_safety,
                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.theory_use END) AS supervisor_theory_use,
                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.report_presentation END) AS supervisor_report_presentation,
                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.language_clarity END) AS supervisor_language_clarity,
                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.lifelong_learning END) AS supervisor_lifelong_learning,
                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.project_management END) AS supervisor_project_management,
                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.time_management END) AS supervisor_time_management,
                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.final_score END) AS supervisor_final_score,
                                MAX(CASE WHEN a.assessor_role = 'Supervisor' THEN a.comments END) AS supervisor_comments

                            FROM students
                            LEFT JOIN internships ON students.student_id = internships.student_id
                            LEFT JOIN assessments a ON internships.internship_id = a.internship_id
                            WHERE students.student_id IN ({$placeholders})
                            GROUP BY students.student_id, students.student_name, internships.internship_id, internships.company_name,
                                     internships.lecturer_id, internships.supervisor_id
                            ORDER BY students.student_id ASC";

                $export_stmt = $conn->prepare($export_sql);
                if ($export_stmt) {
                    $types = str_repeat('s', count($student_ids));
                    $export_stmt->bind_param($types, ...$student_ids);
                    $export_stmt->execute();
                    $export_result = $export_stmt->get_result();

                    $filename = 'selected_assessment_results_' . date('Ymd_His') . '.csv';

                    logActivity(
                        $conn,
                        $actor_user_id,
                        'Exported results CSV',
                        'result',
                        null,
                        'Exported results CSV'
                    );

                    header('Content-Type: text/csv; charset=utf-8');
                    header('Content-Disposition: attachment; filename="' . $filename . '"');

                    $output = fopen('php://output', 'w');
                    echo "\xEF\xBB\xBF";
                    csv_write_row($output, [
                        'student_id',
                        'student_name',
                        'company_name',
                        'undertaking_tasks',
                        'health_safety',
                        'theory_use',
                        'report_presentation',
                        'language_clarity',
                        'lifelong_learning',
                        'project_management',
                        'time_management',
                        'final_score',
                        'status',
                        'lecturer_comments',
                        'supervisor_comments'
                    ]);

                    $export_rows = sorted_export_rows($export_result, $selected_row_order, $selected_student_order, $has_row_key_selection);

                    foreach ($export_rows as $row) {
                        $lecturer_graded = !is_null($row['lecturer_final_score']);
                        $supervisor_graded = !is_null($row['supervisor_final_score']);
                        $lecturer_assigned = trim((string) ($row['lecturer_id'] ?? '')) !== '';
                        $supervisor_assigned = trim((string) ($row['supervisor_id'] ?? '')) !== '';
                        $both_assessors_assigned = $lecturer_assigned && $supervisor_assigned;
                        $assigned_assessor_graded = ($lecturer_assigned && $lecturer_graded) || ($supervisor_assigned && $supervisor_graded);
                        $both_graded = $lecturer_graded && $supervisor_graded;
                        $partial_graded = ($lecturer_graded || $supervisor_graded) && !$both_graded && $both_assessors_assigned;

                        $avg_scores = [];
                        foreach ($components as $comp) {
                            $lecturer_val = floatval($row['lecturer_' . $comp] ?? -1);
                            $supervisor_val = floatval($row['supervisor_' . $comp] ?? -1);

                            if ($lecturer_val >= 0 && $supervisor_val >= 0) {
                                $avg_scores[$comp] = ($lecturer_val + $supervisor_val) / 2;
                            } elseif ($lecturer_val >= 0) {
                                $avg_scores[$comp] = $lecturer_val;
                            } elseif ($supervisor_val >= 0) {
                                $avg_scores[$comp] = $supervisor_val;
                            } else {
                                $avg_scores[$comp] = null;
                            }
                        }

                        if ($both_assessors_assigned && $both_graded) {
                            $avg_final_score = (floatval($row['lecturer_final_score']) + floatval($row['supervisor_final_score'])) / 2;
                            $status = 'Both Graded';
                        } elseif (!$both_assessors_assigned && $assigned_assessor_graded) {
                            $avg_final_score = $lecturer_graded ? floatval($row['lecturer_final_score']) : floatval($row['supervisor_final_score']);
                            $status = 'Graded';
                        } elseif ($partial_graded) {
                            $avg_final_score = $lecturer_graded ? floatval($row['lecturer_final_score']) : floatval($row['supervisor_final_score']);
                            $status = 'Partially Graded';
                        } else {
                            $avg_final_score = null;
                            $status = 'Not Graded';
                        }

                        csv_write_row($output, [
                            $row['student_id'],
                            $row['student_name'],
                            $row['company_name'] ?? 'Not assigned',
                            $avg_scores['undertaking_tasks'] !== null ? number_format($avg_scores['undertaking_tasks'], 2, '.', '') : '-',
                            $avg_scores['health_safety'] !== null ? number_format($avg_scores['health_safety'], 2, '.', '') : '-',
                            $avg_scores['theory_use'] !== null ? number_format($avg_scores['theory_use'], 2, '.', '') : '-',
                            $avg_scores['report_presentation'] !== null ? number_format($avg_scores['report_presentation'], 2, '.', '') : '-',
                            $avg_scores['language_clarity'] !== null ? number_format($avg_scores['language_clarity'], 2, '.', '') : '-',
                            $avg_scores['lifelong_learning'] !== null ? number_format($avg_scores['lifelong_learning'], 2, '.', '') : '-',
                            $avg_scores['project_management'] !== null ? number_format($avg_scores['project_management'], 2, '.', '') : '-',
                            $avg_scores['time_management'] !== null ? number_format($avg_scores['time_management'], 2, '.', '') : '-',
                            $avg_final_score !== null ? number_format($avg_final_score, 2, '.', '') : '-',
                            $status,
                            $row['lecturer_comments'] ?? '',
                            $row['supervisor_comments'] ?? ''
                        ]);
                    }

                    fclose($output);
                    exit;
                }
            } else {
                $assessor_id = $_SESSION['assessor_id'] ?? '';
                $assessor_role = 'Lecturer';
                $role_query = "SELECT assessor_type FROM assessor_profiles WHERE assessor_id = ?";
                $role_stmt = $conn->prepare($role_query);
                if ($role_stmt) {
                    $role_stmt->bind_param('s', $assessor_id);
                    $role_stmt->execute();
                    $role_result = $role_stmt->get_result();
                    $assessor_role_row = $role_result ? $role_result->fetch_assoc() : null;
                    $assessor_role = $assessor_role_row ? $assessor_role_row['assessor_type'] : 'Lecturer';
                    $role_stmt->close();
                }

                if ($assessor_role === 'Lecturer') {
                    $export_sql = "SELECT
                                    students.student_id,
                                    students.student_name,
                                    internships.internship_id,
                                    internships.company_name,
                                    a.undertaking_tasks,
                                    a.health_safety,
                                    a.theory_use,
                                    a.report_presentation,
                                    a.language_clarity,
                                    a.lifelong_learning,
                                    a.project_management,
                                    a.time_management,
                                    a.final_score,
                                    a.comments
                                FROM students
                                INNER JOIN internships ON students.student_id = internships.student_id
                                LEFT JOIN assessments a ON internships.internship_id = a.internship_id AND a.assessor_role = 'Lecturer'
                                WHERE internships.lecturer_id = ? AND students.student_id IN ({$placeholders})
                                ORDER BY students.student_id ASC";
                } else {
                    $export_sql = "SELECT
                                    students.student_id,
                                    students.student_name,
                                    internships.internship_id,
                                    internships.company_name,
                                    a.undertaking_tasks,
                                    a.health_safety,
                                    a.theory_use,
                                    a.report_presentation,
                                    a.language_clarity,
                                    a.lifelong_learning,
                                    a.project_management,
                                    a.time_management,
                                    a.final_score,
                                    a.comments
                                FROM students
                                INNER JOIN internships ON students.student_id = internships.student_id
                                LEFT JOIN assessments a ON internships.internship_id = a.internship_id AND a.assessor_role = 'Supervisor'
                                WHERE internships.supervisor_id = ? AND students.student_id IN ({$placeholders})
                                ORDER BY students.student_id ASC";
                }

                $export_stmt = $conn->prepare($export_sql);
                if ($export_stmt) {
                    $types = 's' . str_repeat('s', count($student_ids));
                    $params = array_merge([$assessor_id], $student_ids);
                    $export_stmt->bind_param($types, ...$params);
                    $export_stmt->execute();
                    $export_result = $export_stmt->get_result();

                    $filename = 'selected_assessment_results_' . date('Ymd_His') . '.csv';

                    header('Content-Type: text/csv; charset=utf-8');
                    header('Content-Disposition: attachment; filename="' . $filename . '"');

                    $output = fopen('php://output', 'w');
                    echo "\xEF\xBB\xBF";
                    csv_write_row($output, [
                        'student_id',
                        'student_name',
                        'company_name',
                        'undertaking_tasks',
                        'health_safety',
                        'theory_use',
                        'report_presentation',
                        'language_clarity',
                        'lifelong_learning',
                        'project_management',
                        'time_management',
                        'final_score',
                        'status',
                        'comments'
                    ]);

                    $export_rows = sorted_export_rows($export_result, $selected_row_order, $selected_student_order, $has_row_key_selection);

                    foreach ($export_rows as $row) {
                        $is_graded = !is_null($row['final_score']);
                        csv_write_row($output, [
                            $row['student_id'],
                            $row['student_name'],
                            $row['company_name'] ?? 'Not assigned',
                            $is_graded ? number_format((float) $row['undertaking_tasks'], 2, '.', '') : '-',
                            $is_graded ? number_format((float) $row['health_safety'], 2, '.', '') : '-',
                            $is_graded ? number_format((float) $row['theory_use'], 2, '.', '') : '-',
                            $is_graded ? number_format((float) $row['report_presentation'], 2, '.', '') : '-',
                            $is_graded ? number_format((float) $row['language_clarity'], 2, '.', '') : '-',
                            $is_graded ? number_format((float) $row['lifelong_learning'], 2, '.', '') : '-',
                            $is_graded ? number_format((float) $row['project_management'], 2, '.', '') : '-',
                            $is_graded ? number_format((float) $row['time_management'], 2, '.', '') : '-',
                            $is_graded ? number_format((float) $row['final_score'], 2, '.', '') : '-',
                            $is_graded ? 'Graded' : 'Not Graded',
                            $row['comments'] ?? ''
                        ]);
                    }

                    fclose($output);
                    exit;
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment Results</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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

    <br>
    <?php echo $page_message; ?>
    <div class="results-header-row">
        <a href="<?php echo htmlspecialchars($dashboard_link); ?>" class="header-action-btn back-link-btn">Back</a>
        <h2 class="page-title">Assessment Results</h2>
        <div class="results-header-actions">
            <button type="submit" form="results-export-form" name="export_selected_results"
                id="selected-results-export-btn" class="header-action-btn" style="display:none;"
                onclick="return confirm('Do you want to export the selected data as CSV?');">
                Export as CSV
            </button>
            <button type="button" id="filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false"
                aria-controls="filter-panel">
                Filter
            </button>
        </div>
    </div>

    <div id="filter-panel" class="filter-panel" hidden>
        <div class="filter-panel-inner">
            <h3 class="filter-title">Filter Options</h3>
            <div class="filter-mode-selector">
                <label class="filter-mode-label">
                    <input type="radio" name="filter-match-mode" value="startsWith" checked> Starts with
                </label>
                <label class="filter-mode-label">
                    <input type="radio" name="filter-match-mode" value="includes"> Includes
                </label>
            </div>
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
                        <?php if ($role === 'admin'): ?>
                            <option value="graded">Graded (Both Assessors)</option>
                            <option value="partial">Partially Graded</option>
                        <?php else: ?>
                            <option value="graded">Graded</option>
                        <?php endif; ?>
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

    <form id="results-export-form" method="POST" action="<?php echo basename(__FILE__); ?>">
        <div class="table-wrapper">
            <table id="results-table-main" class="results-table">
                <thead>
                    <tr>
                        <th class="results-select-cell">
                            <input type="checkbox" id="select-all-results" aria-label="Select all rows">
                        </th>
                        <th class="results-no-col">No.</th>
                        <th class="id-col col-head-student-id"><span class="column-header-label">Student ID</span><span
                                class="column-visibility-btn" data-column-key="student-id" aria-pressed="false"
                                aria-label="Toggle Student ID column" role="button" tabindex="0">&lt;&gt;</span></th>
                        <th class="name-col col-head-student-name"><span class="column-header-label">Student
                                Name</span><span class="column-visibility-btn" data-column-key="student-name"
                                aria-pressed="false" aria-label="Toggle Student Name column" role="button"
                                tabindex="0">&lt;&gt;</span></th>
                        <th class="company-col col-head-company"><span class="column-header-label">Company</span><span
                                class="column-visibility-btn" data-column-key="company" aria-pressed="false"
                                aria-label="Toggle Company column" role="button" tabindex="0">&lt;&gt;</span></th>
                        <th class="num-col sortable-mark-header" data-sort-col="5">
                            <span class="sort-label">Undertaking (10%)</span>
                            <button type="button" class="sort-btn sort-up" data-sort-direction="desc"
                                aria-label="Sort undertaking highest first">▲</button>
                            <button type="button" class="sort-btn sort-down" data-sort-direction="asc"
                                aria-label="Sort undertaking lowest first">▼</button>
                        </th>
                        <th class="num-col sortable-mark-header" data-sort-col="6">
                            <span class="sort-label">Health (10%)</span>
                            <button type="button" class="sort-btn sort-up" data-sort-direction="desc"
                                aria-label="Sort health highest first">▲</button>
                            <button type="button" class="sort-btn sort-down" data-sort-direction="asc"
                                aria-label="Sort health lowest first">▼</button>
                        </th>
                        <th class="num-col sortable-mark-header" data-sort-col="7">
                            <span class="sort-label">Theory (10%)</span>
                            <button type="button" class="sort-btn sort-up" data-sort-direction="desc"
                                aria-label="Sort theory highest first">▲</button>
                            <button type="button" class="sort-btn sort-down" data-sort-direction="asc"
                                aria-label="Sort theory lowest first">▼</button>
                        </th>
                        <th class="num-col sortable-mark-header" data-sort-col="8">
                            <span class="sort-label">Report (15%)</span>
                            <button type="button" class="sort-btn sort-up" data-sort-direction="desc"
                                aria-label="Sort report highest first">▲</button>
                            <button type="button" class="sort-btn sort-down" data-sort-direction="asc"
                                aria-label="Sort report lowest first">▼</button>
                        </th>
                        <th class="num-col sortable-mark-header" data-sort-col="9">
                            <span class="sort-label">Language (10%)</span>
                            <button type="button" class="sort-btn sort-up" data-sort-direction="desc"
                                aria-label="Sort language highest first">▲</button>
                            <button type="button" class="sort-btn sort-down" data-sort-direction="asc"
                                aria-label="Sort language lowest first">▼</button>
                        </th>
                        <th class="num-col sortable-mark-header" data-sort-col="10">
                            <span class="sort-label">Lifelong (15%)</span>
                            <button type="button" class="sort-btn sort-up" data-sort-direction="desc"
                                aria-label="Sort lifelong highest first">▲</button>
                            <button type="button" class="sort-btn sort-down" data-sort-direction="asc"
                                aria-label="Sort lifelong lowest first">▼</button>
                        </th>
                        <th class="num-col sortable-mark-header" data-sort-col="11">
                            <span class="sort-label">Project (15%)</span>
                            <button type="button" class="sort-btn sort-up" data-sort-direction="desc"
                                aria-label="Sort project highest first">▲</button>
                            <button type="button" class="sort-btn sort-down" data-sort-direction="asc"
                                aria-label="Sort project lowest first">▼</button>
                        </th>
                        <th class="num-col sortable-mark-header" data-sort-col="12">
                            <span class="sort-label">Time (15%)</span>
                            <button type="button" class="sort-btn sort-up" data-sort-direction="desc"
                                aria-label="Sort time highest first">▲</button>
                            <button type="button" class="sort-btn sort-down" data-sort-direction="asc"
                                aria-label="Sort time lowest first">▼</button>
                        </th>
                        <th class="num-col sortable-mark-header" data-sort-col="13">
                            <span class="sort-label">Total (100%)</span>
                            <button type="button" class="sort-btn sort-up" data-sort-direction="desc"
                                aria-label="Sort total highest first">▲</button>
                            <button type="button" class="sort-btn sort-down" data-sort-direction="asc"
                                aria-label="Sort total lowest first">▼</button>
                        </th>
                        <th class="status-col">Status</th>
                        <th class="comment-col">Comments</th>
                        <?php if ($role === 'assessor'): ?>
                            <th class="edit-col">Edit</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $row_no = 1; ?>
                    <?php while ($row = $result->fetch_assoc()):
                        // For admin: Calculate average scores from both assessors
                        if ($role === 'admin') {
                            $lecturer_graded = !is_null($row['lecturer_final_score']);
                            $supervisor_graded = !is_null($row['supervisor_final_score']);
                            $lecturer_assigned = trim((string) ($row['lecturer_id'] ?? '')) !== '';
                            $supervisor_assigned = trim((string) ($row['supervisor_id'] ?? '')) !== '';
                            $both_assessors_assigned = $lecturer_assigned && $supervisor_assigned;
                            $assigned_assessor_graded = ($lecturer_assigned && $lecturer_graded) || ($supervisor_assigned && $supervisor_graded);
                            $both_graded = $lecturer_graded && $supervisor_graded;
                            $partial_graded = ($lecturer_graded || $supervisor_graded) && !$both_graded && $both_assessors_assigned;

                            // Calculate average for each component
                            $avg_scores = [];
                            foreach ($components as $comp) {
                                $lecturer_val = floatval($row['lecturer_' . $comp] ?? -1);
                                $supervisor_val = floatval($row['supervisor_' . $comp] ?? -1);

                                if ($lecturer_val >= 0 && $supervisor_val >= 0) {
                                    $avg_scores[$comp] = ($lecturer_val + $supervisor_val) / 2;
                                } elseif ($lecturer_val >= 0) {
                                    $avg_scores[$comp] = $lecturer_val;
                                } elseif ($supervisor_val >= 0) {
                                    $avg_scores[$comp] = $supervisor_val;
                                } else {
                                    $avg_scores[$comp] = null;
                                }
                            }

                            // Calculate average final score
                            if ($both_assessors_assigned && $lecturer_graded && $supervisor_graded) {
                                $avg_final_score = (floatval($row['lecturer_final_score']) + floatval($row['supervisor_final_score'])) / 2;
                                $status = 'Both Graded';
                                $status_class = 'graded';
                            } elseif (!$both_assessors_assigned && $assigned_assessor_graded) {
                                $avg_final_score = $lecturer_graded ? floatval($row['lecturer_final_score']) : floatval($row['supervisor_final_score']);
                                $status = 'Graded';
                                $status_class = 'graded';
                            } elseif ($partial_graded) {
                                $avg_final_score = $lecturer_graded ? floatval($row['lecturer_final_score']) : floatval($row['supervisor_final_score']);
                                $status = 'Partially Graded';
                                $status_class = 'partial-graded';
                            } else {
                                $avg_final_score = null;
                                $status = 'Not Graded';
                                $status_class = 'not-graded';
                            }
                        } else {
                            // For assessor: Just show their own assessment
                            $isGraded = !is_null($row['final_score']);
                            $status = $isGraded ? 'Graded' : 'Not Graded';
                            $status_class = $isGraded ? 'graded' : 'not-graded';
                        }
                        ?>
                        <tr data-lecturer-graded="<?php echo $role === 'admin' ? ($lecturer_graded ? '1' : '0') : ''; ?>"
                            data-supervisor-graded="<?php echo $role === 'admin' ? ($supervisor_graded ? '1' : '0') : ''; ?>">
                            <td class="results-select-cell">
                                <input type="checkbox" class="results-select-checkbox" name="selected_results[]"
                                    value="<?php echo htmlspecialchars((string) $row['student_id'] . '|' . (string) ($row['internship_id'] ?? ''), ENT_QUOTES); ?>"
                                    aria-label="Select <?php echo htmlspecialchars($row['student_id']); ?>">
                            </td>
                            <td class="results-no-col results-row-number"><strong><?php echo $row_no; ?></strong></td>
                            <td class="id-col"><?php echo htmlspecialchars($row['student_id']); ?></td>
                            <td class="name-col" title="<?php echo htmlspecialchars($row['student_name']); ?>">
                                <?php echo htmlspecialchars($row['student_name']); ?>
                                <?php if ($role === 'admin' && $both_graded): ?>
                                    <span class="tooltip-icon"
                                        title="Average of Lecturer (<?php echo number_format(floatval($row['lecturer_final_score']), 1); ?>%) and Supervisor (<?php echo number_format(floatval($row['supervisor_final_score']), 1); ?>%)">ⓘ</span>
                                <?php elseif ($role === 'admin' && $partial_graded): ?>
                                    <span class="tooltip-icon" title="Only one assessor has graded this student yet">⚠️</span>
                                <?php endif; ?>
                            </td>
                            <td class="company-col"><?php echo htmlspecialchars($row['company_name'] ?? 'Not assigned'); ?>
                            </td>

                            <?php if ($role === 'admin'): ?>
                                <?php foreach ($components as $comp): ?>
                                    <td class="num-col <?php echo ($avg_scores[$comp] !== null) ? '' : 'text-muted'; ?>">
                                        <?php
                                        if ($avg_scores[$comp] !== null) {
                                            $display_score = number_format($avg_scores[$comp], 2);
                                            echo $display_score;

                                            // Show tooltip for component breakdown if both exist
                                            if ($lecturer_graded && $supervisor_graded) {
                                                $lect_val = number_format(floatval($row['lecturer_' . $comp]), 2);
                                                $sup_val = number_format(floatval($row['supervisor_' . $comp]), 2);
                                                echo '<span class="score-detail" title="Lecturer: ' . $lect_val . ' | Supervisor: ' . $sup_val . '"> ⓘ</span>';
                                            }
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="num-col <?php echo ($avg_final_score !== null) ? '' : 'text-muted'; ?>">
                                    <?php echo ($avg_final_score !== null) ? number_format($avg_final_score, 2) : '-'; ?>
                                </td>
                            <?php else: ?>
                                <?php foreach ($components as $comp): ?>
                                    <td class="num-col">
                                        <?php
                                        echo $isGraded
                                            ? htmlspecialchars(number_format((float) $row[$comp], 2))
                                            : '-';
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="num-col">
                                    <?php echo $isGraded
                                        ? htmlspecialchars(number_format((float) $row['final_score'], 2))
                                        : '-'; ?>
                                </td>
                            <?php endif; ?>

                            <td class="status-col <?php echo $status_class; ?>">
                                <?php echo $status; ?>
                            </td>
                            <td class="comment-col">
                                <?php if ($role === 'admin'): ?>
                                    <?php if ($lecturer_graded || $supervisor_graded): ?>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-link dropdown-toggle" type="button"
                                                data-bs-toggle="dropdown">
                                                View Comments
                                            </button>
                                            <ul class="dropdown-menu">
                                                <?php if ($lecturer_graded && !empty($row['lecturer_comments']) && !empty($row['internship_id'])): ?>
                                                    <li><a class="dropdown-item"
                                                            href="view_comment.php?internship_id=<?php echo urlencode($row['internship_id']); ?>&role=Lecturer">Lecturer
                                                            Comment</a></li>
                                                <?php endif; ?>
                                                <?php if ($supervisor_graded && !empty($row['supervisor_comments']) && !empty($row['internship_id'])): ?>
                                                    <li><a class="dropdown-item"
                                                            href="view_comment.php?internship_id=<?php echo urlencode($row['internship_id']); ?>&role=Supervisor">Supervisor
                                                            Comment</a></li>
                                                <?php endif; ?>
                                                <?php if (!$lecturer_graded && !$supervisor_graded): ?>
                                                    <li><span class="dropdown-item text-muted">No comments available</span></li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if ($isGraded && !empty($row['comments'])): ?>
                                        <a
                                            href="view_comment.php?internship_id=<?php echo urlencode($row['internship_id']); ?>">View</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <?php if ($role === 'assessor'): ?>
                                <td class="edit-col">
                                    <?php if ($isGraded && !empty($row['internship_id'])): ?>
                                        <a href="marks.php?internship_id=<?php echo urlencode($row['internship_id']); ?>&edit=1">Edit</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php $row_no++; ?>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var resultsTable = document.getElementById('results-table-main');
            if (!resultsTable) {
                return;
            }

            resultsTable.querySelectorAll('.sortable-mark-header .sort-btn').forEach(function (button) {
                button.addEventListener('click', function () {
                    var th = this.closest('th');
                    var columnIndex = Array.from(th.parentNode.children).indexOf(th);
                    var direction = this.getAttribute('data-sort-direction');
                    var tbody = resultsTable.querySelector('tbody');
                    var rows = Array.from(tbody.querySelectorAll('tr')).filter(function (row) {
                        return row.style.display !== 'none';
                    });

                    rows.sort(function (a, b) {
                        var aNum = parseFloat(a.children[columnIndex].innerText.trim());
                        var bNum = parseFloat(b.children[columnIndex].innerText.trim());

                        if (isNaN(aNum)) aNum = direction === 'asc' ? Infinity : -Infinity;
                        if (isNaN(bNum)) bNum = direction === 'asc' ? Infinity : -Infinity;

                        return direction === 'asc' ? aNum - bNum : bNum - aNum;
                    });

                    rows.forEach(function (row) {
                        tbody.appendChild(row);
                    });
                });
            });

            var columnVisibilityButtons = resultsTable.querySelectorAll('.column-visibility-btn');
            if (!columnVisibilityButtons.length) {
                return;
            }

            function setToggleState(toggle, isHidden) {
                toggle.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            }

            columnVisibilityButtons.forEach(function (toggle) {
                function toggleColumn() {
                    var columnKey = toggle.getAttribute('data-column-key');
                    if (!columnKey) {
                        return;
                    }

                    var className = 'col-hidden-' + columnKey;
                    var isHidden = resultsTable.classList.toggle(className);
                    setToggleState(toggle, isHidden);
                }

                toggle.addEventListener('click', toggleColumn);
                toggle.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        toggleColumn();
                    }
                });
            });

            // Filter functionality
            var filterToggleBtn = document.getElementById('filter-toggle-btn');
            var filterPanel = document.getElementById('filter-panel');
            var filterStudentId = document.getElementById('filter-student-id');
            var filterStudentName = document.getElementById('filter-student-name');
            var filterCompany = document.getElementById('filter-company');
            var filterStatus = document.getElementById('filter-status');
            var filterApplyBtn = document.getElementById('filter-apply-btn');
            var filterResetBtn = document.getElementById('filter-reset-btn');
            var selectAllResults = document.getElementById('select-all-results');
            var selectedResultsExportBtn = document.getElementById('selected-results-export-btn');

            function renumberVisibleRows() {
                var rows = resultsTable.querySelectorAll('tbody tr');
                var index = 1;
                rows.forEach(function (row) {
                    var numberCell = row.querySelector('.results-row-number');
                    if (!numberCell) {
                        return;
                    }

                    if (row.style.display === 'none') {
                        return;
                    }

                    numberCell.innerHTML = '<strong>' + index + '</strong>';
                    index++;
                });
            }

            function refreshSelectAllState() {
                if (!selectAllResults) {
                    return;
                }

                var visibleCheckboxes = Array.from(resultsTable.querySelectorAll('tbody .results-select-checkbox')).filter(function (checkbox) {
                    var row = checkbox.closest('tr');
                    return row && row.style.display !== 'none';
                });

                var checkedCount = visibleCheckboxes.filter(function (checkbox) {
                    return checkbox.checked;
                }).length;

                if (visibleCheckboxes.length === 0) {
                    selectAllResults.checked = false;
                    selectAllResults.indeterminate = false;
                } else if (checkedCount === 0) {
                    selectAllResults.checked = false;
                    selectAllResults.indeterminate = false;
                } else if (checkedCount === visibleCheckboxes.length) {
                    selectAllResults.checked = true;
                    selectAllResults.indeterminate = false;
                } else {
                    selectAllResults.checked = false;
                    selectAllResults.indeterminate = true;
                }

                if (selectedResultsExportBtn) {
                    selectedResultsExportBtn.style.display = checkedCount > 0 ? 'inline-flex' : 'none';
                }
            }

            function applyFilters() {
                var idQuery = filterStudentId ? filterStudentId.value.trim().toLowerCase() : '';
                var nameQuery = filterStudentName ? filterStudentName.value.trim().toLowerCase() : '';
                var companyQuery = filterCompany ? filterCompany.value.trim().toLowerCase() : '';
                var statusFilter = filterStatus ? filterStatus.value : 'all';

                var matchModeRadio = document.querySelector('input[name="filter-match-mode"]:checked');
                var matchMode = matchModeRadio ? matchModeRadio.value : 'startsWith';

                function matches(text, query) {
                    if (query === '') return true;
                    if (matchMode === 'includes') {
                        return text.includes(query);
                    } else {
                        return text.startsWith(query);
                    }
                }

                var rows = resultsTable.querySelectorAll('tbody tr');
                rows.forEach(function (row) {
                    var idText = row.querySelector('.id-col')?.textContent.trim().toLowerCase() || '';
                    var nameText = row.querySelector('.name-col')?.textContent.trim().toLowerCase() || '';
                    var companyText = row.querySelector('.company-col')?.textContent.trim().toLowerCase() || '';

                    var idMatch = matches(idText, idQuery);
                    var nameMatch = matches(nameText, nameQuery);
                    var companyMatch = matches(companyText, companyQuery);

                    var statusMatch = true;
                    <?php if ($role === 'admin'): ?>
                        var lecturerGraded = row.getAttribute('data-lecturer-graded') === '1';
                        var supervisorGraded = row.getAttribute('data-supervisor-graded') === '1';
                        if (statusFilter === 'graded') {
                            statusMatch = lecturerGraded && supervisorGraded;
                        } else if (statusFilter === 'partial') {
                            statusMatch = (lecturerGraded || supervisorGraded) && !(lecturerGraded && supervisorGraded);
                        } else if (statusFilter === 'ungraded') {
                            statusMatch = !lecturerGraded && !supervisorGraded;
                        }
                    <?php else: ?>
                        var statusCell = row.querySelector('.status-col');
                        var isGraded = statusCell && statusCell.textContent.trim() === 'Graded';
                        if (statusFilter === 'graded') {
                            statusMatch = isGraded;
                        } else if (statusFilter === 'ungraded') {
                            statusMatch = !isGraded;
                        }
                    <?php endif; ?>

                    row.style.display = (idMatch && nameMatch && companyMatch && statusMatch) ? '' : 'none';

                    if (row.style.display === 'none') {
                        var rowCheckbox = row.querySelector('.results-select-checkbox');
                        if (rowCheckbox) {
                            rowCheckbox.checked = false;
                        }
                    }
                });

                renumberVisibleRows();
                refreshSelectAllState();
            }

            // ===== ENTER KEY SUPPORT =====
            var textInputs = [filterStudentId, filterStudentName, filterCompany];
            textInputs.forEach(function (input) {
                if (input) {
                    input.addEventListener('keypress', function (e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            applyFilters();
                        }
                    });
                }
            });

            function resetFilters() {
                if (filterStudentId) filterStudentId.value = '';
                if (filterStudentName) filterStudentName.value = '';
                if (filterCompany) filterCompany.value = '';
                if (filterStatus) filterStatus.value = 'all';
                var startsWithMode = document.querySelector('input[name="filter-match-mode"][value="startsWith"]');
                if (startsWithMode) startsWithMode.checked = true;
                applyFilters();
            }

            if (filterToggleBtn && filterPanel) {
                filterToggleBtn.addEventListener('click', function () {
                    var isHidden = filterPanel.hasAttribute('hidden');
                    if (isHidden) {
                        filterPanel.removeAttribute('hidden');
                        filterToggleBtn.setAttribute('aria-expanded', 'true');
                    } else {
                        filterPanel.setAttribute('hidden', 'hidden');
                        filterToggleBtn.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            if (filterApplyBtn) filterApplyBtn.addEventListener('click', applyFilters);
            if (filterResetBtn) filterResetBtn.addEventListener('click', resetFilters);

            if (selectAllResults) {
                selectAllResults.addEventListener('change', function () {
                    var shouldCheck = selectAllResults.checked;
                    resultsTable.querySelectorAll('tbody .results-select-checkbox').forEach(function (checkbox) {
                        var row = checkbox.closest('tr');
                        if (row && row.style.display !== 'none') {
                            checkbox.checked = shouldCheck;
                        }
                    });
                    refreshSelectAllState();
                });
            }

            resultsTable.addEventListener('change', function (event) {
                if (event.target && event.target.classList.contains('results-select-checkbox')) {
                    refreshSelectAllState();
                }
            });

            var tbodyObserver = new MutationObserver(function () {
                renumberVisibleRows();
                refreshSelectAllState();
            });
            tbodyObserver.observe(resultsTable.querySelector('tbody'), { childList: true });

            var matchModeRadios = document.querySelectorAll('input[name="filter-match-mode"]');
            matchModeRadios.forEach(function (radio) {
                radio.addEventListener('change', applyFilters);
            });

            renumberVisibleRows();
            refreshSelectAllState();
        });
    </script>
</body>

</html>
