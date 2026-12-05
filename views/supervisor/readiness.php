<?php
declare(strict_types=1);

function render_supervisor_readiness(array $u): void
{
    page_title('Thesis readiness');

    $rows = db_all(
        "SELECT
            tr.*,
            u.displayName studentName,
            s.isArchived
         FROM thesis_readiness_certifications tr
         JOIN students s ON s.id=tr.studentId
         JOIN users u ON u.id=s.userId
         JOIN supervisor_assignments sa ON sa.studentId=s.id
         WHERE sa.supervisorUserId=?
           AND sa.isPrimary=1
           AND sa.effectiveTo IS NULL",
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {

        $action = '';

        if ((int)($r['isArchived'] ?? 0) === 1) {
            $action = '<span class="muted">Archived — read only</span>';
        } else {
            $action =
                '<form method="post">'
                . csrf_field()
                . '<input type="hidden" name="action" value="readiness_supervisor">'
                . '<input type="hidden" name="id" value="' . e($r['id']) . '">'
                . '<button class="btn success" name="decision" value="CERTIFY">Certify</button>'
                . '<button class="btn danger" name="decision" value="RETURN">Return</button>'
                . '</form>';
        }

        $out[] = [
            e($r['studentName']),
            e($r['decision']),
            $action
        ];
    }

    table_html(
        ['Student', 'Decision', 'Action'],
        $out
    );

    render_footer();
}