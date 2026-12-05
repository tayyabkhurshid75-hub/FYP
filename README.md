# PGLMS — Postgraduate Lifecycle Management System

A server-rendered **PHP 8.x + MySQL (PDO)** portal for managing **M.Phil.** and **Ph.D.** programmes from public application intake through coursework, research milestones, ethics approval, thesis examination, viva voce, post-viva corrections, graduation, and archival.

---

## Tech Stack

- **Backend:** Pure PHP 8.x (`declare(strict_types=1)`), procedural front-controller architecture (no Composer dependencies or external frameworks)
- **Database:** MySQL / MariaDB (`pglms_full`, `InnoDB`, `utf8mb4_unicode_ci`) via PDO prepared statements
- **Web Server / Routing:** Apache (`mod_rewrite`) via `.htaccess` routing all non-file requests to `index.php`
- **Frontend:** Server-rendered PHP views, custom CSS (`assets/css/app.css`), vanilla JS (`assets/js/app.js`)
- **Security:** Session auth (`PGLMS_SESSION`, `httponly`, `samesite=Lax`, `session_regenerate_id`), `password_hash`/`password_verify`, role-based route & action guards, CSRF tokens (`_csrf`), HTML escaping (`e()`)

---

## Installation & Setup (XAMPP / Local)

1. Place this project in `C:/xampp/htdocs/postgraduate-system` (or update `BASE_PATH` in `config/config.php` and `RewriteBase` in `.htaccess` to match your folder name).
2. Start **Apache** (with `mod_rewrite` enabled) and **MySQL** in XAMPP.
3. Create/import the database in **phpMyAdmin** or MySQL CLI in this order:
   - `sql/schema.sql` — creates `pglms_full` and core lifecycle tables
   - `sql/seed.sql` — inserts demo users, programme rules, and a sample Ph.D. lifecycle record
   - `sql/academic_module.sql` — adds academic tables (semesters, courses, curriculum, registrations, results, admission tests, merit lists) and Fall 2026 sample data
4. Verify database settings in `config/config.php`:
   - `DB_HOST`: `127.0.0.1`
   - `DB_NAME`: `pglms_full`
   - `DB_USER`: `root`
   - `DB_PASS`: `''`
5. Open `http://localhost/postgraduate-system/`.

### Demo Accounts (`sql/seed.sql`)

All seeded accounts use the password **`password`**:

| Role | Email | Dashboard Route |
|---|---|---|
| `ADMINISTRATOR` | `admin@pglms.local` | `/dashboard/admin` |
| `HOD` | `hod@pglms.local` | `/dashboard/hod` |
| `SUPERVISOR` | `supervisor@pglms.local` | `/dashboard/supervisor` |
| `EXAMINER` | `examiner@pglms.local` | `/dashboard/examiner` |
| `STUDENT` | `student@pglms.local` | `/dashboard/student` |

---

## Project Structure

```text
├── assets/
│   ├── css/app.css            # Design system and responsive styles
│   └── js/app.js              # Confirm prompts and double-submit prevention
├── config/
│   ├── config.php             # App constants, DB credentials, session config
│   └── database.php           # PDO connection singleton
├── controllers/
│   ├── ActionController.php   # All POST request handlers & state transitions
│   ├── RouterController.php   # GET routing & role-based dispatch
│   ├── AdminController.php    # Admin view dispatcher
│   ├── HodController.php      # HOD view dispatcher
│   ├── SupervisorController.php
│   ├── ExaminerController.php
│   ├── StudentController.php
│   └── DashboardController.php
├── docs/
│   └── IMPLEMENTATION_MAP.md
├── includes/
│   ├── auth.php               # Session helpers, login/logout, require_role()
│   ├── functions.php          # DB helpers, CSRF, audit, notifications, uploads, CSV
│   └── layout.php             # HTML shell, header/sidebar, footer, table_html()
├── sql/
│   ├── schema.sql
│   ├── seed.sql
│   └── academic_module.sql
├── uploads/                   # Uploaded file storage (git-ignored)
├── views/
│   ├── public/                # Home, login, apply, application-success
│   ├── shared/                # Role dashboard home, notifications
│   ├── admin/                 # Admin pages + CSV export
│   ├── hod/                   # HOD decision pages
│   ├── supervisor/            # Supervisor queues
│   ├── examiner/              # Examiner review pages
│   └── student/               # Student portal pages
├── .htaccess                  # Apache front-controller rewrite rules
├── index.php                  # Entry point (POST -> handle_post, GET -> handle_get)
└── maintenance.php            # CLI/web script for overdue milestones & upload expiry
```

---

## End-to-End Application Flows

```mermaid
flowchart TD
    A["Public Application (/apply)"] --> B["Admin Review & Proposal Reviewer Assignment"]
    B --> C["Supervisor Consent & Examiner Proposal Review"]
    C --> D["HOD Admission Decision"]
    D --> E["Admin Executes Admission (Student + Registration + 6-Month Milestones)"]
    E --> F["Academic Coursework (Course Registration, Grades, GPA/CGPA)"]
    E --> G["Supervisor Assignment & 6-Month Milestone Progress"]
    E --> H["Ethics Declaration -> Supervisor -> Admin -> HOD"]
    G --> I["Thesis Readiness (Student -> Supervisor -> HOD)"]
    H --> I
    I --> J["Versioned Thesis Submission -> Examiner Assignment (Admin + HOD)"]
    J --> K["Examiner Reports -> Viva Scheduling (Admin) -> Recommendations -> HOD Outcome"]
    K -->|PASS| M["Programme Completion (HOD -> Admin) -> Graduation -> Archive"]
    K -->|CORRECTIONS_REQUIRED| L["HOD Correction Order -> Student Resubmission -> Supervisor/Examiner/HOD"]
    L --> M
```

### 1. Request Lifecycle & Authentication Flow
- Every request enters `index.php`, verifies CSRF tokens on `POST` (`verify_csrf()`), resolves the route via `base_route()`, and runs `handle_post($route)` followed by `handle_get($route)`.
- `POST /login` validates credentials against `users` (`isActive = 1` + `password_verify()`), regenerates the PHP session ID, and redirects to the user's role home (`/dashboard/{student|supervisor|examiner|admin|hod}`).
- Every `/dashboard/{role}/*` GET route enforces `require_login()` and checks `$u['role'] === $requiredRole` (returning `403 Forbidden` otherwise). Every `POST` action in `ActionController.php` enforces both role and ownership checks.
- Administrators can create new accounts for any role from `/dashboard/admin/users` (`action=create_user`), defaulting new user passwords to `password`.

### 2. Public Intake & Admissions Flow
1. **Application Submission (`POST /apply`, `submit_application`):**
   - Applicant submits personal details, programme (`MPHIL` or `PHD`), study mode (`FULL_TIME` or `PART_TIME`), proposal title, abstract, and statement of purpose.
   - Inserts into `applications` (`status = 'SUBMITTED'`, `supervisorConsentStatus = 'PENDING'`, `departmentDecision = 'PENDING'`) and creates version 1 in `application_proposal_versions`.
   - Redirects to `/apply/success?ref=<application_id>`.
2. **Admin Review (`admin_start_review`):** Administrator moves an application to `UNDER_REVIEW`.
3. **Supervisor Consent (`supervisor_consent`):** Proposed supervisor records `CONSENTED`, `DECLINED`, or `WITHDRAWN`.
4. **Proposal Review (`assign_proposal_reviewer` -> `proposal_review`):**
   - Administrator assigns an active `EXAMINER` to a specific `application_proposal_versions` record and notifies them.
   - Examiner submits `APPROVED`, `REVISION_REQUIRED`, or `REJECTED` in `proposal_reviews` and marks the assignment `COMPLETED`.
5. **HOD Decision (`hod_application_decision`):** HOD records `APPROVED` (`status = 'ADMITTED'`), `REVISION_REQUIRED` (`status = 'UNDER_REVIEW'`), or `REJECTED` (`status = 'REJECTED'`).
6. **Admission Execution (`execute_admission`):**
   - For HOD-approved applications, Administrator executes admission in a DB transaction:
     - Creates/reuses `users` (`STUDENT` role, default password `password`) and `students` (`ACTIVE`)
     - Looks up `programme_rules` (e.g., M.Phil. FT: 24 months / 4 milestones; M.Phil. PT: 36 months / 6 milestones; Ph.D. FT: 36 months / 6 milestones; Ph.D. PT: 54 months / 9 milestones)
     - Inserts `registrations` and `admission_executions`
     - Pre-generates scheduled 6-month milestones in `student_milestones` (`status = 'SCHEDULED'`)
     - Sends a notification to the student.

### 3. Academic & Admissions Merit Flow (`/dashboard/admin/academic` & `/dashboard/student/academics`)
- **Semesters & Courses (Admin):**
  - `admin_create_semester`: Creates Fall/Spring/Summer semesters and optionally switches the active (`isCurrent = 1`) semester.
  - `admin_create_course`: Creates `CORE`, `ELECTIVE`, or `RESEARCH` courses with credit hours.
  - `admin_add_programme_course`: Maps courses to `MPHIL` or `PHD` curriculum with recommended semester and required/elective flag.
- **Admission Tests & Merit List (Admin):**
  - `admin_create_admission_test`: Configures programme admission test, max marks, and seat count.
  - `admin_record_test_mark`: Records applicant marks (`admission_test_marks`), enforcing programme match and mark bounds.
  - `admin_calculate_merit`: Ranks marks descending, computes percentage score, and assigns `SELECTED` (within `seatCount`) or `WAITLISTED` in `merit_lists`.
- **Course Registration & Grading (Student & Admin):**
  - `student_register_course`: Student registers for courses configured in their programme (`course_registrations`).
  - `admin_record_result`: Administrator enters marks (0–100); the system calculates letter grade and grade point (`A = 4.00` down to `F = 0.00`) in `course_results`.
  - Student academic record (`/dashboard/student/academics`) dynamically computes current semester **GPA** and cumulative **CGPA** weighted by credit hours.

### 4. Supervisor Assignment Flow (`/dashboard/admin/assignments`)
- `assign_supervisor`: Administrator assigns an active supervisor to a non-archived student as either primary (`isPrimary = 1`, enforcing at most one active primary supervisor per student) or co-supervisor, notifying both student and supervisor.

### 5. Milestone Progress Monitoring Flow (`/dashboard/student/progress` & `/dashboard/supervisor/progress`)
1. **Student Submission (`progress_submit`):** Student submits a narrative (and optional change summary) for a milestone; creates or increments `progress_reports` (`status = 'SUBMITTED'`), appends an immutable entry in `progress_report_versions`, updates `student_milestones.status = 'SUBMITTED'`, and notifies the primary supervisor.
2. **Supervisor Decision (`progress_decision`):** Primary supervisor reviews and marks the report & milestone as either `APPROVED` or `RETURNED` (with reason), notifying the student.
3. **Overdue Maintenance (`maintenance.php`):** Marks past-due milestones in `SCHEDULED`, `DUE`, or `RETURNED` as `OVERDUE` and expires stale `upload_sessions`.

### 6. Ethics Approval Workflow
1. **Student Declaration (`ethics_student`):** Student declares `REQUIRED` or `NOT_REQUIRED` with summary (`workflowStage = 'SUPERVISOR_RECOMMENDATION'`).
2. **Supervisor Recommendation (`ethics_supervisor`):** Primary supervisor either `RECOMMEND`s (advances to `COORDINATOR_RECORD`) or `RETURN`s to `STUDENT_DECLARATION`.
3. **Administrator Record (`ethics_admin_record`):** Administrator records proposed status (`APPROVED`, `EXEMPT`, or `REJECTED`) and advances to `HOD_CONFIRMATION`.
4. **HOD Confirmation (`ethics_hod`):** HOD `CONFIRM`s or `REJECT`s, setting the final `status` and `workflowStage = 'COMPLETED'`.

### 7. Thesis Readiness, Submission & Examination Flow
1. **Readiness Certification:**
   - Student submits `readiness_request` (`decision = 'REQUESTED'`).
   - Primary supervisor (`readiness_supervisor`) either `CERTIFY` (`CERTIFIED`) or `RETURN` (`RETURNED`).
   - HOD (`readiness_hod`) either `APPROVE` (`HOD_APPROVED`) or `RETURN` (`RETURNED`).
2. **Versioned Thesis Submission (`thesis_submit`):**
   - Blocked until `thesis_readiness_certifications.decision = 'HOD_APPROVED'`.
   - Creates/updates `theses` (`status = 'UNDER_EXAMINATION'`) and inserts a new `thesis_versions` row (`isCurrent = 1`) with a generated SHA-256 `manifestHash`.
3. **Examiner Assignment & Evaluation:**
   - Administrator (`assign_examiner`) proposes an examiner bound to a specific `thesisVersionId` and `manifestHash` (`status = 'PENDING'`), notifying the examiner.
   - HOD (`examiner_assignment_decision`) confirms (`ACCEPTED`) or declines (`DECLINED`) the assignment.
   - Accepted examiners (`examiner_report`) submit reports (`PASS`, `MINOR_CORRECTIONS`, `MAJOR_CORRECTIONS`, `RESUBMIT`, or `FAIL`) into `thesis_examiner_reports`.

### 8. Viva Voce & Post-Viva Corrections Flow
1. **Viva (`schedule_viva` -> `viva_recommendation` -> `viva_outcome`):**
   - Administrator schedules date and venue (`vivas`).
   - Accepted examiners submit `viva_recommendations`.
   - HOD records final `viva_outcome`: `PASS` sets thesis status to `COMPLETED`; `MINOR_CORRECTIONS`, `MAJOR_CORRECTIONS`, or `FAIL` sets thesis status to `CORRECTIONS_REQUIRED`.
2. **Corrections (`correction_order` -> `correction_submit` -> Reviews -> `correction_hod`):**
   - HOD issues a `correction_orders` record (`MINOR` or `MAJOR`, setting `requiresExaminerReview` for `MAJOR`).
   - Student submits `correction_submit`, creating a new `thesis_versions` revision and a `correction_submissions` record (`order status = 'SUBMITTED'`).
   - Primary supervisor (`correction_review`) certifies (`SUPERVISOR_CERTIFIED`) or returns (`RETURNED`).
   - Accepted examiner (`correction_examiner_review`) approves (`EXAMINER_APPROVED`) or returns (`RETURNED`).
   - HOD (`correction_hod`) gives final approval (`COMPLETION_APPROVED`, updating thesis to `CORRECTIONS_APPROVED`) or returns it (`RETURNED`).

### 9. Programme Completion, Graduation & Archival Flow
1. **HOD Completion Approval (`completion_hod`):** HOD approves academic completion against the student's current thesis and thesis version (`programme_completions.status = 'HOD_APPROVED'`).
2. **Admin Execution (`completion_admin`):** Administrator executes completion, setting `programme_completions`, `students.academicStatus`, `registrations.status`, and `theses.status` to `COMPLETED`.
3. **Graduation (`graduation`):** Administrator records graduation date and reference in `graduation_records` and updates `students.academicStatus = 'GRADUATED'`.
4. **Archive (`archive`):** Administrator creates `student_archive_records` and marks `students` (`isArchived = 1`, `academicStatus = 'ARCHIVED'`) and `registrations` (`ARCHIVED`).

### 10. Cross-Cutting Operational Controls
- **Audit Trail (`/dashboard/admin/audit`):** State-changing actions write to `lifecycle_audit_events` via `add_audit()`.
- **Notifications & Outbox (`/dashboard/*/notifications`, `/dashboard/admin/outbox`):** `notify_user()` writes both an in-app `notifications` record and a `PENDING` event in `outbox_messages`.
- **Reports & CSV Export (`/dashboard/admin/reports`, `/dashboard/admin/reports.csv`):** Student summary table and downloadable `pglms_students.csv` export.
