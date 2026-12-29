-- ============================================================
-- ATS - Applicant Tracking System
-- Demo SQL Import File
-- Database: ats_db
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- ============================================================
-- Drop existing tables
-- ============================================================
DROP TABLE IF EXISTS `job_collaborations`;
DROP TABLE IF EXISTS `client_submissions`;
DROP TABLE IF EXISTS `interviews`;
DROP TABLE IF EXISTS `activity_log`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `candidate_pipeline`;
DROP TABLE IF EXISTS `pipeline_stages`;
DROP TABLE IF EXISTS `candidates`;
DROP TABLE IF EXISTS `job_assignments`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `clients`;
DROP TABLE IF EXISTS `users`;

-- ============================================================
-- Table: users
-- ============================================================
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','bde','department','seniortl','teamlead','recruiter','candidate','client') NOT NULL DEFAULT 'recruiter',
  `department_id` INT(11) DEFAULT NULL,
  `client_id` INT(11) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: departments
-- ============================================================
CREATE TABLE `departments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `head_user_id` INT(11) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: clients
-- ============================================================
CREATE TABLE `clients` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_name` VARCHAR(150) NOT NULL,
  `contact_person` VARCHAR(100) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `industry` VARCHAR(100) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `bde_id` INT(11) NOT NULL,
  `status` ENUM('active','inactive','prospect') NOT NULL DEFAULT 'active',
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: jobs
-- ============================================================
CREATE TABLE `jobs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `client_id` INT(11) NOT NULL,
  `department_id` INT(11) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `requirements` TEXT DEFAULT NULL,
  `location` VARCHAR(150) DEFAULT NULL,
  `job_type` ENUM('full-time','part-time','contract','freelance','internship') NOT NULL DEFAULT 'full-time',
  `experience_min` INT(3) DEFAULT 0,
  `experience_max` INT(3) DEFAULT 5,
  `salary_min` DECIMAL(10,2) DEFAULT NULL,
  `salary_max` DECIMAL(10,2) DEFAULT NULL,
  `openings` INT(5) NOT NULL DEFAULT 1,
  `status` ENUM('open','closed','on-hold','cancelled') NOT NULL DEFAULT 'open',
  `priority` ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `created_by` INT(11) NOT NULL,
  `deadline` DATE DEFAULT NULL,
  `jd_finalized` TINYINT(1) NOT NULL DEFAULT 0,
  `workflow_initiated` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: job_assignments
-- ============================================================
CREATE TABLE `job_assignments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `job_id` INT(11) NOT NULL,
  `teamlead_id` INT(11) DEFAULT NULL,
  `recruiter_id` INT(11) DEFAULT NULL,
  `assigned_by` INT(11) NOT NULL,
  `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: pipeline_stages
-- ============================================================
CREATE TABLE `pipeline_stages` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `color` VARCHAR(20) NOT NULL DEFAULT '#6c757d',
  `sort_order` INT(3) NOT NULL DEFAULT 0,
  `is_final` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: candidates
-- ============================================================
CREATE TABLE `candidates` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `job_id` INT(11) NOT NULL,
  `recruiter_id` INT(11) NOT NULL,
  `user_id` INT(11) DEFAULT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `location` VARCHAR(100) DEFAULT NULL,
  `current_company` VARCHAR(150) DEFAULT NULL,
  `current_designation` VARCHAR(150) DEFAULT NULL,
  `experience_years` DECIMAL(4,1) DEFAULT 0,
  `notice_period` INT(3) DEFAULT NULL COMMENT 'in days',
  `current_ctc` DECIMAL(10,2) DEFAULT NULL,
  `expected_ctc` DECIMAL(10,2) DEFAULT NULL,
  `linkedin_url` VARCHAR(255) DEFAULT NULL,
  `resume_url` VARCHAR(255) DEFAULT NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `verification_details` TEXT DEFAULT NULL,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `source` ENUM('linkedin','naukri','referral','portal','direct','other') DEFAULT 'direct',
  `skills` TEXT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `current_stage_id` INT(11) NOT NULL DEFAULT 1,
  `overall_status` ENUM('active','rejected','joined','withdrawn') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: candidate_pipeline
-- ============================================================
CREATE TABLE `candidate_pipeline` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `candidate_id` INT(11) NOT NULL,
  `stage_id` INT(11) NOT NULL,
  `moved_by` INT(11) NOT NULL,
  `comment` TEXT DEFAULT NULL,
  `interview_date` DATETIME DEFAULT NULL,
  `status` ENUM('passed','failed','pending','scheduled') NOT NULL DEFAULT 'pending',
  `moved_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: candidate_documents
-- ============================================================
CREATE TABLE `candidate_documents` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `candidate_id` INT(11) NOT NULL,
  `document_type` VARCHAR(100) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: notifications
-- ============================================================
CREATE TABLE `notifications` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: interviews
-- ============================================================
CREATE TABLE `interviews` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `candidate_id` INT(11) NOT NULL,
  `job_id` INT(11) NOT NULL,
  `interviewer_id` INT(11) NOT NULL,
  `interview_date` DATETIME NOT NULL,
  `type` ENUM('HR Screening', 'Technical Round 1', 'Technical Round 2', 'Managerial', 'Client Interview', 'Final Round') NOT NULL DEFAULT 'Technical Round 1',
  `status` ENUM('scheduled', 'completed', 'cancelled', 'rescheduled') NOT NULL DEFAULT 'scheduled',
  `location_url` VARCHAR(255) DEFAULT NULL COMMENT 'Meeting link or office address',
  `feedback` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: activity_log
-- ============================================================
CREATE TABLE `activity_log` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50) DEFAULT NULL,
  `entity_id` INT(11) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Pipeline Stages
INSERT INTO `pipeline_stages` (`id`, `name`, `color`, `sort_order`, `is_final`) VALUES
(1, 'Applied',      '#6c757d', 1, 0),
(8, 'Internal Review', '#ffc107', 2, 0),
(9, 'Senior TL Review', '#0dcaf0', 3, 0),
(2, 'Screening',    '#0d6efd', 4, 0),
(3, 'Interview',    '#fd7e14', 5, 0),
(4, 'Technical',    '#6610f2', 6, 0),
(10, 'Client Review', '#6366f1', 7, 0),
(5, 'Offer',        '#198754', 8, 0),
(6, 'Joined',       '#20c997', 9, 1),
(7, 'Rejected',     '#dc3545', 10, 1);

-- ============================================================
-- Table: client_submissions
-- ============================================================
CREATE TABLE `client_submissions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `candidate_id` INT(11) NOT NULL,
  `client_id` INT(11) NOT NULL,
  `bde_id` INT(11) NOT NULL,
  `status` ENUM('submitted','interviewing','rejected','approved') NOT NULL DEFAULT 'submitted',
  `feedback` TEXT DEFAULT NULL,
  `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: job_collaborations
-- ============================================================
CREATE TABLE `job_collaborations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `job_id` INT(11) NOT NULL,
  `department_id` INT(11) NOT NULL,
  `shared_by` INT(11) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY (`job_id`),
  KEY (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Departments
INSERT INTO `departments` (`id`, `name`, `description`, `is_active`) VALUES
(1, 'Information Technology', 'IT and Software Engineering roles', 1),
(2, 'Human Resources',        'HR and Talent Management roles',   1),
(3, 'Sales & Marketing',      'Sales, BD and Marketing roles',    1),
(4, 'Finance & Accounts',     'Finance and Accounting roles',     1),
(5, 'Operations',             'Operations and Supply Chain roles',1),
(6, 'Medical',                'Healthcare and Clinical roles',    1),
(7, 'Educational',            'Academic and Teaching roles',      1),
(8, 'Manufacturing',          'Factory and Engineering roles',    1);

-- Users (passwords are bcrypt of: Admin@123 / Bde@1234 / Dept@123 / TL@12345 / Rec@1234)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `department_id`, `client_id`, `phone`, `is_active`) VALUES
(1, 'Super Admin',    'admin@ats.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',      NULL, NULL, '9800000001', 1),
(2, 'Raj Sharma',     'bde@ats.com',          '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bde',        NULL, NULL, '9800000002', 1),
(3, 'Priya Nair',     'bde2@ats.com',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bde',        NULL, NULL, '9800000003', 1),
(4, 'Amit Singh',     'dept@ats.com',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'department', 1,    NULL, '9800000004', 1),
(5, 'Sunita Rao',     'dept2@ats.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'department', 2,    NULL, '9800000005', 1),
(6, 'Senior TL Med',  'seniortl.med@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seniortl',   6,    NULL, '9800000006', 1),
(7, 'Vikram Mehta',   'tl@ats.com',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teamlead',   1,    NULL, '9800000007', 1),
(8, 'Ankit Kumar',    'recruiter@ats.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter',  1,    NULL, '9800000008', 1),
(9, 'Senior TL Edu',  'seniortl.edu@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seniortl',   7,    NULL, '9800000009', 1),
(10,'Rohit Verma',    'rec.edu@ats.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter',  7,    NULL, '9800000010', 1),
(11, 'Senior TL Mfg', 'seniortl.mfg@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seniortl',  8,    NULL, '9800000011', 1),
(12, 'Sneha Kapoor',  'rec.mfg@ats.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter',  8,    NULL, '9800000012', 1),
(13, 'Client Admin',  'client@ats.com',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client',     NULL, 1,    '9800000013', 1),
(14, 'Candidate User','candidate@ats.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate',  NULL, NULL, '9800000014', 1),
-- Medical dept: TL + Recruiter (fix: these were missing, causing recruiters to be invisible during assignment)
(15, 'Arvind Kapila', 'tl.med@ats.com',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teamlead',   6,    NULL, '9800000015', 1),
(16, 'Meera Pillai',  'rec.med@ats.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter',  6,    NULL, '9800000016', 1);

-- Update department heads
UPDATE `departments` SET `head_user_id` = 4 WHERE `id` = 1;
UPDATE `departments` SET `head_user_id` = 5 WHERE `id` = 2;

-- Clients
INSERT INTO `clients` (`id`, `company_name`, `contact_person`, `email`, `phone`, `industry`, `address`, `bde_id`, `status`, `notes`) VALUES
(1, 'TechNova Solutions',    'Arjun Kapoor',  'arjun@technova.com',   '9700001001', 'Information Technology', 'Bangalore, KA', 2, 'active',   'Key enterprise client, hiring in bulk'),
(2, 'GlobalFinance Ltd',     'Sonia Gupta',   'sonia@globalfin.com',  '9700001002', 'Finance & Banking',      'Mumbai, MH',    2, 'active',   'Quarterly hiring cycle'),
(3, 'RetailMart India',      'Deepak Bose',   'deepak@retailmart.in', '9700001003', 'Retail & E-Commerce',    'Delhi, DL',     3, 'active',   'Seasonal spikes expected'),
(4, 'CloudSys Technologies', 'Nisha Reddy',   'nisha@cloudsys.io',    '9700001004', 'SaaS',                   'Hyderabad, TS', 3, 'prospect', 'Initial discussion done'),
(5, 'MediCare Hospitals',    'Suresh Menon',  'suresh@medicare.in',   '9700001005', 'Healthcare',             'Chennai, TN',   2, 'active',   'Expanding rapidly');

-- Jobs (Client Requirements received by BDE)
INSERT INTO `jobs` (`id`, `title`, `client_id`, `department_id`, `description`, `requirements`, `location`, `job_type`, `experience_min`, `experience_max`, `salary_min`, `salary_max`, `openings`, `status`, `priority`, `created_by`, `deadline`, `jd_finalized`, `workflow_initiated`) VALUES
(1, 'Senior PHP Developer',      1, 1, 'We are looking for an experienced PHP developer to join TechNova.', 'PHP, Laravel, MySQL, API development', 'Bangalore', 'full-time', 3, 8, 800000.00, 1500000.00, 3, 'open', 'high',   2, '2026-03-30', 1, 1),
(2, 'React.js Frontend Engineer',1, 1, 'Frontend engineer with React.js expertise for client-facing products.', 'React, Redux, REST APIs, Webpack', 'Bangalore', 'full-time', 2, 6, 600000.00, 1200000.00, 2, 'open', 'high',   2, '2026-04-15', 1, 1),
(3, 'HR Business Partner',       2, 2, 'HRBP to manage talent acquisition and employee relations at GlobalFinance.', 'HR strategy, people management, L&D', 'Mumbai', 'full-time', 4, 9, 700000.00, 1200000.00, 1, 'open', 'medium', 2, '2026-04-01', 1, 1),
(4, 'Sales Manager – Retail',    3, 3, 'Drive retail sales operations for RetailMart across North India.', 'B2C sales, team management, retail ops', 'Delhi', 'full-time', 5, 10, 900000.00, 1600000.00, 2, 'open', 'urgent', 3, '2026-03-20', 1, 1),
(5, 'DevOps Engineer',           1, 1, 'Set up and maintain CI/CD pipelines and cloud infra for TechNova.', 'AWS, Docker, Kubernetes, Jenkins, Terraform', 'Remote', 'full-time', 3, 7, 1000000.00, 1800000.00, 1, 'open', 'medium', 2, '2026-04-30', 1, 1),
(6, 'Finance Analyst',           2, 4, 'Analyse financial data and prepare reports for senior management.', 'Excel, Tally, financial modeling, CPA preferred', 'Mumbai', 'full-time', 2, 5, 500000.00, 900000.00, 2, 'open', 'low',    2, '2026-05-01', 1, 1),
(7, 'Staff Nurse (ICU)',         5, 6, 'Handle critical patients in ICU at MediCare Hospitals.', 'B.Sc Nursing, ICU experience, ACLS certification', 'Chennai', 'full-time', 2, 8, 300000.00, 600000.00, 5, 'open', 'high', 2, '2026-03-25', 1, 1),
(8, 'Senior Consultant Surgeon', 5, 6, 'Lead surgery department activities.', 'MS General Surgery, 10+ years experience', 'Chennai', 'full-time', 10, 20, 2000000.00, 3500000.00, 1, 'open', 'urgent', 2, '2026-04-10', 0, 0),
(9, 'Assistant Professor - CS',  4, 7, 'Teach computer science subjects at CloudSys University.', 'PhD in CS, teaching experience, research papers', 'Hyderabad', 'full-time', 3, 10, 1200000.00, 1800000.00, 2, 'open', 'medium', 3, '2026-05-01', 1, 1),
(10, 'Primary School Teacher',   4, 7, 'Teach core subjects to primary students.', 'B.Ed, CTET qualified, fluent English', 'Hyderabad', 'full-time', 2, 8, 400000.00, 700000.00, 4, 'open', 'low', 3, '2026-03-15', 1, 0),
(11, 'Production Supervisor',    1, 8, 'Supervise manufacturing line for TechNova Hardware division.', 'B.Tech Mechanical, Lean Six Sigma preferred', 'Gurgaon', 'full-time', 5, 12, 800000.00, 1400000.00, 2, 'open', 'high', 2, '2026-04-30', 1, 1),
(12, 'Quality Control Engineer', 1, 8, 'Ensures product quality matches international standards.', 'QA/QC experience in manufacturing, ISO standards', 'Gurgaon', 'full-time', 3, 8, 600000.00, 1000000.00, 3, 'open', 'medium', 2, '2026-04-20', 0, 0),
(13, 'Graphic Designer',         1, 1, 'Brand identity and UI/UX design support.', 'Photoshop, Illustrator, Figma', 'Remote', 'contract', 2, 5, 400000.00, 700000.00, 1, 'open', 'medium', 13, '2026-03-15', 0, 0);

-- Job Assignments (Requirement handover to Recruitment Team)
INSERT INTO `job_assignments` (`job_id`, `teamlead_id`, `recruiter_id`, `assigned_by`, `status`) VALUES
(1, 6, 8,  4, 'active'),
(1, 6, 9,  4, 'active'),
(2, 6, 8,  4, 'active'),
(2, 6, 11, 4, 'active'),
(3, 7, 10, 5, 'active'),
(4, 6, 9,  4, 'active'),
(5, 6, 8,  4, 'active'),
(6, 7, 10, 5, 'active'),
(8, 7, 10, 5, 'active'),
(13, 6, 8, 4, 'active');

-- Candidates (Recruiter workflow example)
INSERT INTO `candidates` (`id`, `job_id`, `recruiter_id`, `full_name`, `email`, `phone`, `location`, `current_company`, `current_designation`, `experience_years`, `notice_period`, `current_ctc`, `expected_ctc`, `source`, `skills`, `notes`, `current_stage_id`, `overall_status`) VALUES
(1,  1, 8, 'Aarav Joshi',      'aarav.joshi@email.com',     '9611001001', 'Pune',       'Infosys',           'Software Engineer',        4.5, 30,  750000,  1200000, 'linkedin', 'PHP, Laravel, MySQL, Git',            'Strong profile, good communication',   3, 'active'),
(2,  1, 8, 'Bhavna Thakur',    'bhavna.t@email.com',        '9611001002', 'Bangalore',  'Wipro',             'Senior Developer',         5.0, 60,  900000,  1400000, 'naukri',   'PHP, Symfony, REST APIs',             'Notice period issue',                  2, 'active'),
(3,  1, 9, 'Chirag Patel',     'chirag.patel@email.com',    '9611001003', 'Ahmedabad',  'TCS',               'Tech Lead',                7.0, 45,  1200000, 1500000, 'referral', 'PHP, Laravel, AWS, Docker',           'Excellent tech skills',                4, 'active'),
(4,  1, 9, 'Divya Menon',      'divya.menon@email.com',     '9611001004', 'Chennai',    'HCL',               'PHP Developer',            3.0, 15,  600000,  900000,  'portal',   'PHP, CodeIgniter, jQuery',            'Needs assessment',                     1, 'active'),
(5,  1, 8, 'Eshan Kapoor',     'eshan.k@email.com',         '9611001005', 'Delhi',      'Freelance',         'Full Stack Developer',     4.0, 0,   0,       1100000, 'direct',   'PHP, Node.js, React, MySQL',          'Currently freelancing',                5, 'active'),
(6,  2, 8, 'Fiona D\'souza',   'fiona.dsouza@email.com',    '9611001006', 'Goa',        'Startups',          'Frontend Developer',       3.5, 30,  550000,  850000,  'linkedin', 'React, JS, HTML/CSS, TypeScript',     'Good portfolio',                       3, 'active'),
(7,  2, 11,'Gaurav Sharma',    'gaurav.s@email.com',        '9611001007', 'Noida',      'Accenture',         'UI Developer',             4.0, 45,  700000,  1000000, 'naukri',   'React, Angular, Vue, REST',           'Available for F2F',                    2, 'active'),
(8,  3, 10,'Hema Krishnan',    'hema.k@email.com',          '9611001008', 'Mumbai',     'Deloitte',          'HR Manager',               6.0, 30,  1100000, 1400000, 'referral', 'HRBP, Talent, L&D, Payroll',         'Strong HRBP experience',               4, 'active'),
(9,  3, 10,'Ishaan Malhotra',  'ishaan.m@email.com',        '9611001009', 'Navi Mumbai','HDFC Bank',         'HR Executive',             3.5, 15,  550000,  800000,  'portal',   'Recruitment, HR operations',         'Junior profile',                       1, 'active'),
(10, 4, 9, 'Jaya Srinivas',    'jaya.sri@email.com',        '9611001010', 'Delhi',      'BigBasket',         'Regional Sales Manager',   8.0, 60,  1400000, 1800000, 'linkedin', 'B2C, team management, retail',       'Top priority candidate',               4, 'active'),
(11, 4, 9, 'Kiran Bajaj',      'kiran.bajaj@email.com',     '9611001011', 'Gurugram',   'Flipkart',          'Sales Manager',            6.0, 30,  1100000, 1500000, 'naukri',   'Retail ops, SAP, CRM',               'Interview scheduled',                  3, 'active'),
(12, 5, 8, 'Lakshmi Nair',     'lakshmi.n@email.com',       '9611001012', 'Hyderabad',  'Zoho',              'Sr DevOps Engineer',       5.0, 45,  1100000, 1500000, 'linkedin', 'AWS, Kubernetes, CI/CD, Terraform',  'Strong AWS certs',                     3, 'active'),
(13, 5, 8, 'Manoj Tiwari',     'manoj.t@email.com',         '9611001013', 'Pune',       'Cognizant',         'DevOps Engineer',          4.0, 30,  900000,  1200000, 'naukri',   'GCP, Docker, Jenkins',               'Notice period 30 days',                2, 'active'),
(14, 6, 10,'Neha Agarwal',     'neha.agarwal@email.com',    '9611001014', 'Mumbai',     'PwC',               'Finance Analyst',          3.0, 30,  600000,  850000,  'referral', 'Excel, Tally, Financial modeling',   'CPA cleared',                          5, 'active'),
(15, 6, 10,'Om Prakash',       'om.prakash@email.com',      '9611001015', 'Delhi',      'KPMG',              'Junior Analyst',           2.0, 15,  450000,  650000,  'portal',   'Excel, Tally, SAP',                  'Fresh hire potential',                 2, 'active'),
(16, 8, 10,'Pooja Iyer',       'pooja.iyer@email.com',      '9611001016', 'Chennai',    'Apollo Hospitals',  'HR Recruiter',             4.0, 30,  550000,  800000,  'direct',   'Healthcare recruitment, ATS',        'Domain expert',                        4, 'active'),
(17, 8, 10,'Qureshi Aslam',    'qureshi.a@email.com',       '9611001017', 'Chennai',    'Fortis',            'Talent Acquisition Exec',  3.0, 15,  480000,  700000,  'linkedin', 'Volume hiring, healthcare',          'Good at bulk hiring',                  3, 'active'),
(18, 1, 8, 'Rahul Desai',      'rahul.desai@email.com',     '9611001018', 'Bangalore',  'Mphasis',           'PHP Developer',            6.0, 60,  950000,  1300000, 'naukri',   'PHP, Laravel, Agile',                'Was hired before - rejoining interest', 6, 'joined'),
(19, 2, 9, 'Sneha Pillai',     'sneha.pillai@email.com',    '9611001019', 'Kochi',      'UST Global',        'React Developer',          3.0, 30,  600000,  900000,  'portal',   'React, Redux, GraphQL',              NULL,                                   7, 'rejected'),
(20, 4, 9, 'Tarun Saxena',     'tarun.saxena@email.com',    '9611001020', 'Lucknow',    'Reliance Retail',   'Sales Executive',          4.0, 45,  750000,  1100000, 'referral', 'Retail, B2C, CRM',                   'Good culture fit',                     7, 'rejected'),
(21, 3, 10,'Uma Shankar',      'uma.shankar@email.com',     '9611001021', 'Hyderabad',  'Byju\'s',           'HRBP',                     5.0, 30,  850000,  1100000, 'linkedin', 'HRBP, talent management, HRMS',     'High potential candidate',             6, 'joined'),
(22, 5, 8, 'Vijay Rawat',      'vijay.rawat@email.com',     '9611001022', 'Bangalore',  'Capgemini',         'Cloud Engineer',           5.5, 0,   1000000, 1400000, 'direct',   'Azure, Terraform, Ansible, Docker', 'Immediately available',                5, 'active'),
(23, 1, 8, 'Karnika Singh',    'karnika.s@email.com',       '9611001023', 'Mumbai',     'Tech Mahindra',     'Senior Developer',         6.0, 30,  1100000, 1600000, 'referral', 'PHP, Laravel, Vue.js',               'Pending Senior TL review',            9, 'active'),
(24, 1, 8, 'Zaid Khan',         'zaid.khan@email.com',       '9611001024', 'Bangalore',  'IBM',               'Full Stack Dev',           4.0, 60,  800000,  1300000, 'linkedin', 'PHP, React, MySQL',                  'Shared with Client',                  10, 'active');

-- Candidate Pipeline History (Simulation of recruiter workflow)
INSERT INTO `candidate_pipeline` (`candidate_id`, `stage_id`, `moved_by`, `comment`, `status`, `moved_at`, `interview_date`) VALUES
(1, 1, 8, 'Candidate applied via LinkedIn',         'passed',    '2026-01-10 09:00:00', NULL),
(1, 2, 8, 'Resume shortlisted, call scheduled',     'passed',    '2026-01-12 11:00:00', NULL),
(1, 3, 8, 'HR interview done, moving to panel',     'scheduled', '2026-02-25 14:00:00', '2026-02-25 14:00:00'),
(2, 1, 8, 'Sourced from Naukri',                    'passed',    '2026-01-11 10:00:00', NULL),
(2, 2, 8, 'Screening call scheduled',               'pending',   '2026-01-14 10:00:00', NULL),
(3, 1, 9, 'Referred by existing employee',          'passed',    '2026-01-08 09:30:00', NULL),
(3, 2, 9, 'Passed screening',                       'passed',    '2026-01-10 11:00:00', NULL),
(3, 3, 9, 'Interview done, strong candidate',       'passed',    '2026-01-14 15:00:00', NULL),
(3, 4, 9, 'Technical round scheduled',              'scheduled', '2026-02-26 10:30:00', '2026-02-26 10:30:00'),
(5, 1, 8, 'Self-applied',                           'passed',    '2026-01-05 09:00:00', NULL),
(5, 2, 8, 'Passed HR screening',                    'passed',    '2026-01-07 11:00:00', NULL),
(5, 3, 8, 'Interview done',                         'passed',    '2026-01-10 14:00:00', NULL),
(5, 4, 8, 'Technical cleared',                      'passed',    '2026-01-14 15:00:00', NULL),
(5, 5, 8, 'Offer letter prepared',                  'pending',   '2026-01-18 10:00:00', NULL),
(6, 3, 8, 'Panel interview scheduled',              'scheduled', '2026-02-24 16:00:00', '2026-02-24 16:00:00'),
(11,3, 9, 'Second round with VP Sales',             'scheduled', '2026-02-24 11:30:00', '2026-02-24 11:30:00'),
(10,1, 9, 'Sourced from LinkedIn',                  'passed',    '2026-01-09 09:00:00', NULL),
(10,2, 9, 'Screening passed',                       'passed',    '2026-01-11 10:00:00', NULL),
(10,3, 9, 'Interview done, excellent candidate',    'passed',    '2026-01-14 14:00:00', NULL),
(10,4, 9, 'Technical cleared',                      'pending',   '2026-01-17 10:00:00', NULL),
(14,1,10, 'Referred',                               'passed',    '2026-01-08 09:00:00', NULL),
(14,2,10, 'Screening done',                         'passed',    '2026-01-10 10:00:00', NULL),
(14,3,10, 'Interview cleared',                      'passed',    '2026-01-13 14:00:00', NULL),
(14,4,10, 'Technical passed',                       'passed',    '2026-01-15 15:00:00', NULL),
(14,5,10, 'Offer extended',                         'pending',   '2026-01-18 10:00:00', NULL),
(18,6, 8, 'Candidate joined',                       'passed',    '2026-01-02 09:00:00', NULL),
(21,6,10, 'Candidate joined on 2026-01-15',         'passed',    '2026-01-15 09:00:00', NULL);

-- Notifications
INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `link`, `is_read`) VALUES
(6, 'New Job Assigned',       'Job "Senior PHP Developer" has been assigned to your team.',           'info',    'pages/jobs.php?id=1', 0),
(8, 'New Job Assigned',       'You have been assigned to recruit for "Senior PHP Developer".',        'info',    'pages/jobs.php?id=1', 0),
(8, 'Candidate Stage Update', 'Candidate Aarav Joshi has been moved to Interview stage.',             'success', 'pages/candidate-detail.php?id=1', 1),
(9, 'New Job Assigned',       'You have been assigned to recruit for "Sales Manager – Retail".',     'info',    'pages/jobs.php?id=4', 0),
(10,'Candidate Joined',       'Candidate Uma Shankar has successfully joined at GlobalFinance.',       'success', 'pages/candidate-detail.php?id=21', 0),
(4, 'New Client Added',       'BDE Raj Sharma added a new client: TechNova Solutions.',              'info',    'pages/clients.php?id=1', 1),
(2, 'Job Status Update',      'Job "Data Scientist" (CloudSys) is currently on hold.',               'warning', 'pages/jobs.php?id=7', 0),
(1, 'New User Registered',    'New recruiter Sneha Kapoor has been added to the system.',            'info',    'pages/users.php', 1),
(8, 'Interview Reminder',     'Interview for Aarav Joshi is scheduled for tomorrow.',                'warning', 'pages/candidate-detail.php?id=1', 0),
(10,'Offer Stage',            'Candidate Neha Agarwal has reached the Offer stage for Finance Analyst.','success','pages/candidate-detail.php?id=14', 0);

-- Activity Log
INSERT INTO `activity_log` (`user_id`, `action`, `entity_type`, `entity_id`, `description`, `ip_address`) VALUES
(2, 'create', 'client',    1,  'Added new client: TechNova Solutions',              '127.0.0.1'),
(2, 'create', 'job',       1,  'Created job: Senior PHP Developer for TechNova',   '127.0.0.1'),
(4, 'assign', 'job',       1,  'Assigned job to Team Lead Vikram Mehta',            '127.0.0.1'),
(6, 'assign', 'job',       1,  'Assigned job to Recruiter Ankit Kumar',             '127.0.0.1'),
(8, 'create', 'candidate', 1,  'Added candidate: Aarav Joshi for PHP Developer',   '127.0.0.1'),
(8, 'update', 'candidate', 1,  'Moved Aarav Joshi to Interview stage',              '127.0.0.1'),
(9, 'create', 'candidate', 10, 'Added candidate: Jaya Srinivas for Sales Manager', '127.0.0.1'),
(10,'update', 'candidate', 21, 'Marked Uma Shankar as Joined',                      '127.0.0.1'),
(2, 'create', 'client',    5,  'Added new client: MediCare Hospitals',              '127.0.0.1'),
(3, 'create', 'job',       8,  'Created job: Healthcare Recruiter for MediCare',   '127.0.0.1'),
(1, 'create', 'user',      11, 'Created new user: Sneha Kapoor (Recruiter)',         '127.0.0.1');

INSERT INTO `client_submissions` (`candidate_id`, `client_id`, `bde_id`, `status`, `feedback`, `submitted_at`) VALUES
(24, 1, 2, 'submitted', 'Awaiting client feedback on technical interview.', NOW());

-- Interviews Seed Data
INSERT INTO `interviews` (`candidate_id`, `job_id`, `interviewer_id`, `interview_date`, `type`, `status`, `location_url`, `feedback`) VALUES
(1, 1, 7, '2026-02-25 10:00:00', 'Technical Round 1', 'scheduled', 'https://meet.google.com/abc-defg-hij', NULL),
(3, 1, 7, '2026-02-26 11:30:00', 'Technical Round 1', 'scheduled', 'https://meet.google.com/xyz-pdq-rst', NULL),
(6, 2, 7, '2026-02-24 16:00:00', 'Technical Round 1', 'scheduled', 'Room 302, TechNova HQ', NULL),
(11, 4, 9, '2026-02-24 11:30:00', 'Technical Round 1', 'scheduled', 'https://meet.google.com/mno-pqr-stu', NULL),
(23, 1, 6, '2026-02-27 14:00:00', 'Managerial', 'scheduled', 'https://zoom.us/j/123456789', 'Pending Senior TL review but tentatively scheduled.');

-- Link demo candidate Neha Agarwal to the candidate user account
UPDATE `candidates` SET `user_id` = 14 WHERE `id` = 14;

COMMIT;
