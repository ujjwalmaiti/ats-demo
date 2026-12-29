-- Migration: Add tables to support Recruiter responsibilities
-- Recruiters: candidate sourcing, communication, and allocate candidates for jobs
-- Run after add_requirement_fields.sql if applicable

-- ============================================================
-- Table: candidate_communications
-- Tracks recruiter communication with candidates (sourcing, outreach, follow-ups)
-- ============================================================
CREATE TABLE IF NOT EXISTS `candidate_communications` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `candidate_id` INT(11) NOT NULL,
  `recruiter_id` INT(11) NOT NULL,
  `type` ENUM('email','call','linkedin_inmail','portal_message','meeting','whatsapp','other') NOT NULL DEFAULT 'email',
  `direction` ENUM('inbound','outbound') NOT NULL DEFAULT 'outbound',
  `subject` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_candidate_communications_candidate` (`candidate_id`),
  KEY `idx_candidate_communications_recruiter` (`recruiter_id`),
  CONSTRAINT `fk_comm_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comm_recruiter` FOREIGN KEY (`recruiter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Add allocated_at to candidates
-- Makes "allocate candidate for job" explicit (when recruiter assigned candidate to job)
-- ============================================================
ALTER TABLE `candidates` 
ADD COLUMN `allocated_at` DATETIME NULL DEFAULT NULL COMMENT 'When recruiter allocated this candidate to the job' AFTER `recruiter_id`;

-- Backfill: set allocated_at = created_at for existing candidates
UPDATE `candidates` SET `allocated_at` = `created_at` WHERE `allocated_at` IS NULL;
