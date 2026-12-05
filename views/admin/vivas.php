<?php

declare(strict_types=1);

function render_admin_vivas(array $u): void
{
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
         ORDER BY v.scheduledDate'
    );

    $out = [];

    foreach ($rows as $r) {

        $out[] = [
            e($r['studentName']),
            e($r['scheduledDate']),
            e($r['venue']),
            e($r['outcome'] ?? 'Pending')
        ];
    }

    page_title('Viva scheduling');

    table_html(
        ['Student', 'Date', 'Venue', 'Outcome'],
        $out
    );

    $theses = db_all(
        'SELECT t.id,
                t.title,
                u.displayName AS studentName
         FROM theses t
         JOIN students s
              ON s.id = t.studentId
         JOIN users u
              ON u.id = s.userId
         WHERE t.isArchived = 0
           AND s.isArchived = 0'
    );

    if (count($theses) > 0) {

        echo '<div class="card" style="margin-top:18px">';

        echo '<h3>Schedule viva</h3>';

        echo '<form method="post">';

        echo '<input type="hidden" '
            . 'name="action" '
            . 'value="schedule_viva">';

        echo csrf_field();

        echo '<div class="form-grid">';

        echo '<div class="field">';

        echo '<label>Thesis</label>';

        echo '<select name="thesisId">';

        foreach ($theses as $thesis) {

            echo '<option value="'
                . e($thesis['id'])
                . '">'
                . e(
                    $thesis['studentName']
                    . ' — '
                    . $thesis['title']
                )
                . '</option>';
        }

        echo '</select>';

        echo '</div>';

        echo '<div class="field">';

        echo '<label>Date/time</label>';

        echo '<input type="datetime-local" '
            . 'name="scheduledDate" '
            . 'required>';

        echo '</div>';

        echo '<div class="field">';

        echo '<label>Venue</label>';

        echo '<input name="venue" required>';

        echo '</div>';

        echo '</div>';

        echo '<button class="btn">Schedule</button>';

        echo '</form>';

        echo '</div>';

    } else {

        echo '<div class="card" style="margin-top:18px">';
        echo '<p>No active theses are available for viva scheduling.</p>';
        echo '</div>';
    }

    render_footer();
}