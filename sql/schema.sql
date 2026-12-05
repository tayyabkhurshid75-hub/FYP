CREATE DATABASE IF NOT EXISTS `pglms_full` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `pglms_full`;

SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE `users` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `email` VARCHAR(191) NOT NULL,
  `displayName` VARCHAR(191) NOT NULL,
  `firebaseUid` VARCHAR(191) NULL,
  `role` VARCHAR(50) NOT NULL,
  `isActive` TINYINT(1) NOT NULL DEFAULT 1,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  `password_hash` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `students` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `userId` VARCHAR(191) NOT NULL,
  `programType` VARCHAR(50) NOT NULL,
  `studyMode` VARCHAR(50) NOT NULL DEFAULT 'FULL_TIME',
  `academicStatus` VARCHAR(50) NOT NULL DEFAULT 'ACTIVE',
  `enrollmentDate` DATETIME NOT NULL,
  `expectedCompletionDate` DATETIME NULL,
  `updatedBy` VARCHAR(191) NULL,
  `isArchived` TINYINT(1) NOT NULL DEFAULT 0,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`academicStatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `supervisors` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `userId` VARCHAR(191) NOT NULL,
  `department` VARCHAR(191) NULL,
  `specialization` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `examiners` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `userId` VARCHAR(191) NOT NULL,
  `department` VARCHAR(191) NULL,
  `specialization` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `administrators` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `userId` VARCHAR(191) NOT NULL,
  `department` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hods` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `userId` VARCHAR(191) NOT NULL,
  `department` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `applications` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `applicantName` VARCHAR(191) NOT NULL,
  `applicantEmail` VARCHAR(191) NOT NULL,
  `applicantPhone` VARCHAR(191) NULL,
  `supervisor` VARCHAR(191) NULL,
  `researchArea` VARCHAR(191) NULL,
  `statementOfPurpose` VARCHAR(191) NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'SUBMITTED',
  `programType` VARCHAR(50) NOT NULL,
  `studyMode` VARCHAR(50) NOT NULL DEFAULT 'FULL_TIME',
  `proposalTitle` VARCHAR(191) NULL,
  `proposalAbstract` VARCHAR(191) NULL,
  `proposedSupervisorId` VARCHAR(191) NULL,
  `proposedSupervisorUserId` VARCHAR(191) NULL,
  `supervisorConsentStatus` VARCHAR(50) NOT NULL DEFAULT 'PENDING',
  `supervisorConsentRecordedAt` DATETIME NULL,
  `departmentDecision` VARCHAR(50) NOT NULL DEFAULT 'PENDING',
  `hodDecisionByUserId` VARCHAR(191) NULL,
  `hodDecisionAt` DATETIME NULL,
  `hodDecisionReason` VARCHAR(191) NULL,
  `revisionCapabilityTokenHash` VARCHAR(191) NULL,
  `revisionCapabilityExpiresAt` DATETIME NULL,
  `studentId` VARCHAR(191) NULL,
  `isArchived` TINYINT(1) NOT NULL DEFAULT 0,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`applicantEmail`),
  KEY `idx_1` (`status`),
  KEY `idx_2` (`departmentDecision`, `createdAt`),
  KEY `idx_3` (`proposedSupervisorUserId`, `supervisorConsentStatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `application_proposal_versions` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `applicationId` VARCHAR(191) NOT NULL,
  `versionNumber` INT NOT NULL,
  `title` VARCHAR(191) NOT NULL,
  `abstract` VARCHAR(191) NOT NULL,
  `changeSummary` VARCHAR(191) NULL,
  `isCurrent` TINYINT(1) NOT NULL DEFAULT 0,
  `submittedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`applicationId`, `isCurrent`),
  UNIQUE KEY `uq_comp_0` (`applicationId`, `versionNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `proposal_reviewer_assignments` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `applicationId` VARCHAR(191) NOT NULL,
  `proposalVersionId` VARCHAR(191) NOT NULL,
  `reviewerUserId` VARCHAR(191) NOT NULL,
  `assignedByUserId` VARCHAR(191) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'PENDING',
  `assignedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `respondedAt` DATETIME NULL,
  `completedAt` DATETIME NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`reviewerUserId`, `status`, `assignedAt`),
  KEY `idx_1` (`applicationId`, `status`),
  UNIQUE KEY `uq_comp_0` (`proposalVersionId`, `reviewerUserId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `proposal_reviews` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `assignmentId` VARCHAR(191) NOT NULL,
  `proposalVersionId` VARCHAR(191) NOT NULL,
  `decision` VARCHAR(50) NOT NULL,
  `comments` VARCHAR(191) NOT NULL,
  `submittedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`proposalVersionId`, `submittedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admission_executions` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `applicationId` VARCHAR(191) NOT NULL,
  `executedByUserId` VARCHAR(191) NOT NULL,
  `studentId` VARCHAR(191) NOT NULL,
  `registrationId` VARCHAR(191) NOT NULL,
  `executedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`executedByUserId`, `executedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `programme_rules` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `programType` VARCHAR(50) NOT NULL,
  `studyMode` VARCHAR(50) NOT NULL,
  `durationMonths` INT NOT NULL,
  `milestoneIntervalMonths` INT NOT NULL DEFAULT 6,
  `milestoneCount` INT NOT NULL,
  `isActive` TINYINT(1) NOT NULL DEFAULT 1,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_comp_0` (`programType`, `studyMode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `registrations` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `startDate` DATETIME NOT NULL,
  `expectedCompletionDate` DATETIME NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'ACTIVE',
  `completedAt` DATETIME NULL,
  `archivedAt` DATETIME NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `student_milestones` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `sequenceNumber` INT NOT NULL,
  `dueDate` DATETIME NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'SCHEDULED',
  `openedAt` DATETIME NULL,
  `completedAt` DATETIME NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`status`, `dueDate`),
  UNIQUE KEY `uq_comp_0` (`studentId`, `sequenceNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `research_proposals` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `applicationId` VARCHAR(191) NOT NULL,
  `title` VARCHAR(191) NOT NULL,
  `abstract` VARCHAR(191) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'SUBMITTED',
  `currentVersion` INT NOT NULL DEFAULT 1,
  `isArchived` TINYINT(1) NOT NULL DEFAULT 0,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`studentId`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `proposal_versions` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `researchProposalId` VARCHAR(191) NOT NULL,
  `versionNumber` INT NOT NULL,
  `isCurrent` TINYINT(1) NOT NULL DEFAULT 0,
  `manifestHash` VARCHAR(191) NOT NULL,
  `submittedByUserId` VARCHAR(191) NOT NULL,
  `submittedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`researchProposalId`, `isCurrent`),
  UNIQUE KEY `uq_comp_0` (`researchProposalId`, `versionNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `evaluation_forms` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `researchProposalId` VARCHAR(191) NOT NULL,
  `proposalVersionId` VARCHAR(191) NULL,
  `examinerId` VARCHAR(191) NOT NULL,
  `feedback` VARCHAR(191) NOT NULL,
  `evidenceManifestHash` VARCHAR(191) NULL,
  `adminComments` VARCHAR(191) NULL,
  `releasedAt` DATETIME NULL,
  `submissionDate` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`proposalVersionId`),
  UNIQUE KEY `uq_comp_0` (`proposalVersionId`, `examinerId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ethics_approvals` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `title` VARCHAR(191) NOT NULL,
  `summary` VARCHAR(191) NOT NULL,
  `applicability` VARCHAR(50) NOT NULL DEFAULT 'UNDETERMINED',
  `status` VARCHAR(50) NOT NULL DEFAULT 'NOT_RECORDED',
  `workflowStage` VARCHAR(50) NOT NULL DEFAULT 'STUDENT_DECLARATION',
  `revisionNumber` INT NOT NULL DEFAULT 1,
  `coordinatorProposedStatus` VARCHAR(50) NULL,
  `applicabilityRecordedBy` VARCHAR(191) NULL,
  `applicabilityRecordedAt` DATETIME NULL,
  `studentDeclaredAt` DATETIME NULL,
  `supervisorRecommendedAt` DATETIME NULL,
  `coordinatorRecordedAt` DATETIME NULL,
  `hodConfirmedAt` DATETIME NULL,
  `statusRecordedBy` VARCHAR(191) NULL,
  `statusRecordedAt` DATETIME NULL,
  `referenceNumber` VARCHAR(191) NULL,
  `validUntil` DATETIME NULL,
  `notes` VARCHAR(191) NULL,
  `isArchived` TINYINT(1) NOT NULL DEFAULT 0,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`studentId`, `createdAt`),
  KEY `idx_1` (`applicability`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ethics_workflow_decisions` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `ethicsApprovalId` VARCHAR(191) NOT NULL,
  `stage` VARCHAR(50) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `actorUserId` VARCHAR(191) NOT NULL,
  `notes` VARCHAR(191) NULL,
  `metadata` LONGTEXT NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`ethicsApprovalId`, `createdAt`),
  KEY `idx_1` (`actorUserId`, `createdAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `supervisor_assignments` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `supervisorId` VARCHAR(191) NOT NULL,
  `supervisorUserId` VARCHAR(191) NOT NULL,
  `isPrimary` TINYINT(1) NOT NULL DEFAULT 0,
  `assignedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `effectiveFrom` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `effectiveTo` DATETIME NULL,
  `endReason` VARCHAR(191) NULL,
  `assignedBy` VARCHAR(191) NOT NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`studentId`, `effectiveFrom`, `effectiveTo`),
  KEY `idx_1` (`supervisorId`),
  KEY `idx_2` (`assignedBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `progress_reports` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `milestoneId` VARCHAR(191) NULL,
  `periodLabel` VARCHAR(191) NOT NULL,
  `narrative` VARCHAR(191) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'DRAFT',
  `currentVersion` INT NOT NULL DEFAULT 1,
  `submittedAt` DATETIME NULL,
  `returnedAt` DATETIME NULL,
  `returnedByUserId` VARCHAR(191) NULL,
  `returnReason` VARCHAR(191) NULL,
  `approvedAt` DATETIME NULL,
  `approvedByUserId` VARCHAR(191) NULL,
  `isOverdue` TINYINT(1) NOT NULL DEFAULT 0,
  `isArchived` TINYINT(1) NOT NULL DEFAULT 0,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`studentId`, `isOverdue`),
  UNIQUE KEY `uq_comp_0` (`studentId`, `periodLabel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `progress_report_versions` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `progressReportId` VARCHAR(191) NOT NULL,
  `versionNumber` INT NOT NULL,
  `narrative` VARCHAR(191) NOT NULL,
  `changeSummary` VARCHAR(191) NULL,
  `submittedByUserId` VARCHAR(191) NOT NULL,
  `submittedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`submittedByUserId`, `submittedAt`),
  UNIQUE KEY `uq_comp_0` (`progressReportId`, `versionNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `theses` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `title` VARCHAR(191) NOT NULL,
  `abstract` VARCHAR(191) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'SUBMITTED',
  `isArchived` TINYINT(1) NOT NULL DEFAULT 0,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`studentId`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `thesis_readiness_certifications` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `thesisId` VARCHAR(191) NULL,
  `studentId` VARCHAR(191) NOT NULL,
  `certifiedByUserId` VARCHAR(191) NULL,
  `hodApprovedByUserId` VARCHAR(191) NULL,
  `decision` VARCHAR(50) NOT NULL DEFAULT 'PENDING',
  `studentMessage` VARCHAR(191) NULL,
  `checklist` LONGTEXT NULL,
  `supervisorNotes` VARCHAR(191) NULL,
  `certifiedAt` DATETIME NULL,
  `hodNotes` VARCHAR(191) NULL,
  `hodApprovedAt` DATETIME NULL,
  `decidedAt` DATETIME NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`studentId`, `decision`),
  KEY `idx_1` (`certifiedByUserId`, `createdAt`),
  KEY `idx_2` (`hodApprovedByUserId`, `hodApprovedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `thesis_versions` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `thesisId` VARCHAR(191) NOT NULL,
  `versionNumber` INT NOT NULL,
  `isCurrent` TINYINT(1) NOT NULL DEFAULT 0,
  `manifestHash` VARCHAR(191) NOT NULL,
  `submittedByUserId` VARCHAR(191) NOT NULL,
  `submittedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`thesisId`, `isCurrent`),
  UNIQUE KEY `uq_comp_0` (`thesisId`, `versionNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `thesis_examiner_assignments` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `thesisId` VARCHAR(191) NOT NULL,
  `thesisVersionId` VARCHAR(191) NULL,
  `studentId` VARCHAR(191) NOT NULL,
  `examinerId` VARCHAR(191) NOT NULL,
  `examinerUserId` VARCHAR(191) NOT NULL,
  `assignedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `assignedBy` VARCHAR(191) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'PENDING',
  `confirmedByHodUserId` VARCHAR(191) NULL,
  `confirmedAt` DATETIME NULL,
  `endedAt` DATETIME NULL,
  `reviewText` VARCHAR(191) NULL,
  `submittedAt` DATETIME NULL,
  `adminComments` VARCHAR(191) NULL,
  `releasedAt` DATETIME NULL,
  `evidenceManifestHash` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`studentId`, `examinerId`),
  KEY `idx_1` (`thesisVersionId`),
  KEY `idx_2` (`assignedBy`),
  KEY `idx_3` (`status`, `confirmedAt`),
  UNIQUE KEY `uq_comp_0` (`thesisId`, `examinerId`),
  UNIQUE KEY `uq_comp_1` (`studentId`, `examinerUserId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `thesis_examiner_reports` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `assignmentId` VARCHAR(191) NOT NULL,
  `authorUserId` VARCHAR(191) NOT NULL,
  `recommendation` VARCHAR(50) NOT NULL,
  `reportText` VARCHAR(191) NOT NULL,
  `submittedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`authorUserId`, `submittedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vivas` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `thesisId` VARCHAR(191) NOT NULL,
  `scheduledDate` DATETIME NOT NULL,
  `venue` VARCHAR(191) NOT NULL,
  `outcome` VARCHAR(50) NULL,
  `hodOutcome` VARCHAR(50) NULL,
  `hodDecisionByUserId` VARCHAR(191) NULL,
  `hodDecisionAt` DATETIME NULL,
  `hodDecisionReason` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  `programmeCompletionId` VARCHAR(191) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `viva_recommendations` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `vivaId` VARCHAR(191) NOT NULL,
  `assignmentId` VARCHAR(191) NOT NULL,
  `authorUserId` VARCHAR(191) NOT NULL,
  `recommendation` VARCHAR(50) NOT NULL,
  `rationale` VARCHAR(191) NOT NULL,
  `submittedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`vivaId`, `submittedAt`),
  KEY `idx_1` (`authorUserId`, `submittedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `correction_orders` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `vivaId` VARCHAR(191) NOT NULL,
  `thesisId` VARCHAR(191) NOT NULL,
  `originatingThesisVersionId` VARCHAR(191) NULL,
  `orderedByHodUserId` VARCHAR(191) NOT NULL,
  `requirementType` VARCHAR(50) NOT NULL,
  `requiresExaminerReview` TINYINT(1) NOT NULL DEFAULT 0,
  `requirements` VARCHAR(191) NOT NULL,
  `dueDate` DATETIME NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'ORDERED',
  `completionApprovedBy` VARCHAR(191) NULL,
  `completionApprovedAt` DATETIME NULL,
  `completionNotes` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`thesisId`, `status`),
  KEY `idx_1` (`originatingThesisVersionId`),
  KEY `idx_2` (`orderedByHodUserId`, `createdAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `correction_submissions` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `correctionOrderId` VARCHAR(191) NOT NULL,
  `revisedThesisVersionId` VARCHAR(191) NULL,
  `versionNumber` INT NOT NULL,
  `responseSummary` VARCHAR(191) NOT NULL,
  `manifestHash` VARCHAR(191) NULL,
  `submittedByUserId` VARCHAR(191) NOT NULL,
  `submittedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `returnedAt` DATETIME NULL,
  `returnReason` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_revisedThesisVersionId` (`revisedThesisVersionId`),
  KEY `idx_0` (`submittedByUserId`, `submittedAt`),
  UNIQUE KEY `uq_comp_0` (`correctionOrderId`, `versionNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `correction_reviews` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `correctionSubmissionId` VARCHAR(191) NOT NULL,
  `stage` VARCHAR(50) NOT NULL,
  `decision` VARCHAR(50) NOT NULL,
  `reviewerUserId` VARCHAR(191) NOT NULL,
  `thesisExaminerAssignmentId` VARCHAR(191) NULL,
  `notes` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`reviewerUserId`, `createdAt`),
  UNIQUE KEY `uq_comp_0` (`correctionSubmissionId`, `stage`, `reviewerUserId`),
  UNIQUE KEY `uq_comp_1` (`correctionSubmissionId`, `thesisExaminerAssignmentId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `correction_documents` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `thesisId` VARCHAR(191) NOT NULL,
  `correctionType` VARCHAR(50) NOT NULL,
  `description` VARCHAR(191) NULL,
  `isApproved` TINYINT(1) NOT NULL DEFAULT 0,
  `approvedAt` DATETIME NULL,
  `approvedById` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`thesisId`, `isApproved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `programme_completions` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `thesisId` VARCHAR(191) NOT NULL,
  `thesisVersionId` VARCHAR(191) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'PENDING',
  `approvedByHodUserId` VARCHAR(191) NULL,
  `hodApprovedAt` DATETIME NULL,
  `hodComments` VARCHAR(191) NULL,
  `recordedByAdminUserId` VARCHAR(191) NULL,
  `adminRecordedAt` DATETIME NULL,
  `completedAt` DATETIME NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`status`, `createdAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `graduation_records` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'NOT_RECORDED',
  `graduationDate` DATETIME NULL,
  `confirmationReference` VARCHAR(191) NOT NULL,
  `recordedByUserId` VARCHAR(191) NOT NULL,
  `notes` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`status`, `graduationDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `student_archive_records` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(191) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'ACTIVE',
  `archivedAt` DATETIME NULL,
  `archivedByUserId` VARCHAR(191) NOT NULL,
  `reason` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`status`, `archivedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `documents` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `documentType` VARCHAR(50) NOT NULL,
  `fileName` VARCHAR(191) NOT NULL,
  `storagePath` VARCHAR(191) NOT NULL,
  `mimeType` VARCHAR(191) NOT NULL,
  `sizeBytes` INT NULL,
  `checksumSha256` VARCHAR(191) NULL,
  `verificationStatus` VARCHAR(50) NOT NULL DEFAULT 'LEGACY',
  `verifiedAt` DATETIME NULL,
  `version` INT NOT NULL DEFAULT 1,
  `isCurrentVersion` TINYINT(1) NOT NULL DEFAULT 1,
  `isDeleted` TINYINT(1) NOT NULL DEFAULT 0,
  `applicationId` VARCHAR(191) NULL,
  `studentId` VARCHAR(191) NULL,
  `researchProposalId` VARCHAR(191) NULL,
  `proposalVersionId` VARCHAR(191) NULL,
  `ethicsApprovalId` VARCHAR(191) NULL,
  `progressReportId` VARCHAR(191) NULL,
  `thesisId` VARCHAR(191) NULL,
  `thesisVersionId` VARCHAR(191) NULL,
  `thesisExaminerAssignmentId` VARCHAR(191) NULL,
  `correctionDocumentId` VARCHAR(191) NULL,
  `correctionSubmissionId` VARCHAR(191) NULL,
  `evaluationFormId` VARCHAR(191) NULL,
  `applicationProposalVersionId` VARCHAR(191) NULL,
  `progressReportVersionId` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`documentType`, `isDeleted`),
  KEY `idx_1` (`researchProposalId`, `version`),
  KEY `idx_2` (`proposalVersionId`),
  KEY `idx_3` (`ethicsApprovalId`),
  KEY `idx_4` (`thesisId`, `version`),
  KEY `idx_5` (`thesisVersionId`),
  KEY `idx_6` (`thesisExaminerAssignmentId`),
  KEY `idx_7` (`correctionSubmissionId`),
  KEY `idx_8` (`evaluationFormId`),
  KEY `idx_9` (`applicationProposalVersionId`),
  KEY `idx_10` (`progressReportVersionId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `upload_sessions` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `ownerUserId` VARCHAR(191) NULL,
  `capabilityTokenHash` VARCHAR(191) NULL,
  `purpose` VARCHAR(50) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'OPEN',
  `idempotencyKey` VARCHAR(191) NOT NULL,
  `expiresAt` DATETIME NOT NULL,
  `finalizedAt` DATETIME NULL,
  `finalizedEntityId` VARCHAR(191) NULL,
  `result` LONGTEXT NULL,
  `abortedAt` DATETIME NULL,
  `failureReason` VARCHAR(191) NULL,
  `requestCount` INT NOT NULL DEFAULT 0,
  `lastRequestAt` DATETIME NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`ownerUserId`, `status`),
  KEY `idx_1` (`status`, `expiresAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `staged_upload_files` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `uploadSessionId` VARCHAR(191) NOT NULL,
  `ordinal` INT NOT NULL,
  `fileName` VARCHAR(191) NOT NULL,
  `expectedMimeType` VARCHAR(191) NOT NULL,
  `expectedSizeBytes` INT NOT NULL,
  `expectedSha256` VARCHAR(191) NULL,
  `storagePath` VARCHAR(191) NOT NULL,
  `actualMimeType` VARCHAR(191) NULL,
  `actualSizeBytes` INT NULL,
  `actualSha256` VARCHAR(191) NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'PENDING',
  `malwareScanStatus` VARCHAR(50) NOT NULL DEFAULT 'PENDING',
  `verifiedAt` DATETIME NULL,
  `rejectionReason` VARCHAR(191) NULL,
  `documentId` VARCHAR(191) NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`uploadSessionId`, `status`),
  UNIQUE KEY `uq_comp_0` (`uploadSessionId`, `ordinal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `document_access_events` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `actorUserId` VARCHAR(191) NOT NULL,
  `actorRole` VARCHAR(50) NOT NULL,
  `documentId` VARCHAR(191) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `decision` VARCHAR(50) NOT NULL,
  `reasonCode` VARCHAR(191) NOT NULL,
  `storagePathHash` VARCHAR(191) NOT NULL,
  `signedUrlExpiresAt` DATETIME NULL,
  `occurredAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`actorUserId`, `occurredAt`),
  KEY `idx_1` (`documentId`, `occurredAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `document_migration_issues` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `entityType` VARCHAR(191) NOT NULL,
  `entityId` VARCHAR(191) NOT NULL,
  `reason` VARCHAR(191) NOT NULL,
  `details` LONGTEXT NULL,
  `resolvedAt` DATETIME NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`entityType`, `entityId`),
  KEY `idx_1` (`resolvedAt`, `createdAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `public_request_rate_limits` (
  `keyHash` VARCHAR(191) NOT NULL PRIMARY KEY,
  `windowStart` DATETIME NOT NULL,
  `requestCount` INT NOT NULL DEFAULT 0,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`windowStart`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `recipientId` VARCHAR(191) NOT NULL,
  `studentId` VARCHAR(191) NULL,
  `event` VARCHAR(50) NOT NULL,
  `title` VARCHAR(191) NOT NULL,
  `message` VARCHAR(191) NOT NULL,
  `actionUrl` VARCHAR(191) NULL,
  `outboxMessageId` VARCHAR(191) NULL,
  `isRead` TINYINT(1) NOT NULL DEFAULT 0,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`recipientId`, `isRead`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lifecycle_audit_events` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `eventKey` VARCHAR(191) NOT NULL,
  `eventType` VARCHAR(191) NOT NULL,
  `aggregateType` VARCHAR(191) NOT NULL,
  `aggregateId` VARCHAR(191) NOT NULL,
  `actorUserId` VARCHAR(191) NULL,
  `actorRole` VARCHAR(191) NULL,
  `actorLabel` VARCHAR(191) NULL,
  `previousState` VARCHAR(191) NULL,
  `newState` VARCHAR(191) NULL,
  `metadata` LONGTEXT NULL,
  `occurredAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`aggregateType`, `aggregateId`, `occurredAt`),
  KEY `idx_1` (`eventType`, `occurredAt`),
  KEY `idx_2` (`actorUserId`, `occurredAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `outbox_messages` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `eventKey` VARCHAR(191) NOT NULL,
  `topic` VARCHAR(191) NOT NULL,
  `recipientId` VARCHAR(191) NULL,
  `studentId` VARCHAR(191) NULL,
  `notificationEvent` VARCHAR(50) NULL,
  `title` VARCHAR(191) NULL,
  `message` VARCHAR(191) NULL,
  `actionUrl` VARCHAR(191) NULL,
  `payload` LONGTEXT NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'PENDING',
  `attempts` INT NOT NULL DEFAULT 0,
  `maxAttempts` INT NOT NULL DEFAULT 5,
  `availableAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `lockedAt` DATETIME NULL,
  `lockedBy` VARCHAR(191) NULL,
  `lastError` VARCHAR(191) NULL,
  `deliveredAt` DATETIME NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`status`, `availableAt`, `createdAt`),
  KEY `idx_1` (`recipientId`, `createdAt`),
  KEY `idx_2` (`topic`, `createdAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `outbox_delivery_attempts` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `outboxId` VARCHAR(191) NOT NULL,
  `attempt` INT NOT NULL,
  `succeeded` TINYINT(1) NOT NULL,
  `errorMessage` VARCHAR(191) NULL,
  `startedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_0` (`succeeded`, `completedAt`),
  UNIQUE KEY `uq_comp_0` (`outboxId`, `attempt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notification_logs` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `recipientId` VARCHAR(191) NOT NULL,
  `event` VARCHAR(50) NOT NULL,
  `subject` VARCHAR(191) NOT NULL,
  `deliveryStatus` VARCHAR(50) NOT NULL,
  `failureReason` VARCHAR(191) NULL,
  `metadata` LONGTEXT NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`recipientId`, `deliveryStatus`),
  KEY `idx_1` (`event`, `createdAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `maintenance_runs` (
  `id` VARCHAR(191) NOT NULL PRIMARY KEY,
  `jobName` VARCHAR(191) NOT NULL,
  `runKey` VARCHAR(191) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'RUNNING',
  `result` LONGTEXT NULL,
  `errorMessage` VARCHAR(191) NULL,
  `startedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completedAt` DATETIME NULL,
  `failedAt` DATETIME NULL,
  `updatedAt` DATETIME NOT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_0` (`status`, `startedAt`),
  UNIQUE KEY `uq_comp_0` (`jobName`, `runKey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `students` ADD CONSTRAINT `fk_students_userId_0` FOREIGN KEY (`userId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `supervisors` ADD CONSTRAINT `fk_supervisors_userId_0` FOREIGN KEY (`userId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `examiners` ADD CONSTRAINT `fk_examiners_userId_0` FOREIGN KEY (`userId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `administrators` ADD CONSTRAINT `fk_administrators_userId_0` FOREIGN KEY (`userId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `hods` ADD CONSTRAINT `fk_hods_userId_0` FOREIGN KEY (`userId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `applications` ADD CONSTRAINT `fk_applications_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `applications` ADD CONSTRAINT `fk_applications_proposedSupervisorId_1` FOREIGN KEY (`proposedSupervisorId`) REFERENCES `supervisors` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `applications` ADD CONSTRAINT `fk_applications_proposedSupervisorUserId_2` FOREIGN KEY (`proposedSupervisorUserId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `applications` ADD CONSTRAINT `fk_applications_hodDecisionByUserId_3` FOREIGN KEY (`hodDecisionByUserId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `application_proposal_versions` ADD CONSTRAINT `fk_application_proposal_versions_applicationId_0` FOREIGN KEY (`applicationId`) REFERENCES `applications` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `proposal_reviewer_assignments` ADD CONSTRAINT `fk_proposal_reviewer_assignments_applicationId_0` FOREIGN KEY (`applicationId`) REFERENCES `applications` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `proposal_reviewer_assignments` ADD CONSTRAINT `fk_proposal_reviewer_assignments_proposalVersionId_1` FOREIGN KEY (`proposalVersionId`) REFERENCES `application_proposal_versions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `proposal_reviewer_assignments` ADD CONSTRAINT `fk_proposal_reviewer_assignments_reviewerUserId_2` FOREIGN KEY (`reviewerUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `proposal_reviews` ADD CONSTRAINT `fk_proposal_reviews_assignmentId_0` FOREIGN KEY (`assignmentId`) REFERENCES `proposal_reviewer_assignments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `proposal_reviews` ADD CONSTRAINT `fk_proposal_reviews_proposalVersionId_1` FOREIGN KEY (`proposalVersionId`) REFERENCES `application_proposal_versions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `admission_executions` ADD CONSTRAINT `fk_admission_executions_applicationId_0` FOREIGN KEY (`applicationId`) REFERENCES `applications` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `admission_executions` ADD CONSTRAINT `fk_admission_executions_executedByUserId_1` FOREIGN KEY (`executedByUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `admission_executions` ADD CONSTRAINT `fk_admission_executions_studentId_2` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `admission_executions` ADD CONSTRAINT `fk_admission_executions_registrationId_3` FOREIGN KEY (`registrationId`) REFERENCES `registrations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `registrations` ADD CONSTRAINT `fk_registrations_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `student_milestones` ADD CONSTRAINT `fk_student_milestones_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `research_proposals` ADD CONSTRAINT `fk_research_proposals_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `research_proposals` ADD CONSTRAINT `fk_research_proposals_applicationId_1` FOREIGN KEY (`applicationId`) REFERENCES `applications` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `proposal_versions` ADD CONSTRAINT `fk_proposal_versions_researchProposalId_0` FOREIGN KEY (`researchProposalId`) REFERENCES `research_proposals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `evaluation_forms` ADD CONSTRAINT `fk_evaluation_forms_researchProposalId_0` FOREIGN KEY (`researchProposalId`) REFERENCES `research_proposals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `evaluation_forms` ADD CONSTRAINT `fk_evaluation_forms_proposalVersionId_1` FOREIGN KEY (`proposalVersionId`) REFERENCES `proposal_versions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `evaluation_forms` ADD CONSTRAINT `fk_evaluation_forms_examinerId_2` FOREIGN KEY (`examinerId`) REFERENCES `examiners` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `ethics_approvals` ADD CONSTRAINT `fk_ethics_approvals_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `ethics_workflow_decisions` ADD CONSTRAINT `fk_ethics_workflow_decisions_ethicsApprovalId_0` FOREIGN KEY (`ethicsApprovalId`) REFERENCES `ethics_approvals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `ethics_workflow_decisions` ADD CONSTRAINT `fk_ethics_workflow_decisions_actorUserId_1` FOREIGN KEY (`actorUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `supervisor_assignments` ADD CONSTRAINT `fk_supervisor_assignments_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `supervisor_assignments` ADD CONSTRAINT `fk_supervisor_assignments_supervisorId_1` FOREIGN KEY (`supervisorId`) REFERENCES `supervisors` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `supervisor_assignments` ADD CONSTRAINT `fk_supervisor_assignments_assignedBy_2` FOREIGN KEY (`assignedBy`) REFERENCES `administrators` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `progress_reports` ADD CONSTRAINT `fk_progress_reports_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `progress_reports` ADD CONSTRAINT `fk_progress_reports_milestoneId_1` FOREIGN KEY (`milestoneId`) REFERENCES `student_milestones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `progress_report_versions` ADD CONSTRAINT `fk_progress_report_versions_progressReportId_0` FOREIGN KEY (`progressReportId`) REFERENCES `progress_reports` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `theses` ADD CONSTRAINT `fk_theses_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `thesis_readiness_certifications` ADD CONSTRAINT `fk_thesis_readiness_certifications_thesisId_0` FOREIGN KEY (`thesisId`) REFERENCES `theses` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `thesis_readiness_certifications` ADD CONSTRAINT `fk_thesis_readiness_certifications_studentId_1` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `thesis_readiness_certifications` ADD CONSTRAINT `fk_thesis_readiness_certifications_certifiedByUserId_2` FOREIGN KEY (`certifiedByUserId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `thesis_readiness_certifications` ADD CONSTRAINT `fk_thesis_readiness_certifications_hodApprovedByUserId_3` FOREIGN KEY (`hodApprovedByUserId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `thesis_versions` ADD CONSTRAINT `fk_thesis_versions_thesisId_0` FOREIGN KEY (`thesisId`) REFERENCES `theses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `thesis_examiner_assignments` ADD CONSTRAINT `fk_thesis_examiner_assignments_thesisId_0` FOREIGN KEY (`thesisId`) REFERENCES `theses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `thesis_examiner_assignments` ADD CONSTRAINT `fk_thesis_examiner_assignments_thesisVersionId_1` FOREIGN KEY (`thesisVersionId`) REFERENCES `thesis_versions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `thesis_examiner_assignments` ADD CONSTRAINT `fk_thesis_examiner_assignments_studentId_2` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `thesis_examiner_assignments` ADD CONSTRAINT `fk_thesis_examiner_assignments_examinerId_3` FOREIGN KEY (`examinerId`) REFERENCES `examiners` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `thesis_examiner_assignments` ADD CONSTRAINT `fk_thesis_examiner_assignments_assignedBy_4` FOREIGN KEY (`assignedBy`) REFERENCES `administrators` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `thesis_examiner_assignments` ADD CONSTRAINT `fk_thesis_examiner_assignments_confirmedByHodUserId_5` FOREIGN KEY (`confirmedByHodUserId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `thesis_examiner_reports` ADD CONSTRAINT `fk_thesis_examiner_reports_assignmentId_0` FOREIGN KEY (`assignmentId`) REFERENCES `thesis_examiner_assignments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `thesis_examiner_reports` ADD CONSTRAINT `fk_thesis_examiner_reports_authorUserId_1` FOREIGN KEY (`authorUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `vivas` ADD CONSTRAINT `fk_vivas_thesisId_0` FOREIGN KEY (`thesisId`) REFERENCES `theses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `vivas` ADD CONSTRAINT `fk_vivas_hodDecisionByUserId_1` FOREIGN KEY (`hodDecisionByUserId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `vivas` ADD CONSTRAINT `fk_vivas_programmeCompletionId_2` FOREIGN KEY (`programmeCompletionId`) REFERENCES `programme_completions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `viva_recommendations` ADD CONSTRAINT `fk_viva_recommendations_vivaId_0` FOREIGN KEY (`vivaId`) REFERENCES `vivas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `viva_recommendations` ADD CONSTRAINT `fk_viva_recommendations_assignmentId_1` FOREIGN KEY (`assignmentId`) REFERENCES `thesis_examiner_assignments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `viva_recommendations` ADD CONSTRAINT `fk_viva_recommendations_authorUserId_2` FOREIGN KEY (`authorUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `correction_orders` ADD CONSTRAINT `fk_correction_orders_vivaId_0` FOREIGN KEY (`vivaId`) REFERENCES `vivas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `correction_orders` ADD CONSTRAINT `fk_correction_orders_thesisId_1` FOREIGN KEY (`thesisId`) REFERENCES `theses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `correction_orders` ADD CONSTRAINT `fk_correction_orders_originatingThesisVersionId_2` FOREIGN KEY (`originatingThesisVersionId`) REFERENCES `thesis_versions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `correction_orders` ADD CONSTRAINT `fk_correction_orders_orderedByHodUserId_3` FOREIGN KEY (`orderedByHodUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `correction_orders` ADD CONSTRAINT `fk_correction_orders_completionApprovedBy_4` FOREIGN KEY (`completionApprovedBy`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `correction_submissions` ADD CONSTRAINT `fk_correction_submissions_correctionOrderId_0` FOREIGN KEY (`correctionOrderId`) REFERENCES `correction_orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `correction_submissions` ADD CONSTRAINT `fk_correction_submissions_revisedThesisVersionId_1` FOREIGN KEY (`revisedThesisVersionId`) REFERENCES `thesis_versions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `correction_submissions` ADD CONSTRAINT `fk_correction_submissions_submittedByUserId_2` FOREIGN KEY (`submittedByUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `correction_reviews` ADD CONSTRAINT `fk_correction_reviews_correctionSubmissionId_0` FOREIGN KEY (`correctionSubmissionId`) REFERENCES `correction_submissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `correction_reviews` ADD CONSTRAINT `fk_correction_reviews_reviewerUserId_1` FOREIGN KEY (`reviewerUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `correction_reviews` ADD CONSTRAINT `fk_correction_reviews_thesisExaminerAssignmentId_2` FOREIGN KEY (`thesisExaminerAssignmentId`) REFERENCES `thesis_examiner_assignments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `correction_documents` ADD CONSTRAINT `fk_correction_documents_thesisId_0` FOREIGN KEY (`thesisId`) REFERENCES `theses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `correction_documents` ADD CONSTRAINT `fk_correction_documents_approvedById_1` FOREIGN KEY (`approvedById`) REFERENCES `administrators` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `programme_completions` ADD CONSTRAINT `fk_programme_completions_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `programme_completions` ADD CONSTRAINT `fk_programme_completions_thesisId_1` FOREIGN KEY (`thesisId`) REFERENCES `theses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `programme_completions` ADD CONSTRAINT `fk_programme_completions_thesisVersionId_2` FOREIGN KEY (`thesisVersionId`) REFERENCES `thesis_versions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `programme_completions` ADD CONSTRAINT `fk_programme_completions_approvedByHodUserId_3` FOREIGN KEY (`approvedByHodUserId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `programme_completions` ADD CONSTRAINT `fk_programme_completions_recordedByAdminUserId_4` FOREIGN KEY (`recordedByAdminUserId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `graduation_records` ADD CONSTRAINT `fk_graduation_records_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `graduation_records` ADD CONSTRAINT `fk_graduation_records_recordedByUserId_1` FOREIGN KEY (`recordedByUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `student_archive_records` ADD CONSTRAINT `fk_student_archive_records_studentId_0` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `student_archive_records` ADD CONSTRAINT `fk_student_archive_records_archivedByUserId_1` FOREIGN KEY (`archivedByUserId`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_applicationId_0` FOREIGN KEY (`applicationId`) REFERENCES `applications` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_studentId_1` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_researchProposalId_2` FOREIGN KEY (`researchProposalId`) REFERENCES `research_proposals` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_proposalVersionId_3` FOREIGN KEY (`proposalVersionId`) REFERENCES `proposal_versions` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_ethicsApprovalId_4` FOREIGN KEY (`ethicsApprovalId`) REFERENCES `ethics_approvals` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_progressReportId_5` FOREIGN KEY (`progressReportId`) REFERENCES `progress_reports` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_thesisId_6` FOREIGN KEY (`thesisId`) REFERENCES `theses` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_thesisVersionId_7` FOREIGN KEY (`thesisVersionId`) REFERENCES `thesis_versions` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_thesisExaminerAssignmentId_8` FOREIGN KEY (`thesisExaminerAssignmentId`) REFERENCES `thesis_examiner_assignments` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_correctionDocumentId_9` FOREIGN KEY (`correctionDocumentId`) REFERENCES `correction_documents` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_correctionSubmissionId_10` FOREIGN KEY (`correctionSubmissionId`) REFERENCES `correction_submissions` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_evaluationFormId_11` FOREIGN KEY (`evaluationFormId`) REFERENCES `evaluation_forms` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_applicationProposalVersionId_12` FOREIGN KEY (`applicationProposalVersionId`) REFERENCES `application_proposal_versions` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `documents` ADD CONSTRAINT `fk_documents_progressReportVersionId_13` FOREIGN KEY (`progressReportVersionId`) REFERENCES `progress_report_versions` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `staged_upload_files` ADD CONSTRAINT `fk_staged_upload_files_uploadSessionId_0` FOREIGN KEY (`uploadSessionId`) REFERENCES `upload_sessions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `staged_upload_files` ADD CONSTRAINT `fk_staged_upload_files_documentId_1` FOREIGN KEY (`documentId`) REFERENCES `documents` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `document_access_events` ADD CONSTRAINT `fk_document_access_events_documentId_0` FOREIGN KEY (`documentId`) REFERENCES `documents` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `notifications` ADD CONSTRAINT `fk_notifications_recipientId_0` FOREIGN KEY (`recipientId`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `notifications` ADD CONSTRAINT `fk_notifications_studentId_1` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `notifications` ADD CONSTRAINT `fk_notifications_outboxMessageId_2` FOREIGN KEY (`outboxMessageId`) REFERENCES `outbox_messages` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `lifecycle_audit_events` ADD CONSTRAINT `fk_lifecycle_audit_events_actorUserId_0` FOREIGN KEY (`actorUserId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `outbox_messages` ADD CONSTRAINT `fk_outbox_messages_recipientId_0` FOREIGN KEY (`recipientId`) REFERENCES `users` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `outbox_messages` ADD CONSTRAINT `fk_outbox_messages_studentId_1` FOREIGN KEY (`studentId`) REFERENCES `students` (`id`) ON DELETE SETNULL ON UPDATE CASCADE;

ALTER TABLE `outbox_delivery_attempts` ADD CONSTRAINT `fk_outbox_delivery_attempts_outboxId_0` FOREIGN KEY (`outboxId`) REFERENCES `outbox_messages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `notification_logs` ADD CONSTRAINT `fk_notification_logs_recipientId_0` FOREIGN KEY (`recipientId`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

SET FOREIGN_KEY_CHECKS=1;