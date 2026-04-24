<?php

if (!function_exists('getActivityLogReferencedUserColumn')) {
    function getActivityLogReferencedUserColumn($conn)
    {
        static $refColumn = null;

        if ($refColumn !== null) {
            return $refColumn;
        }

        $sql = "SELECT REFERENCED_COLUMN_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'activity_logs'
                  AND COLUMN_NAME = 'user_id'
                  AND REFERENCED_TABLE_NAME = 'users'
                LIMIT 1";

        $result = mysqli_query($conn, $sql);
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            $ref = trim((string)($row['REFERENCED_COLUMN_NAME'] ?? ''));
            if ($ref !== '') {
                $refColumn = $ref;
                return $refColumn;
            }
        }

        // Default assumption used by current code paths.
        $refColumn = 'id';
        return $refColumn;
    }
}

if (!function_exists('activityLogsHasActorAssessorColumn')) {
    function activityLogsHasActorAssessorColumn($conn)
    {
        static $hasColumn = null;

        if ($hasColumn !== null) {
            return $hasColumn;
        }

        $sql = "SELECT 1
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'activity_logs'
                  AND COLUMN_NAME = 'actor_assessor_id'
                LIMIT 1";
        $result = mysqli_query($conn, $sql);
        $hasColumn = (bool)($result && mysqli_num_rows($result) > 0);

        return $hasColumn;
    }
}

if (!function_exists('resolveActivityLogUserId')) {
    function resolveActivityLogUserId($conn, $user_id)
    {
        if ($user_id === null || $user_id === '' || !is_numeric($user_id)) {
            return null;
        }

        $incomingId = (int)$user_id;
        $refColumn = getActivityLogReferencedUserColumn($conn);

        if ($refColumn === 'id') {
            return $incomingId;
        }

        if ($refColumn === 'user_id') {
            // Session stores users.id. Convert users.id -> users.user_id when needed.
            $mapStmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE id = ? LIMIT 1");
            if ($mapStmt) {
                mysqli_stmt_bind_param($mapStmt, 'i', $incomingId);
                mysqli_stmt_execute($mapStmt);
                $mapResult = mysqli_stmt_get_result($mapStmt);
                $mapped = null;
                if ($mapResult && $mapResult->num_rows > 0) {
                    $mapRow = mysqli_fetch_assoc($mapResult);
                    if (isset($mapRow['user_id']) && $mapRow['user_id'] !== null && is_numeric($mapRow['user_id'])) {
                        $mapped = (int)$mapRow['user_id'];
                    }
                }
                mysqli_stmt_close($mapStmt);

                // For assessor accounts this can be NULL; log with NULL user_id instead of crashing.
                if ($mapped !== null) {
                    return $mapped;
                }
                return null;
            }
        }

        return $incomingId;
    }
}

if (!function_exists('ensureActivityLogsTable')) {
    function ensureActivityLogsTable($conn)
    {
        static $initialized = false;

        if ($initialized) {
            return true;
        }

        $sql = "CREATE TABLE IF NOT EXISTS activity_logs (
            log_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            action VARCHAR(50) NOT NULL,
            entity_type VARCHAR(50) NULL,
            entity_id VARCHAR(50) NULL,
            description TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_activity_logs_created_at (created_at),
            INDEX idx_activity_logs_action (action),
            INDEX idx_activity_logs_entity (entity_type, entity_id),
            CONSTRAINT fk_activity_logs_user_id
                FOREIGN KEY (user_id) REFERENCES users(id)
                ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8";

        $ok = mysqli_query($conn, $sql);
        if ($ok) {
            if (!activityLogsHasActorAssessorColumn($conn)) {
                @mysqli_query($conn, "ALTER TABLE activity_logs ADD COLUMN actor_assessor_id VARCHAR(20) NULL AFTER user_id");
                @mysqli_query($conn, "ALTER TABLE activity_logs ADD INDEX idx_activity_logs_actor_assessor (actor_assessor_id)");
            }
            $initialized = true;
        }

        return (bool)$ok;
    }
}

if (!function_exists('logActivity')) {
    function logActivity($conn, $user_id, $action, $entity_type, $entity_id, $description)
    {
        if (!ensureActivityLogsTable($conn)) {
            return false;
        }

        $isAssessorActor = isset($_SESSION) && strtolower((string)($_SESSION['role'] ?? '')) === 'assessor';
        $uid = $isAssessorActor ? null : resolveActivityLogUserId($conn, $user_id);

        $act = trim((string)$action);
        $etype = $entity_type !== null ? trim((string)$entity_type) : null;
        $eid = $entity_id !== null ? trim((string)$entity_id) : null;
        $desc = trim((string)$description);

        $actorAssessorId = null;
        if ($isAssessorActor && !empty($_SESSION['assessor_id'])) {
            $actorAssessorId = trim((string)$_SESSION['assessor_id']);
            if ($actorAssessorId === '') {
                $actorAssessorId = null;
            }
        }

        if ($act === '' || $desc === '') {
            return false;
        }

        $hasActorAssessorIdColumn = activityLogsHasActorAssessorColumn($conn);

        if ($hasActorAssessorIdColumn) {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO activity_logs (user_id, actor_assessor_id, action, entity_type, entity_id, description) VALUES (?, ?, ?, ?, ?, ?)"
            );
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description) VALUES (?, ?, ?, ?, ?)"
            );
        }

        if (!$stmt) {
            return false;
        }

        if ($hasActorAssessorIdColumn) {
            mysqli_stmt_bind_param($stmt, 'isssss', $uid, $actorAssessorId, $act, $etype, $eid, $desc);
        } else {
            mysqli_stmt_bind_param($stmt, 'issss', $uid, $act, $etype, $eid, $desc);
        }

        try {
            $success = mysqli_stmt_execute($stmt);
        } catch (Throwable $e) {
            // Never allow activity logging failure to break core workflows.
            $success = false;
        }

        // If user FK mapping still fails in mixed schemas, retry without user_id.
        if (!$success) {
            $nullUid = null;
            if ($hasActorAssessorIdColumn) {
                mysqli_stmt_bind_param($stmt, 'isssss', $nullUid, $actorAssessorId, $act, $etype, $eid, $desc);
            } else {
                mysqli_stmt_bind_param($stmt, 'issss', $nullUid, $act, $etype, $eid, $desc);
            }
            try {
                $success = mysqli_stmt_execute($stmt);
            } catch (Throwable $e) {
                $success = false;
            }
        }

        mysqli_stmt_close($stmt);

        return (bool)$success;
    }
}
