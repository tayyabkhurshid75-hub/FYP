<?php
declare(strict_types=1);

function render_hod_readiness(array $u): void
{
    render_header('HOD thesis readiness');
    page_title('HOD thesis readiness');

    $rows = db_all(
        "SELECT tr.*, u.displayName AS studentName
         FROM thesis_readiness_certifications tr
         JOIN students s ON s.id = tr.studentId
         JOIN users u ON u.id = s.userId
         WHERE tr.decision = 'CERTIFIED'"
    );

    $out = [];

    foreach ($rows as $r) {
        $form = '<form method="post">'
            . csrf_field()
            . '<input type="hidden" name="action" value="readiness_hod">'
            . '<input type="hidden" name="id" value="' . e($r['id']) . '">'
            . '<button class="btn success" name="decision" value="APPROVE">Approve</button>'
            . '<button class="btn danger" name="decision" value="RETURN">Return</button>'
            . '</form>';

        $out[] = [
            e($r['studentName']),
            e($r['decision']),
            $form
        ];
    }

    table_html(['Student', 'Decision', 'Action'], $out);

    render_footer();
}
