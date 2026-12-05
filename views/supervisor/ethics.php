<?php
declare(strict_types=1);

function render_supervisor_ethics(array $u): void
{
    page_title('Ethics queue');

    $rows = db_all(
        'SELECT
            ea.*,
            u.displayName AS studentName
         FROM ethics_approvals ea
         JOIN students s ON s.id = ea.studentId
         JOIN users u ON u.id = s.userId
         JOIN supervisor_assignments sa ON sa.studentId = s.id
         WHERE sa.supervisorUserId=?
           AND sa.isPrimary=1
           AND sa.effectiveTo IS NULL
           AND ea.workflowStage=\'SUPERVISOR_RECOMMENDATION\'
         ORDER BY ea.createdAt DESC',
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['studentName']),
            e($r['applicability']),
            e($r['status']),
            '<form method="post">'
            . csrf_field()
            . '<input type="hidden" name="action" value="ethics_supervisor">'
            . '<input type="hidden" name="id" value="' . e($r['id']) . '">'
            . '<input name="notes" placeholder="Notes">'
            . '<button class="btn secondary" name="decision" value="RECOMMEND">Recommend</button>'
            . '</form>'
        ];
    }

    table_html(
        ['Student', 'Applicability', 'Status', 'Action'],
        $out
    );

    render_footer();
}