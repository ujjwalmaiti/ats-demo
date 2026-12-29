<?php
/**
 * Verification Script: Cross-Department Collaboration
 */
require_once __DIR__ . '/config/config.php';

$db = Database::get();

echo "--- Collaboration Verification ---<br>";

// 1. Setup Test Data
$dept_a_id = 6; // Medical
$dept_b_id = 8; // Manufacturing

// Create a job in Dept A
$stmt = $db->prepare("INSERT INTO jobs (title, client_id, department_id, created_by, status, priority) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->execute(['Test Collaboration Job', 1, $dept_a_id, 1, 'open', 'medium']);
$job_id = $db->lastInsertId();
echo "Created Job ID: $job_id in Dept: $dept_a_id<br>";

// 2. Test Initial Visibility
echo "Checking visibility for Dept B (Should be false): " . (is_job_shared_with_dept($job_id, $dept_b_id) ? "TRUE" : "FALSE") . "<br>";

// 3. Share Job with Dept B
$stmt = $db->prepare("INSERT INTO job_collaborations (job_id, department_id, shared_by) VALUES (?, ?, ?)");
$stmt->execute([$job_id, $dept_b_id, 1]);
echo "Shared Job with Dept B<br>";

// 4. Test Post-Sharing Visibility
echo "Checking visibility for Dept B (Should be true): " . (is_job_shared_with_dept($job_id, $dept_b_id) ? "TRUE" : "FALSE") . "<br>";

// 5. Cleanup
$db->exec("DELETE FROM job_collaborations WHERE job_id = $job_id");
$db->exec("DELETE FROM jobs WHERE id = $job_id");
echo "Cleaned up test data.<br>";
echo "--- Verification Completed ---";
