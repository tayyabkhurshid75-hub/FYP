<?php
declare(strict_types=1);

function render_admin_examiners(array $u): void
{
    page_title('Examiner Assignments');

    /*
     * Theses that are currently under examination.
     * We get the current thesis version and student name.
     */
    $theses = db_all(
        "SELECT
            t.id AS thesisId,
            t.title,
            t.status,
            s.id AS studentId,
            su.displayName AS studentName,
            tv.id AS thesisVersionId,
            tv.versionNumber
         FROM theses t
         JOIN students s
           ON s.id = t.studentId
         JOIN users su
           ON su.id = s.userId
         JOIN thesis_versions tv
           ON tv.thesisId = t.id
          AND tv.isCurrent = 1
         WHERE t.isArchived = 0
           AND t.status = 'UNDER_EXAMINATION'
         ORDER BY t.createdAt DESC"
    );

    /*
     * Active examiners.
     */
    $examiners = db_all(
        "SELECT
            e.id,
            e.userId,
            u.displayName
         FROM examiners e
         JOIN users u
           ON u.id = e.userId
         WHERE u.isActive = 1
         ORDER BY u.displayName"
    );

    /*
     * Existing examiner assignments.
     */
    $assignments = db_all(
        "SELECT
            tea.*,
            su.displayName AS studentName,
            eu.displayName AS examinerName,
            t.title
         FROM thesis_examiner_assignments tea
         JOIN students s
           ON s.id = tea.studentId
         JOIN users su
           ON su.id = s.userId
         JOIN examiners e
           ON e.id = tea.examinerId
         JOIN users eu
           ON eu.id = e.userId
         JOIN theses t
           ON t.id = tea.thesisId
         ORDER BY tea.createdAt DESC"
    );

    echo '<div class="card">';
    echo '<h2>Assign Examiner</h2>';

    if (!$theses) {
        echo '<p class="muted">No theses are currently ready for examiner assignment.</p>';
    } elseif (!$examiners) {
        echo '<p class="muted">No active examiners are available.</p>';
    } else {

        echo '<form method="post">';
        echo csrf_field();

        echo '<input type="hidden" name="action" value="assign_examiner">';

        echo '<div class="form-grid">';

        echo '<div class="field">';
        echo '<label>Thesis</label>';
        echo '<select name="thesisId" required>';

        echo '<option value="">Select thesis</option>';

        foreach ($theses as $th) {
            echo '<option value="' . e($th['thesisId']) . '">';
            echo e(
                $th['studentName']
                . ' — '
                . $th['title']
                . ' (Version ' . $th['versionNumber'] . ')'
            );
            echo '</option>';
        }

        echo '</select>';
        echo '</div>';

        /*
         * The backend requires thesisVersionId.
         * Because the selected thesis determines the version,
         * the simplest safe approach is to provide the current
         * version choices together with the thesis.
         */
        echo '<div class="field">';
        echo '<label>Current Thesis Version</label>';
        echo '<select name="thesisVersionId" required>';

        echo '<option value="">Select version</option>';

        foreach ($theses as $th) {
            echo '<option value="' . e($th['thesisVersionId']) . '">';
            echo e(
                $th['studentName']
                . ' — Version '
                . $th['versionNumber']
            );
            echo '</option>';
        }

        echo '</select>';
        echo '</div>';

        echo '<div class="field">';
        echo '<label>Examiner</label>';
        echo '<select name="examinerId" required>';

        echo '<option value="">Select examiner</option>';

        foreach ($examiners as $ex) {
            echo '<option value="' . e($ex['id']) . '">';
            echo e($ex['displayName']);
            echo '</option>';
        }

        echo '</select>';
        echo '</div>';

        echo '</div>';

        echo '<div class="actions">';
        echo '<button class="btn" type="submit">Propose Examiner</button>';
        echo '</div>';

        echo '</form>';
    }

    echo '</div>';

    echo '<div class="card">';
    echo '<h2>Examiner Assignments</h2>';

    $out = [];

    foreach ($assignments as $a) {
        $out[] = [
            e($a['studentName']),
            e($a['examinerName']),
            e($a['title']),
            e($a['status'])
        ];
    }

    if ($out) {
        table_html(
            ['Student', 'Examiner', 'Thesis', 'Status'],
            $out
        );
    } else {
        echo '<p class="muted">No examiner assignments found.</p>';
    }

    echo '</div>';

    render_footer();
}