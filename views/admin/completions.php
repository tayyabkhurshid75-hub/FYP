<?php
declare(strict_types=1);

function render_admin_completions(array $u): void
{
    $rows = db_all(
        'SELECT
            s.id,
            u.displayName,
            s.academicStatus,
            pc.status pcstatus,
            gr.status gradstatus,
            sar.status archstatus
        FROM students s
        JOIN users u ON u.id = s.userId
        LEFT JOIN programme_completions pc ON pc.studentId = s.id
        LEFT JOIN graduation_records gr ON gr.studentId = s.id
        LEFT JOIN student_archive_records sar ON sar.studentId = s.id
        ORDER BY u.displayName'
    );

    $out = [];

    foreach ($rows as $r) {
        $actions = '';

        if ($r['pcstatus'] === 'HOD_APPROVED') {
            $actions .=
                '<form method="post" class="inline">' .
                csrf_field() .
                '<input type="hidden" name="action" value="completion_admin">' .
                '<input type="hidden" name="studentId" value="' .
                e($r['id']) .
                '">' .
                '<button class="btn secondary">Complete</button>' .
                '</form> ';
        }

        if ($r['academicStatus'] === 'COMPLETED') {
            $actions .=
                '<form method="post" class="inline">' .
                csrf_field() .
                '<input type="hidden" name="action" value="graduation">' .
                '<input type="hidden" name="studentId" value="' .
                e($r['id']) .
                '">' .
                '<input type="date" name="graduationDate" required>' .
                '<input name="reference" placeholder="Reference" required>' .
                '<button class="btn secondary">Graduate</button>' .
                '</form> ';
        }

        if ($r['academicStatus'] === 'GRADUATED') {
            $actions .=
                '<form method="post" class="inline">' .
                csrf_field() .
                '<input type="hidden" name="action" value="archive">' .
                '<input type="hidden" name="studentId" value="' .
                e($r['id']) .
                '">' .
                '<button class="btn secondary">Archive</button>' .
                '</form>';
        }

        $out[] = [
            e($r['displayName']),
            e($r['academicStatus']),
            e($r['pcstatus'] ?? '—'),
            e($r['gradstatus'] ?? '—'),
            $actions
        ];
    }

    page_title('Completion, graduation & archive');

    table_html(
        ['Student', 'Academic', 'Completion', 'Graduation', 'Actions'],
        $out
    );

    render_footer();
}