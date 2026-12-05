<?php
declare(strict_types=1);

function render_admin_reports(array $u): void
{
    $rows = db_all(
        'SELECT
            s.id,
            u.displayName,
            s.programType,
            s.studyMode,
            s.academicStatus,
            r.startDate,
            r.expectedCompletionDate
        FROM students s
        JOIN users u ON u.id = s.userId
        LEFT JOIN registrations r ON r.studentId = s.id
        ORDER BY u.displayName'
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['displayName']),
            e($r['programType']),
            e($r['studyMode']),
            e($r['academicStatus']),
            e($r['startDate'] ?? ''),
            e($r['expectedCompletionDate'] ?? '')
        ];
    }

    page_title('Reports');

    table_html(
        [
            'Student',
            'Programme',
            'Mode',
            'Status',
            'Start',
            'Expected completion'
        ],
        $out
    );

    echo '<a class="btn" href="' .
        BASE_PATH .
        '/dashboard/admin/reports.csv">Download CSV</a>';

    render_footer();
}