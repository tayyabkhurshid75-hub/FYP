<?php
declare(strict_types=1);

function render_admin_corrections(array $u): void
{
    $rows = db_all(
        'SELECT
            co.*,
            t.title,
            u.displayName studentName
        FROM correction_orders co
        JOIN theses t ON t.id = co.thesisId
        JOIN students s ON s.id = t.studentId
        JOIN users u ON u.id = s.userId
        ORDER BY co.createdAt DESC'
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['studentName']),
            e($r['requirementType']),
            '<span class="status">' . e($r['status']) . '</span>',
            e($r['dueDate'] ?? '')
        ];
    }

    page_title('Corrections');

    table_html(
        ['Student', 'Type', 'Status', 'Due date'],
        $out
    );

    render_footer();
}