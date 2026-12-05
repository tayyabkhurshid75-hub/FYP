<?php
declare(strict_types=1);

function render_student_thesis(array $u): void
{
    page_title('Thesis & readiness');

    // Get the student's profile
    $st = db_one(
        'SELECT * FROM students WHERE userId=?',
        [$u['id']]
    );

    // Get the student's latest readiness record
    $r = db_one(
        'SELECT *
         FROM thesis_readiness_certifications
         WHERE studentId=?
         ORDER BY createdAt DESC
         LIMIT 1',
        [$st['id']]
    );

    // Get the student's latest thesis
    $th = db_one(
        'SELECT *
         FROM theses
         WHERE studentId=?
           AND isArchived=0
         ORDER BY createdAt DESC
         LIMIT 1',
        [$st['id']]
    );

    // Archived students must have a read-only thesis page
    $isArchived = ((int)($st['isArchived'] ?? 0) === 1);

    echo '<div class="grid">';

    // Readiness card
    echo '<div class="card">';
    echo '<h3>Readiness</h3>';

    echo '<p><span class="status">'
        . e($r['decision'] ?? 'PENDING')
        . '</span></p>';

    if ($isArchived) {

        echo '<p class="muted">This postgraduate record is archived. '
            . 'Readiness actions are no longer available.</p>';

    } else {

        echo '<form method="post">';

        echo '<input type="hidden" name="action" value="readiness_request">';
        echo csrf_field();

        echo '<textarea name="message" placeholder="Readiness request message"></textarea>';

        echo '<button class="btn">Request readiness</button>';

        echo '</form>';
    }

    echo '</div>';

    // Thesis card
    echo '<div class="card">';
    echo '<h3>Thesis</h3>';

    echo '<p>Status: <span class="status">'
        . e($th['status'] ?? 'Not submitted')
        . '</span></p>';

    if ($isArchived) {

        echo '<p class="muted">This postgraduate record is archived. '
            . 'Thesis submission actions are no longer available.</p>';

    } else {

        echo '<form method="post">';

        echo '<input type="hidden" name="action" value="thesis_submit">';
        echo csrf_field();

        echo '<input
            name="title"
            value="' . e($th['title'] ?? '') . '"
            placeholder="Title"
            required
        >';

        echo '<textarea
            name="abstract"
            required
            placeholder="Abstract"
        >' . e($th['abstract'] ?? '') . '</textarea>';

        echo '<button class="btn">Submit thesis version</button>';

        echo '</form>';
    }

    echo '</div>';

    echo '</div>';

    render_footer();
}