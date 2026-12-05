<?php

declare(strict_types=1);

function render_examiner_theses(array $u): void
{
    page_title('Thesis examinations');

    $rows = db_all(
        'SELECT tea.*,
                u.displayName AS studentName,
                s.isArchived AS studentArchived,
                t.title AS thesisTitle
         FROM thesis_examiner_assignments tea
         JOIN students s
              ON s.id = tea.studentId
         JOIN users u
              ON u.id = s.userId
         JOIN theses t
              ON t.id = tea.thesisId
         WHERE tea.examinerUserId = ?
         ORDER BY tea.createdAt DESC',
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {

        if ((int)($r['studentArchived'] ?? 0) === 1) {

            $report = '<span>Archived — read only</span>';

        } else {

            $report =
                '<form method="post">'
                . csrf_field()
                . '<input type="hidden" '
                . 'name="action" '
                . 'value="examiner_report">'
                . '<input type="hidden" '
                . 'name="assignmentId" '
                . 'value="' . e($r['id']) . '">'
                . '<select name="recommendation">'
                . '<option value="PASS">PASS</option>'
                . '<option value="MINOR_CORRECTIONS">MINOR_CORRECTIONS</option>'
                . '<option value="MAJOR_CORRECTIONS">MAJOR_CORRECTIONS</option>'
                . '<option value="RESUBMIT">RESUBMIT</option>'
                . '<option value="FAIL">FAIL</option>'
                . '</select>'
                . '<textarea name="reportText" required></textarea>'
                . '<button class="btn">'
                . 'Submit report'
                . '</button>'
                . '</form>';
        }

        $out[] = [
            e($r['studentName']),
            e($r['thesisTitle']),
            e($r['status']),
            $report
        ];
    }

    table_html(
        ['Student', 'Thesis', 'Status', 'Report'],
        $out
    );

    render_footer();
}