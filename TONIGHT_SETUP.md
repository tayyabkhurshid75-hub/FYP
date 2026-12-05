# PGLMS Tonight Update

This version keeps the existing M.Phil./Ph.D. research lifecycle and adds the missing academic layer.

## 1. Database
If your existing `pglms_full` database is already working:
- Open phpMyAdmin -> pglms_full -> Import
- Import `sql/academic_module.sql`
- Do NOT import the whole database again.

If rebuilding from scratch:
- Import `pglms_full_with_academics.sql`

## 2. Project
Replace your existing `postgraduate-system` folder with this updated project folder (keep a backup first).

## 3. New pages
Admin:
`http://localhost/postgraduate-system/dashboard/admin/academic`

Student:
`http://localhost/postgraduate-system/dashboard/student/academics`

## 4. Demo
Admin login:
admin@pglms.local / password

Student login:
student@pglms.local / password

The migration creates:
- Fall 2026 semester
- M.Phil./Ph.D. curriculum examples
- Admission test + 10 seats + Ali Raza test mark/merit
- Ali Raza course registrations
- Demo results and CGPA

## 5. Important
The academic curriculum is configurable demo data. Universities differ in exact M.Phil./Ph.D. course requirements, so the system lets the administrator define courses and required/elective status.
