-- Migration: Add Team Lead post-job execution workflow support
-- TL responsibilities: Receive, Analyze, Allocate, Monitor, Review

-- Table: job_tl_analysis
-- Team Lead analysis notes when they receive/analyze a job (hiring needs)
CREATE TABLE IF NOT EXISTS `job_tl_analysis` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `job_id` INT(11) NOT NULL,
  `teamlead_id` INT(11) NOT NULL,
  `analysis_notes` TEXT DEFAULT NULL COMMENT 'TL analysis of hiring needs',
  `analyzed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_job_tl` (`job_id`, `teamlead_id`),
  KEY `idx_job_tl_analysis_job` (`job_id`),
  KEY `idx_job_tl_analysis_tl` (`teamlead_id`),
  CONSTRAINT `fk_tl_analysis_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tl_analysis_tl` FOREIGN KEY (`teamlead_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
