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

$scope_where = $where;
$scope_types = $types;
$scope_params = $params;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_selected_logs'])) {
        $selected_logs = $_POST['selected_logs'] ?? [];
        $clean_log_ids = [];

        if (is_array($selected_logs)) {
            foreach ($selected_logs as $log_id) {
                $log_id = trim((string) $log_id);
                if ($log_id !== '' && ctype_digit($log_id)) {
                    $clean_log_ids[(int) $log_id] = true;
                }
            }
        }

        if (!empty($clean_log_ids)) {
            $log_ids = array_keys($clean_log_ids);
            $placeholders = implode(',', array_fill(0, count($log_ids), '?'));
            $delete_sql = "DELETE al FROM activity_logs al
                LEFT JOIN users u ON (al.user_id = u.id OR al.user_id = u.user_id)
                WHERE al.log_id IN ({$placeholders})";

            $delete_types = str_repeat('i', count($log_ids));
            $delete_params = $log_ids;

            if (!empty($scope_where)) {
                $delete_sql .= ' AND ' . implode(' AND ', $scope_where);
                $delete_types .= $scope_types;
                $delete_params = array_merge($delete_params, $scope_params);
            }

            $delete_stmt = $conn->prepare($delete_sql);
            if ($delete_stmt) {
                $delete_stmt->bind_param($delete_types, ...$delete_params);
                $delete_stmt->execute();
                $delete_stmt->close();
            }
        }

        header('Location: history_log.php');
        exit();
    }

    if (isset($_POST['delete_all_logs'])) {
        $delete_sql = "DELETE al FROM activity_logs al
            LEFT JOIN users u ON (al.user_id = u.id OR al.user_id = u.user_id)";

        if (!empty($scope_where)) {
            $delete_sql .= ' WHERE ' . implode(' AND ', $scope_where);
        }

        $delete_stmt = $conn->prepare($delete_sql);
        if ($delete_stmt) {
            if ($scope_types !== '') {
                $delete_stmt->bind_param($scope_types, ...$scope_params);
            }
            $delete_stmt->execute();
            $delete_stmt->close();
        }

        header('Location: history_log.php');
        exit();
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

$logs_per_page = 25;
$current_page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$offset = ($current_page - 1) * $logs_per_page;

$count_sql = "SELECT COUNT(DISTINCT al.log_id) AS total
        FROM activity_logs al
    LEFT JOIN users u ON (al.user_id = u.id OR al.user_id = u.user_id)";

if (!empty($where)) {
    $count_sql .= ' WHERE ' . implode(' AND ', $where);
}

$total_logs = 0;
$count_stmt = $conn->prepare($count_sql);
if ($count_stmt) {
    if ($types !== '') {
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    if ($count_result) {
        $count_row = $count_result->fetch_assoc();
        $total_logs = (int) ($count_row['total'] ?? 0);
    }
    $count_stmt->close();
}

$total_pages = max(1, (int) ceil($total_logs / $logs_per_page));
if ($current_page > $total_pages) {
    $current_page = $total_pages;
    $offset = ($current_page - 1) * $logs_per_page;
}

$sql = "SELECT DISTINCT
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

$sql .= ' ORDER BY al.created_at DESC, al.log_id DESC LIMIT ? OFFSET ?';

$logs = [];
$stmt = $conn->prepare($sql);
if ($stmt) {
    $page_types = $types . 'ii';
    $page_params = array_merge($params, [$logs_per_page, $offset]);
    $stmt->bind_param($page_types, ...$page_params);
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

        .history-pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin: 18px 0 28px;
            flex-wrap: wrap;
        }

        .history-pagination a,
        .history-pagination span {
            min-width: 36px;
            padding: 7px 11px;
            border-radius: 6px;
            border: 1px solid #ced4da;
            background: #fff;
            color: #212529;
            text-align: center;
            text-decoration: none;
        }

        .history-pagination .active-page {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
            font-weight: 700;
        }

        .history-pagination .disabled-page {
            color: #888;
            background: #f1f3f5;
        }

        .history-delete-btn {
            border: none;
            border-radius: 6px;
            padding: 8px 12px;
            background: #dc3545;
            color: #fff;
            font-weight: 600;
            display: none;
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
            <button type="submit" form="history-log-form" name="delete_selected_logs" id="delete-selected-logs-btn"
                class="history-delete-btn" onclick="return confirm('Delete selected history log(s)?');">
                Delete Selected
            </button>
            <?php if ($total_logs > 0): ?>
                <button type="submit" form="history-log-form" name="delete_all_logs" class="filter-toggle-btn"
                    onclick="return confirm('Delete all history logs for your account?');">
                    Delete All
                </button>
            <?php endif; ?>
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

    <form method="POST" action="history_log.php" id="history-log-form">
        <div class="table-wrapper">
            <table id="history-table-main" class="results-table">
                <thead>
                    <tr>
                        <th class="results-select-cell">
                            <input type="checkbox" id="select-all-logs" aria-label="Select all history logs on this page">
                        </th>
                        <th class="results-no-col">No.</th>
                        <th class="id-col">Date/Time</th>
                        <th class="company-col">Action</th>
                        <th class="num-col">Entity Type</th>
                        <th class="comment-text-col history-description-col">Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr class="row-odd">
                            <td colspan="6" class="text-center">No activity records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php $row_no = $offset; ?>
                        <?php foreach ($logs as $log): ?>
                            <?php $row_no++; ?>
                            <tr class="<?php echo ($row_no % 2 === 0) ? 'row-even' : 'row-odd'; ?>">
                                <td class="results-select-cell">
                                    <input type="checkbox" class="history-select-checkbox" name="selected_logs[]"
                                        value="<?php echo htmlspecialchars((string) $log['log_id'], ENT_QUOTES); ?>"
                                        aria-label="Select history log <?php echo htmlspecialchars((string) $log['log_id']); ?>">
                                </td>
                                <td class="results-no-col"><strong><?php echo $row_no; ?></strong></td>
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
    </form>

    <?php if ($total_pages > 1): ?>
        <?php
        $pagination_params = $_GET;
        unset($pagination_params['page']);
        $page_url = function ($page) use ($pagination_params) {
            $params = $pagination_params;
            $params['page'] = $page;
            return 'history_log.php?' . http_build_query($params);
        };

        if ($total_pages <= 10) {
            $first_visible_page = 1;
            $last_visible_page = $total_pages;
        } elseif ($current_page <= 10) {
            $first_visible_page = 1;
            $last_visible_page = 10;
        } elseif ($current_page + 9 > $total_pages) {
            $first_visible_page = max(1, $total_pages - 9);
            $last_visible_page = $total_pages;
        } else {
            $first_visible_page = $current_page;
            $last_visible_page = $current_page + 9;
        }
        ?>
        <nav class="history-pagination" aria-label="History log pagination">
            <?php if ($current_page > 1): ?>
                <a href="<?php echo htmlspecialchars($page_url($current_page - 1)); ?>">Previous</a>
            <?php else: ?>
                <span class="disabled-page">Previous</span>
            <?php endif; ?>

            <?php for ($page = $first_visible_page; $page <= $last_visible_page; $page++): ?>
                <?php if ($page === $current_page): ?>
                    <span class="active-page"><?php echo $page; ?></span>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($page_url($page)); ?>"><?php echo $page; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($current_page < $total_pages): ?>
                <a href="<?php echo htmlspecialchars($page_url($current_page + 1)); ?>">Next</a>
            <?php else: ?>
                <span class="disabled-page">Next</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var filterToggleBtn = document.getElementById('filter-toggle-btn');
            var filterPanel = document.getElementById('filter-panel');
            var selectAllLogs = document.getElementById('select-all-logs');
            var logCheckboxes = document.querySelectorAll('.history-select-checkbox');
            var deleteSelectedLogsBtn = document.getElementById('delete-selected-logs-btn');

            function refreshDeleteButtonState() {
                var checkedCount = 0;
                logCheckboxes.forEach(function (checkbox) {
                    if (checkbox.checked) {
                        checkedCount++;
                    }
                });

                if (deleteSelectedLogsBtn) {
                    deleteSelectedLogsBtn.style.display = checkedCount > 0 ? 'inline-block' : 'none';
                }

                if (selectAllLogs) {
                    if (checkedCount === 0) {
                        selectAllLogs.checked = false;
                        selectAllLogs.indeterminate = false;
                    } else if (checkedCount === logCheckboxes.length) {
                        selectAllLogs.checked = true;
                        selectAllLogs.indeterminate = false;
                    } else {
                        selectAllLogs.checked = false;
                        selectAllLogs.indeterminate = true;
                    }
                }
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

            if (selectAllLogs) {
                selectAllLogs.addEventListener('change', function () {
                    logCheckboxes.forEach(function (checkbox) {
                        checkbox.checked = selectAllLogs.checked;
                    });
                    refreshDeleteButtonState();
                });
            }

            logCheckboxes.forEach(function (checkbox) {
                checkbox.addEventListener('change', refreshDeleteButtonState);
            });

            refreshDeleteButtonState();
        });
    </script>
</body>

</html>
