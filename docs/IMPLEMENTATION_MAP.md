# Implementation map

| Reference area | PHP implementation |
|---|---|
| Public intake | `/apply` |
| Authentication | `/login`, PHP session |
| Student dashboard | `/dashboard/student` |
| Supervisor dashboard | `/dashboard/supervisor` |
| Examiner dashboard | `/dashboard/examiner` |
| Administrator dashboard | `/dashboard/admin` |
| HOD dashboard | `/dashboard/hod` |
| Progress | milestone + progress report/version tables |
| Ethics | ethics approval + workflow decision tables |
| Thesis | thesis + version + readiness tables |
| Examination | examiner assignment + report tables |
| Viva | viva + recommendation tables |
| Corrections | correction order/submission/review/document tables |
| Completion | programme completion, graduation, archive |
| Operational controls | audit, notifications, outbox, maintenance tables |


## Academic module added
The PHP application now includes an academic layer for M.Phil. and Ph.D.:
- Academic semesters
- Courses/subjects and programme curriculum
- Student semester course registration
- Course results, grades, GPA and CGPA
- Admission tests, marks, seat-based merit ranking
- Admin academic management page
- Student academic record/transcript page

Migration: `sql/academic_module.sql`
Routes:
- `/dashboard/admin/academic`
- `/dashboard/student/academics`
