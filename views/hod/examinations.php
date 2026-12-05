<?php

declare(strict_types=1);

function render_hod_examinations(array $u): void
{
    page_title('Examination & viva decisions');

    $assign = db_all(
        "SELECT tea.*,
                u.displayName AS studentName,
                eU.displayName AS examinerName,
                t.title
         FROM thesis_examiner_assignments tea
         JOIN students s
              ON s.id = tea.studentId
         JOIN users u
              ON u.id = s.userId
         JOIN examiners e
              ON e.id = tea.examinerId
         JOIN users eU
              ON eU.id = e.userId
         JOIN theses t
              ON t.id = tea.thesisId
         WHERE tea.status = 'PENDING'"
    );

    $out = [];

    foreach ($assign as $r) {

        $action =
            '<form method="post">'
            . csrf_field()
            . '<input type="hidden" '
            . 'name="action" '
            . 'value="examiner_assignment_decision">'
            . '<input type="hidden" '
            . 'name="id" '
            . 'value="' . e($r['id']) . '">'
            . '<button class="btn success" '
            . 'name="decision" '
            . 'value="CONFIRM">'
            . 'Confirm'
            . '</button>'
            . '<button class="btn danger" '
            . 'name="decision" '
            . 'value="DECLINE">'
            . 'Decline'
            . '</button>'
            . '</form>';

        $out[] = [
            e($r['studentName']),
            e($r['examinerName']),
            e($r['title']),
            $action
        ];
    }

    table_html(
        ['Student', 'Examiner', 'Thesis', 'Action'],
        $out
    );

    $vivas = db_all(
        'SELECT v.*,
                t.title,
                u.displayName AS studentName,
                s.isArchived AS studentArchived
         FROM vivas v
         JOIN theses t
              ON t.id = v.thesisId
         JOIN students s
              ON s.id = t.studentId
         JOIN users u
              ON u.id = s.userId
         ORDER BY v.scheduledDate'
    );

    echo '<h2 style="margin-top:28px">Viva outcomes</h2>';

    $out = [];

    foreach ($vivas as $r) {

        if ((int)($r['studentArchived'] ?? 0) === 1) {

            $action = '<span>Archived — read only</span>';

        } else {

            $action =
                '<form method="post">'
                . csrf_field()
                . '<input type="hidden" '
                . 'name="action" '
                . 'value="viva_outcome">'
                . '<input type="hidden" '
                . 'name="vivaId" '
                . 'value="' . e($r['id']) . '">'
                . '<select name="outcome">'
                . '<option value="PASS">PASS</option>'
                . '<option value="MINOR_CORRECTIONS">MINOR_CORRECTIONS</option>'
                . '<option value="MAJOR_CORRECTIONS">MAJOR_CORRECTIONS</option>'
                . '<option value="FAIL">FAIL</option>'
                . '</select>'
                . '<button class="btn">'
                . 'Record outcome'
                . '</button>'
                . '</form>';
        }

        $out[] = [
            e($r['studentName']),
            e($r['scheduledDate']),
            e($r['outcome'] ?? 'Pending'),
            $action
        ];
    }

    table_html(
        ['Student', 'Date', 'Outcome', 'Action'],
        $out
    );

    render_footer();
}
