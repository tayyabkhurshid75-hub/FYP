<?php
declare(strict_types=1);

function render_admin_theses(array $u): void
{
    $rows = db_all(
        'SELECT
            t.id,
            t.studentId,
            t.title,
            t.status,
            t.createdAt,
            u.displayName
         FROM theses t
         LEFT JOIN users u ON u.id = t.studentId
         ORDER BY t.createdAt DESC'
    );

    $out = [];

    foreach ($rows as $t) {
        $out[] = [
            e($t['displayName'] ?? $t['studentId']),
            e($t['title']),
            '<span class="status">'.e($t['status']).'</span>',
            e($t['createdAt'])
        ];
    }

    page_title('Theses', 'Thesis submission and examination');

    table_html(
        ['Student', 'Thesis', 'Status', 'Submitted'],
        $out
    );

    render_footer();
}