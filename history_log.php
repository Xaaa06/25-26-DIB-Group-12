<?php
session_start();
include 'config.php';
include_once 'includes/activity_log.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$role = strtolower($_SESSION['role'] ?? '');
if (!in_array($role, ['admin', 'assessor'], true)) {
    header('Location: main.php');
    exit();
}

$is_admin = $role === 'admin';
$current_user_id = (int) ($_SESSION['user_id'] ?? 0);
$current_assessor_id = trim((string) ($_SESSION['assessor_id'] ?? ''));
$dashboard_link = $is_admin ? 'admin_dashboard.php' : 'assessor_dashboard.php';

ensureActivityLogsTable($conn);

$action_filter = trim((string) ($_GET['action'] ?? ''));
$keyword_filter = trim((string) ($_GET['keyword'] ?? ''));
$date_filter = trim((string) ($_GET['date'] ?? ''));

$where = [];
$types = '';
$params = [];

if ($is_admin) {
    // Admin sees only their own history.
    $where[] = '(al.user_id = ? OR u.id = ? OR u.user_id = ?)';
    $types .= 'iii';
    $params[] = $current_user_id;
    $params[] = $current_user_id;
    $params[] = $current_user_id;
} else {
    // Assessor history must be tied to assessor_id.
    if ($current_assessor_id !== '') {
        $where[] = 'al.actor_assessor_id = ?';
        $types .= 's';
        $params[] = $current_assessor_id;
    } else {
        // Fallback only if assessor_id is unavailable.
        $where[] = '(al.user_id = ? OR u.id = ? OR u.user_id = ?)';
        $types .= 'iii';
        $params[] = $current_user_id;
        $params[] = $current_user_id;
        $params[] = $current_user_id;
    }
}

if ($action_filter !== '') {
    $where[] = 'al.action = ?';
    $types .= 's';
    $params[] = $action_filter;
}

if ($keyword_filter !== '') {
    $where[] = '(al.description LIKE ? OR al.entity_id LIKE ? OR IFNULL(u.full_name, "") LIKE ?)';
    $kw = '%' . $keyword_filter . '%';
    $types .= 'sss';
    $params[] = $kw;
    $params[] = $kw;
    $params[] = $kw;
}

if ($date_filter !== '') {
    $where[] = 'DATE(al.created_at) = ?';
    $types .= 's';
    $params[] = $date_filter;
}

$sql = "SELECT
            al.log_id,
            al.user_id,
            al.action,
            al.entity_type,
            al.entity_id,
            al.description,
            al.created_at,
            u.full_name
        FROM activity_logs al
    LEFT JOIN users u ON (al.user_id = u.id OR al.user_id = u.user_id)";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY al.created_at DESC, al.log_id DESC';

$logs = [];
$stmt = $conn->prepare($sql);
if ($stmt) {
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
    }
    $stmt->close();
}

$actions = [];
$actions_sql = "SELECT DISTINCT al.action FROM activity_logs al LEFT JOIN users u ON (al.user_id = u.id OR al.user_id = u.user_id)";
$actions_where = [];
$actions_types = '';
$actions_params = [];

if ($is_admin) {
    $actions_where[] = '(al.user_id = ? OR u.id = ? OR u.user_id = ?)';
    $actions_types .= 'iii';
    $actions_params[] = $current_user_id;
    $actions_params[] = $current_user_id;
    $actions_params[] = $current_user_id;
} else {
    if ($current_assessor_id !== '') {
        $actions_where[] = 'al.actor_assessor_id = ?';
        $actions_types .= 's';
        $actions_params[] = $current_assessor_id;
    } else {
        $actions_where[] = '(al.user_id = ? OR u.id = ? OR u.user_id = ?)';
        $actions_types .= 'iii';
        $actions_params[] = $current_user_id;
        $actions_params[] = $current_user_id;
        $actions_params[] = $current_user_id;
    }
}

if (!empty($actions_where)) {
    $actions_sql .= ' WHERE ' . implode(' AND ', $actions_where);
}
$actions_sql .= ' ORDER BY al.action ASC';

$actions_stmt = $conn->prepare($actions_sql);
if ($actions_stmt) {
    if ($actions_types !== '') {
        $actions_stmt->bind_param($actions_types, ...$actions_params);
    }
    $actions_stmt->execute();
    $actions_result = $actions_stmt->get_result();
    if ($actions_result) {
        while ($action_row = $actions_result->fetch_assoc()) {
            $action_value = trim((string) ($action_row['action'] ?? ''));
            if ($action_value !== '') {
                $actions[] = $action_value;
            }
        }
    }
    $actions_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity History Log</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .results-header-actions {
            grid-column: 3;
            justify-self: end;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .history-description-col,
        .history-description-cell {
            font-family: 'Times New Roman', Times, serif;
        }
    </style>
</head>

<body class="background">
    <nav class="navbar navbar-expand-md navbar-dark main-navbar">
        <div class="container-fluid">
            <a class="navbar-brand navbar-home" href="<?php echo htmlspecialchars($dashboard_link); ?>">Home</a>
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
        <a href="<?php echo htmlspecialchars($dashboard_link); ?>" class="header-action-btn back-link-btn">Back</a>
        <h2 class="page-title">Activity History Log</h2>
        <div class="results-header-actions">
            <button type="button" id="filter-toggle-btn" class="filter-toggle-btn" aria-expanded="false"
                aria-controls="filter-panel">
                Filter
            </button>
        </div>
    </div>

    <div id="filter-panel" class="filter-panel" hidden>
        <div class="filter-panel-inner">
            <h3 class="filter-title">Filter Options</h3>
            <form method="GET" action="history_log.php">
                <div class="filter-grid filter-grid-three">
                    <div class="filter-field">
                        <label class="filter-label" for="action">Action</label>
                        <select id="action" name="action" class="filter-select">
                            <option value="">All actions</option>
                            <?php foreach ($actions as $action_option): ?>
                                <option value="<?php echo htmlspecialchars($action_option); ?>" <?php echo $action_filter === $action_option ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($action_option); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label class="filter-label" for="keyword">Keyword</label>
                        <input id="keyword" type="text" name="keyword" class="filter-input"
                            value="<?php echo htmlspecialchars($keyword_filter); ?>"
                            placeholder="Search description, entity, or user">
                    </div>

                    <div class="filter-field">
                        <label class="filter-label" for="date">Date</label>
                        <input id="date" type="date" name="date" class="filter-input"
                            value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                </div>

                <div class="filter-actions">
                    <a href="history_log.php" class="filter-btn reset-btn text-decoration-none">Reset</a>
                    <button type="submit" class="filter-btn apply-btn">Apply</button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-wrapper">
        <table id="history-table-main" class="results-table">
            <thead>
                <tr>
                    <th class="id-col">Date/Time</th>
                    <th class="company-col">Action</th>
                    <th class="num-col">Entity Type</th>
                    <th class="comment-text-col history-description-col">Description</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr class="row-odd">
                        <td colspan="4" class="text-center">No activity records found.</td>
                    </tr>
                <?php else: ?>
                    <?php $row_no = 0; ?>
                    <?php foreach ($logs as $log): ?>
                        <?php $row_no++; ?>
                        <tr class="<?php echo ($row_no % 2 === 0) ? 'row-even' : 'row-odd'; ?>">
                            <td class="id-col"><?php echo htmlspecialchars($log['created_at']); ?></td>
                            <td class="company-col"><?php echo htmlspecialchars($log['action']); ?></td>
                            <td class="num-col"><?php echo htmlspecialchars($log['entity_type'] ?: '-'); ?></td>
                            <td class="comment-text-col history-description-cell">
                                <?php echo htmlspecialchars($log['description']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var filterToggleBtn = document.getElementById('filter-toggle-btn');
            var filterPanel = document.getElementById('filter-panel');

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
        });
    </script>
</body>

</html>