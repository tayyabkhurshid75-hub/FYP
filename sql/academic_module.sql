-- PGLMS Academic Module migration
-- Run this AFTER importing pglms_full.sql into MariaDB/MySQL.
USE `pglms_full`;

CREATE TABLE IF NOT EXISTS `academic_semesters` (
  `id` varchar(191) NOT NULL,
  `name` varchar(191) NOT NULL,
  `academicYear` varchar(20) NOT NULL,
  `term` varchar(30) NOT NULL,
  `startDate` date NOT NULL,
  `endDate` date NOT NULL,
  `isCurrent` tinyint(1) NOT NULL DEFAULT 0,
  `createdAt` datetime NOT NULL DEFAULT current_timestamp(),
  `updatedAt` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `courses` (
  `id` varchar(191) NOT NULL,
  `code` varchar(50) NOT NULL,
  `title` varchar(191) NOT NULL,
  `creditHours` decimal(3,1) NOT NULL DEFAULT 3.0,
  `courseType` varchar(30) NOT NULL DEFAULT 'CORE',
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `createdAt` datetime NOT NULL DEFAULT current_timestamp(),
  `updatedAt` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `programme_courses` (
  `id` varchar(191) NOT NULL,
  `programType` varchar(20) NOT NULL,
  `courseId` varchar(191) NOT NULL,
  `courseType` varchar(30) NOT NULL DEFAULT 'CORE',
  `recommendedSemester` int(11) NOT NULL DEFAULT 1,
  `isRequired` tinyint(1) NOT NULL DEFAULT 1,
  `createdAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_programme_course` (`programType`,`courseId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_registrations` (
  `id` varchar(191) NOT NULL,
  `studentId` varchar(191) NOT NULL,
  `semesterId` varchar(191) NOT NULL,
  `courseId` varchar(191) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'REGISTERED',
  `registeredAt` datetime NOT NULL DEFAULT current_timestamp(),
  `updatedAt` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_semester_course` (`studentId`,`semesterId`,`courseId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_results` (
  `id` varchar(191) NOT NULL,
  `registrationId` varchar(191) NOT NULL,
  `marks` decimal(5,2) NOT NULL,
  `grade` varchar(5) NOT NULL,
  `gradePoint` decimal(3,2) NOT NULL,
  `remarks` varchar(191) DEFAULT NULL,
  `recordedByUserId` varchar(191) DEFAULT NULL,
  `recordedAt` datetime NOT NULL DEFAULT current_timestamp(),
  `updatedAt` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_result_registration` (`registrationId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admission_tests` (
  `id` varchar(191) NOT NULL,
  `title` varchar(191) NOT NULL,
  `testDate` date NOT NULL,
  `maxMarks` decimal(5,2) NOT NULL DEFAULT 100,
  `seatCount` int(11) NOT NULL DEFAULT 10,
  `programType` varchar(20) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'OPEN',
  `createdByUserId` varchar(191) NOT NULL,
  `createdAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admission_test_marks` (
  `id` varchar(191) NOT NULL,
  `testId` varchar(191) NOT NULL,
  `applicationId` varchar(191) NOT NULL,
  `obtainedMarks` decimal(5,2) NOT NULL,
  `recordedByUserId` varchar(191) NOT NULL,
  `recordedAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_test_application` (`testId`,`applicationId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `merit_lists` (
  `id` varchar(191) NOT NULL,
  `testId` varchar(191) NOT NULL,
  `applicationId` varchar(191) NOT NULL,
  `score` decimal(6,2) NOT NULL,
  `rankNo` int(11) NOT NULL,
  `decision` varchar(30) NOT NULL DEFAULT 'WAITLISTED',
  `calculatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_merit_test_application` (`testId`,`applicationId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO academic_semesters (id,name,academicYear,term,startDate,endDate,isCurrent)
VALUES ('sem_2026_fall','Fall 2026','2026-27','FALL','2026-09-01','2027-01-31',1)
ON DUPLICATE KEY UPDATE isCurrent=VALUES(isCurrent);

INSERT INTO courses (id,code,title,creditHours,courseType,isActive) VALUES
('crs_res_method','PGL-701','Research Methodology',3,'CORE',1),
('crs_adv_ai','PGL-702','Advanced Artificial Intelligence',3,'CORE',1),
('crs_ml','PGL-703','Machine Learning',3,'ELECTIVE',1),
('crs_academic_writing','PGL-704','Academic Writing & Research Ethics',2,'CORE',1)
ON DUPLICATE KEY UPDATE title=VALUES(title),creditHours=VALUES(creditHours),courseType=VALUES(courseType),isActive=1;

INSERT INTO programme_courses (id,programType,courseId,courseType,recommendedSemester,isRequired) VALUES
('pc_mphil_701','MPHIL','crs_res_method','CORE',1,1),
('pc_mphil_702','MPHIL','crs_adv_ai','CORE',1,1),
('pc_mphil_703','MPHIL','crs_ml','ELECTIVE',1,0),
('pc_mphil_704','MPHIL','crs_academic_writing','CORE',1,1),
('pc_phd_701','PHD','crs_res_method','CORE',1,1),
('pc_phd_702','PHD','crs_adv_ai','CORE',1,1),
('pc_phd_703','PHD','crs_ml','ELECTIVE',1,0),
('pc_phd_704','PHD','crs_academic_writing','CORE',1,1)
ON DUPLICATE KEY UPDATE courseType=VALUES(courseType),recommendedSemester=VALUES(recommendedSemester),isRequired=VALUES(isRequired);

INSERT INTO admission_tests (id,title,testDate,maxMarks,seatCount,programType,status,createdByUserId)
VALUES ('test_2026_pg','MPhil / PhD Admission Test 2026','2026-03-15',100,10,'PHD','CLOSED','usr_admin')
ON DUPLICATE KEY UPDATE title=VALUES(title),seatCount=VALUES(seatCount),status=VALUES(status);

INSERT INTO admission_test_marks (id,testId,applicationId,obtainedMarks,recordedByUserId)
VALUES ('mark_demo','test_2026_pg','app_demo',82,'usr_admin')
ON DUPLICATE KEY UPDATE obtainedMarks=VALUES(obtainedMarks);

INSERT INTO merit_lists (id,testId,applicationId,score,rankNo,decision)
VALUES ('merit_demo','test_2026_pg','app_demo',82,1,'SELECTED')
ON DUPLICATE KEY UPDATE score=VALUES(score),rankNo=VALUES(rankNo),decision=VALUES(decision);

INSERT INTO course_registrations (id,studentId,semesterId,courseId,status)
VALUES
('regcourse_701','stu_001','sem_2026_fall','crs_res_method','REGISTERED'),
('regcourse_702','stu_001','sem_2026_fall','crs_adv_ai','REGISTERED'),
('regcourse_703','stu_001','sem_2026_fall','crs_ml','REGISTERED'),
('regcourse_704','stu_001','sem_2026_fall','crs_academic_writing','REGISTERED')
ON DUPLICATE KEY UPDATE status=VALUES(status);

INSERT INTO course_results (id,registrationId,marks,grade,gradePoint,remarks,recordedByUserId)
VALUES
('result_701','regcourse_701',86,'A',4.00,'Excellent','usr_admin'),
('result_702','regcourse_702',81,'A-',3.70,'Very good','usr_admin'),
('result_703','regcourse_703',78,'B+',3.30,'Good','usr_admin'),
('result_704','regcourse_704',88,'A',4.00,'Excellent','usr_admin')
ON DUPLICATE KEY UPDATE marks=VALUES(marks),grade=VALUES(grade),gradePoint=VALUES(gradePoint),remarks=VALUES(remarks);

-- Demo admission test for MPhil as well, so both programmes are represented.
INSERT INTO admission_tests (id,title,testDate,maxMarks,seatCount,programType,status,createdByUserId)
VALUES ('test_2026_mphil','MPhil Admission Test 2026','2026-03-15',100,10,'MPHIL','OPEN','usr_admin')
ON DUPLICATE KEY UPDATE title=VALUES(title),seatCount=VALUES(seatCount),status=VALUES(status);
