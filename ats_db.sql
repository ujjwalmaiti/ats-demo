-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 04, 2026 at 12:46 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ats_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `description`, `ip_address`, `created_at`) VALUES
(1, 2, 'create', 'client', 1, 'Added new client: TechNova Solutions', '127.0.0.1', '2026-02-25 07:33:10'),
(2, 2, 'create', 'job', 1, 'Created job: Senior PHP Developer for TechNova', '127.0.0.1', '2026-02-25 07:33:10'),
(3, 4, 'assign', 'job', 1, 'Assigned job to Team Lead Vikram Mehta', '127.0.0.1', '2026-02-25 07:33:10'),
(4, 6, 'assign', 'job', 1, 'Assigned job to Recruiter Ankit Kumar', '127.0.0.1', '2026-02-25 07:33:10'),
(5, 8, 'create', 'candidate', 1, 'Added candidate: Aarav Joshi for PHP Developer', '127.0.0.1', '2026-02-25 07:33:10'),
(6, 8, 'update', 'candidate', 1, 'Moved Aarav Joshi to Interview stage', '127.0.0.1', '2026-02-25 07:33:10'),
(7, 9, 'create', 'candidate', 10, 'Added candidate: Jaya Srinivas for Sales Manager', '127.0.0.1', '2026-02-25 07:33:10'),
(8, 10, 'update', 'candidate', 21, 'Marked Uma Shankar as Joined', '127.0.0.1', '2026-02-25 07:33:10'),
(9, 2, 'create', 'client', 5, 'Added new client: MediCare Hospitals', '127.0.0.1', '2026-02-25 07:33:10'),
(10, 3, 'create', 'job', 8, 'Created job: Healthcare Recruiter for MediCare', '127.0.0.1', '2026-02-25 07:33:10'),
(11, 1, 'create', 'user', 11, 'Created new user: Sneha Kapoor (Recruiter)', '127.0.0.1', '2026-02-25 07:33:10'),
(12, 1, 'action', 'job', 4, 'Shared job \'Sales Manager – Retail\' with department ID 2', '127.0.0.1', '2026-02-25 13:03:22'),
(13, 1, 'action', 'department', 6, 'Updated department: Medical', '127.0.0.1', '2026-02-25 13:07:41'),
(14, 1, 'action', 'job', 4, 'Updated job: Sales Manager – Retail', '127.0.0.1', '2026-02-25 13:24:46'),
(15, 1, 'logout', 'user', 1, 'User logged out', '127.0.0.1', '2026-02-25 15:43:13'),
(16, 8, 'login', 'user', 8, 'User logged in', '127.0.0.1', '2026-02-25 15:43:22'),
(17, 8, 'logout', 'user', 8, 'User logged out', '127.0.0.1', '2026-02-25 15:43:39'),
(18, 1, 'login', 'user', 1, 'User logged in', '127.0.0.1', '2026-02-25 15:43:42'),
(19, 1, 'action', 'job', 4, 'Assigned job \'Sales Manager – Retail\' to recruiter ID 8', '127.0.0.1', '2026-02-25 15:52:45'),
(20, 1, 'logout', 'user', 1, 'User logged out', '127.0.0.1', '2026-02-25 15:52:50'),
(21, 8, 'login', 'user', 8, 'User logged in', '127.0.0.1', '2026-02-25 15:52:55'),
(22, 8, 'logout', 'user', 8, 'User logged out', '127.0.0.1', '2026-02-25 15:57:54'),
(23, 1, 'login', 'user', 1, 'User logged in', '127.0.0.1', '2026-02-25 15:57:58'),
(24, 1, 'action', 'job', 12, 'Assigned job \'Quality Control Engineer\' to recruiter ID 8', '127.0.0.1', '2026-02-25 15:58:38'),
(25, 1, 'logout', 'user', 1, 'User logged out', '127.0.0.1', '2026-02-25 15:58:49'),
(26, 7, 'login', 'user', 7, 'User logged in', '127.0.0.1', '2026-02-25 15:58:54'),
(27, 7, 'logout', 'user', 7, 'User logged out', '127.0.0.1', '2026-02-25 16:36:06'),
(28, 1, 'login', 'user', 1, 'User logged in', '127.0.0.1', '2026-02-25 16:36:10'),
(29, 1, 'action', 'job', 6, 'Assigned job \'Finance Analyst\' to recruiter ID 8', '127.0.0.1', '2026-02-25 16:36:23'),
(30, 1, 'logout', 'user', 1, 'User logged out', '127.0.0.1', '2026-02-25 16:36:29'),
(31, 7, 'login', 'user', 7, 'User logged in', '127.0.0.1', '2026-02-25 16:36:34'),
(32, 7, 'logout', 'user', 7, 'User logged out', '127.0.0.1', '2026-02-25 16:37:34'),
(33, 13, 'login', 'user', 13, 'User logged in', '127.0.0.1', '2026-03-02 11:18:04'),
(34, 13, 'action', 'job', 14, 'Posted job: Post Requirement', '127.0.0.1', '2026-03-02 11:18:21'),
(35, 13, 'action', 'job', 14, 'Notified 0 Team Lead(s) about job assignment', '127.0.0.1', '2026-03-02 11:18:21'),
(36, 13, 'logout', 'user', 13, 'User logged out', '127.0.0.1', '2026-03-02 11:18:56'),
(37, 2, 'login', 'user', 2, 'User logged in', '127.0.0.1', '2026-03-02 11:19:10'),
(38, 2, 'logout', 'user', 2, 'User logged out', '127.0.0.1', '2026-03-02 11:33:18'),
(39, 13, 'login', 'user', 13, 'User logged in', '127.0.0.1', '2026-03-02 11:33:23'),
(40, 13, 'action', 'job', 15, 'Posted job: Post Requirement 2', '127.0.0.1', '2026-03-02 11:35:23'),
(41, 13, 'action', 'job', 15, 'Notified 0 Team Lead(s) about job assignment', '127.0.0.1', '2026-03-02 11:35:23'),
(42, 13, 'logout', 'user', 13, 'User logged out', '127.0.0.1', '2026-03-02 11:35:27'),
(43, 2, 'login', 'user', 2, 'User logged in', '127.0.0.1', '2026-03-02 11:35:30'),
(44, 2, 'action', 'job', 16, 'Notified 0 Team Lead(s) about job assignment', '127.0.0.1', '2026-03-02 11:43:56'),
(45, 2, 'action', 'job', 16, 'Converted requirement to job: Post Requirement 2', '127.0.0.1', '2026-03-02 11:43:56'),
(46, 2, 'action', 'job', 16, 'Updated job: Post Requirement 2', '127.0.0.1', '2026-03-02 11:44:36'),
(47, 2, 'action', 'job', 16, 'Updated job: Post Requirement 2', '127.0.0.1', '2026-03-02 11:44:50'),
(48, 2, 'action', 'job', 16, 'Updated job: Post Requirement 2', '127.0.0.1', '2026-03-02 11:45:15'),
(49, 2, 'logout', 'user', 2, 'User logged out', '127.0.0.1', '2026-03-02 11:45:47'),
(50, 1, 'login', 'user', 1, 'User logged in', '127.0.0.1', '2026-03-02 11:45:50'),
(51, 1, 'action', 'user', 14, 'Updated user ID 14', '127.0.0.1', '2026-03-02 11:50:59'),
(52, 1, 'logout', 'user', 1, 'User logged out', '127.0.0.1', '2026-03-02 11:51:07'),
(53, 14, 'login', 'user', 14, 'User logged in', '127.0.0.1', '2026-03-02 11:51:14'),
(54, 14, 'logout', 'user', 14, 'User logged out', '127.0.0.1', '2026-03-02 11:51:18'),
(55, 8, 'login', 'user', 8, 'User logged in', '127.0.0.1', '2026-03-02 11:51:25'),
(56, 8, 'logout', 'user', 8, 'User logged out', '127.0.0.1', '2026-03-02 11:51:34'),
(57, 1, 'login', 'user', 1, 'User logged in', '127.0.0.1', '2026-03-02 11:51:51'),
(58, 1, 'action', 'user', 6, 'Updated user ID 6', '127.0.0.1', '2026-03-02 11:52:05'),
(59, 6, 'login', 'user', 6, 'User logged in', '127.0.0.1', '2026-03-02 11:52:19'),
(60, 6, 'action', 'job', 16, 'Assigned job \'Post Requirement 2\' to recruiter ID 16', '127.0.0.1', '2026-03-02 12:00:40'),
(61, 6, 'logout', 'user', 6, 'User logged out', '127.0.0.1', '2026-03-02 12:05:14'),
(62, 8, 'login', 'user', 8, 'User logged in', '127.0.0.1', '2026-03-02 12:05:27'),
(63, 1, 'action', 'user', 16, 'Updated user ID 16', '127.0.0.1', '2026-03-02 12:06:02'),
(64, 8, 'logout', 'user', 8, 'User logged out', '127.0.0.1', '2026-03-02 12:06:07'),
(65, 16, 'login', 'user', 16, 'User logged in', '127.0.0.1', '2026-03-02 12:06:13'),
(66, 16, 'logout', 'user', 16, 'User logged out', '127.0.0.1', '2026-03-02 12:31:15'),
(67, 14, 'login', 'user', 14, 'User logged in', '127.0.0.1', '2026-03-02 12:31:31'),
(68, 14, 'logout', 'user', 14, 'User logged out', '127.0.0.1', '2026-03-02 12:32:34'),
(69, 8, 'login', 'user', 8, 'User logged in', '127.0.0.1', '2026-03-02 12:32:48'),
(70, 8, 'logout', 'user', 8, 'User logged out', '127.0.0.1', '2026-03-02 12:32:52'),
(71, 1, 'action', 'candidate', 1, 'Reassigned candidate ID 1 to job: Post Requirement 2', '127.0.0.1', '2026-03-02 12:36:24'),
(72, 1, 'action', 'candidate', 1, 'Updated candidate: Aarav Joshi', '127.0.0.1', '2026-03-02 12:36:24'),
(73, 1, 'logout', 'user', 1, 'User logged out', '127.0.0.1', '2026-03-02 12:37:00');

-- --------------------------------------------------------

--
-- Table structure for table `candidates`
--

CREATE TABLE `candidates` (
  `id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `recruiter_id` int(11) NOT NULL,
  `allocated_at` datetime DEFAULT NULL COMMENT 'When recruiter allocated this candidate to the job',
  `user_id` int(11) DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `current_company` varchar(150) DEFAULT NULL,
  `current_designation` varchar(150) DEFAULT NULL,
  `experience_years` decimal(4,1) DEFAULT 0.0,
  `notice_period` int(3) DEFAULT NULL COMMENT 'in days',
  `current_ctc` decimal(10,2) DEFAULT NULL,
  `expected_ctc` decimal(10,2) DEFAULT NULL,
  `linkedin_url` varchar(255) DEFAULT NULL,
  `resume_url` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verification_details` text DEFAULT NULL,
  `resume_path` varchar(255) DEFAULT NULL,
  `source` enum('linkedin','naukri','referral','portal','direct','other') DEFAULT 'direct',
  `skills` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `current_stage_id` int(11) NOT NULL DEFAULT 1,
  `overall_status` enum('active','rejected','joined','withdrawn') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `candidates`
--

INSERT INTO `candidates` (`id`, `job_id`, `recruiter_id`, `allocated_at`, `user_id`, `full_name`, `email`, `phone`, `location`, `current_company`, `current_designation`, `experience_years`, `notice_period`, `current_ctc`, `expected_ctc`, `linkedin_url`, `resume_url`, `is_verified`, `verification_details`, `resume_path`, `source`, `skills`, `notes`, `current_stage_id`, `overall_status`, `created_at`, `updated_at`) VALUES
(1, 16, 16, '2026-02-25 07:33:10', NULL, 'Aarav Joshi', 'aarav.joshi@email.com', '9611001001', 'Pune', 'Infosys', 'Software Engineer', 4.5, 30, 750000.00, 1200000.00, '', '', 0, NULL, NULL, 'linkedin', 'PHP, Laravel, MySQL, Git', 'Strong profile, good communication\n[Job Reassignment] 2026-03-02 08:06:24 - Assigned to job: Post Requirement 2 (ID: 16) by Super Admin', 3, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(2, 1, 8, '2026-02-25 07:33:10', NULL, 'Bhavna Thakur', 'bhavna.t@email.com', '9611001002', 'Bangalore', 'Wipro', 'Senior Developer', 5.0, 60, 900000.00, 1400000.00, NULL, NULL, 0, NULL, NULL, 'naukri', 'PHP, Symfony, REST APIs', 'Notice period issue', 2, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(3, 1, 9, '2026-02-25 07:33:10', NULL, 'Chirag Patel', 'chirag.patel@email.com', '9611001003', 'Ahmedabad', 'TCS', 'Tech Lead', 7.0, 45, 1200000.00, 1500000.00, NULL, NULL, 0, NULL, NULL, 'referral', 'PHP, Laravel, AWS, Docker', 'Excellent tech skills', 4, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(4, 1, 9, '2026-02-25 07:33:10', NULL, 'Divya Menon', 'divya.menon@email.com', '9611001004', 'Chennai', 'HCL', 'PHP Developer', 3.0, 15, 600000.00, 900000.00, NULL, NULL, 0, NULL, NULL, 'portal', 'PHP, CodeIgniter, jQuery', 'Needs assessment', 1, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(5, 1, 8, '2026-02-25 07:33:10', NULL, 'Eshan Kapoor', 'eshan.k@email.com', '9611001005', 'Delhi', 'Freelance', 'Full Stack Developer', 4.0, 0, 0.00, 1100000.00, NULL, NULL, 0, NULL, NULL, 'direct', 'PHP, Node.js, React, MySQL', 'Currently freelancing', 5, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(6, 2, 8, '2026-02-25 07:33:10', NULL, 'Fiona D\'souza', 'fiona.dsouza@email.com', '9611001006', 'Goa', 'Startups', 'Frontend Developer', 3.5, 30, 550000.00, 850000.00, NULL, NULL, 0, NULL, NULL, 'linkedin', 'React, JS, HTML/CSS, TypeScript', 'Good portfolio', 3, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(7, 2, 11, '2026-02-25 07:33:10', NULL, 'Gaurav Sharma', 'gaurav.s@email.com', '9611001007', 'Noida', 'Accenture', 'UI Developer', 4.0, 45, 700000.00, 1000000.00, NULL, NULL, 0, NULL, NULL, 'naukri', 'React, Angular, Vue, REST', 'Available for F2F', 2, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(8, 3, 10, '2026-02-25 07:33:10', NULL, 'Hema Krishnan', 'hema.k@email.com', '9611001008', 'Mumbai', 'Deloitte', 'HR Manager', 6.0, 30, 1100000.00, 1400000.00, NULL, NULL, 0, NULL, NULL, 'referral', 'HRBP, Talent, L&D, Payroll', 'Strong HRBP experience', 4, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(9, 3, 10, '2026-02-25 07:33:10', NULL, 'Ishaan Malhotra', 'ishaan.m@email.com', '9611001009', 'Navi Mumbai', 'HDFC Bank', 'HR Executive', 3.5, 15, 550000.00, 800000.00, NULL, NULL, 0, NULL, NULL, 'portal', 'Recruitment, HR operations', 'Junior profile', 1, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(10, 4, 9, '2026-02-25 07:33:10', NULL, 'Jaya Srinivas', 'jaya.sri@email.com', '9611001010', 'Delhi', 'BigBasket', 'Regional Sales Manager', 8.0, 60, 1400000.00, 1800000.00, NULL, NULL, 0, NULL, NULL, 'linkedin', 'B2C, team management, retail', 'Top priority candidate', 4, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(11, 4, 9, '2026-02-25 07:33:10', NULL, 'Kiran Bajaj', 'kiran.bajaj@email.com', '9611001011', 'Gurugram', 'Flipkart', 'Sales Manager', 6.0, 30, 1100000.00, 1500000.00, NULL, NULL, 0, NULL, NULL, 'naukri', 'Retail ops, SAP, CRM', 'Interview scheduled', 3, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(12, 5, 8, '2026-02-25 07:33:10', NULL, 'Lakshmi Nair', 'lakshmi.n@email.com', '9611001012', 'Hyderabad', 'Zoho', 'Sr DevOps Engineer', 5.0, 45, 1100000.00, 1500000.00, NULL, NULL, 0, NULL, NULL, 'linkedin', 'AWS, Kubernetes, CI/CD, Terraform', 'Strong AWS certs', 3, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(13, 5, 8, '2026-02-25 07:33:10', NULL, 'Manoj Tiwari', 'manoj.t@email.com', '9611001013', 'Pune', 'Cognizant', 'DevOps Engineer', 4.0, 30, 900000.00, 1200000.00, NULL, NULL, 0, NULL, NULL, 'naukri', 'GCP, Docker, Jenkins', 'Notice period 30 days', 2, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(14, 6, 10, '2026-02-25 07:33:10', 14, 'Neha Agarwal', 'neha.agarwal@email.com', '9611001014', 'Mumbai', 'PwC', 'Finance Analyst', 3.0, 30, 600000.00, 850000.00, NULL, NULL, 0, NULL, NULL, 'referral', 'Excel, Tally, Financial modeling', 'CPA cleared', 5, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(15, 6, 10, '2026-02-25 07:33:10', NULL, 'Om Prakash', 'om.prakash@email.com', '9611001015', 'Delhi', 'KPMG', 'Junior Analyst', 2.0, 15, 450000.00, 650000.00, NULL, NULL, 0, NULL, NULL, 'portal', 'Excel, Tally, SAP', 'Fresh hire potential', 2, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(16, 8, 10, '2026-02-25 07:33:10', NULL, 'Pooja Iyer', 'pooja.iyer@email.com', '9611001016', 'Chennai', 'Apollo Hospitals', 'HR Recruiter', 4.0, 30, 550000.00, 800000.00, NULL, NULL, 0, NULL, NULL, 'direct', 'Healthcare recruitment, ATS', 'Domain expert', 4, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(17, 8, 10, '2026-02-25 07:33:10', NULL, 'Qureshi Aslam', 'qureshi.a@email.com', '9611001017', 'Chennai', 'Fortis', 'Talent Acquisition Exec', 3.0, 15, 480000.00, 700000.00, NULL, NULL, 0, NULL, NULL, 'linkedin', 'Volume hiring, healthcare', 'Good at bulk hiring', 3, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(18, 1, 8, '2026-02-25 07:33:10', NULL, 'Rahul Desai', 'rahul.desai@email.com', '9611001018', 'Bangalore', 'Mphasis', 'PHP Developer', 6.0, 60, 950000.00, 1300000.00, NULL, NULL, 0, NULL, NULL, 'naukri', 'PHP, Laravel, Agile', 'Was hired before - rejoining interest', 6, 'joined', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(19, 2, 9, '2026-02-25 07:33:10', NULL, 'Sneha Pillai', 'sneha.pillai@email.com', '9611001019', 'Kochi', 'UST Global', 'React Developer', 3.0, 30, 600000.00, 900000.00, NULL, NULL, 0, NULL, NULL, 'portal', 'React, Redux, GraphQL', NULL, 7, 'rejected', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(20, 4, 9, '2026-02-25 07:33:10', NULL, 'Tarun Saxena', 'tarun.saxena@email.com', '9611001020', 'Lucknow', 'Reliance Retail', 'Sales Executive', 4.0, 45, 750000.00, 1100000.00, NULL, NULL, 0, NULL, NULL, 'referral', 'Retail, B2C, CRM', 'Good culture fit', 7, 'rejected', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(21, 3, 10, '2026-02-25 07:33:10', NULL, 'Uma Shankar', 'uma.shankar@email.com', '9611001021', 'Hyderabad', 'Byju\'s', 'HRBP', 5.0, 30, 850000.00, 1100000.00, NULL, NULL, 0, NULL, NULL, 'linkedin', 'HRBP, talent management, HRMS', 'High potential candidate', 6, 'joined', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(22, 5, 8, '2026-02-25 07:33:10', NULL, 'Vijay Rawat', 'vijay.rawat@email.com', '9611001022', 'Bangalore', 'Capgemini', 'Cloud Engineer', 5.5, 0, 1000000.00, 1400000.00, NULL, NULL, 0, NULL, NULL, 'direct', 'Azure, Terraform, Ansible, Docker', 'Immediately available', 5, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(23, 1, 8, '2026-02-25 07:33:10', NULL, 'Karnika Singh', 'karnika.s@email.com', '9611001023', 'Mumbai', 'Tech Mahindra', 'Senior Developer', 6.0, 30, 1100000.00, 1600000.00, NULL, NULL, 0, NULL, NULL, 'referral', 'PHP, Laravel, Vue.js', 'Pending Senior TL review', 9, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48'),
(24, 1, 8, '2026-02-25 07:33:10', NULL, 'Zaid Khan', 'zaid.khan@email.com', '9611001024', 'Bangalore', 'IBM', 'Full Stack Dev', 4.0, 60, 800000.00, 1300000.00, NULL, NULL, 0, NULL, NULL, 'linkedin', 'PHP, React, MySQL', 'Shared with Client', 10, 'active', '2026-02-25 07:33:10', '2026-03-04 16:54:48');

-- --------------------------------------------------------

--
-- Table structure for table `candidate_communications`
--

CREATE TABLE `candidate_communications` (
  `id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `recruiter_id` int(11) NOT NULL,
  `type` enum('email','call','linkedin_inmail','portal_message','meeting','whatsapp','other') NOT NULL DEFAULT 'email',
  `direction` enum('inbound','outbound') NOT NULL DEFAULT 'outbound',
  `subject` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `candidate_documents`
--

CREATE TABLE `candidate_documents` (
  `id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `document_type` varchar(100) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `candidate_pipeline`
--

CREATE TABLE `candidate_pipeline` (
  `id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `stage_id` int(11) NOT NULL,
  `moved_by` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `interview_date` datetime DEFAULT NULL,
  `status` enum('passed','failed','pending','scheduled') NOT NULL DEFAULT 'pending',
  `moved_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `candidate_pipeline`
--

INSERT INTO `candidate_pipeline` (`id`, `candidate_id`, `stage_id`, `moved_by`, `comment`, `interview_date`, `status`, `moved_at`) VALUES
(1, 1, 1, 8, 'Candidate applied via LinkedIn', NULL, 'passed', '2026-01-10 09:00:00'),
(2, 1, 2, 8, 'Resume shortlisted, call scheduled', NULL, 'passed', '2026-01-12 11:00:00'),
(3, 1, 3, 8, 'HR interview done, moving to panel', '2026-02-25 14:00:00', 'scheduled', '2026-02-25 14:00:00'),
(4, 2, 1, 8, 'Sourced from Naukri', NULL, 'passed', '2026-01-11 10:00:00'),
(5, 2, 2, 8, 'Screening call scheduled', NULL, 'pending', '2026-01-14 10:00:00'),
(6, 3, 1, 9, 'Referred by existing employee', NULL, 'passed', '2026-01-08 09:30:00'),
(7, 3, 2, 9, 'Passed screening', NULL, 'passed', '2026-01-10 11:00:00'),
(8, 3, 3, 9, 'Interview done, strong candidate', NULL, 'passed', '2026-01-14 15:00:00'),
(9, 3, 4, 9, 'Technical round scheduled', '2026-02-26 10:30:00', 'scheduled', '2026-02-26 10:30:00'),
(10, 5, 1, 8, 'Self-applied', NULL, 'passed', '2026-01-05 09:00:00'),
(11, 5, 2, 8, 'Passed HR screening', NULL, 'passed', '2026-01-07 11:00:00'),
(12, 5, 3, 8, 'Interview done', NULL, 'passed', '2026-01-10 14:00:00'),
(13, 5, 4, 8, 'Technical cleared', NULL, 'passed', '2026-01-14 15:00:00'),
(14, 5, 5, 8, 'Offer letter prepared', NULL, 'pending', '2026-01-18 10:00:00'),
(15, 6, 3, 8, 'Panel interview scheduled', '2026-02-24 16:00:00', 'scheduled', '2026-02-24 16:00:00'),
(16, 11, 3, 9, 'Second round with VP Sales', '2026-02-24 11:30:00', 'scheduled', '2026-02-24 11:30:00'),
(17, 10, 1, 9, 'Sourced from LinkedIn', NULL, 'passed', '2026-01-09 09:00:00'),
(18, 10, 2, 9, 'Screening passed', NULL, 'passed', '2026-01-11 10:00:00'),
(19, 10, 3, 9, 'Interview done, excellent candidate', NULL, 'passed', '2026-01-14 14:00:00'),
(20, 10, 4, 9, 'Technical cleared', NULL, 'pending', '2026-01-17 10:00:00'),
(21, 14, 1, 10, 'Referred', NULL, 'passed', '2026-01-08 09:00:00'),
(22, 14, 2, 10, 'Screening done', NULL, 'passed', '2026-01-10 10:00:00'),
(23, 14, 3, 10, 'Interview cleared', NULL, 'passed', '2026-01-13 14:00:00'),
(24, 14, 4, 10, 'Technical passed', NULL, 'passed', '2026-01-15 15:00:00'),
(25, 14, 5, 10, 'Offer extended', NULL, 'pending', '2026-01-18 10:00:00'),
(26, 18, 6, 8, 'Candidate joined', NULL, 'passed', '2026-01-02 09:00:00'),
(27, 21, 6, 10, 'Candidate joined on 2026-01-15', NULL, 'passed', '2026-01-15 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `candidate_seniortl_approvals`
--

CREATE TABLE `candidate_seniortl_approvals` (
  `id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `approved_by` int(11) NOT NULL COMMENT 'Senior TL or Dept Head user_id',
  `approval_notes` text DEFAULT NULL COMMENT 'Optional notes from Senior TL verification',
  `approved_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `company_name` varchar(150) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `bde_id` int(11) NOT NULL,
  `status` enum('active','inactive','prospect') NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `company_name`, `contact_person`, `email`, `phone`, `industry`, `address`, `bde_id`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'TechNova Solutions', 'Arjun Kapoor', 'arjun@technova.com', '9700001001', 'Information Technology', 'Bangalore, KA', 2, 'active', 'Key enterprise client, hiring in bulk', '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(2, 'GlobalFinance Ltd', 'Sonia Gupta', 'sonia@globalfin.com', '9700001002', 'Finance & Banking', 'Mumbai, MH', 2, 'active', 'Quarterly hiring cycle', '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(3, 'RetailMart India', 'Deepak Bose', 'deepak@retailmart.in', '9700001003', 'Retail & E-Commerce', 'Delhi, DL', 3, 'active', 'Seasonal spikes expected', '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(4, 'CloudSys Technologies', 'Nisha Reddy', 'nisha@cloudsys.io', '9700001004', 'SaaS', 'Hyderabad, TS', 3, 'prospect', 'Initial discussion done', '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(5, 'MediCare Hospitals', 'Suresh Menon', 'suresh@medicare.in', '9700001005', 'Healthcare', 'Chennai, TN', 2, 'active', 'Expanding rapidly', '2026-02-25 07:33:10', '2026-02-25 07:33:10');

-- --------------------------------------------------------

--
-- Table structure for table `client_submissions`
--

CREATE TABLE `client_submissions` (
  `id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `bde_id` int(11) NOT NULL,
  `status` enum('submitted','interviewing','rejected','approved') NOT NULL DEFAULT 'submitted',
  `feedback` text DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `client_submissions`
--

INSERT INTO `client_submissions` (`id`, `candidate_id`, `client_id`, `bde_id`, `status`, `feedback`, `submitted_at`, `updated_at`) VALUES
(1, 24, 1, 2, 'submitted', 'Awaiting client feedback on technical interview.', '2026-02-25 07:33:10', '2026-02-25 07:33:10');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `head_user_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `head_user_id`, `description`, `is_active`, `created_at`) VALUES
(1, 'Information Technology', 4, 'IT and Software Engineering roles', 1, '2026-02-25 07:33:10'),
(2, 'Human Resources', 5, 'HR and Talent Management roles', 1, '2026-02-25 07:33:10'),
(3, 'Sales & Marketing', NULL, 'Sales, BD and Marketing roles', 1, '2026-02-25 07:33:10'),
(4, 'Finance & Accounts', NULL, 'Finance and Accounting roles', 1, '2026-02-25 07:33:10'),
(5, 'Operations', NULL, 'Operations and Supply Chain roles', 1, '2026-02-25 07:33:10'),
(6, 'Medical', 4, 'Healthcare and Clinical roles', 1, '2026-02-25 07:33:10'),
(7, 'Educational', NULL, 'Academic and Teaching roles', 1, '2026-02-25 07:33:10'),
(8, 'Manufacturing', NULL, 'Factory and Engineering roles', 1, '2026-02-25 07:33:10');

-- --------------------------------------------------------

--
-- Table structure for table `interviews`
--

CREATE TABLE `interviews` (
  `id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `interviewer_id` int(11) NOT NULL,
  `interview_date` datetime NOT NULL,
  `type` enum('HR Screening','Technical Round 1','Technical Round 2','Managerial','Client Interview','Final Round') NOT NULL DEFAULT 'Technical Round 1',
  `status` enum('scheduled','completed','cancelled','rescheduled') NOT NULL DEFAULT 'scheduled',
  `location_url` varchar(255) DEFAULT NULL COMMENT 'Meeting link or office address',
  `feedback` text DEFAULT NULL,
  `candidate_confirmed_at` datetime DEFAULT NULL COMMENT 'When candidate confirmed attendance',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `interviews`
--

INSERT INTO `interviews` (`id`, `candidate_id`, `job_id`, `interviewer_id`, `interview_date`, `type`, `status`, `location_url`, `feedback`, `candidate_confirmed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 7, '2026-02-25 10:00:00', 'Technical Round 1', 'scheduled', 'https://meet.google.com/abc-defg-hij', NULL, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(2, 3, 1, 7, '2026-02-26 11:30:00', 'Technical Round 1', 'scheduled', 'https://meet.google.com/xyz-pdq-rst', NULL, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(3, 6, 2, 7, '2026-02-24 16:00:00', 'Technical Round 1', 'scheduled', 'Room 302, TechNova HQ', NULL, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(4, 11, 4, 9, '2026-02-24 11:30:00', 'Technical Round 1', 'scheduled', 'https://meet.google.com/mno-pqr-stu', NULL, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(5, 23, 1, 6, '2026-02-27 14:00:00', 'Managerial', 'scheduled', 'https://zoom.us/j/123456789', 'Pending Senior TL review but tentatively scheduled.', NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `client_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `location` varchar(150) DEFAULT NULL,
  `job_type` enum('full-time','part-time','contract','freelance','internship') NOT NULL DEFAULT 'full-time',
  `experience_min` int(3) DEFAULT 0,
  `experience_max` int(3) DEFAULT 5,
  `salary_min` decimal(10,2) DEFAULT NULL,
  `salary_max` decimal(10,2) DEFAULT NULL,
  `openings` int(5) NOT NULL DEFAULT 1,
  `status` enum('open','closed','on-hold','cancelled','requirement') NOT NULL DEFAULT 'open',
  `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `created_by` int(11) NOT NULL,
  `deadline` date DEFAULT NULL,
  `jd_finalized` tinyint(1) NOT NULL DEFAULT 0,
  `workflow_initiated` tinyint(1) NOT NULL DEFAULT 0,
  `is_requirement` tinyint(1) NOT NULL DEFAULT 0,
  `converted_to_job_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `title`, `client_id`, `department_id`, `description`, `requirements`, `location`, `job_type`, `experience_min`, `experience_max`, `salary_min`, `salary_max`, `openings`, `status`, `priority`, `created_by`, `deadline`, `jd_finalized`, `workflow_initiated`, `is_requirement`, `converted_to_job_id`, `created_at`, `updated_at`) VALUES
(1, 'Senior PHP Developer', 1, 1, 'We are looking for an experienced PHP developer to join TechNova.', 'PHP, Laravel, MySQL, API development', 'Bangalore', 'full-time', 3, 8, 800000.00, 1500000.00, 3, 'open', 'high', 2, '2026-03-30', 1, 1, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(2, 'React.js Frontend Engineer', 1, 1, 'Frontend engineer with React.js expertise for client-facing products.', 'React, Redux, REST APIs, Webpack', 'Bangalore', 'full-time', 2, 6, 600000.00, 1200000.00, 2, 'open', 'high', 2, '2026-04-15', 1, 1, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(3, 'HR Business Partner', 2, 2, 'HRBP to manage talent acquisition and employee relations at GlobalFinance.', 'HR strategy, people management, L&D', 'Mumbai', 'full-time', 4, 9, 700000.00, 1200000.00, 1, 'open', 'medium', 2, '2026-04-01', 1, 1, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(4, 'Sales Manager – Retail', 3, 2, 'Drive retail sales operations for RetailMart across North India.', 'B2C sales, team management, retail ops', 'Delhi', 'full-time', 0, 5, NULL, NULL, 2, 'open', 'urgent', 3, '2026-03-20', 0, 0, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 13:24:46'),
(5, 'DevOps Engineer', 1, 1, 'Set up and maintain CI/CD pipelines and cloud infra for TechNova.', 'AWS, Docker, Kubernetes, Jenkins, Terraform', 'Remote', 'full-time', 3, 7, 1000000.00, 1800000.00, 1, 'open', 'medium', 2, '2026-04-30', 1, 1, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(6, 'Finance Analyst', 2, 4, 'Analyse financial data and prepare reports for senior management.', 'Excel, Tally, financial modeling, CPA preferred', 'Mumbai', 'full-time', 2, 5, 500000.00, 900000.00, 2, 'open', 'low', 2, '2026-05-01', 1, 1, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(7, 'Staff Nurse (ICU)', 5, 6, 'Handle critical patients in ICU at MediCare Hospitals.', 'B.Sc Nursing, ICU experience, ACLS certification', 'Chennai', 'full-time', 2, 8, 300000.00, 600000.00, 5, 'open', 'high', 2, '2026-03-25', 1, 1, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(8, 'Senior Consultant Surgeon', 5, 6, 'Lead surgery department activities.', 'MS General Surgery, 10+ years experience', 'Chennai', 'full-time', 10, 20, 2000000.00, 3500000.00, 1, 'open', 'urgent', 2, '2026-04-10', 0, 0, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(9, 'Assistant Professor - CS', 4, 7, 'Teach computer science subjects at CloudSys University.', 'PhD in CS, teaching experience, research papers', 'Hyderabad', 'full-time', 3, 10, 1200000.00, 1800000.00, 2, 'open', 'medium', 3, '2026-05-01', 1, 1, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(10, 'Primary School Teacher', 4, 7, 'Teach core subjects to primary students.', 'B.Ed, CTET qualified, fluent English', 'Hyderabad', 'full-time', 2, 8, 400000.00, 700000.00, 4, 'open', 'low', 3, '2026-03-15', 1, 0, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(11, 'Production Supervisor', 1, 8, 'Supervise manufacturing line for TechNova Hardware division.', 'B.Tech Mechanical, Lean Six Sigma preferred', 'Gurgaon', 'full-time', 5, 12, 800000.00, 1400000.00, 2, 'open', 'high', 2, '2026-04-30', 1, 1, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(12, 'Quality Control Engineer', 1, 8, 'Ensures product quality matches international standards.', 'QA/QC experience in manufacturing, ISO standards', 'Gurgaon', 'full-time', 3, 8, 600000.00, 1000000.00, 3, 'open', 'medium', 2, '2026-04-20', 0, 0, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(13, 'Graphic Designer', 1, 1, 'Brand identity and UI/UX design support.', 'Photoshop, Illustrator, Figma', 'Remote', 'contract', 2, 5, 400000.00, 700000.00, 1, 'open', 'medium', 13, '2026-03-15', 0, 0, 0, NULL, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(14, 'Post Requirement', 1, 2, 'Post Requirement Post Requirement Post Requirement Post Requirement', '', '', 'full-time', 0, 5, NULL, NULL, 1, 'open', 'medium', 13, NULL, 0, 0, 0, NULL, '2026-03-02 11:18:21', '2026-03-02 11:18:21'),
(15, 'Post Requirement 2', 1, 4, 'Post Requirement Post Requirement Post Requirement Post Requirement', '', '', 'full-time', 0, 5, NULL, NULL, 1, 'closed', 'high', 13, NULL, 0, 0, 1, 16, '2026-03-02 11:35:23', '2026-03-02 11:43:56'),
(16, 'Post Requirement 2', 1, 4, 'Post Requirement Post Requirement Post Requirement Post Requirement', 'PHP', 'Test Location', 'full-time', 0, 5, NULL, NULL, 1, 'open', 'high', 2, '2026-03-27', 0, 0, 0, NULL, '2026-03-02 11:43:56', '2026-03-02 11:45:15');

-- --------------------------------------------------------

--
-- Table structure for table `job_assignments`
--

CREATE TABLE `job_assignments` (
  `id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `teamlead_id` int(11) DEFAULT NULL,
  `recruiter_id` int(11) DEFAULT NULL,
  `assigned_by` int(11) NOT NULL,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `job_assignments`
--

INSERT INTO `job_assignments` (`id`, `job_id`, `teamlead_id`, `recruiter_id`, `assigned_by`, `assigned_at`, `status`) VALUES
(1, 1, 6, 8, 4, '2026-02-25 07:33:10', 'active'),
(2, 1, 6, 9, 4, '2026-02-25 07:33:10', 'active'),
(3, 2, 6, 8, 4, '2026-02-25 07:33:10', 'active'),
(4, 2, 6, 11, 4, '2026-02-25 07:33:10', 'active'),
(5, 3, 7, 10, 5, '2026-02-25 07:33:10', 'active'),
(6, 4, 6, 9, 4, '2026-02-25 07:33:10', 'active'),
(7, 5, 6, 8, 4, '2026-02-25 07:33:10', 'active'),
(8, 6, 7, 10, 5, '2026-02-25 07:33:10', 'active'),
(9, 8, 7, 10, 5, '2026-02-25 07:33:10', 'active'),
(10, 13, 6, 8, 4, '2026-02-25 07:33:10', 'active'),
(11, 4, 7, 8, 1, '2026-02-25 15:52:45', 'active'),
(12, 12, 7, 8, 1, '2026-02-25 15:58:38', 'active'),
(13, 6, 7, 8, 1, '2026-02-25 16:36:23', 'active'),
(14, 16, 15, 16, 6, '2026-03-02 12:00:40', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `job_collaborations`
--

CREATE TABLE `job_collaborations` (
  `id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `shared_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `job_collaborations`
--

INSERT INTO `job_collaborations` (`id`, `job_id`, `department_id`, `shared_by`, `created_at`) VALUES
(2, 4, 3, 1, '2026-02-25 13:24:46'),
(3, 16, 6, 2, '2026-03-02 11:45:15');

-- --------------------------------------------------------

--
-- Table structure for table `job_tl_analysis`
--

CREATE TABLE `job_tl_analysis` (
  `id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `teamlead_id` int(11) NOT NULL,
  `analysis_notes` text DEFAULT NULL COMMENT 'TL analysis of hiring needs',
  `analyzed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `link`, `is_read`, `created_at`) VALUES
(1, 6, 'New Job Assigned', 'Job \"Senior PHP Developer\" has been assigned to your team.', 'info', 'pages/jobs.php?id=1', 0, '2026-02-25 07:33:10'),
(2, 8, 'New Job Assigned', 'You have been assigned to recruit for \"Senior PHP Developer\".', 'info', 'pages/jobs.php?id=1', 0, '2026-02-25 07:33:10'),
(3, 8, 'Candidate Stage Update', 'Candidate Aarav Joshi has been moved to Interview stage.', 'success', 'pages/candidate-detail.php?id=1', 1, '2026-02-25 07:33:10'),
(4, 9, 'New Job Assigned', 'You have been assigned to recruit for \"Sales Manager – Retail\".', 'info', 'pages/jobs.php?id=4', 0, '2026-02-25 07:33:10'),
(5, 10, 'Candidate Joined', 'Candidate Uma Shankar has successfully joined at GlobalFinance.', 'success', 'pages/candidate-detail.php?id=21', 0, '2026-02-25 07:33:10'),
(6, 4, 'New Client Added', 'BDE Raj Sharma added a new client: TechNova Solutions.', 'info', 'pages/clients.php?id=1', 1, '2026-02-25 07:33:10'),
(7, 2, 'Job Status Update', 'Job \"Data Scientist\" (CloudSys) is currently on hold.', 'warning', 'pages/jobs.php?id=7', 0, '2026-02-25 07:33:10'),
(8, 1, 'New User Registered', 'New recruiter Sneha Kapoor has been added to the system.', 'info', 'pages/users.php', 1, '2026-02-25 07:33:10'),
(9, 8, 'Interview Reminder', 'Interview for Aarav Joshi is scheduled for tomorrow.', 'warning', 'pages/candidate-detail.php?id=1', 0, '2026-02-25 07:33:10'),
(10, 10, 'Offer Stage', 'Candidate Neha Agarwal has reached the Offer stage for Finance Analyst.', 'success', 'pages/candidate-detail.php?id=14', 0, '2026-02-25 07:33:10'),
(11, 5, 'New Job Shared', 'A new job \'Sales Manager – Retail\' has been shared with your department for collaboration.', 'info', 'pages/jobs.php', 0, '2026-02-25 13:03:22'),
(12, 7, 'Job Assigned', 'You have been assigned as TL for: Sales Manager – Retail', 'info', 'pages/jobs.php', 0, '2026-02-25 15:52:45'),
(13, 8, 'Job Assigned', 'You have been assigned to recruit for: Sales Manager – Retail', 'info', 'pages/jobs.php', 0, '2026-02-25 15:52:45'),
(14, 7, 'Job Assigned', 'You have been assigned as TL for: Quality Control Engineer', 'info', 'pages/jobs.php', 1, '2026-02-25 15:58:38'),
(15, 8, 'Job Assigned', 'You have been assigned to recruit for: Quality Control Engineer', 'info', 'pages/jobs.php', 0, '2026-02-25 15:58:38'),
(16, 7, 'Job Assigned', 'You have been assigned as TL for: Finance Analyst', 'info', 'pages/jobs.php', 0, '2026-02-25 16:36:23'),
(17, 8, 'Job Assigned', 'You have been assigned to recruit for: Finance Analyst', 'info', 'pages/jobs.php', 0, '2026-02-25 16:36:23'),
(18, 5, 'New Job Posted', 'New job \'Post Requirement\' has been assigned to your department.', 'info', 'pages/jobs.php', 0, '2026-03-02 11:18:21'),
(19, 2, 'New Client Requirement', 'Client has submitted a new hiring requirement: Post Requirement', 'warning', 'dashboard/bde.php', 0, '2026-03-02 11:18:21'),
(20, 2, 'New Client Requirement', 'Client has submitted a new hiring requirement: Post Requirement 2', 'warning', 'pages/client-requirements.php', 0, '2026-03-02 11:35:23'),
(21, 15, 'Job Assigned', 'You have been assigned as TL for: Post Requirement 2', 'info', 'pages/jobs.php', 0, '2026-03-02 12:00:40'),
(22, 16, 'Job Assigned', 'You have been assigned to recruit for: Post Requirement 2', 'info', 'pages/jobs.php', 0, '2026-03-02 12:00:40'),
(23, 16, 'Candidate Assigned', 'Candidate \'Aarav Joshi\' has been assigned to you for job: Post Requirement 2', 'info', 'http://localhost:8080/ats/pages/candidate-detail.php?id=1', 0, '2026-03-02 12:36:24');

-- --------------------------------------------------------

--
-- Table structure for table `pipeline_stages`
--

CREATE TABLE `pipeline_stages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#6c757d',
  `sort_order` int(3) NOT NULL DEFAULT 0,
  `is_final` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pipeline_stages`
--

INSERT INTO `pipeline_stages` (`id`, `name`, `color`, `sort_order`, `is_final`) VALUES
(1, 'Applied', '#6c757d', 1, 0),
(2, 'Screening', '#0d6efd', 4, 0),
(3, 'Interview', '#fd7e14', 5, 0),
(4, 'Technical', '#6610f2', 6, 0),
(5, 'Offer', '#198754', 8, 0),
(6, 'Joined', '#20c997', 9, 1),
(7, 'Rejected', '#dc3545', 10, 1),
(8, 'Internal Review', '#ffc107', 2, 0),
(9, 'Senior TL Review', '#0dcaf0', 3, 0),
(10, 'Client Review', '#6366f1', 7, 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','bde','department','seniortl','teamlead','recruiter','candidate','client') NOT NULL DEFAULT 'recruiter',
  `department_id` int(11) DEFAULT NULL,
  `client_id` int(11) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `department_id`, `client_id`, `phone`, `avatar`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Super Admin', 'admin@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, NULL, '9800000001', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(2, 'Raj Sharma', 'bde@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bde', NULL, NULL, '9800000002', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(3, 'Priya Nair', 'bde2@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bde', NULL, NULL, '9800000003', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(4, 'Amit Singh', 'dept@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'department', 1, NULL, '9800000004', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(5, 'Sunita Rao', 'dept2@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'department', 2, NULL, '9800000005', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(6, 'Senior TL Med', 'seniortl.med@ats.com', '$2y$10$aOFOjD0KFaypRXwXfk43KOvg.qBF1LB7dAI/Td8H7P8bQkhuFO25O', 'seniortl', 6, NULL, '9800000006', NULL, 1, '2026-02-25 07:33:10', '2026-03-02 11:52:05'),
(7, 'Vikram Mehta', 'tl@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teamlead', 1, NULL, '9800000007', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(8, 'Ankit Kumar', 'recruiter@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter', 1, NULL, '9800000008', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(9, 'Senior TL Edu', 'seniortl.edu@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seniortl', 7, NULL, '9800000009', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(10, 'Rohit Verma', 'rec.edu@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter', 7, NULL, '9800000010', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(11, 'Senior TL Mfg', 'seniortl.mfg@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seniortl', 8, NULL, '9800000011', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(12, 'Sneha Kapoor', 'rec.mfg@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter', 8, NULL, '9800000012', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(13, 'Client Admin', 'client@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', NULL, 1, '9800000013', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(14, 'Candidate User', 'candidate@ats.com', '$2y$10$J.E58BYltYP1KPEnoGmUR.bC2W5slnNHYt8yfJI3.xmRME4eqVJk.', 'candidate', 6, NULL, '9800000014', NULL, 1, '2026-02-25 07:33:10', '2026-03-02 11:50:59'),
(15, 'Arvind Kapila', 'tl.med@ats.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teamlead', 6, NULL, '9800000015', NULL, 1, '2026-02-25 07:33:10', '2026-02-25 07:33:10'),
(16, 'Meera Pillai', 'rec.med@ats.com', '$2y$10$cLn1VSpabrbSPI3TomzV3eoFgSQ2/VLIWP0ow9Ohhr2fCfrLW8Ase', 'recruiter', 6, NULL, '9800000016', NULL, 1, '2026-02-25 07:33:10', '2026-03-02 12:06:02');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `candidate_communications`
--
ALTER TABLE `candidate_communications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_candidate_communications_candidate` (`candidate_id`),
  ADD KEY `idx_candidate_communications_recruiter` (`recruiter_id`);

--
-- Indexes for table `candidate_documents`
--
ALTER TABLE `candidate_documents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `candidate_pipeline`
--
ALTER TABLE `candidate_pipeline`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `candidate_seniortl_approvals`
--
ALTER TABLE `candidate_seniortl_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_candidate_approval` (`candidate_id`),
  ADD KEY `idx_seniortl_approvals_candidate` (`candidate_id`),
  ADD KEY `idx_seniortl_approvals_approved_by` (`approved_by`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `client_submissions`
--
ALTER TABLE `client_submissions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `interviews`
--
ALTER TABLE `interviews`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_is_requirement` (`is_requirement`),
  ADD KEY `idx_converted_to_job` (`converted_to_job_id`);

--
-- Indexes for table `job_assignments`
--
ALTER TABLE `job_assignments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `job_collaborations`
--
ALTER TABLE `job_collaborations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_id` (`job_id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `job_tl_analysis`
--
ALTER TABLE `job_tl_analysis`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_job_tl` (`job_id`,`teamlead_id`),
  ADD KEY `idx_job_tl_analysis_job` (`job_id`),
  ADD KEY `idx_job_tl_analysis_tl` (`teamlead_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pipeline_stages`
--
ALTER TABLE `pipeline_stages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `candidate_communications`
--
ALTER TABLE `candidate_communications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `candidate_documents`
--
ALTER TABLE `candidate_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `candidate_pipeline`
--
ALTER TABLE `candidate_pipeline`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `candidate_seniortl_approvals`
--
ALTER TABLE `candidate_seniortl_approvals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `client_submissions`
--
ALTER TABLE `client_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `interviews`
--
ALTER TABLE `interviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `job_assignments`
--
ALTER TABLE `job_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `job_collaborations`
--
ALTER TABLE `job_collaborations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `job_tl_analysis`
--
ALTER TABLE `job_tl_analysis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `pipeline_stages`
--
ALTER TABLE `pipeline_stages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `candidate_communications`
--
ALTER TABLE `candidate_communications`
  ADD CONSTRAINT `fk_comm_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comm_recruiter` FOREIGN KEY (`recruiter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `candidate_seniortl_approvals`
--
ALTER TABLE `candidate_seniortl_approvals`
  ADD CONSTRAINT `fk_stl_approval_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_stl_approval_user` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `job_tl_analysis`
--
ALTER TABLE `job_tl_analysis`
  ADD CONSTRAINT `fk_tl_analysis_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tl_analysis_tl` FOREIGN KEY (`teamlead_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
