<?php
declare(strict_types=1);

function render_admin_assignments(array $u): void
{
    page_title(
        'Supervisor assignments',
        'Assign primary and co-supervisors to postgraduate students.'
    );

    $students = db_all(
        "SELECT
            st.id,
            u.displayName,
            u.email,
            st.programType,
            st.studyMode
         FROM students st
         JOIN users u ON u.id = st.userId
         WHERE st.isArchived = 0
         ORDER BY u.displayName ASC"
    );

    $supervisors = db_all(
        "SELECT
            s.id AS supervisorId,
            u.id AS supervisorUserId,
            u.displayName,
            u.email
         FROM supervisors s
         JOIN users u ON u.id = s.userId
         WHERE u.isActive = 1
         ORDER BY u.displayName ASC"
    );

    echo '<div class="card">';
    echo '<h2>Assign supervisor</h2>';
    echo '<p class="muted">Select a postgraduate student and assign an active supervisor.</p>';

    echo '<form method="post" action="' . e(BASE_PATH . '/dashboard/admin/assignments') . '">';

    echo csrf_field();
    echo '<input type="hidden" name="action" value="assign_supervisor">';

    echo '<div class="form-grid">';

    echo '<div class="field">';
    echo '<label>Student</label>';
    echo '<select name="studentId" required>';
    echo '<option value="">Select student</option>';

    foreach ($students as $student) {
        echo '<option value="' . e($student['id']) . '">'
            . e($student['displayName'])
            . ' — '
            . e($student['programType'])
            . ' · '
            . e($student['studyMode'])
            . '</option>';
    }

    echo '</select>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Supervisor</label>';
    echo '<select name="supervisorId" required>';
    echo '<option value="">Select supervisor</option>';

    foreach ($supervisors as $supervisor) {
        echo '<option value="' . e($supervisor['supervisorId']) . '">'
            . e($supervisor['displayName'])
            . '</option>';
    }

    echo '</select>';
    echo '</div>';

    echo '</div>';

    echo '<div class="field">';
    echo '<label class="checkbox-label">';
    echo '<input type="checkbox" name="isPrimary" value="1" checked>';
    echo ' Primary supervisor';
    echo '</label>';
    echo '</div>';

    echo '<div class="actions">';
    echo '<button class="btn" type="submit">Assign supervisor</button>';
    echo '</div>';

    echo '</form>';
    echo '</div>';

    $rows = db_all(
        'SELECT
            sa.*,
            u.displayName supervisorName,
            stuU.displayName studentName
         FROM supervisor_assignments sa
         JOIN supervisors s ON s.id = sa.supervisorId
         JOIN users u ON u.id = s.userId
         JOIN students st ON st.id = sa.studentId
         JOIN users stuU ON stuU.id = st.userId
         ORDER BY sa.createdAt DESC'
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['studentName']),
            e($r['supervisorName']),
            $r['isPrimary'] ? 'Primary' : 'Co-supervisor',
            e($r['assignedAt'])
        ];
    }

    table_html(
        ['Student', 'Supervisor', 'Type', 'Assigned'],
        $out
    );

    render_footer();
}