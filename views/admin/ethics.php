<?php
declare(strict_types=1);

function render_admin_ethics(array $u): void
{
    $rows = db_all(
        'SELECT
            ea.*,
            u.displayName studentName
        FROM ethics_approvals ea
        JOIN students s ON s.id = ea.studentId
        JOIN users u ON u.id = s.userId
        ORDER BY ea.updatedAt DESC'
    );

    $out = [];

    foreach ($rows as $r) {
        $form =
            '<form method="post" class="actions">' .
            csrf_field() .
            '<input type="hidden" name="action" value="ethics_admin_record">' .
            '<input type="hidden" name="id" value="' .
            e($r['id']) .
            '">' .
            '<select name="status">' .
            '<option>APPROVED</option>' .
            '<option>EXEMPT</option>' .
            '<option>REJECTED</option>' .
            '</select>' .
            '<button class="btn secondary">Record</button>' .
            '</form>';

        $out[] = [
            e($r['studentName']),
            e($r['applicability']),
            e($r['status']),
            $form
        ];
    }

    page_title('Ethics workflow');

    table_html(
        ['Student', 'Applicability', 'Status', 'Action'],
        $out
    );

    render_footer();
}