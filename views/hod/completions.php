<?php
declare(strict_types=1);

function render_hod_completions(array $u): void
{
    page_title('Academic completion approvals');

    $rows = db_all(
        "SELECT
            s.id,
            u.displayName,
            s.academicStatus,
            pc.status AS completionStatus
         FROM students s
         JOIN users u ON u.id = s.userId
         LEFT JOIN programme_completions pc
            ON pc.studentId = s.id
         WHERE s.academicStatus IN ('ACTIVE','COMPLETED')
         ORDER BY u.displayName ASC"
    );

    $out = [];

    foreach ($rows as $r) {

        $status = $r['completionStatus'] ?? 'Pending';

        if ($status === 'HOD_APPROVED' || $status === 'COMPLETED') {

            $action = '<span class="status">Approved — read only</span>';

        } else {

            $action =
                '<form method="post">'
                . csrf_field()
                . '<input type="hidden" name="action" value="completion_hod">'
                . '<input type="hidden" name="studentId" value="' . e($r['id']) . '">'
                . '<input name="comments" placeholder="Comments">'
                . '<button class="btn success">Approve completion</button>'
                . '</form>';
        }

        $out[] = [
            e($r['displayName']),
            e($r['academicStatus']),
            e($status),
            $action
        ];
    }

    table_html(
        ['Student','Academic status','Completion','Action'],
        $out
    );

    render_footer();
}