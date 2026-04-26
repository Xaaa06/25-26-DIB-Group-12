<?php
session_start();
include_once 'includes/activity_log.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

if (strtolower($_SESSION['role'] ?? '') !== 'assessor') {
    header('Location: main.php');
    exit();
}

$assessor_id = $_SESSION['assessor_id'];
$actor_user_id = $_SESSION['user_id'] ?? null;
$conn = new mysqli("localhost", "root", "root", "comp1044_database");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get the assessor's role from assessor_profiles
$assessor_role_query = "SELECT assessor_type FROM assessor_profiles WHERE assessor_id = ?";
$role_stmt = $conn->prepare($assessor_role_query);
$role_stmt->bind_param("s", $assessor_id);
$role_stmt->execute();
$role_result = $role_stmt->get_result();
$assessor_role_row = $role_result->fetch_assoc();
$assessor_role = $assessor_role_row ? $assessor_role_row['assessor_type'] : 'Lecturer';
if ($assessor_role === 'Industry Supervisor') {
    $assessor_role = 'Supervisor';
}

$weights = [
    'undertaking_tasks' => 0.10,
    'health_safety' => 0.10,
    'theory_use' => 0.10,
    'report_presentation' => 0.15,
    'language_clarity' => 0.10,
    'lifelong_learning' => 0.15,
    'project_management' => 0.15,
    'time_management' => 0.15
];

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

$components = [
    'undertaking_tasks' => 'Undertaking Tasks/Projects',
    'health_safety' => 'Health and Safety Requirements',
    'theory_use' => 'Connectivity and Use of Theoretical Knowledge',
    'report_presentation' => 'Report Presentation',
    'language_clarity' => 'Clarity of Language and Illustration',
    'lifelong_learning' => 'Lifelong Learning Activities',
    'project_management' => 'Project Management',
    'time_management' => 'Time Management'
];

// Fetch all ungraded students based on assessor role
if ($assessor_role === 'Lecturer') {
    $ungraded_stmt = $conn->prepare("
        SELECT
            s.student_id,
            s.student_name,
            p.programme_id,
            p.programme_name,
            i.company_name,
            i.internship_id
        FROM internships i
        JOIN students s ON i.student_id = s.student_id
        JOIN programmes p ON s.programme_id = p.programme_id
        LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Lecturer'
        WHERE i.lecturer_id = ? AND (a.assessment_id IS NULL OR a.final_score IS NULL)
        ORDER BY i.internship_id ASC
    ");
} else {
    $ungraded_stmt = $conn->prepare("
        SELECT
            s.student_id,
            s.student_name,
            p.programme_id,
            p.programme_name,
            i.company_name,
            i.internship_id
        FROM internships i
        JOIN students s ON i.student_id = s.student_id
        JOIN programmes p ON s.programme_id = p.programme_id
        LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Supervisor'
        WHERE i.supervisor_id = ? AND (a.assessment_id IS NULL OR a.final_score IS NULL)
        ORDER BY i.internship_id ASC
    ");
}
$ungraded_stmt->bind_param("s", $assessor_id);
$ungraded_stmt->execute();
$ungraded_result = $ungraded_stmt->get_result();

$selected_student = null;
$selected_assessment = null;
$is_edit_mode = isset($_GET['edit']) && $_GET['edit'] === '1';
$requested_edit_not_found = false;

$requested_internship_id = isset($_GET['internship_id']) ? (int) $_GET['internship_id'] : 0;
if ($requested_internship_id > 0) {
    $assessment_status_condition = $is_edit_mode
        ? "a.assessment_id IS NOT NULL AND a.final_score IS NOT NULL"
        : "(a.assessment_id IS NULL OR a.final_score IS NULL)";

    if ($assessor_role === 'Lecturer') {
        $requested_stmt = $conn->prepare("
            SELECT
                s.student_id,
                s.student_name,
                p.programme_id,
                p.programme_name,
                i.company_name,
                i.internship_id
            FROM internships i
            JOIN students s ON i.student_id = s.student_id
            JOIN programmes p ON s.programme_id = p.programme_id
            LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Lecturer'
            WHERE i.lecturer_id = ? AND i.internship_id = ? AND {$assessment_status_condition}
            LIMIT 1
        ");
    } else {
        $requested_stmt = $conn->prepare("
            SELECT
                s.student_id,
                s.student_name,
                p.programme_id,
                p.programme_name,
                i.company_name,
                i.internship_id
            FROM internships i
            JOIN students s ON i.student_id = s.student_id
            JOIN programmes p ON s.programme_id = p.programme_id
            LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Supervisor'
            WHERE i.supervisor_id = ? AND i.internship_id = ? AND {$assessment_status_condition}
            LIMIT 1
        ");
    }
    $requested_stmt->bind_param("si", $assessor_id, $requested_internship_id);
    $requested_stmt->execute();
    $selected_student = $requested_stmt->get_result()->fetch_assoc();

    if (!$selected_student && $is_edit_mode) {
        $requested_edit_not_found = true;
    }
}

if (!$selected_student && !$requested_edit_not_found) {
    if ($assessor_role === 'Lecturer') {
        $student_stmt = $conn->prepare("
            SELECT
                s.student_id,
                s.student_name,
                p.programme_id,
                p.programme_name,
                i.company_name,
                i.internship_id
            FROM internships i
            JOIN students s ON i.student_id = s.student_id
            JOIN programmes p ON s.programme_id = p.programme_id
            LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Lecturer'
            WHERE i.lecturer_id = ? AND (a.assessment_id IS NULL OR a.final_score IS NULL)
            ORDER BY i.internship_id ASC
            LIMIT 1
        ");
    } else {
        $student_stmt = $conn->prepare("
            SELECT
                s.student_id,
                s.student_name,
                p.programme_id,
                p.programme_name,
                i.company_name,
                i.internship_id
            FROM internships i
            JOIN students s ON i.student_id = s.student_id
            JOIN programmes p ON s.programme_id = p.programme_id
            LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Supervisor'
            WHERE i.supervisor_id = ? AND (a.assessment_id IS NULL OR a.final_score IS NULL)
            ORDER BY i.internship_id ASC
            LIMIT 1
        ");
    }
    $student_stmt->bind_param("s", $assessor_id);
    $student_stmt->execute();
    $selected_student = $student_stmt->get_result()->fetch_assoc();
}
$selected_internship_id = $selected_student ? (int) $selected_student['internship_id'] : 0;

if ($selected_internship_id > 0) {
    $assessment_select_columns = implode(', ', array_keys($components));
    $assessment_stmt = $conn->prepare("
        SELECT assessment_id, {$assessment_select_columns}, final_score, comments
        FROM assessments
        WHERE internship_id = ? AND assessor_role = ?
        LIMIT 1
    ");
    $assessment_stmt->bind_param("is", $selected_internship_id, $assessor_role);
    $assessment_stmt->execute();
    $selected_assessment = $assessment_stmt->get_result()->fetch_assoc();
    $assessment_stmt->close();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $internship_id = $selected_internship_id;

    if ($internship_id <= 0) {
        $errors[] = "No assigned student found for this assessor.";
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

    $comments = $conn->real_escape_string($_POST['comments'] ?? '');

    if (empty($errors)) {
        $final_score = 0;
        foreach ($components as $key => $_) {
            $final_score += ($scores[$key] / $max_marks[$key]) * $weights[$key];
        }
        $final_score = $final_score * 100;

        // Check if assessment already exists for this internship and role
        $check_stmt = $conn->prepare("SELECT assessment_id, final_score FROM assessments WHERE internship_id = ? AND assessor_role = ?");
        $check_stmt->bind_param("is", $internship_id, $assessor_role);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $existing_assessment = $check_result ? $check_result->fetch_assoc() : null;

        if ($existing_assessment) {
            // Update existing assessment
            $set_clauses = implode(', ', array_map(
                fn($k) => "$k = ?",
                array_keys($scores)
            ));
            $update_sql = "UPDATE assessments SET $set_clauses, final_score = ?, comments = ? WHERE internship_id = ? AND assessor_role = ?";
            $update_stmt = $conn->prepare($update_sql);

            // Bind parameters dynamically
            $types = str_repeat('d', count($scores)) . 'dsis';
            $params = array_values($scores);
            $params[] = $final_score;
            $params[] = $comments;
            $params[] = $internship_id;
            $params[] = $assessor_role;

            $update_stmt->bind_param($types, ...$params);
            if (!$update_stmt->execute()) {
                throw new Exception($update_stmt->error);
            }

            $old_final_score = $existing_assessment['final_score'];
            $student_id_for_log = $selected_student ? (string) ($selected_student['student_id'] ?? '') : '';
            $student_name_for_log = $selected_student ? (string) ($selected_student['student_name'] ?? '') : '';
            $old_score_text = is_null($old_final_score) ? 'N/A' : rtrim(rtrim((string) number_format((float) $old_final_score, 2, '.', ''), '0'), '.');
            $new_score_text = rtrim(rtrim((string) number_format((float) $final_score, 2, '.', ''), '0'), '.');
            $description = "Updated marks for student {$student_id_for_log} - {$student_name_for_log} from {$old_score_text} to {$new_score_text}";
            logActivity($conn, $actor_user_id, 'Updated assessment marks', 'assessment', $student_id_for_log, $description);

            $update_stmt->close();
        } else {
            // Insert new assessment
            $keys = array_keys($scores);
            $placeholders = implode(', ', array_fill(0, count($keys), '?'));
            $valid_roles = ['Lecturer', 'Supervisor'];
            if (!in_array($assessor_role, $valid_roles)) {
                $assessor_role = 'Lecturer';
            }

            $insert_sql = "INSERT INTO assessments (internship_id, assessor_role, assessor_id, " . implode(', ', $keys) . ", final_score, comments) 
                           VALUES (?, ?, ?, $placeholders, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);

            // Bind parameters: internship_id (i), assessor_role (s), assessor_id (s), scores (d each), final_score (d), comments (s)
            $types = 'iss' . str_repeat('d', count($keys)) . 'ds';
            $params = [$internship_id, $assessor_role, $assessor_id];
            $params = array_merge($params, array_values($scores));
            $params[] = $final_score;
            $params[] = $comments;

            $insert_stmt->bind_param($types, ...$params);
            if (!$insert_stmt->execute()) {
                throw new Exception($insert_stmt->error);
            }

            $student_id_for_log = $selected_student ? (string) ($selected_student['student_id'] ?? '') : '';
            $student_name_for_log = $selected_student ? (string) ($selected_student['student_name'] ?? '') : '';
            $score_text = rtrim(rtrim((string) number_format((float) $final_score, 2, '.', ''), '0'), '.');
            $description = "Submitted marks for student {$student_id_for_log} - {$student_name_for_log} with total score {$score_text}";
            logActivity($conn, $actor_user_id, 'Submitted assessment marks', 'assessment', $student_id_for_log, $description);

            $insert_stmt->close();
        }
        $check_stmt->close();

        $saved_student_name = $selected_student ? (string) $selected_student['student_name'] : 'Student';
        if ($is_edit_mode) {
            header('Location: marks.php?internship_id=' . urlencode((string) $internship_id) . '&edit=1&saved=1&updated=1&saved_name=' . urlencode($saved_student_name));
            exit;
        }

        // Find next ungraded student
        if ($assessor_role === 'Lecturer') {
            $next_stmt = $conn->prepare("
                SELECT i.internship_id
                FROM internships i
                LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Lecturer'
                WHERE i.lecturer_id = ? AND i.internship_id > ? AND (a.assessment_id IS NULL OR a.final_score IS NULL)
                ORDER BY i.internship_id ASC
                LIMIT 1
            ");
        } else {
            $next_stmt = $conn->prepare("
                SELECT i.internship_id
                FROM internships i
                LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Supervisor'
                WHERE i.supervisor_id = ? AND i.internship_id > ? AND (a.assessment_id IS NULL OR a.final_score IS NULL)
                ORDER BY i.internship_id ASC
                LIMIT 1
            ");
        }
        $next_stmt->bind_param("si", $assessor_id, $internship_id);
        $next_stmt->execute();
        $next_row = $next_stmt->get_result()->fetch_assoc();

        if ($next_row) {
            $next_internship_id = (int) $next_row['internship_id'];
        } else {
            // Get first ungraded student
            if ($assessor_role === 'Lecturer') {
                $first_stmt = $conn->prepare("
                    SELECT i.internship_id
                    FROM internships i
                    LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Lecturer'
                    WHERE i.lecturer_id = ? AND (a.assessment_id IS NULL OR a.final_score IS NULL)
                    ORDER BY i.internship_id ASC
                    LIMIT 1
                ");
            } else {
                $first_stmt = $conn->prepare("
                    SELECT i.internship_id
                    FROM internships i
                    LEFT JOIN assessments a ON i.internship_id = a.internship_id AND a.assessor_role = 'Supervisor'
                    WHERE i.supervisor_id = ? AND (a.assessment_id IS NULL OR a.final_score IS NULL)
                    ORDER BY i.internship_id ASC
                    LIMIT 1
                ");
            }
            $first_stmt->bind_param("s", $assessor_id);
            $first_stmt->execute();
            $first_row = $first_stmt->get_result()->fetch_assoc();
            $next_internship_id = $first_row ? (int) $first_row['internship_id'] : $internship_id;
            $first_stmt->close();
        }
        $next_stmt->close();

        header('Location: marks.php?internship_id=' . urlencode((string) $next_internship_id) . '&saved=1&saved_name=' . urlencode($saved_student_name));
        exit;
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title><?php echo $is_edit_mode ? 'Edit' : 'Enter'; ?> Assessment Marks - <?php echo htmlspecialchars($assessor_role); ?></title>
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

    <div class="marks-page-wrapper">
        <div class="results-header-row marks-header-row">
            <a href="<?php echo $is_edit_mode ? 'results.php' : 'assessor_dashboard.php'; ?>" class="header-action-btn back-link-btn">Back</a>
            <h2 class="page-title">
                <?php echo $is_edit_mode ? 'Edit Assessment Marks' : 'Enter Assessment Marks'; ?>
                <span class="assessor-role-badge"><?php echo htmlspecialchars($assessor_role); ?></span>
            </h2>
        <button type="button" id="marks-filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false" aria-controls="marks-filter-panel" onclick="toggleMarksFilterPanel()">
            Filter
        </button>
        </div>

        <!-- Filter Panel with Ungraded Students -->
        <div id="marks-filter-panel" class="filter-panel" hidden>
            <div class="filter-panel-inner">
                <div class="filter-panel-header">
                    <h3 class="filter-title">Filter Options</h3>
                    <h3 class="filter-subtitle">Ungraded Students</h3>
                </div>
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
                        <label class="filter-label" for="marks-filter-student-id">Student ID</label>
                        <input type="text" id="marks-filter-student-id" class="filter-input"
                            placeholder="Search Student ID">
                    </div>
                    <div class="filter-field">
                        <label class="filter-label" for="marks-filter-student-name">Student Name</label>
                        <input type="text" id="marks-filter-student-name" class="filter-input"
                            placeholder="Search Student Name">
                    </div>
                    <div class="filter-field">
                        <label class="filter-label" for="marks-filter-company">Company</label>
                        <input type="text" id="marks-filter-company" class="filter-input" placeholder="Search Company">
                    </div>
                </div>
                <div class="filter-actions">
                    <button type="button" id="marks-filter-reset-btn" class="filter-btn reset-btn">Reset</button>
                    <button type="button" id="marks-filter-apply-btn" class="filter-btn apply-btn">Apply</button>
                </div>
                <div class="table-wrapper marks-filter-table-wrapper">
                    <div class="table-responsive marks-filter-table">
                        <table class="table table-bordered assigned-table">
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Programme</th>
                                    <th>Company</th>
                                </tr>
                            </thead>
                            <tbody id="ungraded-students-tbody">
                                <?php
                                $ungraded_result->data_seek(0);
                                while ($row = $ungraded_result->fetch_assoc()): ?>
                                    <tr class="student-row" data-internship-id="<?php echo (int) $row['internship_id']; ?>"
                                        style="cursor: pointer;">
                                        <td class="id-col"><?php echo htmlspecialchars($row['student_id']); ?></td>
                                        <td class="name-col"><?php echo htmlspecialchars($row['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['programme_name']); ?></td>
                                        <td class="company-col"><?php echo htmlspecialchars($row['company_name']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['saved']) && $_GET['saved'] === '1'): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars((string) ($_GET['saved_name'] ?? 'Student')); ?>
                has been successfully <?php echo isset($_GET['updated']) && $_GET['updated'] === '1' ? 'updated' : 'graded'; ?>.</div>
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

        <?php if ($selected_student): ?>
            <div class="table-responsive marks-student-profile">
                <table class="table table-bordered assigned-table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Programme ID</th>
                            <th>Programme Name</th>
                            <th>Company</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="id-col"><?php echo htmlspecialchars($selected_student['student_id']); ?></td>
                            <td class="name-col"><?php echo htmlspecialchars($selected_student['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($selected_student['programme_id']); ?></td>
                            <td><?php echo htmlspecialchars($selected_student['programme_name']); ?></td>
                            <td class="company-col"><?php echo htmlspecialchars($selected_student['company_name']); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <form method="POST" id="assessmentForm" novalidate>
                <input type="hidden" name="internship_id"
                    value="<?php echo htmlspecialchars((string) $selected_internship_id); ?>">

                <!-- Assessment Components -->
                <?php foreach ($components as $key => $label):
                    $max = $max_marks[$key];
                    $pct = intval($weights[$key] * 100);
                    $prev = isset($_POST[$key])
                        ? (string) $_POST[$key]
                        : (($is_edit_mode && $selected_assessment && isset($selected_assessment[$key])) ? (string) $selected_assessment[$key] : '');
                    ?>
                    <div class="mb-3">
                        <label class="form-label">
                            <?php echo htmlspecialchars($label); ?>
                            <span class="text-muted">(<?php echo $pct; ?>%)</span>
                            <span style="color:red">*</span>
                        </label>
                        <input type="number" step="any" name="<?php echo $key; ?>" id="<?php echo $key; ?>"
                            class="form-control" value="<?php echo htmlspecialchars($prev); ?>" required>
                        <div class="invalid-feedback" id="<?php echo $key; ?>-feedback">
                            Please enter a value between 0 and <?php echo $max; ?>.
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="mb-3">
                    <label class="form-label">Comments:</label>
                    <textarea name="comments" class="form-control" rows="4"
                        placeholder="Optional comments"><?php
                        echo htmlspecialchars(isset($_POST['comments'])
                            ? (string) $_POST['comments']
                            : (($is_edit_mode && $selected_assessment) ? (string) ($selected_assessment['comments'] ?? '') : ''));
                        ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary save-btn" onclick="return validateForm()"><?php echo $is_edit_mode ? 'Update Marks' : 'Save Marks'; ?></button>
            </form>

        <?php else: ?>
            <div class="alert alert-warning mt-4">
                <?php if ($is_edit_mode): ?>
                    No editable assessment found for you as <?php echo htmlspecialchars($assessor_role); ?>.
                <?php else: ?>
                    No ungraded students found for you as <?php echo htmlspecialchars($assessor_role); ?>.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function toggleMarksFilterPanel() {
            const filterToggleBtn = document.querySelector('#marks-filter-toggle-btn');
            const filterPanel = document.querySelector('#marks-filter-panel');
            if (filterToggleBtn && filterPanel) {
                const isHidden = filterPanel.hasAttribute('hidden');
                if (isHidden) {
                    filterPanel.removeAttribute('hidden');
                    filterToggleBtn.setAttribute('aria-expanded', 'true');
                } else {
                    filterPanel.setAttribute('hidden', 'hidden');
                    filterToggleBtn.setAttribute('aria-expanded', 'false');
                }
            }
        }

        function validateForm() {
            let isValid = true;
            const maxMarks = <?php echo json_encode($max_marks); ?>;
            const fields = <?php echo json_encode(array_keys($components)); ?>;

            for (let i = 0; i < fields.length; i++) {
                const fieldName = fields[i];
                const input = document.getElementById(fieldName);
                const feedbackDiv = document.getElementById(fieldName + '-feedback');

                if (!input) continue;

                const value = input.value.trim();
                const max = maxMarks[fieldName];

                // Reset validation state
                input.classList.remove('is-invalid', 'is-valid');
                if (feedbackDiv) feedbackDiv.style.display = 'none';

                if (value === '') {
                    input.classList.remove('is-invalid', 'is-valid');
                    if (feedbackDiv) feedbackDiv.style.display = 'none';
                    isValid = false;
                } else {
                    const numValue = parseFloat(value);
                    if (isNaN(numValue) || numValue < 0 || numValue > max) {
                        input.classList.add('is-invalid');
                        if (feedbackDiv) {
                            feedbackDiv.textContent = 'Please enter a value between 0 and ' + max + '.';
                            feedbackDiv.style.display = 'block';
                        }
                        isValid = false;
                    } else {
                        input.classList.add('is-valid');
                        if (feedbackDiv) feedbackDiv.style.display = 'none';
                    }
                }
            }

            if (!isValid) {
                const hasOutOfBounds = fields.some(function (fieldName) {
                    const input = document.getElementById(fieldName);
                    if (!input || input.value.trim() === '') return false;

                    const numValue = parseFloat(input.value.trim());
                    return isNaN(numValue) || numValue < 0 || numValue > maxMarks[fieldName];
                });

                if (hasOutOfBounds) {
                    alert('Please enter values within the allowed mark range.');
                }
                return false;
            }

            return true;
        }

        // Real-time validation on input change
        document.addEventListener('DOMContentLoaded', function () {
            const maxMarks = <?php echo json_encode($max_marks); ?>;
            const fields = <?php echo json_encode(array_keys($components)); ?>;

            // Add feedback divs and validation to each input
            fields.forEach(function (fieldName, index) {
                const input = document.getElementById(fieldName);
                let feedbackDiv = document.getElementById(fieldName + '-feedback');

                // Create feedback div if it doesn't exist
                if (!feedbackDiv && input) {
                    feedbackDiv = document.createElement('div');
                    feedbackDiv.className = 'invalid-feedback';
                    feedbackDiv.id = fieldName + '-feedback';
                    feedbackDiv.textContent = 'Please enter a value between 0 and ' + maxMarks[fieldName] + '.';
                    input.parentNode.appendChild(feedbackDiv);
                }

                if (input) {
                    // Prevent scroll wheel from changing the value
                    input.addEventListener('wheel', function (e) {
                        e.preventDefault();
                    }, { passive: false });

                    input.addEventListener('keydown', function (e) {
                        if (e.key !== 'Enter') {
                            return;
                        }

                        e.preventDefault();
                        const nextFieldName = fields[index + 1];
                        const nextInput = nextFieldName
                            ? document.getElementById(nextFieldName)
                            : document.querySelector('#assessmentForm textarea[name="comments"]');

                        if (nextInput) {
                            nextInput.focus();
                            if (typeof nextInput.select === 'function') {
                                nextInput.select();
                            }
                        }
                    });

                    input.addEventListener('input', function () {
                        const value = this.value.trim();
                        const max = maxMarks[fieldName];
                        const fbDiv = document.getElementById(fieldName + '-feedback');

                        if (value === '') {
                            this.classList.remove('is-invalid', 'is-valid');
                            if (fbDiv) fbDiv.style.display = 'none';
                        } else {
                            const numValue = parseFloat(value);
                            if (isNaN(numValue) || numValue < 0 || numValue > max) {
                                this.classList.add('is-invalid');
                                this.classList.remove('is-valid');
                                if (fbDiv) {
                                    fbDiv.textContent = 'Please enter a value between 0 and ' + max + '.';
                                    fbDiv.style.display = 'block';
                                }
                            } else {
                                this.classList.remove('is-invalid');
                                this.classList.add('is-valid');
                                if (fbDiv) fbDiv.style.display = 'none';
                            }
                        }
                    });
                }
            });

            // Initialize filter panel functionality
            const studentRows = document.querySelectorAll('.student-row');
            const marksFilterStudentIdInput = document.querySelector('#marks-filter-student-id');
            const marksFilterStudentNameInput = document.querySelector('#marks-filter-student-name');
            const marksFilterCompanyInput = document.querySelector('#marks-filter-company');
            const marksFilterApplyBtn = document.querySelector('#marks-filter-apply-btn');
            const marksFilterResetBtn = document.querySelector('#marks-filter-reset-btn');

            const applyMarksStudentFilters = function () {
                const studentIdQuery = marksFilterStudentIdInput ? marksFilterStudentIdInput.value.trim().toLowerCase() : '';
                const studentNameQuery = marksFilterStudentNameInput ? marksFilterStudentNameInput.value.trim().toLowerCase() : '';
                const companyQuery = marksFilterCompanyInput ? marksFilterCompanyInput.value.trim().toLowerCase() : '';

                const matchModeRadio = document.querySelector('input[name="filter-match-mode"]:checked');
                const matchMode = matchModeRadio ? matchModeRadio.value : 'startsWith';

                const matches = (text, query) => {
                    if (query === '') return true;
                    if (matchMode === 'includes') {
                        return text.includes(query);
                    } else {
                        return text.startsWith(query);
                    }
                };

                studentRows.forEach(row => {
                    const idText = row.querySelector('.id-col')?.textContent.trim().toLowerCase() || '';
                    const nameText = row.querySelector('.name-col')?.textContent.trim().toLowerCase() || '';
                    const companyText = row.querySelector('.company-col')?.textContent.trim().toLowerCase() || '';

                    const idMatch = matches(idText, studentIdQuery);
                    const nameMatch = matches(nameText, studentNameQuery);
                    const companyMatch = matches(companyText, companyQuery);

                    row.style.display = idMatch && nameMatch && companyMatch ? '' : 'none';
                });
            };

            const resetMarksStudentFilters = function () {
                if (marksFilterStudentIdInput) marksFilterStudentIdInput.value = '';
                if (marksFilterStudentNameInput) marksFilterStudentNameInput.value = '';
                if (marksFilterCompanyInput) marksFilterCompanyInput.value = '';
                applyMarksStudentFilters();
            };

            const matchModeRadios = document.querySelectorAll('input[name="filter-match-mode"]');
            matchModeRadios.forEach(radio => {
                radio.addEventListener('change', applyMarksStudentFilters);
            });

            if (marksFilterApplyBtn) marksFilterApplyBtn.addEventListener('click', applyMarksStudentFilters);
            if (marksFilterResetBtn) marksFilterResetBtn.addEventListener('click', resetMarksStudentFilters);

            [marksFilterStudentIdInput, marksFilterStudentNameInput, marksFilterCompanyInput].forEach(input => {
                if (input) {
                    input.addEventListener('keydown', function (e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            applyMarksStudentFilters();
                        }
                    });
                }
            });

            studentRows.forEach(row => {
                row.addEventListener('click', function () {
                    const internshipId = this.dataset.internshipId;
                    if (internshipId) {
                        window.location.href = 'marks.php?internship_id=' + encodeURIComponent(internshipId);
                    }
                });
            });
        });
    </script>

</body>

</html>
