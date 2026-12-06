<?php
declare(strict_types=1);

function render_hod_corrections(array $u): void
{
    render_header('HOD correction decisions');
    page_title('HOD correction decisions');

    $rows = db_all(
        "SELECT co.*, u.displayName AS studentName
         FROM correction_orders co
         JOIN theses t ON t.id = co.thesisId
         JOIN students s ON s.id = t.studentId
         JOIN users u ON u.id = s.userId
         WHERE co.status IN ('SUPERVISOR_CERTIFIED', 'EXAMINER_APPROVED', 'RETURNED')"
    );

    $out = [];

    foreach ($rows as $r) {
        $form = '<form method="post">'
            . csrf_field()
            . '<input type="hidden" name="action" value="correction_hod">'
            . '<input type="hidden" name="orderId" value="' . e($r['id']) . '">'
            . '<button class="btn success" name="decision" value="APPROVE">Approve</button>'
            . '<button class="btn danger" name="decision" value="RETURN">Return</button>'
            . '</form>';

        $out[] = [
            e($r['studentName']),
            e($r['requirementType']),
            e($r['status']),
            $form
        ];
    }

    table_html(['Student', 'Type', 'Status', 'Action'], $out);

    render_footer();
}
