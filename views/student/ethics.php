<?php
declare(strict_types=1);

function render_student_ethics(array $u): void
{
    page_title('Ethics');

    // Get the student's profile ID from the logged-in user ID
    $student = db_one(
        'SELECT id FROM students WHERE userId=?',
        [$u['id']]
    );

    // Get the latest ethics record for this student
    $eth = db_one(
        'SELECT *
         FROM ethics_approvals
         WHERE studentId=?
           AND isArchived=0
         ORDER BY createdAt DESC
         LIMIT 1',
        [$student['id']]
    );

    echo '<div class="card">';

    echo '<p>Current status: <span class="status">'
        . e($eth['status'] ?? 'NOT_RECORDED')
        . '</span></p>';

    echo '<form method="post">';

    echo '<input type="hidden" name="action" value="ethics_student">';

    echo csrf_field();

    echo '<div class="field">';
    echo '<label>Applicability</label>';
    echo '<select name="applicability">';
    echo '<option value="NOT_REQUIRED">Not required</option>';
    echo '<option value="REQUIRED">Required</option>';
    echo '</select>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Summary</label>';
    echo '<textarea name="summary">'
        . e($eth['summary'] ?? '')
        . '</textarea>';
    echo '</div>';

    echo '<button class="btn">Submit declaration</button>';

    echo '</form>';

    echo '</div>';

    render_footer();
}