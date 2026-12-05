<?php
declare(strict_types=1);

function render_student_progress(array $u): void
{
    page_title('My milestones', 'Fixed six-month schedule');

    // Get the student's profile ID from the logged-in user ID
    $student = db_one(
        'SELECT id FROM students WHERE userId=?',
        [$u['id']]
    );

    // Get milestones using the student profile ID
    $ms = db_all(
        'SELECT * FROM student_milestones
         WHERE studentId=?
         ORDER BY sequenceNumber',
        [$student['id']]
    );

    $out = [];

    foreach ($ms as $m) {
        $r = db_one(
            'SELECT * FROM progress_reports
             WHERE milestoneId=?',
            [$m['id']]
        );

        $form = '';

        if (in_array(
            $m['status'],
            ['SCHEDULED', 'DUE', 'RETURNED', 'OVERDUE'],
            true
        )) {
            $form =
                '<form method="post">'
                . csrf_field()
                . '<input type="hidden" name="action" value="progress_submit">'
                . '<input type="hidden" name="milestoneId" value="' . e($m['id']) . '">'
                . '<textarea name="narrative" placeholder="Progress narrative" required></textarea>'
                . '<input name="changeSummary" placeholder="Change summary">'
                . '<button class="btn">Submit</button>'
                . '</form>';
        }

        $out[] = [
            'M' . e($m['sequenceNumber']),
            e($m['dueDate']),
            '<span class="status">' . e($m['status']) . '</span>',
            e($r['status'] ?? 'Not started'),
            $form
        ];
    }

    table_html(
        ['Milestone', 'Due', 'Milestone status', 'Report', 'Submission'],
        $out
    );

    render_footer();
}
