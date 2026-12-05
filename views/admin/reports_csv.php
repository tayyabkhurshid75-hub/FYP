<?php
declare(strict_types=1);

function render_admin_reports_csv(array $u): void
{
    $rows = db_all(
        'SELECT
            u.displayName,
            s.programType,
            s.studyMode,
            s.academicStatus,
            r.startDate,
            r.expectedCompletionDate
        FROM students s
        JOIN users u ON u.id = s.userId
        LEFT JOIN registrations r ON r.studentId = s.id
        ORDER BY u.displayName'
    );

    csv_download(
        'pglms_students.csv',
        [
            'Student',
            'Programme',
            'Mode',
            'Academic Status',
            'Start',
            'Expected Completion'
        ],
        $rows
    );
}