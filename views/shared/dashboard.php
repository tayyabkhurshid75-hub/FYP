<?php

declare(strict_types=1);

function render_dashboard_home(array $u): void
{
    render_header('Dashboard');

    page_title('Dashboard', 'Role: ' . $u['role']);

    $pdo = db();
    $counts = [];

    if ($u['role'] === 'ADMINISTRATOR' || $u['role'] === 'HOD') {

        $counts = [
            'Applications' => db_one(
                'SELECT COUNT(*) c FROM applications'
            )['c'],

            'Students' => db_one(
                'SELECT COUNT(*) c FROM students'
            )['c'],

            'Theses' => db_one(
                'SELECT COUNT(*) c FROM theses'
            )['c'],

            'Vivas' => db_one(
                'SELECT COUNT(*) c FROM vivas'
            )['c']
        ];

    } elseif ($u['role'] === 'STUDENT') {

        $st = db_one(
            'SELECT * FROM students WHERE userId=?',
            [$u['id']]
        );

        $counts = [
            'Courses' => db_one(
                'SELECT COUNT(*) c
                 FROM course_registrations
                 WHERE studentId=?',
                [$st['id']]
            )['c'],

            'CGPA' => db_one(
                "SELECT ROUND(
                    SUM(res.gradePoint*c.creditHours)
                    / NULLIF(SUM(c.creditHours),0),
                    2
                ) cgpa
                FROM course_registrations cr
                JOIN courses c
                    ON c.id=cr.courseId
                JOIN course_results res
                    ON res.registrationId=cr.id
                WHERE cr.studentId=?",
                [$st['id']]
            )['cgpa'] ?? '0.00',

            'Milestones' => db_one(
                'SELECT COUNT(*) c
                 FROM student_milestones
                 WHERE studentId=?',
                [$st['id']]
            )['c'],

            'Completed' => db_one(
                "SELECT COUNT(*) c
                 FROM student_milestones
                 WHERE studentId=?
                   AND status='APPROVED'",
                [$st['id']]
            )['c'],

            'Notifications' => db_one(
                'SELECT COUNT(*) c
                 FROM notifications
                 WHERE recipientId=?
                   AND isRead=0',
                [$u['id']]
            )['c']
        ];

    } elseif ($u['role'] === 'SUPERVISOR') {

        $counts = [
            'Students' => db_one(
                'SELECT COUNT(*) c
                 FROM supervisor_assignments
                 WHERE supervisorUserId=?
                   AND effectiveTo IS NULL',
                [$u['id']]
            )['c'],

            'Progress pending' => db_one(
                "SELECT COUNT(*) c
                 FROM progress_reports pr
                 JOIN student_milestones m
                    ON m.id=pr.milestoneId
                 JOIN supervisor_assignments sa
                    ON sa.studentId=m.studentId
                 WHERE sa.supervisorUserId=?
                   AND sa.isPrimary=1
                   AND sa.effectiveTo IS NULL
                   AND pr.status='SUBMITTED'",
                [$u['id']]
            )['c']
        ];

    } else {

        $counts = [
            'Assignments' => db_one(
                "SELECT COUNT(*) c
                 FROM thesis_examiner_assignments
                 WHERE examinerUserId=?
                   AND status='ACCEPTED'",
                [$u['id']]
            )['c'],

            'Reports' => db_one(
                'SELECT COUNT(*) c
                 FROM thesis_examiner_reports
                 WHERE authorUserId=?',
                [$u['id']]
            )['c']
        ];
    }

    echo '<div class="grid">';

    foreach ($counts as $k => $v) {

        echo '<div class="card kpi">
                <div>
                    <div class="muted">' . e($k) . '</div>
                    <div class="stat">' . e($v) . '</div>
                </div>
              </div>';
    }

    echo '</div>';

    echo '<div class="card" style="margin-top:18px">
            <h2>Lifecycle</h2>

            <div class="timeline">

                <div class="timeline-item">
                    <strong>Application → Admission</strong>
                    <span class="muted">
                        Proposal review, HOD decision and admission execution.
                    </span>
                </div>

                <div class="timeline-item">
                    <strong>
                        Academic Registration → Coursework → Milestones → Ethics → Thesis
                    </strong>
                    <span class="muted">
                        Semester registration, required and elective courses,
                        research progress, ethics approval and thesis readiness.
                    </span>
                </div>

                <div class="timeline-item">
                    <strong>
                        Examination → Viva → Completion → Graduation → Archive
                    </strong>
                    <span class="muted">
                        Thesis examination, viva decision, corrections,
                        completion approval, graduation and final archival.
                    </span>
                </div>

            </div>
          </div>';

    render_footer();
}