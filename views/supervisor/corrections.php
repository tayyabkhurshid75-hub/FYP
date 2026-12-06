<?php
declare(strict_types=1);

function render_supervisor_corrections(array $u): void
{
    render_header('Correction review');
    page_title('Correction review');

    $rows = db_all(
        "SELECT cs.*, co.requirementType, co.requirements, u.displayName AS studentName
         FROM correction_submissions cs
         JOIN correction_orders co ON co.id = cs.correctionOrderId
         JOIN theses t ON t.id = co.thesisId
         JOIN students s ON s.id = t.studentId
         JOIN users u ON u.id = s.userId
         JOIN supervisor_assignments sa ON sa.studentId = s.id
         WHERE sa.supervisorUserId = ?
           AND sa.isPrimary = 1
           AND sa.effectiveTo IS NULL",
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {
        $form = '<form method="post">'
            . csrf_field()
            . '<input type="hidden" name="action" value="correction_review">'
            . '<input type="hidden" name="submissionId" value="' . e($r['id']) . '">'
            . '<button class="btn success" name="decision" value="CERTIFIED">Certify</button>'
            . '<button class="btn danger" name="decision" value="RETURNED">Return</button>'
            . '</form>';

        $out[] = [
            e($r['studentName']),
            e($r['requirementType']),
            e($r['responseSummary']),
            $form
        ];
    }

    table_html(['Student', 'Type', 'Response', 'Action'], $out);

    render_footer();
}
