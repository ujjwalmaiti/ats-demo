-- Migration: Candidate portal functionality
-- Candidates: Share resumes, participate in screening/interviews, provide required info
-- All updates entered directly into ATS

-- Add candidate confirmation for interview participation (screening/interview attendance)
ALTER TABLE `interviews`
ADD COLUMN `candidate_confirmed_at` DATETIME NULL DEFAULT NULL COMMENT 'When candidate confirmed attendance'
AFTER `feedback`;
