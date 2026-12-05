<?php
declare(strict_types=1);

function render_admin_academic(array $u): void {
    render_header('Academic Management');

    page_title(
        'Academic management',
        'Semesters · courses · curriculum · admission test · merit'
    );

    $semesters = db_all(
        'SELECT * FROM academic_semesters ORDER BY startDate DESC'
    );

    $courses = db_all(
        'SELECT * FROM courses WHERE isActive=1 ORDER BY code'
    );

    $programCourses = db_all(
        "SELECT pc.*,c.code,c.title,c.creditHours
         FROM programme_courses pc
         JOIN courses c ON c.id=pc.courseId
         ORDER BY pc.programType,pc.recommendedSemester,c.code"
    );

    $tests = db_all(
        "SELECT at.*,COUNT(DISTINCT atm.id) markCount
         FROM admission_tests at
         LEFT JOIN admission_test_marks atm ON atm.testId=at.id
         GROUP BY at.id
         ORDER BY at.testDate DESC"
    );

    $merit = db_all(
        "SELECT ml.*,a.applicantName,a.programType
         FROM merit_lists ml
         JOIN applications a ON a.id=ml.applicationId
         ORDER BY ml.testId,ml.rankNo"
    );

    /*
     * =========================================================
     * SEMESTERS + COURSES
     * =========================================================
     */
    echo '<div class="grid">';

    /* -------------------- Semesters -------------------- */
    echo '<div class="card">';
    echo '<div class="section-head">';
    echo '<div>';
    echo '<h2>Semesters</h2>';
    echo '<p class="muted small">Manage academic semesters and the current semester.</p>';
    echo '</div>';
    echo '</div>';

    echo '<form method="post" class="academic-form">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="admin_create_semester">';

    echo '<div class="form-grid">';

    echo '<div class="field">';
    echo '<label>Semester name</label>';
    echo '<input name="name" placeholder="Fall 2026" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Academic year</label>';
    echo '<input name="academicYear" placeholder="2026-27" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Term</label>';
    echo '<select name="term">';
    echo '<option>FALL</option>';
    echo '<option>SPRING</option>';
    echo '<option>SUMMER</option>';
    echo '</select>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Start date</label>';
    echo '<input type="date" name="startDate" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>End date</label>';
    echo '<input type="date" name="endDate" required>';
    echo '</div>';

    echo '<div class="field checkbox-field">';
    echo '<label class="checkbox-label">';
    echo '<input type="checkbox" name="isCurrent" value="1">';
    echo '<span>Current semester</span>';
    echo '</label>';
    echo '</div>';

    echo '</div>';

    echo '<div class="actions">';
    echo '<button class="btn" type="submit">Add semester</button>';
    echo '</div>';

    echo '</form>';

    $rows = [];

    foreach ($semesters as $s) {
        $rows[] = [
            e($s['name']),
            e($s['academicYear']),
            e($s['term']),
            e($s['startDate']),
            e($s['endDate']),
            '<span class="status '.($s['isCurrent'] ? 'APPROVED' : '').'">'
                .($s['isCurrent'] ? 'YES' : 'NO').
            '</span>'
        ];
    }

    table_html(
        ['Semester','Year','Term','Start','End','Current'],
        $rows
    );

    echo '</div>';

    /* -------------------- Courses -------------------- */
    echo '<div class="card">';
    echo '<div class="section-head">';
    echo '<div>';
    echo '<h2>Courses / Subjects</h2>';
    echo '<p class="muted small">Create and manage postgraduate courses.</p>';
    echo '</div>';
    echo '</div>';

    echo '<form method="post" class="academic-form">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="admin_create_course">';

    echo '<div class="form-grid">';

    echo '<div class="field">';
    echo '<label>Course code</label>';
    echo '<input name="code" placeholder="PGL-705" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Course title</label>';
    echo '<input name="title" placeholder="Course title" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Credit hours</label>';
    echo '<input type="number" step="0.5" min="1" max="9" name="creditHours" value="3" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Course type</label>';
    echo '<select name="courseType">';
    echo '<option>CORE</option>';
    echo '<option>ELECTIVE</option>';
    echo '<option>RESEARCH</option>';
    echo '</select>';
    echo '</div>';

    echo '</div>';

    echo '<div class="actions">';
    echo '<button class="btn" type="submit">Add course</button>';
    echo '</div>';

    echo '</form>';

    $rows = [];

    foreach ($courses as $c) {
        $rows[] = [
            e($c['code']),
            e($c['title']),
            e($c['creditHours']),
            e($c['courseType'])
        ];
    }

    table_html(
        ['Code','Title','Credits','Type'],
        $rows
    );

    echo '</div>';

    echo '</div>';


    /*
     * =========================================================
     * PROGRAMME CURRICULUM
     * =========================================================
     */
    echo '<div class="card section-card">';
    echo '<div class="section-head">';
    echo '<div>';
    echo '<h2>Programme Curriculum</h2>';
    echo '<p class="muted small">
            Assign courses to M.Phil. and Ph.D. programmes.
          </p>';
    echo '</div>';
    echo '</div>';

    echo '<form method="post" class="academic-form">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="admin_add_programme_course">';

    echo '<div class="form-grid">';

    echo '<div class="field">';
    echo '<label>Programme</label>';
    echo '<select name="programType">';
    echo '<option>MPHIL</option>';
    echo '<option>PHD</option>';
    echo '</select>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Course</label>';
    echo '<select name="courseId">';

    foreach ($courses as $c) {
        echo '<option value="'.e($c['id']).'">'
            .e($c['code'].' — '.$c['title']).
            '</option>';
    }

    echo '</select>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Course type</label>';
    echo '<select name="courseType">';
    echo '<option>CORE</option>';
    echo '<option>ELECTIVE</option>';
    echo '<option>RESEARCH</option>';
    echo '</select>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Recommended semester</label>';
    echo '<input type="number" name="recommendedSemester" value="1" min="1" max="8">';
    echo '</div>';

    echo '<div class="field checkbox-field">';
    echo '<label class="checkbox-label">';
    echo '<input type="checkbox" name="isRequired" value="1" checked>';
    echo '<span>Required course</span>';
    echo '</label>';
    echo '</div>';

    echo '</div>';

    echo '<div class="actions">';
    echo '<button class="btn" type="submit">Add to curriculum</button>';
    echo '</div>';

    echo '</form>';

    $rows = [];

    foreach ($programCourses as $p) {
        $rows[] = [
            e($p['programType']),
            e($p['code']),
            e($p['title']),
            e($p['creditHours']),
            e($p['courseType']),
            e($p['recommendedSemester']),
            '<span class="status '.($p['isRequired'] ? 'APPROVED' : '').'">'
                .($p['isRequired'] ? 'YES' : 'NO').
            '</span>'
        ];
    }

    table_html(
        ['Programme','Code','Course','Credits','Type','Semester','Required'],
        $rows
    );

    echo '</div>';


    /*
     * =========================================================
     * ADMISSION TEST + RECORD TEST MARK
     * =========================================================
     */
    echo '<div class="grid section-grid">';

    /* -------------------- Admission Test -------------------- */
    echo '<div class="card">';
    echo '<div class="section-head">';
    echo '<div>';
    echo '<h2>Admission Test</h2>';
    echo '<p class="muted small">
            Create admission tests and define available seats.
          </p>';
    echo '</div>';
    echo '</div>';

    echo '<form method="post" class="academic-form">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="admin_create_admission_test">';

    echo '<div class="form-grid">';

    echo '<div class="field full">';
    echo '<label>Test title</label>';
    echo '<input name="title" placeholder="MPhil / PhD Admission Test" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Test date</label>';
    echo '<input type="date" name="testDate" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Maximum marks</label>';
    echo '<input type="number" name="maxMarks" value="100" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Available seats</label>';
    echo '<input type="number" name="seatCount" value="10" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Programme</label>';
    echo '<select name="programType">';
    echo '<option>MPHIL</option>';
    echo '<option>PHD</option>';
    echo '</select>';
    echo '</div>';

    echo '</div>';

    echo '<div class="actions">';
    echo '<button class="btn" type="submit">Create test</button>';
    echo '</div>';

    echo '</form>';

    $rows = [];

    foreach ($tests as $t) {
        $rows[] = [
            e($t['title']),
            e($t['programType']),
            e($t['testDate']),
            e($t['maxMarks']),
            e($t['seatCount']),
            e($t['markCount'])
        ];
    }

    table_html(
        ['Test','Programme','Date','Max','Seats','Marks'],
        $rows
    );

    echo '</div>';
echo '<div class="card">';
echo '<div class="section-head">';
echo '<div>';
echo '<h2>Record Test Mark</h2>';
echo '<p class="muted small">
        Record the applicant admission test score.
      </p>';
echo '</div>';
echo '</div>';

    $apps = db_all(
        "SELECT id,applicantName,programType,status
         FROM applications
         WHERE isArchived=0
         ORDER BY createdAt DESC"
    );

    echo '<form method="post" class="academic-form">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="admin_record_test_mark">';

    echo '<div class="form-grid">';

    echo '<div class="field full">';
    echo '<label>Admission test</label>';
    echo '<select name="testId">';

    foreach ($tests as $t) {
        echo '<option value="'.e($t['id']).'">'
            .e($t['title'].' — '.$t['programType']).
            '</option>';
    }

    echo '</select>';
    echo '</div>';

    echo '<div class="field full">';
    echo '<label>Applicant</label>';
    echo '<select name="applicationId">';

    foreach ($apps as $a) {
        echo '<option value="'.e($a['id']).'">'
            .e($a['applicantName'].' — '.$a['programType'].' — '.$a['status']).
            '</option>';
    }

    echo '</select>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Obtained marks</label>';
    echo '<input type="number" step="0.01" min="0" name="obtainedMarks" placeholder="Obtained marks" required>';
    echo '</div>';

    echo '</div>';

    echo '<div class="actions">';
    echo '<button class="btn" type="submit">Save mark</button>';
    echo '</div>';

    echo '</form>';

    echo '<div class="notice academic-note">';
    echo '<strong>Merit calculation:</strong> Merit is calculated from test score and seat count.
          Existing admission approval is still controlled by the HOD/admin workflow.';
    echo '</div>';

    echo '</div>';

    echo '</div>';


    /*
     * =========================================================
     * COURSE RESULT
     * =========================================================
     */
    echo '<div class="card section-card">';
    echo '<div class="section-head">';
    echo '<div>';
    echo '<h2>Record Course Result</h2>';
    echo '<p class="muted small">
            Enter marks and remarks for registered courses.
          </p>';
    echo '</div>';
    echo '</div>';

    $regs = db_all(
        "SELECT cr.id,u.displayName,c.code,c.title,sem.name semesterName
         FROM course_registrations cr
         JOIN students s ON s.id=cr.studentId
         JOIN users u ON u.id=s.userId
         JOIN courses c ON c.id=cr.courseId
         JOIN academic_semesters sem ON sem.id=cr.semesterId
         ORDER BY sem.startDate DESC,u.displayName,c.code"
    );

    echo '<form method="post" class="academic-form">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="admin_record_result">';

    echo '<div class="form-grid">';

    echo '<div class="field full">';
    echo '<label>Student course registration</label>';
    echo '<select name="registrationId">';

    foreach ($regs as $r) {
        echo '<option value="'.e($r['id']).'">'
            .e(
                $r['displayName'].' — '.
                $r['code'].' '.
                $r['title'].' — '.
                $r['semesterName']
            ).
            '</option>';
    }

    echo '</select>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Marks</label>';
    echo '<input type="number" step="0.01" min="0" max="100" name="marks" placeholder="Marks" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Remarks</label>';
    echo '<input name="remarks" placeholder="Remarks">';
    echo '</div>';

    echo '</div>';

    echo '<div class="actions">';
    echo '<button class="btn" type="submit">Save result</button>';
    echo '</div>';

    echo '</form>';
    echo '</div>';


    /*
     * =========================================================
     * MERIT LIST
     * =========================================================
     */
    echo '<div class="card section-card">';
    echo '<div class="section-head">';
    echo '<div>';
    echo '<h2>Merit List</h2>';
    echo '<p class="muted small">
            Calculate applicant ranking based on admission test results.
          </p>';
    echo '</div>';
    echo '</div>';

    echo '<form method="post" class="academic-form">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="admin_calculate_merit">';

    echo '<div class="form-grid">';

    echo '<div class="field">';
    echo '<label>Admission test</label>';
    echo '<select name="testId">';

    foreach ($tests as $t) {
        echo '<option value="'.e($t['id']).'">'
            .e($t['title'].' — '.$t['programType']).
            '</option>';
    }

    echo '</select>';
    echo '</div>';

    echo '</div>';

    echo '<div class="actions">';
    echo '<button class="btn" type="submit">Calculate merit</button>';
    echo '</div>';

    echo '</form>';

    $rows = [];

    foreach ($merit as $m) {
        $rows[] = [
            e($m['applicantName']),
            e($m['programType']),
            e($m['score']),
            e($m['rankNo']),
            '<span class="status">'.e($m['decision']).'</span>'
        ];
    }

    table_html(
        ['Applicant','Programme','Score','Rank','Decision'],
        $rows
    );

    echo '</div>';

    render_footer();
}