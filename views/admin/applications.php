<?php
declare(strict_types=1);

function render_admin_applications(array $u): void
{
    $rows = db_all(
        'SELECT * FROM applications ORDER BY createdAt DESC'
    );

    $out = [];

    foreach ($rows as $a) {
        $out[] = [
            e($a['applicantName']),
            e($a['programType'] . ' / ' . $a['studyMode']),
            '<span class="status">' . e($a['status']) . '</span>',
            '<a class="btn secondary" href="' .
            BASE_PATH .
            '/dashboard/admin/applications/view?id=' .
            e($a['id']) .
            '">View</a>'
        ];
    }

    page_title(
        'Applications',
        'Public intake and admission operations'
    );

    table_html(
        ['Applicant', 'Programme', 'Status', ''],
        $out
    );

    render_footer();
}