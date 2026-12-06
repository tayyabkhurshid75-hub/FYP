<?php
declare(strict_types=1);

function render_student_academics(array $u): void
{
    render_header('Academic record');

    $st = db_one('SELECT * FROM students WHERE userId = ?', [$u['id']]);
    page_title('Academic record', 'Semester registration · courses · grades · GPA/CGPA');

    if (!$st) {
        echo '<div class="card">Student record not found.</div>';
        render_footer();
        return;
    }

    $sem = db_one(
        'SELECT * FROM academic_semesters WHERE isCurrent = 1 ORDER BY startDate DESC LIMIT 1'
    );
    if (!$sem) {
        $sem = db_one(
            'SELECT * FROM academic_semesters ORDER BY startDate DESC LIMIT 1'
        );
    }

    $available = [];
    if ($sem) {
        $available = db_all(
            "SELECT pc.*, c.code, c.title, c.creditHours
             FROM programme_courses pc
             JOIN courses c ON c.id = pc.courseId
             WHERE pc.programType = ?
               AND c.isActive = 1
             ORDER BY pc.recommendedSemester, c.code",
            [$st['programType']]
        );
    }

    $registered = $sem
        ? db_all(
            "SELECT cr.*, c.code, c.title, c.creditHours, cs.name AS semesterName
             FROM course_registrations cr
             JOIN courses c ON c.id = cr.courseId
             JOIN academic_semesters cs ON cs.id = cr.semesterId
             WHERE cr.studentId = ?
             ORDER BY cs.startDate DESC, c.code",
            [$st['id']]
        )
        : [];

    $results = db_all(
        "SELECT cr.id AS registrationId,
                c.code,
                c.title,
                c.creditHours,
                cs.name AS semesterName,
                res.marks,
                res.grade,
                res.gradePoint
         FROM course_registrations cr
         JOIN courses c ON c.id = cr.courseId
         JOIN academic_semesters cs ON cs.id = cr.semesterId
         LEFT JOIN course_results res ON res.registrationId = cr.id
         WHERE cr.studentId = ?
         ORDER BY cs.startDate DESC, c.code",
        [$st['id']]
    );

    $gpa = $sem
        ? db_one(
            "SELECT ROUND(SUM(res.gradePoint * c.creditHours) / NULLIF(SUM(c.creditHours), 0), 2) AS gpa
             FROM course_registrations cr
             JOIN courses c ON c.id = cr.courseId
             JOIN course_results res ON res.registrationId = cr.id
             WHERE cr.studentId = ?
               AND cr.semesterId = ?",
            [$st['id'], $sem['id']]
        )
        : null;

    $cgpa = db_one(
        "SELECT ROUND(SUM(res.gradePoint * c.creditHours) / NULLIF(SUM(c.creditHours), 0), 2) AS cgpa
         FROM course_registrations cr
         JOIN courses c ON c.id = cr.courseId
         JOIN course_results res ON res.registrationId = cr.id
         WHERE cr.studentId = ?",
        [$st['id']]
    );

    echo '<div class="grid">';
    echo '<div class="card kpi"><div><div class="muted">Current GPA</div><div class="stat">' . e($gpa['gpa'] ?? '0.00') . '</div></div></div>';
    echo '<div class="card kpi"><div><div class="muted">CGPA</div><div class="stat">' . e($cgpa['cgpa'] ?? '0.00') . '</div></div></div>';
    echo '<div class="card kpi"><div><div class="muted">Programme</div><div class="stat">' . e($st['programType']) . '</div></div></div>';
    echo '</div>';

    echo '<div class="card" style="margin-top:18px">';
    echo '<h2>Current semester: ' . e($sem['name'] ?? 'Not configured') . '</h2>';

    if ($sem) {
        echo '<p class="muted">Register required and elective courses for the active semester.</p>';
        $registeredIds = array_column($registered, 'courseId');
        $rows = [];

        foreach ($available as $c) {
            $registeredAlready = in_array($c['courseId'], $registeredIds, true);
            $action = $registeredAlready
                ? '<span class="status">REGISTERED</span>'
                : '<form method="post">'
                    . csrf_field()
                    . '<input type="hidden" name="action" value="student_register_course">'
                    . '<input type="hidden" name="semesterId" value="' . e($sem['id']) . '">'
                    . '<input type="hidden" name="courseId" value="' . e($c['courseId']) . '">'
                    . '<button class="btn">Register</button>'
                    . '</form>';

            $rows[] = [
                e($c['code']),
                e($c['title']),
                e($c['creditHours']),
                e($c['courseType']),
                $c['isRequired'] ? 'YES' : 'NO',
                $action
            ];
        }

        table_html(['Code', 'Course', 'Credits', 'Type', 'Required', 'Action'], $rows);
    } else {
        echo '<p>No semester configured.</p>';
    }

    echo '</div>';

    echo '<div class="card" style="margin-top:18px">';
    echo '<h2>My registered courses</h2>';
    $rows = [];
    foreach ($registered as $r) {
        $rows[] = [
            e($r['semesterName']),
            e($r['code']),
            e($r['title']),
            e($r['creditHours']),
            e($r['status'])
        ];
    }
    table_html(['Semester', 'Code', 'Course', 'Credits', 'Status'], $rows);
    echo '</div>';

    echo '<div class="card" style="margin-top:18px">';
    echo '<h2>Results / Transcript</h2>';
    $rows = [];
    foreach ($results as $r) {
        $rows[] = [
            e($r['semesterName']),
            e($r['code']),
            e($r['title']),
            e($r['marks'] ?? '—'),
            e($r['grade'] ?? 'Pending'),
            e($r['gradePoint'] ?? '—')
        ];
    }
    table_html(['Semester', 'Code', 'Course', 'Marks', 'Grade', 'Grade Point'], $rows);
    echo '</div>';

    render_footer();
}
