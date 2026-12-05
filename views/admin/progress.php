<?php
declare(strict_types=1);

function render_admin_progress(array $u): void
{
    $rows = db_all(
        'SELECT
            pr.*,
            u.displayName studentName,
            m.sequenceNumber
        FROM progress_reports pr
        JOIN students s ON s.id = pr.studentId
        JOIN users u ON u.id = s.userId
        JOIN student_milestones m ON m.id = pr.milestoneId
        ORDER BY pr.updatedAt DESC'
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['studentName']),
            'M' . e($r['sequenceNumber']),
            '<span class="status">' . e($r['status']) . '</span>',
            e($r['updatedAt'])
        ];
    }

    page_title('Progress monitoring');

    table_html(
        ['Student', 'Milestone', 'Status', 'Updated'],
        $out
    );

    render_footer();
}