<?php
/**
 * Application Configuration
 * ATS - Applicant Tracking System
 */

// Temporarily enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// App constants
define('APP_NAME', 'ATS Pro');
define('APP_VERSION', '1.0.0');

// Dynamic BASE_URL calculation
if (!defined('BASE_URL')) {
    $protocol = (isset($_SERVER['HTTPS']) && ($_SERVER['HTTPS'] === 'on' || $_SERVER['HTTPS'] == 1) || 
                 isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $path = str_replace('\\', '/', dirname($script));
    $base_dir = preg_replace('/(\/(pages|dashboard|modules|config|layouts|includes))?$/', '', $path);
    $base_dir = rtrim($base_dir, '/');
    define('BASE_URL', $protocol . "://" . $host . $base_dir);
}
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/assets/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/');

// Role constants
define('ROLE_ADMIN', 'admin');
define('ROLE_BDE', 'bde');
define('ROLE_DEPARTMENT', 'department');
define('ROLE_TEAMLEAD', 'teamlead');
define('ROLE_SENIORTL', 'seniortl');
define('ROLE_RECRUITER', 'recruiter');
define('ROLE_CANDIDATE', 'candidate');
define('ROLE_CLIENT', 'client');

// Role display names
define('ROLE_NAMES', [
    'admin' => 'Administrator',
    'bde' => 'Business Development Executive',
    'department' => 'Department Head',
    'seniortl' => 'Senior Team Lead',
    'teamlead' => 'Team Lead',
    'recruiter' => 'Recruiter',
    'candidate' => 'Candidate',
    'client' => 'Client',
]);

// Role dashboard map
define('ROLE_DASHBOARDS', [
    'admin' => BASE_URL . '/dashboard/admin.php',
    'bde' => BASE_URL . '/dashboard/bde.php',
    'department' => BASE_URL . '/dashboard/department.php',
    'seniortl' => BASE_URL . '/dashboard/seniortl.php',
    'teamlead' => BASE_URL . '/dashboard/teamlead.php',
    'recruiter' => BASE_URL . '/dashboard/recruiter.php',
    'candidate' => BASE_URL . '/pages/candidate-portal.php',
    'client' => BASE_URL . '/dashboard/client.php',
]);

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Autoload config and database
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/helpers.php';
require_once BASE_PATH . '/includes/notifications.php';
require_once BASE_PATH . '/includes/workflow.php';
