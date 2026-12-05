<?php
declare(strict_types=1);

function render_student_corrections(array $u): void
{
    page_title('Corrections');

    // Get logged-in student's record
    $st = db_one(
        'SELECT * FROM students WHERE userId=? LIMIT 1',
        [$u['id']]
    );

    // If student record does not exist, stop safely
    if (!$st) {
        echo '<div class="card">';
        echo '<h3>Student record not found</h3>';
        echo '<p>Your student account is not linked to a student record yet.</p>';
        echo '</div>';

        render_footer();
        return;
    }

    // Get correction orders for this student
    $rows = db_all(
        'SELECT
            co.*,
            cs.id AS submissionId,
            cs.responseSummary
         FROM correction_orders co
         LEFT JOIN correction_submissions cs
            ON cs.correctionOrderId = co.id
         WHERE co.thesisId IN (
             SELECT id
             FROM theses
             WHERE studentId=?
         )
         ORDER BY co.createdAt DESC',
        [$st['id']]
    );

    $out = [];

    foreach ($rows as $r) {

        // If correction has already been submitted,
        // don't show another submission form.
        if (!empty($r['submissionId'])) {

            $submission = '<div>';
            $submission .= '<strong>Submitted</strong>';

            if (!empty($r['responseSummary'])) {
                $submission .= '<p>' . e($r['responseSummary']) . '</p>';
            }

            $submission .= '</div>';

        } else {

            $submission =
                '<form method="post">'
                . csrf_field()
                . '<input type="hidden" name="action" value="correction_submit">'
                . '<input type="hidden" name="orderId" value="' . e($r['id']) . '">'
                . '<textarea name="responseSummary" '
                . 'placeholder="Response to corrections" '
                . 'required></textarea>'
                . '<button class="btn">Submit correction</button>'
                . '</form>';
        }

        $out[] = [
            e($r['requirementType'] ?? ''),
            e($r['requirements'] ?? ''),
            '<span class="status">' . e($r['status'] ?? '') . '</span>',
            $submission
        ];
    }

    // Show message if there are no correction orders
    if (!$out) {
        echo '<div class="card">';
        echo '<h3>No corrections</h3>';
        echo '<p>No correction orders have been assigned to you yet.</p>';
        echo '</div>';
    } else {
        table_html(
            ['Type', 'Requirements', 'Status', 'Submission'],
            $out
        );
    }

    render_footer();
}