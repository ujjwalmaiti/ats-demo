-- Migration: Senior TL approval storage in ATS
-- Flow: TL forwards to Senior TL (department-wise) → Senior TL verifies & approves → Approved info stored in ATS

CREATE TABLE IF NOT EXISTS `candidate_seniortl_approvals` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `candidate_id` INT(11) NOT NULL,
  `approved_by` INT(11) NOT NULL COMMENT 'Senior TL or Dept Head user_id',
  `approval_notes` TEXT DEFAULT NULL COMMENT 'Optional notes from Senior TL verification',
  `approved_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_candidate_approval` (`candidate_id`),
  KEY `idx_seniortl_approvals_candidate` (`candidate_id`),
  KEY `idx_seniortl_approvals_approved_by` (`approved_by`),
  CONSTRAINT `fk_stl_approval_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_stl_approval_user` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
