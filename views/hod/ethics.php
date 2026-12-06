<?php
declare(strict_types=1);

function render_hod_ethics(array $u): void
{
    render_header('HOD ethics confirmation');
    page_title('HOD ethics confirmation');

    $rows = db_all(
        "SELECT ea.*, u.displayName AS studentName
         FROM ethics_approvals ea
         JOIN students s ON s.id = ea.studentId
         JOIN users u ON u.id = s.userId
         WHERE ea.workflowStage = 'HOD_CONFIRMATION'"
    );

    $out = [];

    foreach ($rows as $r) {
        $form = '<form method="post">'
            . csrf_field()
            . '<input type="hidden" name="action" value="ethics_hod">'
            . '<input type="hidden" name="id" value="' . e($r['id']) . '">'
            . '<button class="btn success" name="decision" value="CONFIRM">Confirm</button>'
            . '<button class="btn danger" name="decision" value="REJECT">Reject</button>'
            . '</form>';

        $out[] = [
            e($r['studentName']),
            e($r['coordinatorProposedStatus']),
            $form
        ];
    }

    table_html(['Student', 'Proposed status', 'Action'], $out);

    render_footer();
}
