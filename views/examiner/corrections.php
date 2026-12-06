<?php
declare(strict_types=1);

function render_examiner_corrections(array $u): void
{
    render_header('Examiner correction review');
    page_title('Examiner correction review');

    $rows = db_all(
        "SELECT cs.*, u.displayName AS studentName
         FROM correction_submissions cs
         JOIN correction_orders co ON co.id = cs.correctionOrderId
         JOIN theses t ON t.id = co.thesisId
         JOIN students s ON s.id = t.studentId
         JOIN users u ON u.id = s.userId
         JOIN thesis_examiner_assignments tea ON tea.thesisId = t.id
         WHERE tea.examinerUserId = ?
           AND tea.status = 'ACCEPTED'",
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {
        $form = '<form method="post">'
            . csrf_field()
            . '<input type="hidden" name="action" value="correction_examiner_review">'
            . '<input type="hidden" name="submissionId" value="' . e($r['id']) . '">'
            . '<button class="btn success" name="decision" value="APPROVED">Approve</button>'
            . '<button class="btn danger" name="decision" value="RETURNED">Return</button>'
            . '</form>';

        $out[] = [
            e($r['studentName']),
            e($r['responseSummary']),
            $form
        ];
    }

    table_html(['Student', 'Response', 'Action'], $out);

    render_footer();
}
