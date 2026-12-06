<?php
declare(strict_types=1);

function render_supervisor_progress(array $u): void
{
    render_header('Progress review');
    page_title('Progress review');

    $rows = db_all(
        "SELECT pr.*, u.displayName AS studentName, m.sequenceNumber
         FROM progress_reports pr
         JOIN student_milestones m ON m.id = pr.milestoneId
         JOIN students s ON s.id = m.studentId
         JOIN users u ON u.id = s.userId
         JOIN supervisor_assignments sa ON sa.studentId = s.id
         WHERE sa.supervisorUserId = ?
           AND sa.isPrimary = 1
           AND sa.effectiveTo IS NULL
         ORDER BY pr.updatedAt DESC",
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {
        $form = '';

        if ($r['status'] === 'SUBMITTED') {
            $form = '<form method="post" class="actions">'
                . csrf_field()
                . '<input type="hidden" name="action" value="progress_decision">'
                . '<input type="hidden" name="id" value="' . e($r['id']) . '">'
                . '<button class="btn success" name="decision" value="APPROVED">Approve</button>'
                . '<button class="btn danger" name="decision" value="RETURNED">Return</button>'
                . '</form>';
        }

        $out[] = [
            e($r['studentName']),
            'M' . e($r['sequenceNumber']),
            e($r['status']),
            nl2br(e($r['narrative'])),
            $form
        ];
    }

    table_html(['Student', 'Milestone', 'Status', 'Narrative', 'Action'], $out);

    render_footer();
}
