<?php
declare(strict_types=1);

function render_hod_reports(array $u): void
{
    render_header('Department reports');
    page_title('Department reports');

    $rows = db_all(
        'SELECT programType, studyMode, academicStatus, COUNT(*) AS c
         FROM students
         GROUP BY programType, studyMode, academicStatus'
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['programType']),
            e($r['studyMode']),
            e($r['academicStatus']),
            e($r['c'])
        ];
    }

    table_html(['Programme', 'Mode', 'Status', 'Count'], $out);

    render_footer();
}
