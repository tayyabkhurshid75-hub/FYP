<?php
declare(strict_types=1);

function render_supervisor_students(array $u): void
{
    render_header('Assigned students');
    page_title('Assigned students');

    $rows = db_all(
        'SELECT s.id, u.displayName, s.programType, s.studyMode, s.academicStatus
         FROM supervisor_assignments sa
         JOIN students s ON s.id = sa.studentId
         JOIN users u ON u.id = s.userId
         WHERE sa.supervisorUserId = ?
           AND sa.effectiveTo IS NULL
         ORDER BY u.displayName',
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['displayName']),
            e($r['programType'] . ' / ' . $r['studyMode']),
            e($r['academicStatus'])
        ];
    }

    table_html(['Student', 'Programme', 'Status'], $out);

    render_footer();
}
