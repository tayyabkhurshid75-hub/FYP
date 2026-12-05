<?php

declare(strict_types=1);

function render_examiner_vivas(array $u): void
{
    page_title('Viva recommendations');

    $rows = db_all(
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
         JOIN thesis_examiner_assignments tea
              ON tea.thesisId = t.id
         WHERE tea.examinerUserId = ?
           AND tea.status = \'ACCEPTED\'',
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {

        if ((int)($r['studentArchived'] ?? 0) === 1) {

            $recommendation = '<span>Archived — read only</span>';

        } else {

            $recommendation =
                '<form method="post">'
                . csrf_field()
                . '<input type="hidden" '
                . 'name="action" '
                . 'value="viva_recommendation">'
                . '<input type="hidden" '
                . 'name="vivaId" '
                . 'value="' . e($r['id']) . '">'
                . '<select name="recommendation">'
                . '<option value="PASS">PASS</option>'
                . '<option value="MINOR_CORRECTIONS">MINOR_CORRECTIONS</option>'
                . '<option value="MAJOR_CORRECTIONS">MAJOR_CORRECTIONS</option>'
                . '<option value="RESUBMIT">RESUBMIT</option>'
                . '<option value="FAIL">FAIL</option>'
                . '</select>'
                . '<textarea name="rationale" required></textarea>'
                . '<button class="btn">'
                . 'Submit'
                . '</button>'
                . '</form>';
        }

        $out[] = [
            e($r['studentName']),
            e($r['scheduledDate']),
            e($r['venue']),
            $recommendation
        ];
    }

    table_html(
        ['Student', 'Date', 'Venue', 'Recommendation'],
        $out
    );

    render_footer();
}