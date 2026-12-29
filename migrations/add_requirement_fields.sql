-- Migration: Add requirement tracking fields to jobs table
-- Run this migration to support client requirements vs BDE-created jobs

-- Add is_requirement flag to distinguish requirements from jobs
ALTER TABLE `jobs` 
ADD COLUMN `is_requirement` TINYINT(1) NOT NULL DEFAULT 0 AFTER `workflow_initiated`;

-- Add converted_to_job_id to track which job a requirement was converted to
ALTER TABLE `jobs` 
ADD COLUMN `converted_to_job_id` INT(11) NULL DEFAULT NULL AFTER `is_requirement`;

-- Add index for faster lookups
ALTER TABLE `jobs` 
ADD INDEX `idx_is_requirement` (`is_requirement`),
ADD INDEX `idx_converted_to_job` (`converted_to_job_id`);

-- Update status enum to include 'requirement' status
ALTER TABLE `jobs` 
MODIFY COLUMN `status` ENUM('open','closed','on-hold','cancelled','requirement') NOT NULL DEFAULT 'open';

