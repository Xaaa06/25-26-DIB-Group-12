<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
	header('Location: index.php');
	exit;
}

$role = $_SESSION['role'];
$selected_internship_id = isset($_GET['internship_id']) ? (int) $_GET['internship_id'] : 0;

if ($role === 'admin') {
	$sql = "SELECT
				students.student_name,
				students.student_id,
				internships.internship_id,
				assessments.final_score,
				assessments.comments
			FROM students
			LEFT JOIN internships
				ON students.student_id = internships.student_id
			LEFT JOIN assessments
				ON internships.internship_id = assessments.internship_id
			ORDER BY
				CASE WHEN internships.internship_id = ? THEN 0 ELSE 1 END,
				students.student_name ASC";

	$stmt = $conn->prepare($sql);
	$stmt->bind_param('i', $selected_internship_id);

} elseif ($role === 'assessor') {
	$assessor_id = $_SESSION['assessor_id']; // varchar e.g. "A001" — was using $user_id (int)

	$sql = "SELECT
				students.student_name,
				students.student_id,
				internships.internship_id,
				assessments.final_score,
				assessments.comments
			FROM students
			INNER JOIN internships
				ON students.student_id = internships.student_id
			LEFT JOIN assessments
				ON internships.internship_id = assessments.internship_id
			WHERE internships.assessor_id = ?
			ORDER BY
				CASE WHEN internships.internship_id = ? THEN 0 ELSE 1 END,
				students.student_name ASC";

	$stmt = $conn->prepare($sql);
	$stmt->bind_param('si', $assessor_id, $selected_internship_id); // "s" for varchar assessor_id, "i" for int internship_id
} else {
	die('Access denied.');
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>View Comments</title>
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
	<div class="results-header-row">
		<a href="results.php" class="header-action-btn back-link-btn">Back</a>
		<h2 class="page-title">Assessment Comments</h2>
		<button type="button" id="filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false" aria-controls="filter-panel">
			Filter
		</button>
	</div>

	<div id="filter-panel" class="filter-panel" hidden>
		<div class="filter-panel-inner">
			<h3 class="filter-title">Filter Options</h3>
			<div class="filter-grid filter-grid-three">
				<div class="filter-field">
					<label class="filter-label" for="filter-student-id">Student ID</label>
					<input type="text" id="filter-student-id" class="filter-input" placeholder="Search Student ID">
				</div>
				<div class="filter-field">
					<label class="filter-label" for="filter-student-name">Student Name</label>
					<input type="text" id="filter-student-name" class="filter-input" placeholder="Search Student Name">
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
		<table class="results-table comment-view-table">
			<thead>
				<tr>
					<th class="id-col">Student ID</th>
					<th class="name-col">Student Name</th>
					<th class="num-col total-col sortable-mark-header" data-sort-col="2">
						<span class="sort-label">Total Marks</span>
						<button type="button" class="sort-btn sort-up" data-sort-direction="desc" aria-label="Sort total marks highest first">▲</button>
						<button type="button" class="sort-btn sort-down" data-sort-direction="asc" aria-label="Sort total marks lowest first">▼</button>
					</th>
					<th class="comment-text-col">Comment</th>
				</tr>
			</thead>
			<tbody>
				<?php if ($result->num_rows > 0): ?>
					<?php while ($row = $result->fetch_assoc()): ?>
						<?php
						$hasScore    = !is_null($row['final_score']);
						$commentText = trim((string) ($row['comments'] ?? ''));
						?>
						<tr data-status="<?php echo $hasScore ? 'graded' : 'ungraded'; ?>">
							<td class="id-col"><?php echo htmlspecialchars($row['student_id']); ?></td>
							<td class="name-col" title="<?php echo htmlspecialchars($row['student_name']); ?>">
								<?php echo htmlspecialchars($row['student_name']); ?>
							</td>
							<td class="num-col total-col">
								<?php echo $hasScore ? htmlspecialchars(number_format((float) $row['final_score'], 2)) : '-'; ?>
							</td>
							<td class="comment-text-col">
								<?php echo $commentText !== '' ? nl2br(htmlspecialchars($commentText)) : '-'; ?>
							</td>
						</tr>
					<?php endwhile; ?>
				<?php else: ?>
					<tr>
						<td colspan="4" class="comment-empty-row">No assessment comments found.</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</body>
</html>