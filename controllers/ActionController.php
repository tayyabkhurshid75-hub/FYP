<?php
declare(strict_types=1);

function handle_post(string $r): never
{
    $pdo = db();
    $u = current_user();
    $action = $_POST['action'] ?? '';

    if ($r === '/login') {
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';

        $user = db_one(
            'SELECT * FROM users WHERE email=? AND isActive=1',
            [$email]
        );

        if ($user && password_verify($pass, $user['password_hash'] ?? '')) {
            login_user($user);

            db_exec(
                'UPDATE users SET updatedAt=updatedAt WHERE id=?',
                [$user['id']]
            );

            redirect(role_home($user['role']));
        }

        flash('error', 'Invalid email or password.');
        redirect('/login');
    }

    if ($r === '/logout') {
        logout_user();
        header('Location: ' . BASE_PATH . '/');
        exit;
    }

    if ($r === '/apply' && $action === 'submit_application') {
        $name = trim($_POST['applicantName'] ?? '');
        $email = trim($_POST['applicantEmail'] ?? '');
        $program = $_POST['programType'] ?? '';
        $mode = $_POST['studyMode'] ?? '';
        $title = trim($_POST['proposalTitle'] ?? '');
        $abs = trim($_POST['proposalAbstract'] ?? '');
        $area = trim($_POST['researchArea'] ?? '');

        if (
            !$name ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !in_array($program, ['MPHIL', 'PHD'], true) ||
            !in_array($mode, ['FULL_TIME', 'PART_TIME'], true) ||
            !$title ||
            !$abs
        ) {
            flash('error', 'Please complete all required fields.');
            redirect('/apply');
        }

        $id = uid('app');

        $pdo->prepare(
            'INSERT INTO applications (
                id,
                applicantName,
                applicantEmail,
                applicantPhone,
                researchArea,
                statementOfPurpose,
                status,
                programType,
                studyMode,
                proposalTitle,
                proposalAbstract,
                supervisorConsentStatus,
                departmentDecision,
                isArchived,
                createdAt,
                updatedAt
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $id,
            $name,
            $email,
            trim($_POST['applicantPhone'] ?? ''),
            $area,
            trim($_POST['statementOfPurpose'] ?? ''),
            'SUBMITTED',
            $program,
            $mode,
            $title,
            $abs,
            'PENDING',
            'PENDING',
            0,
            now(),
            now()
        ]);

        $pv = uid('appver');

        $pdo->prepare(
            'INSERT INTO application_proposal_versions (
                id,
                applicationId,
                versionNumber,
                title,
                abstract,
                isCurrent,
                submittedAt,
                createdAt,
                updatedAt
            ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), NOW())'
        )->execute([
            $pv,
            $id,
            1,
            $title,
            $abs,
            1
        ]);

        add_audit(
            $pdo,
            '',
            'PUBLIC',
            'APPLICATION_SUBMITTED',
            'Application',
            $id,
            null,
            'SUBMITTED',
            []
        );

        flash('success', 'Application submitted. Reference: ' . $id);
        redirect('/apply/success?ref=' . urlencode($id));
    }

    if (!$u) {
        redirect('/login');
    }

    $role = $u['role'];

    if ($action === 'admin_start_review' && $role === 'ADMINISTRATOR') {
        $id = $_POST['id'] ?? '';

        if ($id === '') {
            throw new RuntimeException('Application ID is required.');
        }

        $app = db_one(
            'SELECT * FROM applications WHERE id=?',
            [$id]
        );

        if (!$app) {
            throw new RuntimeException('Application not found.');
        }

        $pdo->prepare(
            "UPDATE applications
             SET status='UNDER_REVIEW',
                 updatedAt=?
             WHERE id=?"
        )->execute([
            now(),
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'APPLICATION_REVIEW_STARTED',
            'Application',
            $id,
            $app['status'],
            'UNDER_REVIEW'
        );

        flash('success', 'Application moved to review.');
        redirect('/dashboard/admin/applications');
    }

    if ($action === 'supervisor_consent' && $role === 'SUPERVISOR') {
        $id = $_POST['id'] ?? '';
        $decision = $_POST['decision'] ?? '';

        if ($id === '') {
            throw new RuntimeException('Application ID is required.');
        }

        if (!in_array($decision, ['CONSENTED', 'DECLINED', 'WITHDRAWN'], true)) {
            throw new RuntimeException('Invalid consent.');
        }

        $app = db_one(
            'SELECT * FROM applications WHERE id=? AND proposedSupervisorUserId=?',
            [
                $id,
                $u['id']
            ]
        );

        if (!$app) {
            throw new RuntimeException('Application is not assigned to you.');
        }

        $pdo->prepare(
            'UPDATE applications
             SET supervisorConsentStatus=?,
                 supervisorConsentRecordedAt=?,
                 updatedAt=?
             WHERE id=?'
        )->execute([
            $decision,
            now(),
            now(),
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'SUPERVISOR_CONSENT',
            'Application',
            $id,
            $app['supervisorConsentStatus'],
            $decision
        );

        flash('success', 'Supervisor consent updated.');
        redirect('/dashboard/supervisor/proposals');
    }

    if ($action === 'assign_proposal_reviewer' && $role === 'ADMINISTRATOR') {
        $applicationId = $_POST['applicationId'] ?? '';
        $proposalVersionId = $_POST['proposalVersionId'] ?? '';
        $reviewerUserId = $_POST['reviewerUserId'] ?? '';

        if (!$applicationId || !$proposalVersionId || !$reviewerUserId) {
            throw new RuntimeException('Application, proposal version and reviewer are required.');
        }

        $app = db_one(
            'SELECT * FROM applications WHERE id=?',
            [$applicationId]
        );

        $ver = db_one(
            'SELECT * FROM application_proposal_versions WHERE id=? AND applicationId=?',
            [
                $proposalVersionId,
                $applicationId
            ]
        );

        $reviewer = db_one(
            'SELECT * FROM users WHERE id=? AND role=\'EXAMINER\' AND isActive=1',
            [$reviewerUserId]
        );

        if (!$app || !$ver || !$reviewer) {
            throw new RuntimeException('Invalid reviewer assignment.');
        }

        $id = uid('pra');

        $pdo->prepare(
            'INSERT INTO proposal_reviewer_assignments (
                id,
                applicationId,
                proposalVersionId,
                reviewerUserId,
                assignedByUserId,
                status,
                assignedAt,
                createdAt,
                updatedAt
            ) VALUES (?,?,?,?,?,?,NOW(),NOW(),NOW())'
        )->execute([
            $id,
            $app['id'],
            $ver['id'],
            $reviewer['id'],
            $u['id'],
            'PENDING'
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'PROPOSAL_REVIEWER_ASSIGNED',
            'Application',
            $app['id'],
            null,
            'PROPOSAL_UNDER_REVIEW',
            [
                'assignment_id' => $id
            ]
        );

        notify_user(
            $pdo,
            $reviewer['id'],
            $app['studentId'] ?? null,
            'EXAMINER_REVIEW_ASSIGNED',
            'Proposal review assigned',
            'You have a proposal review assignment.',
            '/dashboard/examiner/proposals'
        );

        flash('success', 'Reviewer assigned.');
        redirect('/dashboard/admin/proposals');
    }

    if ($action === 'assign_supervisor' && $role === 'ADMINISTRATOR') {
        $studentId = trim($_POST['studentId'] ?? '');
        $supervisorId = trim($_POST['supervisorId'] ?? '');
        $isPrimary = !empty($_POST['isPrimary']) ? 1 : 0;

        if (!$studentId || !$supervisorId) {
            throw new RuntimeException('Student and supervisor are required.');
        }

        $student = db_one(
            'SELECT st.*,u.displayName,u.id userId
             FROM students st
             JOIN users u ON u.id=st.userId
             WHERE st.id=?
               AND st.isArchived=0',
            [$studentId]
        );

        $supervisor = db_one(
            'SELECT s.id supervisorId,u.id supervisorUserId,u.displayName
             FROM supervisors s
             JOIN users u ON u.id=s.userId
             WHERE s.id=?
               AND u.isActive=1',
            [$supervisorId]
        );

        if (!$student) {
            throw new RuntimeException('Student not found or already archived.');
        }

        if (!$supervisor) {
            throw new RuntimeException('Supervisor not found or inactive.');
        }

        $existing = db_one(
            'SELECT *
             FROM supervisor_assignments
             WHERE studentId=?
               AND supervisorId=?
               AND effectiveTo IS NULL
             LIMIT 1',
            [
                $studentId,
                $supervisorId
            ]
        );

        if ($existing) {
            throw new RuntimeException('This supervisor is already assigned to this student.');
        }

        if ($isPrimary) {
            $existingPrimary = db_one(
                'SELECT *
                 FROM supervisor_assignments
                 WHERE studentId=?
                   AND isPrimary=1
                   AND effectiveTo IS NULL
                 LIMIT 1',
                [$studentId]
            );

            if ($existingPrimary) {
                throw new RuntimeException('This student already has an active primary supervisor.');
            }
        }

        $id = uid('sa');

        $pdo->prepare(
            'INSERT INTO supervisor_assignments
            (id,studentId,supervisorId,supervisorUserId,isPrimary,assignedAt,effectiveTo,createdAt,updatedAt)
            VALUES (?,?,?,?,?,NOW(),NULL,NOW(),NOW())'
        )->execute([
            $id,
            $studentId,
            $supervisor['supervisorId'],
            $supervisor['supervisorUserId'],
            $isPrimary
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'SUPERVISOR_ASSIGNED',
            'SupervisorAssignment',
            $id,
            null,
            $isPrimary ? 'PRIMARY' : 'CO_SUPERVISOR',
            [
                'student_id' => $studentId,
                'supervisor_id' => $supervisor['supervisorId'],
                'supervisor_user_id' => $supervisor['supervisorUserId']
            ]
        );

        notify_user(
            $pdo,
            $supervisor['supervisorUserId'],
            $studentId,
            'SUPERVISOR_ASSIGNED',
            'Student assigned',
            'A postgraduate student has been assigned to you.',
            '/dashboard/supervisor/students'
        );

        notify_user(
            $pdo,
            $student['userId'],
            $studentId,
            'SUPERVISOR_ASSIGNED',
            'Supervisor assigned',
            'Your postgraduate supervisor has been assigned.',
            '/dashboard/student/progress'
        );

        flash('success', 'Supervisor assigned successfully.');
        redirect('/dashboard/admin/assignments');
    }

    if ($action === 'schedule_viva' && $role === 'ADMINISTRATOR') {
        $thesisId = $_POST['thesisId'] ?? '';
        $scheduledDate = $_POST['scheduledDate'] ?? '';
        $venue = trim($_POST['venue'] ?? '');

        if (!$thesisId || !$scheduledDate || !$venue) {
            throw new RuntimeException('Thesis, date and venue are required.');
        }

        $th = db_one(
            'SELECT * FROM theses WHERE id=?',
            [$thesisId]
        );

        if (!$th) {
            throw new RuntimeException('Thesis not found.');
        }

        $id = uid('viva');

        $pdo->prepare(
            "INSERT INTO vivas (
                id,
                thesisId,
                scheduledDate,
                venue,
                createdAt,
                updatedAt
            )
            VALUES (
                ?,
                ?,
                ?,
                ?,
                NOW(),
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                scheduledDate=VALUES(scheduledDate),
                venue=VALUES(venue),
                updatedAt=NOW()"
        )->execute([
            $id,
            $th['id'],
            $scheduledDate,
            $venue
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'VIVA_SCHEDULED',
            'Thesis',
            $th['id'],
            null,
            'SCHEDULED'
        );

        flash('success', 'Viva scheduled.');
        redirect('/dashboard/admin/vivas');
    }

    if ($action === 'viva_recommendation' && $role === 'EXAMINER') {
        $vivaId = $_POST['vivaId'] ?? '';
        $rec = $_POST['recommendation'] ?? '';

        if (!$vivaId) {
            throw new RuntimeException('Viva is required.');
        }

        $v = db_one(
            'SELECT v.*,a.id assignmentId
             FROM vivas v
             JOIN thesis_examiner_assignments a ON a.thesisId=v.thesisId
             WHERE v.id=?
               AND a.examinerUserId=?
               AND a.status=\'ACCEPTED\'',
            [
                $vivaId,
                $u['id']
            ]
        );

        if (!$v) {
            throw new RuntimeException('Viva not assigned.');
        }

        if (!$rec) {
            throw new RuntimeException('Viva recommendation is required.');
        }

        $id = uid('vr');

        $pdo->prepare(
            'INSERT INTO viva_recommendations (
                id,
                vivaId,
                assignmentId,
                authorUserId,
                recommendation,
                rationale,
                submittedAt,
                createdAt
            ) VALUES (?,?,?,?,?,?,NOW(),NOW())
            ON DUPLICATE KEY UPDATE
                recommendation=VALUES(recommendation),
                rationale=VALUES(rationale),
                submittedAt=NOW()'
        )->execute([
            $id,
            $v['id'],
            $v['assignmentId'],
            $u['id'],
            $rec,
            trim($_POST['rationale'] ?? '')
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'VIVA_RECOMMENDATION',
            'Viva',
            $v['id'],
            null,
            $rec
        );

        flash('success', 'Viva recommendation submitted.');
        redirect('/dashboard/examiner/vivas');
    }

    if ($action === 'viva_outcome' && $role === 'HOD') {
        $id = $_POST['vivaId'] ?? '';
        $out = $_POST['outcome'] ?? '';

        if (!$id) {
            throw new RuntimeException('Viva is required.');
        }

        $v = db_one(
            'SELECT * FROM vivas WHERE id=?',
            [$id]
        );

        if (!$v) {
            throw new RuntimeException('Viva not found.');
        }

        $map = [
            'PASS' => 'PASS',
            'MINOR_CORRECTIONS' => 'MINOR_CORRECTIONS',
            'MAJOR_CORRECTIONS' => 'MAJOR_CORRECTIONS',
            'FAIL' => 'FAIL'
        ];

        if (!isset($map[$out])) {
            throw new RuntimeException('Invalid outcome.');
        }

        $pdo->prepare(
            'UPDATE vivas
             SET outcome=?,
                 hodOutcome=?,
                 hodDecisionByUserId=?,
                 hodDecisionAt=NOW(),
                 hodDecisionReason=?,
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $out,
            $out,
            $u['id'],
            trim($_POST['reason'] ?? ''),
            $id
        ]);

        $pdo->prepare(
            'UPDATE theses
             SET status=?
             WHERE id=?'
        )->execute([
            $out === 'PASS' ? 'COMPLETED' : 'CORRECTIONS_REQUIRED',
            $v['thesisId']
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'VIVA_OUTCOME',
            'Viva',
            $id,
            null,
            $out
        );

        flash('success', 'Viva outcome recorded.');
        redirect('/dashboard/hod/examinations');
    }

    if ($action === 'correction_order' && $role === 'HOD') {
        $vivaId = $_POST['vivaId'] ?? '';
        $type = $_POST['requirementType'] ?? '';

        if (!$vivaId || !$type) {
            throw new RuntimeException('Viva and requirement type are required.');
        }

        $v = db_one(
            'SELECT * FROM vivas WHERE id=?',
            [$vivaId]
        );

        if (!$v) {
            throw new RuntimeException('Viva not found.');
        }

        $th = db_one(
            'SELECT * FROM theses WHERE id=?',
            [$v['thesisId']]
        );

        if (!$th) {
            throw new RuntimeException('Thesis not found.');
        }

        $id = uid('co');

        $pdo->prepare(
            'INSERT INTO correction_orders (
                id,
                vivaId,
                thesisId,
                orderedByHodUserId,
                requirementType,
                requiresExaminerReview,
                requirements,
                dueDate,
                status,
                createdAt,
                updatedAt
            )
            VALUES (?,?,?,?,?,?,?,?,\'ORDERED\',NOW(),NOW())'
        )->execute([
            $id,
            $v['id'],
            $th['id'],
            $u['id'],
            $type,
            $type === 'MAJOR',
            trim($_POST['requirements'] ?? ''),
            !empty($_POST['dueDate']) ? $_POST['dueDate'] : null
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'CORRECTION_ORDERED',
            'CorrectionOrder',
            $id,
            null,
            'ORDERED'
        );

        flash('success', 'Correction order created.');
        redirect('/dashboard/hod/corrections');
    }

    if ($action === 'correction_submit' && $role === 'STUDENT') {
        $st = db_one(
            'SELECT * FROM students WHERE userId=?',
            [$u['id']]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $orderId = $_POST['orderId'] ?? '';

        if (!$orderId) {
            throw new RuntimeException('Correction order is required.');
        }

        $o = db_one(
            'SELECT *
             FROM correction_orders
             WHERE id=?
               AND thesisId IN (
                   SELECT id
                   FROM theses
                   WHERE studentId=?
               )',
            [
                $orderId,
                $st['id']
            ]
        );

        if (!$o) {
            throw new RuntimeException('Correction order not found.');
        }

        $id = uid('cs');

        $versionRow = db_one(
            'SELECT COALESCE(MAX(versionNumber),0)+1 n
             FROM thesis_versions
             WHERE thesisId=?',
            [$o['thesisId']]
        );

        $ver = (int) ($versionRow['n'] ?? 1);
        $tv = uid('tv');

        $manifest = hash(
            'sha256',
            $o['id'] . '|' . $ver . '|' . microtime(true)
        );

        $pdo->beginTransaction();

        try {
            $pdo->prepare(
                'INSERT INTO thesis_versions (
                    id,
                    thesisId,
                    versionNumber,
                    isCurrent,
                    manifestHash,
                    submittedByUserId,
                    submittedAt,
                    createdAt,
                    updatedAt
                )
                VALUES (?,?,?,?,?,?,NOW(),NOW(),NOW())'
            )->execute([
                $tv,
                $o['thesisId'],
                $ver,
                1,
                $manifest,
                $u['id']
            ]);

            $pdo->prepare(
                'UPDATE thesis_versions
                 SET isCurrent=0
                 WHERE thesisId=?
                   AND id<>?'
            )->execute([
                $o['thesisId'],
                $tv
            ]);

            $pdo->prepare(
                'INSERT INTO correction_submissions (
                    id,
                    correctionOrderId,
                    revisedThesisVersionId,
                    versionNumber,
                    responseSummary,
                    manifestHash,
                    submittedByUserId,
                    submittedAt,
                    createdAt,
                    updatedAt
                )
                VALUES (?,?,?,?,?,?,?,NOW(),NOW())'
            )->execute([
                $id,
                $o['id'],
                $tv,
                $ver,
                trim($_POST['responseSummary'] ?? ''),
                $manifest,
                $u['id']
            ]);

            $pdo->prepare(
                "UPDATE correction_orders
                 SET status='SUBMITTED',
                     updatedAt=NOW()
                 WHERE id=?"
            )->execute([
                $o['id']
            ]);

            $pdo->prepare(
                "UPDATE theses
                 SET status='CORRECTIONS_REQUIRED',
                     updatedAt=NOW()
                 WHERE id=?"
            )->execute([
                $o['thesisId']
            ]);

            add_audit(
                $pdo,
                $u['id'],
                $role,
                'CORRECTION_SUBMITTED',
                'CorrectionOrder',
                $o['id'],
                'ORDERED',
                'SUBMITTED',
                [
                    'submission_id' => $id
                ]
            );

            $pdo->commit();

            flash('success', 'Correction submission recorded.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        redirect('/dashboard/student/corrections');
    }

    if ($action === 'correction_review' && $role === 'SUPERVISOR') {
        $submissionId = $_POST['submissionId'] ?? '';

        if (!$submissionId) {
            throw new RuntimeException('Correction submission is required.');
        }

        $s = db_one(
            'SELECT cs.*,co.thesisId,st.id studentId
             FROM correction_submissions cs
             JOIN correction_orders co ON co.id=cs.correctionOrderId
             JOIN theses th ON th.id=co.thesisId
             JOIN students st ON st.id=th.studentId
             WHERE cs.id=?',
            [$submissionId]
        );

        if (!$s) {
            throw new RuntimeException('Correction submission not found.');
        }

        $ok = db_one(
            'SELECT 1
             FROM supervisor_assignments
             WHERE studentId=?
               AND supervisorUserId=?
               AND isPrimary=1
               AND effectiveTo IS NULL',
            [
                $s['studentId'],
                $u['id']
            ]
        );

        if (!$ok) {
            throw new RuntimeException('Not authorized.');
        }

        $dec = ($_POST['decision'] ?? '') === 'CERTIFIED'
            ? 'CERTIFIED'
            : 'RETURNED';

        $pdo->prepare(
            'INSERT INTO correction_reviews (
                id,
                correctionSubmissionId,
                stage,
                decision,
                reviewerUserId,
                notes,
                createdAt
            )
            VALUES (?,?,?,?,?,?,NOW())'
        )->execute([
            uid('crv'),
            $s['id'],
            'SUPERVISOR',
            $dec,
            $u['id'],
            trim($_POST['notes'] ?? '')
        ]);

        $pdo->prepare(
            'UPDATE correction_orders
             SET status=?,
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $dec === 'CERTIFIED'
                ? 'SUPERVISOR_CERTIFIED'
                : 'RETURNED',
            $s['correctionOrderId']
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'CORRECTION_SUPERVISOR_REVIEW',
            'CorrectionSubmission',
            $s['id'],
            null,
            $dec
        );

        flash('success', 'Correction review recorded.');
        redirect('/dashboard/supervisor/corrections');
    }

    if ($action === 'correction_examiner_review' && $role === 'EXAMINER') {
        $submissionId = $_POST['submissionId'] ?? '';

        if (!$submissionId) {
            throw new RuntimeException('Correction submission is required.');
        }

        $s = db_one(
            'SELECT cs.*,co.thesisId,tea.id assignmentId
             FROM correction_submissions cs
             JOIN correction_orders co ON co.id=cs.correctionOrderId
             JOIN thesis_examiner_assignments tea ON tea.thesisId=co.thesisId
             WHERE cs.id=?
               AND tea.examinerUserId=?
               AND tea.status=\'ACCEPTED\'',
            [
                $submissionId,
                $u['id']
            ]
        );

        if (!$s) {
            throw new RuntimeException('Not authorized.');
        }

        $dec = ($_POST['decision'] ?? '') === 'APPROVED'
            ? 'APPROVED'
            : 'RETURNED';

        $pdo->prepare(
            'INSERT INTO correction_reviews (
                id,
                correctionSubmissionId,
                stage,
                decision,
                reviewerUserId,
                thesisExaminerAssignmentId,
                notes,
                createdAt
            )
            VALUES (?,?,?,?,?,?,?,NOW())'
        )->execute([
            uid('crv'),
            $s['id'],
            'EXAMINER',
            $dec,
            $u['id'],
            $s['assignmentId'],
            trim($_POST['notes'] ?? '')
        ]);

        $pdo->prepare(
            'UPDATE correction_orders
             SET status=?,
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $dec === 'APPROVED'
                ? 'EXAMINER_APPROVED'
                : 'RETURNED',
            $s['correctionOrderId']
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'CORRECTION_EXAMINER_REVIEW',
            'CorrectionSubmission',
            $s['id'],
            null,
            $dec
        );

        flash('success', 'Examiner correction review recorded.');
        redirect('/dashboard/examiner/corrections');
    }

    if ($action === 'correction_hod' && $role === 'HOD') {
        $id = $_POST['orderId'] ?? '';

        if (!$id) {
            throw new RuntimeException('Correction order is required.');
        }

        $o = db_one(
            'SELECT * FROM correction_orders WHERE id=?',
            [$id]
        );

        if (!$o) {
            throw new RuntimeException('Correction order not found.');
        }

        $dec = $_POST['decision'] ?? '';

        if (!in_array($dec, ['APPROVE', 'RETURN'], true)) {
            throw new RuntimeException('Invalid correction decision.');
        }

        $new = $dec === 'APPROVE'
            ? 'COMPLETION_APPROVED'
            : 'RETURNED';

        $pdo->prepare(
            'UPDATE correction_orders
             SET status=?,
                 completionApprovedBy=?,
                 completionApprovedAt=?,
                 completionNotes=?,
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $new,
            $new === 'COMPLETION_APPROVED'
                ? $u['id']
                : null,
            $new === 'COMPLETION_APPROVED'
                ? now()
                : null,
            trim($_POST['notes'] ?? ''),
            $id
        ]);

        $pdo->prepare(
            'UPDATE theses
             SET status=?
             WHERE id=?'
        )->execute([
            $new === 'COMPLETION_APPROVED'
                ? 'CORRECTIONS_APPROVED'
                : 'CORRECTIONS_REQUIRED',
            $o['thesisId']
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'CORRECTION_HOD_DECISION',
            'CorrectionOrder',
            $id,
            $o['status'],
            $new
        );

        flash('success', 'HOD correction decision recorded.');
        redirect('/dashboard/hod/corrections');
    }

    if ($action === 'completion_hod' && $role === 'HOD') {
        $studentId = trim($_POST['studentId'] ?? '');

        if ($studentId === '') {
            throw new RuntimeException('Student is required.');
        }

        $st = db_one(
            'SELECT * FROM students WHERE id=?',
            [$studentId]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $th = db_one(
            'SELECT *
             FROM theses
             WHERE studentId=?
               AND isArchived=0
             ORDER BY createdAt DESC
             LIMIT 1',
            [$st['id']]
        );

        if (!$th) {
            throw new RuntimeException('Current thesis is required.');
        }

        $tv = db_one(
            'SELECT *
             FROM thesis_versions
             WHERE thesisId=?
               AND isCurrent=1
             LIMIT 1',
            [$th['id']]
        );

        if (!$tv) {
            throw new RuntimeException('Current verified thesis version is required.');
        }

        $id = uid('pc');

        $pdo->prepare(
            'INSERT INTO programme_completions
            (id,studentId,thesisId,thesisVersionId,status,
             approvedByHodUserId,hodApprovedAt,hodComments,createdAt,updatedAt)
            VALUES
            (?,?,?,?,\'HOD_APPROVED\',?,NOW(),?,NOW(),NOW())
            ON DUPLICATE KEY UPDATE
            status=\'HOD_APPROVED\',
            approvedByHodUserId=VALUES(approvedByHodUserId),
            hodApprovedAt=NOW(),
            hodComments=VALUES(hodComments),
            updatedAt=NOW()'
        )->execute([
            $id,
            $st['id'],
            $th['id'],
            $tv['id'],
            $u['id'],
            trim($_POST['comments'] ?? '')
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'COMPLETION_HOD_APPROVED',
            'Student',
            $st['id'],
            null,
            'HOD_APPROVED'
        );

        flash('success', 'Academic completion approved by HOD.');
        redirect('/dashboard/hod/completions');
    }

    if ($action === 'proposal_review' && $role === 'EXAMINER') {
        $aid = $_POST['assignmentId'] ?? '';

        if (!$aid) {
            throw new RuntimeException('Assignment is required.');
        }

        $a = db_one(
            'SELECT *
             FROM proposal_reviewer_assignments
             WHERE id=?
               AND reviewerUserId=?',
            [
                $aid,
                $u['id']
            ]
        );

        if (!$a) {
            throw new RuntimeException('Assignment not found.');
        }

        $decision = $_POST['decision'] ?? '';

        if (!in_array($decision, ['APPROVED', 'REVISION_REQUIRED', 'REJECTED'], true)) {
            throw new RuntimeException('Invalid decision.');
        }

        $rid = uid('prev');

        $pdo->prepare(
            'INSERT INTO proposal_reviews (
                id,
                assignmentId,
                proposalVersionId,
                decision,
                comments,
                submittedAt,
                createdAt
            ) VALUES (?,?,?,?,?,NOW(),NOW())'
        )->execute([
            $rid,
            $aid,
            $a['proposalVersionId'],
            $decision,
            trim($_POST['comments'] ?? '')
        ]);

        $pdo->prepare(
            "UPDATE proposal_reviewer_assignments
             SET status='COMPLETED',
                 respondedAt=NOW(),
                 completedAt=NOW(),
                 updatedAt=NOW()
             WHERE id=?"
        )->execute([
            $aid
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'PROPOSAL_REVIEW_SUBMITTED',
            'ProposalReviewerAssignment',
            $aid,
            'PENDING',
            $decision
        );

        flash('success', 'Review submitted.');
        redirect('/dashboard/examiner/proposals');
    }

    if ($action === 'hod_application_decision' && $role === 'HOD') {
        $id = $_POST['id'] ?? '';
        $decision = $_POST['decision'] ?? '';

        if (!$id) {
            throw new RuntimeException('Application is required.');
        }

        if (!in_array($decision, ['APPROVED', 'REVISION_REQUIRED', 'REJECTED'], true)) {
            throw new RuntimeException('Invalid HOD decision.');
        }

        $app = db_one(
            'SELECT * FROM applications WHERE id=?',
            [$id]
        );

        if (!$app) {
            throw new RuntimeException('Application not found.');
        }

        $status = $decision === 'APPROVED'
            ? 'ADMITTED'
            : ($decision === 'REJECTED' ? 'REJECTED' : 'UNDER_REVIEW');

        $pdo->prepare(
            'UPDATE applications
             SET departmentDecision=?,
                 hodDecisionByUserId=?,
                 hodDecisionAt=NOW(),
                 hodDecisionReason=?,
                 status=?,
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $decision,
            $u['id'],
            trim($_POST['reason'] ?? ''),
            $status,
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'HOD_APPLICATION_DECISION',
            'Application',
            $id,
            $app['status'],
            $status,
            [
                'decision' => $decision
            ]
        );

        flash('success', 'HOD decision recorded.');
        redirect('/dashboard/hod/applications');
    }

    if ($action === 'execute_admission' && $role === 'ADMINISTRATOR') {
        $id = $_POST['id'] ?? '';

        if (!$id) {
            throw new RuntimeException('Application is required.');
        }

        $app = db_one(
            'SELECT * FROM applications WHERE id=?',
            [$id]
        );

        if (!$app || $app['departmentDecision'] !== 'APPROVED') {
            throw new RuntimeException('Only HOD-approved applications can be admitted.');
        }

        $pdo->beginTransaction();

        try {
            $studentId = $app['studentId'] ?: uid('stu');
            $userId = uid('usr');
            $email = $app['applicantEmail'];

            $existing = db_one(
                'SELECT * FROM users WHERE email=?',
                [$email]
            );

            if ($existing) {
                $userId = $existing['id'];
            } else {
                $pdo->prepare(
                    'INSERT INTO users (
                        id,
                        email,
                        displayName,
                        role,
                        isActive,
                        password_hash,
                        createdAt,
                        updatedAt
                    ) VALUES (?,?,?,?,?,?,NOW(),NOW())'
                )->execute([
                    $userId,
                    $email,
                    $app['applicantName'],
                    'STUDENT',
                    1,
                    password_hash('password', PASSWORD_DEFAULT)
                ]);
            }

            if (!$app['studentId']) {
                $pdo->prepare(
                    'INSERT INTO students (
                        id,
                        userId,
                        programType,
                        studyMode,
                        academicStatus,
                        enrollmentDate,
                        isArchived,
                        createdAt,
                        updatedAt
                    ) VALUES (?,?,?,?,?,NOW(),0,NOW(),NOW())'
                )->execute([
                    $studentId,
                    $userId,
                    $app['programType'],
                    $app['studyMode'],
                    'ACTIVE'
                ]);
            }

            $rule = db_one(
                'SELECT *
                 FROM programme_rules
                 WHERE programType=?
                   AND studyMode=?
                   AND isActive=1',
                [
                    $app['programType'],
                    $app['studyMode']
                ]
            );

            if (!$rule) {
                throw new RuntimeException('Programme rule missing.');
            }

            $completion = date(
                'Y-m-d H:i:s',
                strtotime('+' . $rule['durationMonths'] . ' months')
            );

            $regId = uid('reg');

            $pdo->prepare(
                'INSERT INTO registrations (
                    id,
                    studentId,
                    startDate,
                    expectedCompletionDate,
                    status,
                    createdAt,
                    updatedAt
                ) VALUES (?, ?, NOW(), ?, \'ACTIVE\', NOW(), NOW())'
            )->execute([
                $regId,
                $studentId,
                $completion
            ]);

            $execId = uid('adm');

            $pdo->prepare(
                'INSERT INTO admission_executions (
                    id,
                    applicationId,
                    executedByUserId,
                    studentId,
                    registrationId,
                    executedAt
                ) VALUES (?,?,?,?,?,NOW())'
            )->execute([
                $execId,
                $id,
                $u['id'],
                $studentId,
                $regId
            ]);

            $pdo->prepare(
                "UPDATE applications
                 SET studentId=?,
                     status='ADMITTED',
                     updatedAt=NOW()
                 WHERE id=?"
            )->execute([
                $studentId,
                $id
            ]);

            $pdo->prepare(
                'UPDATE students
                 SET expectedCompletionDate=?
                 WHERE id=?'
            )->execute([
                $completion,
                $studentId
            ]);

            for ($i = 1; $i <= (int) $rule['milestoneCount']; $i++) {
                $due = date(
                    'Y-m-d H:i:s',
                    strtotime('+' . ($i * 6) . ' months')
                );

                $pdo->prepare(
                    'INSERT INTO student_milestones (
                        id,
                        studentId,
                        sequenceNumber,
                        dueDate,
                        status,
                        openedAt,
                        createdAt,
                        updatedAt
                    ) VALUES (?,?,?,? ,\'SCHEDULED\',NOW(),NOW(),NOW())'
                )->execute([
                    uid('ms'),
                    $studentId,
                    $i,
                    $due
                ]);
            }

            add_audit(
                $pdo,
                $u['id'],
                $role,
                'ADMISSION_EXECUTED',
                'Application',
                $id,
                'ADMITTED',
                'ADMITTED',
                [
                    'student_id' => $studentId
                ]
            );

            notify_user(
                $pdo,
                $userId,
                $studentId,
                'APPLICATION_STATUS_CHANGED',
                'Admission completed',
                'Your admission has been executed.',
                '/dashboard/student'
            );

            $pdo->commit();

            flash(
                'success',
                'Admission executed successfully. New student password: password'
            );
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        redirect('/dashboard/admin/applications');
    }

    if ($action === 'progress_submit' && $role === 'STUDENT') {
        $st = db_one(
            'SELECT * FROM students WHERE userId=?',
            [$u['id']]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $milestoneId = $_POST['milestoneId'] ?? '';

        if (!$milestoneId) {
            throw new RuntimeException('Milestone is required.');
        }

        $m = db_one(
            'SELECT *
             FROM student_milestones
             WHERE id=?
               AND studentId=?',
            [
                $milestoneId,
                $st['id']
            ]
        );

        if (!$m) {
            throw new RuntimeException('Milestone not found.');
        }

        $report = db_one(
            'SELECT * FROM progress_reports WHERE milestoneId=?',
            [$m['id']]
        );

        $n = trim($_POST['narrative'] ?? '');

        if (!$n) {
            throw new RuntimeException('Narrative is required.');
        }

        $pdo->beginTransaction();

        try {
            if (!$report) {
                $rid = uid('pr');

                $pdo->prepare(
                    'INSERT INTO progress_reports (
                        id,
                        studentId,
                        milestoneId,
                        periodLabel,
                        narrative,
                        status,
                        currentVersion,
                        submittedAt,
                        isOverdue,
                        isArchived,
                        createdAt,
                        updatedAt
                    ) VALUES (?,?,?,?,?,\'SUBMITTED\',1,NOW(),0,0,NOW(),NOW())'
                )->execute([
                    $rid,
                    $st['id'],
                    $m['id'],
                    'Milestone ' . $m['sequenceNumber'],
                    $n
                ]);

                $reportId = $rid;
            } else {
                $reportId = $report['id'];
                $ver = (int) $report['currentVersion'] + 1;

                $pdo->prepare(
                    "UPDATE progress_reports
                     SET narrative=?,
                         status='SUBMITTED',
                         currentVersion=?,
                         submittedAt=NOW(),
                         returnedAt=NULL,
                         returnReason=NULL,
                         updatedAt=NOW()
                     WHERE id=?"
                )->execute([
                    $n,
                    $ver,
                    $reportId
                ]);
            }

            $versionRow = db_one(
                'SELECT currentVersion FROM progress_reports WHERE id=?',
                [$reportId]
            );

            if (!$versionRow) {
                throw new RuntimeException('Progress report version could not be determined.');
            }

            $ver = (int) $versionRow['currentVersion'];

            $pdo->prepare(
                'INSERT INTO progress_report_versions (
                    id,
                    progressReportId,
                    versionNumber,
                    narrative,
                    changeSummary,
                    submittedByUserId,
                    submittedAt,
                    createdAt
                ) VALUES (?,?,?,?,?,?,NOW(),NOW())'
            )->execute([
                uid('prv'),
                $reportId,
                $ver,
                $n,
                trim($_POST['changeSummary'] ?? ''),
                $u['id']
            ]);

            $pdo->prepare(
                "UPDATE student_milestones
                 SET status='SUBMITTED',
                     updatedAt=NOW()
                 WHERE id=?"
            )->execute([
                $m['id']
            ]);

            add_audit(
                $pdo,
                $u['id'],
                $role,
                'PROGRESS_REPORT_SUBMITTED',
                'ProgressReport',
                $reportId,
                null,
                'SUBMITTED',
                [
                    'milestone_id' => $m['id']
                ]
            );

            $sup = db_one(
                'SELECT supervisorUserId
                 FROM supervisor_assignments
                 WHERE studentId=?
                   AND isPrimary=1
                   AND effectiveTo IS NULL
                 ORDER BY assignedAt DESC
                 LIMIT 1',
                [$st['id']]
            );

            if ($sup) {
                notify_user(
                    $pdo,
                    $sup['supervisorUserId'],
                    $st['id'],
                    'PROGRESS_REPORT_SUBMITTED',
                    'Progress report submitted',
                    'A milestone report is ready for review.',
                    '/dashboard/supervisor/progress'
                );
            }

            $pdo->commit();

            flash('success', 'Progress report submitted.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        redirect('/dashboard/student/progress');
    }

    if ($action === 'progress_decision' && $role === 'SUPERVISOR') {
        $rid = $_POST['id'] ?? '';

        if (!$rid) {
            throw new RuntimeException('Progress report is required.');
        }

        $r = db_one(
            'SELECT pr.*,m.studentId
             FROM progress_reports pr
             JOIN student_milestones m ON m.id=pr.milestoneId
             WHERE pr.id=?',
            [$rid]
        );

        if (!$r) {
            throw new RuntimeException('Progress report not found.');
        }

        $allowed = db_one(
            'SELECT 1
             FROM supervisor_assignments sa
             WHERE sa.studentId=?
               AND sa.supervisorUserId=?
               AND sa.isPrimary=1
               AND sa.effectiveTo IS NULL',
            [
                $r['studentId'],
                $u['id']
            ]
        );

        if (!$allowed) {
            throw new RuntimeException('Not authorized.');
        }

        $decision = $_POST['decision'] ?? '';

        if (!in_array($decision, ['APPROVED', 'RETURNED'], true)) {
            throw new RuntimeException('Invalid decision.');
        }

        $pdo->beginTransaction();

        try {
            $pdo->prepare(
                'UPDATE progress_reports
                 SET status=?,
                     returnedAt=?,
                     returnedByUserId=?,
                     returnReason=?,
                     approvedAt=?,
                     approvedByUserId=?,
                     updatedAt=NOW()
                 WHERE id=?'
            )->execute([
                $decision === 'RETURNED' ? 'RETURNED' : 'APPROVED',
                $decision === 'RETURNED' ? now() : null,
                $decision === 'RETURNED' ? $u['id'] : null,
                $decision === 'RETURNED'
                    ? trim($_POST['reason'] ?? '')
                    : null,
                $decision === 'APPROVED' ? now() : null,
                $decision === 'APPROVED' ? $u['id'] : null,
                $rid
            ]);

            $pdo->prepare(
                'UPDATE student_milestones
                 SET status=?,
                     completedAt=?,
                     updatedAt=NOW()
                 WHERE id=?'
            )->execute([
                $decision === 'APPROVED'
                    ? 'APPROVED'
                    : 'RETURNED',
                $decision === 'APPROVED'
                    ? now()
                    : null,
                $r['milestoneId']
            ]);

            add_audit(
                $pdo,
                $u['id'],
                $role,
                'PROGRESS_DECISION',
                'ProgressReport',
                $rid,
                'SUBMITTED',
                $decision
            );

            $student = db_one(
                'SELECT userId FROM students WHERE id=?',
                [$r['studentId']]
            );

            if ($student) {
                notify_user(
                    $pdo,
                    $student['userId'],
                    $r['studentId'],
                    'PROGRESS_REPORT_SUBMITTED',
                    'Progress report ' . $decision,
                    strtolower($decision) === 'approved'
                        ? 'Your milestone was approved.'
                        : 'Your milestone report was returned.',
                    '/dashboard/student/progress'
                );
            }

            $pdo->commit();

            flash('success', 'Progress decision recorded.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        redirect('/dashboard/supervisor/progress');
    }

    if ($action === 'ethics_student' && $role === 'STUDENT') {
        $st = db_one(
            'SELECT * FROM students WHERE userId=?',
            [$u['id']]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $id = uid('eth');

        $app = ($_POST['applicability'] ?? '') === 'NOT_REQUIRED'
            ? 'NOT_REQUIRED'
            : 'REQUIRED';

        $existing = db_one(
            'SELECT id
             FROM ethics_approvals
             WHERE studentId=?
               AND isArchived=0',
            [$st['id']]
        );

        if ($existing) {
            $pdo->prepare(
                'UPDATE ethics_approvals
                 SET applicability=?,
                     status=\'PENDING\',
                     workflowStage=\'SUPERVISOR_RECOMMENDATION\',
                     studentDeclaredAt=NOW(),
                     revisionNumber=revisionNumber+1,
                     updatedAt=NOW()
                 WHERE id=?'
            )->execute([
                $app,
                $existing['id']
            ]);

            $id = $existing['id'];
        } else {
            $pdo->prepare(
                'INSERT INTO ethics_approvals (
                    id,
                    studentId,
                    title,
                    summary,
                    applicability,
                    status,
                    workflowStage,
                    revisionNumber,
                    studentDeclaredAt,
                    isArchived,
                    createdAt,
                    updatedAt
                ) VALUES (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    \'PENDING\',
                    \'SUPERVISOR_RECOMMENDATION\',
                    1,
                    NOW(),
                    0,
                    NOW(),
                    NOW()
                )'
            )->execute([
                $id,
                $st['id'],
                'Ethics assessment',
                trim($_POST['summary'] ?? ''),
                $app
            ]);
        }

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'ETHICS_DECLARATION',
            'EthicsApproval',
            $id,
            null,
            $app
        );

        flash('success', 'Ethics declaration submitted.');
        redirect('/dashboard/student/ethics');
    }

    if ($action === 'ethics_supervisor' && $role === 'SUPERVISOR') {
        $id = $_POST['id'] ?? '';

        if (!$id) {
            throw new RuntimeException('Ethics record is required.');
        }

        $eth = db_one(
            'SELECT ea.*,s.id studentId
             FROM ethics_approvals ea
             JOIN students s ON s.id=ea.studentId
             WHERE ea.id=?',
            [$id]
        );

        if (!$eth) {
            throw new RuntimeException('Ethics record not found.');
        }

        $ok = db_one(
            'SELECT 1
             FROM supervisor_assignments
             WHERE studentId=?
               AND supervisorUserId=?
               AND isPrimary=1
               AND effectiveTo IS NULL',
            [
                $eth['studentId'],
                $u['id']
            ]
        );

        if (!$ok) {
            throw new RuntimeException('Not authorized.');
        }

        $dec = $_POST['decision'] ?? '';

        if (!in_array($dec, ['RETURN', 'RECOMMEND'], true)) {
            throw new RuntimeException('Invalid ethics decision.');
        }

        $stage = $dec === 'RETURN'
            ? 'STUDENT_DECLARATION'
            : 'COORDINATOR_RECORD';

        $pdo->prepare(
            'UPDATE ethics_approvals
             SET workflowStage=?,
                 supervisorRecommendedAt=NOW(),
                 notes=?,
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $stage,
            trim($_POST['notes'] ?? ''),
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'ETHICS_SUPERVISOR_RECOMMENDATION',
            'EthicsApproval',
            $id,
            null,
            $dec
        );

        flash('success', 'Ethics recommendation recorded.');
        redirect('/dashboard/supervisor/ethics');
    }

    if ($action === 'ethics_admin_record' && $role === 'ADMINISTRATOR') {
        $id = $_POST['id'] ?? '';
        $status = $_POST['status'] ?? '';

        if (!$id) {
            throw new RuntimeException('Ethics record is required.');
        }

        $allowed = [
            'APPROVED',
            'EXEMPT',
            'REJECTED'
        ];

        if (!in_array($status, $allowed, true)) {
            throw new RuntimeException('Invalid status.');
        }

        $eth = db_one(
            'SELECT * FROM ethics_approvals WHERE id=?',
            [$id]
        );

        if (!$eth) {
            throw new RuntimeException('Ethics record not found.');
        }

        $pdo->prepare(
            'UPDATE ethics_approvals
             SET coordinatorProposedStatus=?,
                 coordinatorRecordedAt=NOW(),
                 statusRecordedBy=?,
                 statusRecordedAt=NOW(),
                 workflowStage=\'HOD_CONFIRMATION\',
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $status,
            $u['id'],
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'ETHICS_COORDINATOR_RECORD',
            'EthicsApproval',
            $id,
            null,
            $status
        );

        flash('success', 'Ethics status sent to HOD.');
        redirect('/dashboard/admin/ethics');
    }

    if ($action === 'ethics_hod' && $role === 'HOD') {
        $id = $_POST['id'] ?? '';
        $decision = $_POST['decision'] ?? '';

        if (!$id) {
            throw new RuntimeException('Ethics record is required.');
        }

        if (!in_array($decision, ['CONFIRM', 'REJECT'], true)) {
            throw new RuntimeException('Invalid ethics decision.');
        }

        $eth = db_one(
            'SELECT * FROM ethics_approvals WHERE id=?',
            [$id]
        );

        if (!$eth) {
            throw new RuntimeException('Ethics record not found.');
        }

        $status = $decision === 'CONFIRM'
            ? ($eth['coordinatorProposedStatus'] ?: 'APPROVED')
            : 'REJECTED';

        $pdo->prepare(
            'UPDATE ethics_approvals
             SET status=?,
                 workflowStage=\'COMPLETED\',
                 hodConfirmedAt=NOW(),
                 statusRecordedBy=?,
                 statusRecordedAt=NOW(),
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $status,
            $u['id'],
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'ETHICS_HOD_CONFIRMATION',
            'EthicsApproval',
            $id,
            $eth['status'],
            $status
        );

        flash('success', 'HOD ethics confirmation recorded.');
        redirect('/dashboard/hod/ethics');
    }

    if ($action === 'readiness_request' && $role === 'STUDENT') {
        $st = db_one(
            'SELECT * FROM students WHERE userId=?',
            [$u['id']]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $id = uid('ready');

        $pdo->prepare(
            'INSERT INTO thesis_readiness_certifications (
                id,
                studentId,
                decision,
                studentMessage,
                createdAt,
                updatedAt
            )
            VALUES (
                ?,
                ?,
                \'REQUESTED\',
                ?,
                NOW(),
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                decision=\'REQUESTED\',
                studentMessage=VALUES(studentMessage),
                updatedAt=NOW()'
        )->execute([
            $id,
            $st['id'],
            trim($_POST['message'] ?? '')
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'THESIS_READINESS_REQUESTED',
            'Student',
            $st['id'],
            null,
            'REQUESTED'
        );

        flash('success', 'Readiness request submitted.');
        redirect('/dashboard/student/thesis');
    }

    if ($action === 'readiness_supervisor' && $role === 'SUPERVISOR') {
        $id = $_POST['id'] ?? '';

        if (!$id) {
            throw new RuntimeException('Readiness record is required.');
        }

        $r = db_one(
            'SELECT tr.*,s.id studentId
             FROM thesis_readiness_certifications tr
             JOIN students s ON s.id=tr.studentId
             WHERE tr.id=?',
            [$id]
        );

        if (!$r) {
            throw new RuntimeException('Readiness request not found.');
        }

        $ok = db_one(
            'SELECT 1
             FROM supervisor_assignments
             WHERE studentId=?
               AND supervisorUserId=?
               AND isPrimary=1
               AND effectiveTo IS NULL',
            [
                $r['studentId'],
                $u['id']
            ]
        );

        if (!$ok) {
            throw new RuntimeException('Not authorized.');
        }

        $dec = $_POST['decision'] ?? '';

        if (!in_array($dec, ['CERTIFY', 'RETURN'], true)) {
            throw new RuntimeException('Invalid readiness decision.');
        }

        $new = $dec === 'CERTIFY'
            ? 'CERTIFIED'
            : 'RETURNED';

        $pdo->prepare(
            'UPDATE thesis_readiness_certifications
             SET decision=?,
                 certifiedByUserId=?,
                 certifiedAt=?,
                 supervisorNotes=?,
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $new,
            $u['id'],
            $new === 'CERTIFIED' ? now() : null,
            trim($_POST['notes'] ?? ''),
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'THESIS_READINESS_SUPERVISOR',
            'Readiness',
            $id,
            null,
            $new
        );

        flash('success', 'Readiness decision recorded.');
        redirect('/dashboard/supervisor/readiness');
    }

    if ($action === 'readiness_hod' && $role === 'HOD') {
        $id = $_POST['id'] ?? '';
        $decision = $_POST['decision'] ?? '';

        if (!$id) {
            throw new RuntimeException('Readiness record is required.');
        }

        if (!in_array($decision, ['APPROVE', 'RETURN'], true)) {
            throw new RuntimeException('Invalid readiness decision.');
        }

        $r = db_one(
            'SELECT * FROM thesis_readiness_certifications WHERE id=?',
            [$id]
        );

        if (!$r) {
            throw new RuntimeException('Readiness request not found.');
        }

        $new = $decision === 'APPROVE'
            ? 'HOD_APPROVED'
            : 'RETURNED';

        $pdo->prepare(
            'UPDATE thesis_readiness_certifications
             SET decision=?,
                 hodApprovedByUserId=?,
                 hodApprovedAt=?,
                 hodNotes=?,
                 decidedAt=?,
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $new,
            $u['id'],
            $new === 'HOD_APPROVED' ? now() : null,
            trim($_POST['notes'] ?? ''),
            now(),
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'THESIS_READINESS_HOD',
            'Readiness',
            $id,
            $r['decision'],
            $new
        );

        flash('success', 'HOD readiness decision recorded.');
        redirect('/dashboard/hod/readiness');
    }

    if ($action === 'thesis_submit' && $role === 'STUDENT') {
        $st = db_one(
            'SELECT * FROM students WHERE userId=?',
            [$u['id']]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $ready = db_one(
            "SELECT *
             FROM thesis_readiness_certifications
             WHERE studentId=?
               AND decision='HOD_APPROVED'",
            [$st['id']]
        );

        if (!$ready) {
            throw new RuntimeException('HOD must approve thesis readiness first.');
        }

        $title = trim($_POST['title'] ?? '');
        $abstract = trim($_POST['abstract'] ?? '');

        if (!$title || !$abstract) {
            throw new RuntimeException('Thesis title and abstract are required.');
        }

        $th = db_one(
            'SELECT *
             FROM theses
             WHERE studentId=?
               AND isArchived=0
             ORDER BY createdAt DESC
             LIMIT 1',
            [$st['id']]
        );

        $pdo->beginTransaction();

        try {
            if (!$th) {
                $tid = uid('thesis');

                $pdo->prepare(
                    'INSERT INTO theses (
                        id,
                        studentId,
                        title,
                        abstract,
                        status,
                        isArchived,
                        createdAt,
                        updatedAt
                    ) VALUES (
                        ?,
                        ?,
                        ?,
                        ?,
                        \'UNDER_EXAMINATION\',
                        0,
                        NOW(),
                        NOW()
                    )'
                )->execute([
                    $tid,
                    $st['id'],
                    $title,
                    $abstract
                ]);
            } else {
                $tid = $th['id'];

                $pdo->prepare(
                    "UPDATE theses
                     SET title=?,
                         abstract=?,
                         status='UNDER_EXAMINATION',
                         updatedAt=NOW()
                     WHERE id=?"
                )->execute([
                    $title,
                    $abstract,
                    $tid
                ]);
            }

            $versionRow = db_one(
                'SELECT COALESCE(MAX(versionNumber),0)+1 n
                 FROM thesis_versions
                 WHERE thesisId=?',
                [$tid]
            );

            $ver = (int) ($versionRow['n'] ?? 1);
            $tv = uid('tv');

            $manifest = hash(
                'sha256',
                $tid . '|' . $ver . '|' . microtime(true)
            );

            $pdo->prepare(
                'INSERT INTO thesis_versions (
                    id,
                    thesisId,
                    versionNumber,
                    isCurrent,
                    manifestHash,
                    submittedByUserId,
                    submittedAt,
                    createdAt,
                    updatedAt
                ) VALUES (?,?,?,?,?,?,NOW(),NOW(),NOW())'
            )->execute([
                $tv,
                $tid,
                $ver,
                1,
                $manifest,
                $u['id']
            ]);

            $pdo->prepare(
                'UPDATE thesis_versions
                 SET isCurrent=0
                 WHERE thesisId=?
                   AND id<>?'
            )->execute([
                $tid,
                $tv
            ]);

            add_audit(
                $pdo,
                $u['id'],
                $role,
                'THESIS_SUBMITTED',
                'Thesis',
                $tid,
                null,
                'UNDER_EXAMINATION',
                [
                    'version_id' => $tv
                ]
            );

            $pdo->commit();

            flash('success', 'Thesis version submitted.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        redirect('/dashboard/student/thesis');
    }

    if ($action === 'assign_examiner' && $role === 'ADMINISTRATOR') {
        $thesisId = $_POST['thesisId'] ?? '';
        $thesisVersionId = $_POST['thesisVersionId'] ?? '';
        $examinerId = $_POST['examinerId'] ?? '';

        if (!$thesisId || !$thesisVersionId || !$examinerId) {
            throw new RuntimeException('Thesis, thesis version and examiner are required.');
        }

        $th = db_one(
            'SELECT * FROM theses WHERE id=?',
            [$thesisId]
        );

        $ver = db_one(
            'SELECT *
             FROM thesis_versions
             WHERE id=?
               AND thesisId=?',
            [
                $thesisVersionId,
                $thesisId
            ]
        );

        $ex = db_one(
            'SELECT e.*
             FROM examiners e
             WHERE e.id=?',
            [$examinerId]
        );

        if (!$th || !$ver || !$ex) {
            throw new RuntimeException('Invalid examiner assignment.');
        }

        $id = uid('tea');

        $pdo->prepare(
            'INSERT INTO thesis_examiner_assignments (
                id,
                thesisId,
                thesisVersionId,
                studentId,
                examinerId,
                examinerUserId,
                assignedAt,
                assignedBy,
                status,
                evidenceManifestHash,
                createdAt,
                updatedAt
            )
            VALUES (
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                NOW(),
                ?,
                \'PENDING\',
                ?,
                NOW(),
                NOW()
            )'
        )->execute([
            $id,
            $th['id'],
            $ver['id'],
            $th['studentId'],
            $ex['id'],
            $ex['userId'],
            $u['id'],
            $ver['manifestHash']
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'THESIS_EXAMINER_ASSIGNED',
            'Thesis',
            $th['id'],
            null,
            'PENDING',
            [
                'assignment_id' => $id
            ]
        );

        notify_user(
            $pdo,
            $ex['userId'],
            $th['studentId'],
            'EXAMINER_REVIEW_ASSIGNED',
            'Thesis assigned',
            'You have been assigned a thesis for examination.',
            '/dashboard/examiner/theses'
        );

        flash('success', 'Examiner assignment proposed.');
        redirect('/dashboard/admin/examiners');
    }

    if ($action === 'examiner_assignment_decision' && $role === 'HOD') {
        $id = $_POST['id'] ?? '';
        $dec = $_POST['decision'] ?? '';

        if (!$id) {
            throw new RuntimeException('Examiner assignment is required.');
        }

        if (!in_array($dec, ['CONFIRM', 'DECLINE'], true)) {
            throw new RuntimeException('Invalid examiner assignment decision.');
        }

        $a = db_one(
            'SELECT *
             FROM thesis_examiner_assignments
             WHERE id=?',
            [$id]
        );

        if (!$a) {
            throw new RuntimeException('Examiner assignment not found.');
        }

        $status = $dec === 'CONFIRM'
            ? 'ACCEPTED'
            : 'DECLINED';

        $pdo->prepare(
            'UPDATE thesis_examiner_assignments
             SET status=?,
                 confirmedByHodUserId=?,
                 confirmedAt=NOW(),
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            $status,
            $u['id'],
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'EXAMINER_ASSIGNMENT_HOD',
            'ThesisExaminerAssignment',
            $id,
            $a['status'],
            $status
        );

        flash('success', 'Examiner assignment decision recorded.');
        redirect('/dashboard/hod/examinations');
    }

    if ($action === 'examiner_report' && $role === 'EXAMINER') {
        $id = $_POST['assignmentId'] ?? '';

        if (!$id) {
            throw new RuntimeException('Examiner assignment is required.');
        }

        $a = db_one(
            'SELECT *
             FROM thesis_examiner_assignments
             WHERE id=?
               AND examinerUserId=?
               AND status=\'ACCEPTED\'',
            [
                $id,
                $u['id']
            ]
        );

        if (!$a) {
            throw new RuntimeException('Assignment unavailable.');
        }

        $rec = $_POST['recommendation'] ?? '';

        $allowed = [
            'PASS',
            'MINOR_CORRECTIONS',
            'MAJOR_CORRECTIONS',
            'RESUBMIT',
            'FAIL'
        ];

        if (!in_array($rec, $allowed, true)) {
            throw new RuntimeException('Invalid recommendation.');
        }

        $rid = uid('ter');

        $pdo->prepare(
            'INSERT INTO thesis_examiner_reports (
                id,
                assignmentId,
                authorUserId,
                recommendation,
                reportText,
                submittedAt
            )
            VALUES (?,?,?,?,?,NOW())
            ON DUPLICATE KEY UPDATE
                recommendation=VALUES(recommendation),
                reportText=VALUES(reportText),
                submittedAt=NOW()'
        )->execute([
            $rid,
            $id,
            $u['id'],
            $rec,
            trim($_POST['reportText'] ?? '')
        ]);

        $pdo->prepare(
            'UPDATE thesis_examiner_assignments
             SET submittedAt=NOW(),
                 reviewText=?,
                 updatedAt=NOW()
             WHERE id=?'
        )->execute([
            trim($_POST['reportText'] ?? ''),
            $id
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'EXAMINER_REPORT_SUBMITTED',
            'ThesisExaminerAssignment',
            $id,
            null,
            $rec
        );

        flash('success', 'Examiner report submitted.');
        redirect('/dashboard/examiner/theses');
    }

    if ($action === 'completion_admin' && $role === 'ADMINISTRATOR') {
        $studentId = $_POST['studentId'] ?? '';

        if (!$studentId) {
            throw new RuntimeException('Student is required.');
        }

        $st = db_one(
            'SELECT * FROM students WHERE id=?',
            [$studentId]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $pc = db_one(
            'SELECT *
             FROM programme_completions
             WHERE studentId=?',
            [$st['id']]
        );

        if (!$pc || $pc['status'] !== 'HOD_APPROVED') {
            throw new RuntimeException('HOD approval required.');
        }

        $pdo->beginTransaction();

        try {
            $pdo->prepare(
                "UPDATE programme_completions
                 SET status='COMPLETED',
                     recordedByAdminUserId=?,
                     adminRecordedAt=NOW(),
                     completedAt=NOW(),
                     updatedAt=NOW()
                 WHERE id=?"
            )->execute([
                $u['id'],
                $pc['id']
            ]);

            $pdo->prepare(
                "UPDATE students
                 SET academicStatus='COMPLETED',
                     updatedAt=NOW()
                 WHERE id=?"
            )->execute([
                $st['id']
            ]);

            $pdo->prepare(
                "UPDATE registrations
                 SET status='COMPLETED',
                     completedAt=NOW(),
                     updatedAt=NOW()
                 WHERE studentId=?"
            )->execute([
                $st['id']
            ]);

            $th = db_one(
                'SELECT thesisId
                 FROM programme_completions
                 WHERE id=?',
                [$pc['id']]
            );

            if ($th) {
                $pdo->prepare(
                    "UPDATE theses
                     SET status='COMPLETED',
                         updatedAt=NOW()
                     WHERE id=?"
                )->execute([
                    $th['thesisId']
                ]);
            }

            add_audit(
                $pdo,
                $u['id'],
                $role,
                'COMPLETION_EXECUTED',
                'ProgrammeCompletion',
                $pc['id'],
                'HOD_APPROVED',
                'COMPLETED'
            );

            $pdo->commit();

            flash('success', 'Programme completion executed.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        redirect('/dashboard/admin/completions');
    }

    if ($action === 'graduation' && $role === 'ADMINISTRATOR') {
        $sid = $_POST['studentId'] ?? '';

        if (!$sid) {
            throw new RuntimeException('Student is required.');
        }

        $st = db_one(
            'SELECT * FROM students WHERE id=?',
            [$sid]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $id = uid('grad');

        $pdo->prepare(
            "INSERT INTO graduation_records (
                id,
                studentId,
                status,
                graduationDate,
                confirmationReference,
                recordedByUserId,
                notes,
                createdAt,
                updatedAt
            )
            VALUES (
                ?,
                ?,
                'GRADUATED',
                ?,
                ?,
                ?,
                ?,
                NOW(),
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                status='GRADUATED',
                graduationDate=VALUES(graduationDate),
                confirmationReference=VALUES(confirmationReference),
                recordedByUserId=VALUES(recordedByUserId),
                notes=VALUES(notes),
                updatedAt=NOW()"
        )->execute([
            $id,
            $sid,
            $_POST['graduationDate'] ?? null,
            trim($_POST['reference'] ?? ''),
            $u['id'],
            trim($_POST['notes'] ?? '')
        ]);

        $pdo->prepare(
            "UPDATE students
             SET academicStatus='GRADUATED',
                 updatedAt=NOW()
             WHERE id=?"
        )->execute([
            $sid
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'GRADUATION_RECORDED',
            'Student',
            $sid,
            'COMPLETED',
            'GRADUATED'
        );

        flash('success', 'Graduation recorded.');
        redirect('/dashboard/admin/completions');
    }

    if ($action === 'archive' && $role === 'ADMINISTRATOR') {
        $sid = $_POST['studentId'] ?? '';

        if (!$sid) {
            throw new RuntimeException('Student is required.');
        }

        $st = db_one(
            'SELECT * FROM students WHERE id=?',
            [$sid]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $id = uid('arch');

        $pdo->prepare(
            "INSERT INTO student_archive_records (
                id,
                studentId,
                status,
                archivedAt,
                archivedByUserId,
                reason,
                createdAt,
                updatedAt
            )
            VALUES (
                ?,
                ?,
                'ARCHIVED',
                NOW(),
                ?,
                ?,
                NOW(),
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                status='ARCHIVED',
                archivedAt=NOW(),
                archivedByUserId=VALUES(archivedByUserId),
                reason=VALUES(reason),
                updatedAt=NOW()"
        )->execute([
            $id,
            $sid,
            $u['id'],
            trim($_POST['reason'] ?? '')
        ]);

        $pdo->prepare(
            "UPDATE students
             SET academicStatus='ARCHIVED',
                 isArchived=1,
                 updatedAt=NOW()
             WHERE id=?"
        )->execute([
            $sid
        ]);

        $pdo->prepare(
            "UPDATE registrations
             SET status='ARCHIVED',
                 archivedAt=NOW(),
                 updatedAt=NOW()
             WHERE studentId=?"
        )->execute([
            $sid
        ]);

        add_audit(
            $pdo,
            $u['id'],
            $role,
            'RECORD_ARCHIVED',
            'Student',
            $sid,
            'GRADUATED',
            'ARCHIVED'
        );

        flash('success', 'Student record archived.');
        redirect('/dashboard/admin/completions');
    }

    if ($action === 'create_user' && $role === 'ADMINISTRATOR') {
        $newUserId = uid('usr');
        $email = trim($_POST['email'] ?? '');
        $role2 = $_POST['role'] ?? '';
        $displayName = trim($_POST['displayName'] ?? '');

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !$displayName ||
            !in_array(
                $role2,
                [
                    'STUDENT',
                    'SUPERVISOR',
                    'EXAMINER',
                    'ADMINISTRATOR',
                    'HOD'
                ],
                true
            )
        ) {
            throw new RuntimeException('Invalid user data.');
        }

        $existing = db_one(
            'SELECT id FROM users WHERE email=?',
            [$email]
        );

        if ($existing) {
            throw new RuntimeException('A user with this email already exists.');
        }

        $pdo->prepare(
            'INSERT INTO users (
                id,
                email,
                displayName,
                role,
                isActive,
                password_hash,
                createdAt,
                updatedAt
            )
            VALUES (
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                NOW(),
                NOW()
            )'
        )->execute([
            $newUserId,
            $email,
            $displayName,
            $role2,
            1,
            password_hash('password', PASSWORD_DEFAULT)
        ]);

        flash(
            'success',
            'User created with password: password'
        );

        redirect('/dashboard/admin/users');
    }

    if ($action === 'admin_create_semester' && $role === 'ADMINISTRATOR') {
        $name = trim($_POST['name'] ?? '');
        $year = trim($_POST['academicYear'] ?? '');
        $term = $_POST['term'] ?? 'FALL';
        $start = $_POST['startDate'] ?? '';
        $end = $_POST['endDate'] ?? '';

        if (
            !$name ||
            !$year ||
            !in_array($term, ['FALL', 'SPRING', 'SUMMER'], true) ||
            !$start ||
            !$end
        ) {
            throw new RuntimeException('Complete semester details.');
        }

        if ($start > $end) {
            throw new RuntimeException('Semester end date must be after start date.');
        }

        $pdo->beginTransaction();

        try {
            if (!empty($_POST['isCurrent'])) {
                $pdo->exec(
                    'UPDATE academic_semesters SET isCurrent=0'
                );
            }

            $pdo->prepare(
                'INSERT INTO academic_semesters (
                    id,
                    name,
                    academicYear,
                    term,
                    startDate,
                    endDate,
                    isCurrent,
                    createdAt,
                    updatedAt
                ) VALUES (?,?,?,?,?,?,?,NOW(),NOW())'
            )->execute([
                uid('sem'),
                $name,
                $year,
                $term,
                $start,
                $end,
                !empty($_POST['isCurrent']) ? 1 : 0
            ]);

            $pdo->commit();

            flash('success', 'Semester created.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        redirect('/dashboard/admin/academic');
    }

    if ($action === 'admin_create_course' && $role === 'ADMINISTRATOR') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $title = trim($_POST['title'] ?? '');
        $credits = (float) ($_POST['creditHours'] ?? 0);
        $type = $_POST['courseType'] ?? 'CORE';

        if (
            !$code ||
            !$title ||
            $credits <= 0 ||
            !in_array($type, ['CORE', 'ELECTIVE', 'RESEARCH'], true)
        ) {
            throw new RuntimeException('Invalid course data.');
        }

        $pdo->prepare(
            'INSERT INTO courses (
                id,
                code,
                title,
                creditHours,
                courseType,
                isActive,
                createdAt,
                updatedAt
            ) VALUES (?,?,?,?,?,1,NOW(),NOW())'
        )->execute([
            uid('crs'),
            $code,
            $title,
            $credits,
            $type
        ]);

        flash('success', 'Course created.');
        redirect('/dashboard/admin/academic');
    }

    if ($action === 'admin_add_programme_course' && $role === 'ADMINISTRATOR') {
        $program = $_POST['programType'] ?? '';
        $course = $_POST['courseId'] ?? '';
        $type = $_POST['courseType'] ?? 'CORE';
        $sem = (int) ($_POST['recommendedSemester'] ?? 1);

        if (
            !in_array($program, ['MPHIL', 'PHD'], true) ||
            !in_array($type, ['CORE', 'ELECTIVE', 'RESEARCH'], true) ||
            $sem < 1 ||
            !db_one(
                'SELECT id
                 FROM courses
                 WHERE id=?
                   AND isActive=1',
                [$course]
            )
        ) {
            throw new RuntimeException('Invalid programme/course.');
        }

        $pdo->prepare(
            'INSERT INTO programme_courses (
                id,
                programType,
                courseId,
                courseType,
                recommendedSemester,
                isRequired,
                createdAt
            )
            VALUES (?,?,?,?,?,?,NOW())
            ON DUPLICATE KEY UPDATE
                courseType=VALUES(courseType),
                recommendedSemester=VALUES(recommendedSemester),
                isRequired=VALUES(isRequired)'
        )->execute([
            uid('pc'),
            $program,
            $course,
            $type,
            $sem,
            !empty($_POST['isRequired']) ? 1 : 0
        ]);

        flash('success', 'Course added to programme curriculum.');
        redirect('/dashboard/admin/academic');
    }

    if ($action === 'admin_create_admission_test' && $role === 'ADMINISTRATOR') {
        $title = trim($_POST['title'] ?? '');
        $date = $_POST['testDate'] ?? '';
        $max = (float) ($_POST['maxMarks'] ?? 100);
        $seats = (int) ($_POST['seatCount'] ?? 0);
        $program = $_POST['programType'] ?? '';

        if (
            !$title ||
            !$date ||
            $max <= 0 ||
            $seats < 1 ||
            !in_array($program, ['MPHIL', 'PHD'], true)
        ) {
            throw new RuntimeException('Invalid admission test.');
        }

        $pdo->prepare(
            'INSERT INTO admission_tests (
                id,
                title,
                testDate,
                maxMarks,
                seatCount,
                programType,
                status,
                createdByUserId,
                createdAt
            )
            VALUES (?,?,?,?,?,?,\'OPEN\',?,NOW())'
        )->execute([
            uid('test'),
            $title,
            $date,
            $max,
            $seats,
            $program,
            $u['id']
        ]);

        flash('success', 'Admission test created.');
        redirect('/dashboard/admin/academic');
    }

    if ($action === 'admin_record_test_mark' && $role === 'ADMINISTRATOR') {
        $testId = $_POST['testId'] ?? '';
        $applicationId = $_POST['applicationId'] ?? '';
        $marks = (float) ($_POST['obtainedMarks'] ?? -1);

        if (!$testId || !$applicationId) {
            throw new RuntimeException('Test and application are required.');
        }

        $test = db_one(
            'SELECT * FROM admission_tests WHERE id=?',
            [$testId]
        );

        $app = db_one(
            'SELECT * FROM applications WHERE id=?',
            [$applicationId]
        );

        if (
            !$test ||
            !$app ||
            $app['programType'] !== $test['programType'] ||
            $marks < 0 ||
            $marks > (float) $test['maxMarks']
        ) {
            throw new RuntimeException('Invalid test mark or programme mismatch.');
        }

        $pdo->prepare(
            'INSERT INTO admission_test_marks (
                id,
                testId,
                applicationId,
                obtainedMarks,
                recordedByUserId,
                recordedAt
            )
            VALUES (?,?,?,?,?,NOW())
            ON DUPLICATE KEY UPDATE
                obtainedMarks=VALUES(obtainedMarks),
                recordedByUserId=VALUES(recordedByUserId),
                recordedAt=NOW()'
        )->execute([
            uid('mark'),
            $test['id'],
            $app['id'],
            $marks,
            $u['id']
        ]);

        flash('success', 'Admission test mark saved.');
        redirect('/dashboard/admin/academic');
    }

    if ($action === 'admin_calculate_merit' && $role === 'ADMINISTRATOR') {
        $testId = $_POST['testId'] ?? '';

        if (!$testId) {
            throw new RuntimeException('Admission test is required.');
        }

        $test = db_one(
            'SELECT * FROM admission_tests WHERE id=?',
            [$testId]
        );

        if (!$test) {
            throw new RuntimeException('Admission test not found.');
        }

        if ((float) $test['maxMarks'] <= 0) {
            throw new RuntimeException('Admission test maximum marks must be greater than zero.');
        }

        $marks = db_all(
            'SELECT *
             FROM admission_test_marks
             WHERE testId=?
             ORDER BY obtainedMarks DESC,recordedAt ASC',
            [$test['id']]
        );

        $rank = 0;

        $pdo->beginTransaction();

        try {
            foreach ($marks as $m) {
                $rank++;

                $score = round(
                    (
                        (float) $m['obtainedMarks'] /
                        (float) $test['maxMarks']
                    ) * 100,
                    2
                );

                $decision = $rank <= (int) $test['seatCount']
                    ? 'SELECTED'
                    : 'WAITLISTED';

                $pdo->prepare(
                    'INSERT INTO merit_lists (
                        id,
                        testId,
                        applicationId,
                        score,
                        rankNo,
                        decision,
                        calculatedAt
                    )
                    VALUES (?,?,?,?,?,?,NOW())
                    ON DUPLICATE KEY UPDATE
                        score=VALUES(score),
                        rankNo=VALUES(rankNo),
                        decision=VALUES(decision),
                        calculatedAt=NOW()'
                )->execute([
                    uid('merit'),
                    $test['id'],
                    $m['applicationId'],
                    $score,
                    $rank,
                    $decision
                ]);
            }

            $pdo->commit();

            flash(
                'success',
                'Merit list calculated using ' .
                $test['seatCount'] .
                ' available seats.'
            );
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        redirect('/dashboard/admin/academic');
    }

    if ($action === 'student_register_course' && $role === 'STUDENT') {
        $st = db_one(
            'SELECT * FROM students WHERE userId=?',
            [$u['id']]
        );

        if (!$st) {
            throw new RuntimeException('Student record not found.');
        }

        $semesterId = $_POST['semesterId'] ?? '';
        $courseId = $_POST['courseId'] ?? '';

        if (!$semesterId || !$courseId) {
            throw new RuntimeException('Semester and course are required.');
        }

        $sem = db_one(
            'SELECT * FROM academic_semesters WHERE id=?',
            [$semesterId]
        );

        $pc = db_one(
            'SELECT pc.*,c.id courseId
             FROM programme_courses pc
             JOIN courses c ON c.id=pc.courseId
             WHERE pc.programType=?
               AND pc.courseId=?
               AND c.isActive=1',
            [
                $st['programType'],
                $courseId
            ]
        );

        if (!$sem || !$pc) {
            throw new RuntimeException('Course is not available for your programme.');
        }

        $pdo->prepare(
            'INSERT INTO course_registrations (
                id,
                studentId,
                semesterId,
                courseId,
                status,
                registeredAt,
                updatedAt
            )
            VALUES (
                ?,
                ?,
                ?,
                ?,
                \'REGISTERED\',
                NOW(),
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                status=\'REGISTERED\',
                updatedAt=NOW()'
        )->execute([
            uid('creg'),
            $st['id'],
            $sem['id'],
            $pc['courseId']
        ]);

        flash('success', 'Course registered successfully.');
        redirect('/dashboard/student/academics');
    }

    if ($action === 'admin_record_result' && $role === 'ADMINISTRATOR') {
        $registrationId = $_POST['registrationId'] ?? '';
        $marks = (float) ($_POST['marks'] ?? -1);

        if (!$registrationId) {
            throw new RuntimeException('Course registration is required.');
        }

        $reg = db_one(
            'SELECT cr.*,c.creditHours
             FROM course_registrations cr
             JOIN courses c ON c.id=cr.courseId
             WHERE cr.id=?',
            [$registrationId]
        );

        if (!$reg || $marks < 0 || $marks > 100) {
            throw new RuntimeException('Invalid result.');
        }

        if ($marks >= 85) {
            $grade = 'A';
            $gp = 4.00;
        } elseif ($marks >= 80) {
            $grade = 'A-';
            $gp = 3.70;
        } elseif ($marks >= 75) {
            $grade = 'B+';
            $gp = 3.30;
        } elseif ($marks >= 70) {
            $grade = 'B';
            $gp = 3.00;
        } elseif ($marks >= 65) {
            $grade = 'B-';
            $gp = 2.70;
        } elseif ($marks >= 60) {
            $grade = 'C+';
            $gp = 2.30;
        } elseif ($marks >= 55) {
            $grade = 'C';
            $gp = 2.00;
        } else {
            $grade = 'F';
            $gp = 0.00;
        }

        $pdo->prepare(
            'INSERT INTO course_results (
                id,
                registrationId,
                marks,
                grade,
                gradePoint,
                remarks,
                recordedByUserId,
                recordedAt,
                updatedAt
            )
            VALUES (?,?,?,?,?,?,?,NOW(),NOW())
            ON DUPLICATE KEY UPDATE
                marks=VALUES(marks),
                grade=VALUES(grade),
                gradePoint=VALUES(gradePoint),
                remarks=VALUES(remarks),
                recordedByUserId=VALUES(recordedByUserId),
                updatedAt=NOW()'
        )->execute([
            uid('result'),
            $reg['id'],
            $marks,
            $grade,
            $gp,
            trim($_POST['remarks'] ?? ''),
            $u['id']
        ]);

        flash(
            'success',
            'Result recorded: ' . $grade . ' (' . $gp . ').'
        );

        redirect('/dashboard/admin/academic');
    }

    if ($action === 'mark_read' && $u) {
        $notificationId = $_POST['id'] ?? '';

        if (!$notificationId) {
            throw new RuntimeException('Notification is required.');
        }

        db_exec(
            'UPDATE notifications
             SET isRead=1
             WHERE id=?
               AND recipientId=?',
            [
                $notificationId,
                $u['id']
            ]
        );

        $referer = $_SERVER['HTTP_REFERER'] ?? '';

        if ($referer !== '') {
            $path = parse_url($referer, PHP_URL_PATH);

            if (is_string($path) && $path !== '') {
                redirect($path);
            }
        }

        redirect(role_home($u['role']));
    }

    throw new RuntimeException('Unknown action.');
}