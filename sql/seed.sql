USE `pglms_full`;
INSERT INTO users (id,email,displayName,role,isActive,password_hash,createdAt,updatedAt) VALUES
('usr_admin','admin@pglms.local','PG Coordinator','ADMINISTRATOR',1,'$2y$12$qIv/JGfkQRp0toxNYyv4DebZEXpwE/f.BlC92HGRtvLdbQdEJADJi',NOW(),NOW()),
('usr_hod','hod@pglms.local','Head of Department','HOD',1,'$2y$12$qIv/JGfkQRp0toxNYyv4DebZEXpwE/f.BlC92HGRtvLdbQdEJADJi',NOW(),NOW()),
('usr_supervisor','supervisor@pglms.local','Dr. Sarah Supervisor','SUPERVISOR',1,'$2y$12$qIv/JGfkQRp0toxNYyv4DebZEXpwE/f.BlC92HGRtvLdbQdEJADJi',NOW(),NOW()),
('usr_examiner','examiner@pglms.local','Dr. Ahmed Examiner','EXAMINER',1,'$2y$12$qIv/JGfkQRp0toxNYyv4DebZEXpwE/f.BlC92HGRtvLdbQdEJADJi',NOW(),NOW()),
('usr_student','student@pglms.local','Ali Raza','STUDENT',1,'$2y$12$qIv/JGfkQRp0toxNYyv4DebZEXpwE/f.BlC92HGRtvLdbQdEJADJi',NOW(),NOW());
INSERT INTO administrators (id,userId,department,createdAt,updatedAt) VALUES ('adm_001','usr_admin','Computer Engineering',NOW(),NOW());
INSERT INTO hods (id,userId,department,createdAt,updatedAt) VALUES ('hod_001','usr_hod','Computer Engineering',NOW(),NOW());
INSERT INTO supervisors (id,userId,department,specialization,createdAt,updatedAt) VALUES ('sup_001','usr_supervisor','Computer Engineering','Artificial Intelligence',NOW(),NOW());
INSERT INTO examiners (id,userId,department,specialization,createdAt,updatedAt) VALUES ('exm_001','usr_examiner','Computer Engineering','Machine Learning',NOW(),NOW());
INSERT INTO programme_rules (id,programType,studyMode,durationMonths,milestoneIntervalMonths,milestoneCount,isActive,createdAt,updatedAt) VALUES
('rule_mphil_ft','MPHIL','FULL_TIME',24,6,4,1,NOW(),NOW()),
('rule_mphil_pt','MPHIL','PART_TIME',36,6,6,1,NOW(),NOW()),
('rule_phd_ft','PHD','FULL_TIME',36,6,6,1,NOW(),NOW()),
('rule_phd_pt','PHD','PART_TIME',54,6,9,1,NOW(),NOW());
INSERT INTO students (id,userId,programType,studyMode,academicStatus,enrollmentDate,expectedCompletionDate,isArchived,createdAt,updatedAt) VALUES
('stu_001','usr_student','PHD','FULL_TIME','ACTIVE',DATE_SUB(NOW(),INTERVAL 6 MONTH),DATE_ADD(NOW(),INTERVAL 30 MONTH),0,NOW(),NOW());
INSERT INTO applications (id,applicantName,applicantEmail,applicantPhone,researchArea,statementOfPurpose,status,programType,studyMode,proposalTitle,proposalAbstract,proposedSupervisorId,proposedSupervisorUserId,supervisorConsentStatus,departmentDecision,studentId,isArchived,createdAt,updatedAt) VALUES
('app_demo','Ali Raza','student@pglms.local','03000000000','Artificial Intelligence','Research in responsible AI systems.','ADMITTED','PHD','FULL_TIME','Explainable AI for Academic Decision Support','A study of transparent machine learning methods for academic decision support.','sup_001','usr_supervisor','CONSENTED','APPROVED','stu_001',0,NOW(),NOW());
INSERT INTO application_proposal_versions (id,applicationId,versionNumber,title,abstract,isCurrent,submittedAt,createdAt,updatedAt) VALUES ('appver_demo','app_demo',1,'Explainable AI for Academic Decision Support','A study of transparent machine learning methods for academic decision support.',1,NOW(),NOW(),NOW());
INSERT INTO registrations (id,studentId,startDate,expectedCompletionDate,status,createdAt,updatedAt) VALUES ('reg_demo','stu_001',DATE_SUB(NOW(),INTERVAL 6 MONTH),DATE_ADD(NOW(),INTERVAL 30 MONTH),'ACTIVE',NOW(),NOW());
INSERT INTO admission_executions (id,applicationId,executedByUserId,studentId,registrationId,executedAt) VALUES ('adm_exec_demo','app_demo','usr_admin','stu_001','reg_demo',DATE_SUB(NOW(),INTERVAL 6 MONTH));
INSERT INTO research_proposals (id,studentId,applicationId,title,abstract,status,currentVersion,isArchived,createdAt,updatedAt) VALUES ('rp_demo','stu_001','app_demo','Explainable AI for Academic Decision Support','A study of transparent machine learning methods for academic decision support.','APPROVED',1,0,NOW(),NOW());
INSERT INTO proposal_versions (id,researchProposalId,versionNumber,isCurrent,manifestHash,submittedByUserId,submittedAt,createdAt,updatedAt) VALUES ('rpv_demo','rp_demo',1,1,'demo-manifest','usr_student',NOW(),NOW(),NOW());
INSERT INTO supervisor_assignments (id,studentId,supervisorId,supervisorUserId,isPrimary,assignedAt,effectiveFrom,assignedBy,createdAt,updatedAt) VALUES ('supass_demo','stu_001','sup_001','usr_supervisor',1,DATE_SUB(NOW(),INTERVAL 6 MONTH),DATE_SUB(NOW(),INTERVAL 6 MONTH),'adm_001',NOW(),NOW());
INSERT INTO student_milestones (id,studentId,sequenceNumber,dueDate,status,openedAt,createdAt,updatedAt) VALUES
('milestone_001','stu_001',1,DATE_SUB(NOW(),INTERVAL 1 MONTH),'APPROVED',DATE_SUB(NOW(),INTERVAL 6 MONTH),NOW(),NOW()),
('milestone_002','stu_001',2,DATE_ADD(NOW(),INTERVAL 5 MONTH),'DUE',NOW(),NOW(),NOW());
INSERT INTO theses (id,studentId,title,abstract,status,isArchived,createdAt,updatedAt) VALUES ('thesis_demo','stu_001','Explainable AI for Academic Decision Support','A complete thesis exploring explainability.', 'UNDER_EXAMINATION',0,NOW(),NOW());
INSERT INTO thesis_versions (id,thesisId,versionNumber,isCurrent,manifestHash,submittedByUserId,submittedAt,createdAt,updatedAt) VALUES ('tv_demo','thesis_demo',1,1,'thesis-demo-manifest','usr_student',NOW(),NOW(),NOW());
INSERT INTO thesis_readiness_certifications (id,thesisId,studentId,certifiedByUserId,hodApprovedByUserId,decision,studentMessage,supervisorNotes,certifiedAt,hodNotes,hodApprovedAt,decidedAt,createdAt,updatedAt) VALUES ('readiness_demo','thesis_demo','stu_001','usr_supervisor','usr_hod','HOD_APPROVED','Ready for examination','Certified by primary supervisor',NOW(), 'Approved for examination',NOW(),NOW(),NOW(),NOW());
INSERT INTO ethics_approvals (id,studentId,title,summary,applicability,status,workflowStage,revisionNumber,coordinatorProposedStatus,studentDeclaredAt,supervisorRecommendedAt,coordinatorRecordedAt,hodConfirmedAt,statusRecordedBy,statusRecordedAt,createdAt,updatedAt) VALUES ('ethics_demo','stu_001','AI Research Ethics','Ethics assessment for AI research.','NOT_REQUIRED','EXEMPT','COMPLETED',1,'EXEMPT',NOW(),NOW(),NOW(),NOW(),'usr_admin',NOW(),NOW(),NOW());
INSERT INTO thesis_examiner_assignments (id,thesisId,thesisVersionId,studentId,examinerId,examinerUserId,assignedAt,assignedBy,status,confirmedByHodUserId,confirmedAt,evidenceManifestHash,createdAt,updatedAt) VALUES ('assign_demo','thesis_demo','tv_demo','stu_001','exm_001','usr_examiner',NOW(),'adm_001','ACCEPTED','usr_hod',NOW(),'thesis-demo-manifest',NOW(),NOW());
INSERT INTO vivas (id,thesisId,scheduledDate,venue,outcome,hodOutcome,createdAt,updatedAt) VALUES ('viva_demo','thesis_demo',DATE_ADD(NOW(),INTERVAL 14 DAY),'Department Seminar Room',NULL,NULL,NOW(),NOW());
INSERT INTO notifications (id,recipientId,studentId,event,title,message,actionUrl,isRead,createdAt,updatedAt) VALUES ('notif_demo','usr_student','stu_001','SYSTEM_NOTICE','Welcome to PGLMS','Your postgraduate lifecycle record is ready.','/dashboard/student',0,NOW(),NOW());
