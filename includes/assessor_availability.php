<?php

if (!function_exists('syncAssessorAvailability')) {
    function syncAssessorAvailability($conn)
    {
        $sql = "
            UPDATE assessor_profiles ap
            LEFT JOIN (
                SELECT lecturer_id AS assessor_id, 'Lecturer' AS assessor_type, COUNT(DISTINCT student_id) AS assigned_count
                FROM internships
                WHERE lecturer_id IS NOT NULL AND lecturer_id <> ''
                GROUP BY lecturer_id
                UNION ALL
                SELECT supervisor_id AS assessor_id, 'Industry Supervisor' AS assessor_type, COUNT(DISTINCT student_id) AS assigned_count
                FROM internships
                WHERE supervisor_id IS NOT NULL AND supervisor_id <> ''
                GROUP BY supervisor_id
            ) assigned ON assigned.assessor_id = ap.assessor_id
                      AND assigned.assessor_type = ap.assessor_type
            SET ap.available = CASE
                WHEN COALESCE(assigned.assigned_count, 0) < ap.max_students THEN 1
                ELSE 0
            END
            WHERE ap.assessor_type IN ('Lecturer', 'Industry Supervisor')
        ";

        return mysqli_query($conn, $sql);
    }
}
