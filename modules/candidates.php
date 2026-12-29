<?php
/**
 * Candidates AJAX Module
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();
header('Content-Type: application/json');

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();
$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $job_id = (int) ($_POST['job_id'] ?? 0);
    if (!$first_name || !$last_name || !$job_id)
        json_response(false, 'First Name, Last Name and Job are required.');

    // Validate job assignment
    if ($role === 'recruiter') {
        $check = $db->prepare("SELECT 1 FROM job_assignments WHERE job_id=? AND recruiter_id=? AND status='active'");
        $check->execute([$job_id, $uid]);
        if (!$check->fetchColumn())
            json_response(false, 'Not assigned to this job.');
    }

    // Get first stage
    $first_stage = $db->query("SELECT id FROM pipeline_stages ORDER BY sort_order LIMIT 1")->fetchColumn();

    $stmt = $db->prepare("
        INSERT INTO candidates (first_name, last_name, primary_email, secondary_email, primary_phone, secondary_phone, job_id, recruiter_id, allocated_at, current_stage_id, source,
            current_company, current_company_location, current_designation, experience_years, current_ctc, expected_ctc,
            permanent_location, current_location, notice_period, skills, notes, linkedin_url, resume_url, overall_status, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'active',NOW(),NOW())
    ");
    $stmt->execute([
        $first_name,
        $last_name,
        sanitize($_POST['primary_email'] ?? ''),
        sanitize($_POST['secondary_email'] ?? ''),
        sanitize($_POST['primary_phone'] ?? ''),
        sanitize($_POST['secondary_phone'] ?? ''),
        $job_id,
        $uid,
        $first_stage,
        sanitize($_POST['source'] ?? 'direct'),
        sanitize($_POST['current_company'] ?? ''),
        sanitize($_POST['current_company_location'] ?? ''),
        sanitize($_POST['current_designation'] ?? ''),
        (float) ($_POST['experience_years'] ?? 0),
        (float) ($_POST['current_ctc'] ?? 0) ?: null,
        (float) ($_POST['expected_ctc'] ?? 0) ?: null,
        sanitize($_POST['permanent_location'] ?? ''),
        sanitize($_POST['current_location'] ?? ''),
        (int) ($_POST['notice_period'] ?? 0) ?: null,
        sanitize($_POST['skills'] ?? ''),
        sanitize($_POST['notes'] ?? ''),
        sanitize($_POST['linkedin_url'] ?? ''),
        sanitize($_POST['resume_url'] ?? ''),
    ]);

    $cid = $db->lastInsertId();
    log_activity('Added candidate: ' . $first_name . ' ' . $last_name, 'candidate', $cid);
    json_response(true, 'Candidate added successfully.', ['id' => $cid]);
}

if ($action === 'candidate_update_profile') {
    require_role_api([ROLE_CANDIDATE]);
    $uid = get_session_user_id();

    // Get candidate ID for this user
    $stmt = $db->prepare("SELECT id FROM candidates WHERE user_id = ?");
    $stmt->execute([$uid]);
    $cid = (int) $stmt->fetchColumn();
    if (!$cid) {
        json_response(false, 'Profile not found. Please contact support.');
    }

    // Candidate can update: phone, location, current_company, current_designation, experience_years,
    // notice_period, current_ctc, expected_ctc, skills, linkedin_url
    $stmt = $db->prepare("
        UPDATE candidates SET
            primary_phone = ?, secondary_phone = ?, permanent_location = ?, current_location = ?, current_company = ?, current_company_location = ?, current_designation = ?,
            experience_years = ?, notice_period = ?, current_ctc = ?, expected_ctc = ?,
            skills = ?, linkedin_url = ?, updated_at = NOW()
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([
        sanitize($_POST['primary_phone'] ?? ''),
        sanitize($_POST['secondary_phone'] ?? ''),
        sanitize($_POST['permanent_location'] ?? ''),
        sanitize($_POST['current_location'] ?? ''),
        sanitize($_POST['current_company'] ?? ''),
        sanitize($_POST['current_company_location'] ?? ''),
        sanitize($_POST['current_designation'] ?? ''),
        (float) ($_POST['experience_years'] ?? 0),
        (int) ($_POST['notice_period'] ?? 0) ?: null,
        (float) ($_POST['current_ctc'] ?? 0) ?: null,
        (float) ($_POST['expected_ctc'] ?? 0) ?: null,
        sanitize($_POST['skills'] ?? ''),
        sanitize($_POST['linkedin_url'] ?? ''),
        $cid,
        $uid,
    ]);

    log_activity("Candidate updated own profile", 'candidate', $cid);
    json_response(true, 'Profile updated successfully. Changes saved directly to ATS.');
}

if ($action === 'log_communication') {
    require_role_api(['admin', 'recruiter', 'teamlead', 'seniortl', 'department']);
    $candidate_id = (int) ($_POST['candidate_id'] ?? 0);
    $type = sanitize($_POST['type'] ?? 'email');
    $direction = sanitize($_POST['direction'] ?? 'outbound');
    $subject = sanitize($_POST['subject'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');

    $valid_types = ['email', 'call', 'linkedin_inmail', 'portal_message', 'meeting', 'whatsapp', 'other'];
    $valid_directions = ['inbound', 'outbound'];
    if (!$candidate_id || !in_array($type, $valid_types) || !in_array($direction, $valid_directions)) {
        json_response(false, 'Invalid input. Candidate, type, and direction are required.');
    }

    // Verify access: recruiter must own candidate; TL/dept can access candidates in their dept
    $check = $db->prepare("SELECT c.id, c.recruiter_id, j.department_id FROM candidates c JOIN jobs j ON j.id = c.job_id WHERE c.id = ?");
    $check->execute([$candidate_id]);
    $row = $check->fetch();
    if (!$row) {
        json_response(false, 'Candidate not found.');
    }
    if ($role === 'recruiter' && (int) $row['recruiter_id'] !== $uid) {
        json_response(false, 'You can only log communication for your assigned candidates.');
    }
    if (in_array($role, ['teamlead', 'seniortl', 'department']) && (int) $row['department_id'] !== (int) ($_SESSION['dept_id'] ?? 0)) {
        json_response(false, 'Access denied.');
    }

    $stmt = $db->prepare("
        INSERT INTO candidate_communications (candidate_id, recruiter_id, type, direction, subject, notes, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$candidate_id, $uid, $type, $direction, $subject, $notes]);

    log_activity("Logged communication for candidate ID $candidate_id ($type/$direction)", 'candidate', $candidate_id);
    json_response(true, 'Communication logged successfully.', ['id' => $db->lastInsertId()]);
}

if ($action === 'verify') {
    require_role_api(['admin', 'recruiter', 'teamlead']);
    $id = (int) ($_POST['id'] ?? 0);
    $status = (int) ($_POST['is_verified'] ?? 0);
    $details = sanitize($_POST['verification_details'] ?? '');

    $stmt = $db->prepare("UPDATE candidates SET is_verified=?, verification_details=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$status, $details, $id]);

    log_activity("Updated verification for candidate ID $id", 'candidate', $id);
    json_response(true, 'Verification status updated.');
}

if ($action === 'submit_to_tl') {
    require_role_api(['admin', 'recruiter']);
    $id = (int) ($_POST['id'] ?? 0);

    // Step 8: Workflow validation - Recruiters update and share progress with Team Leads
    $validation = validate_workflow_step($id, 'submit_to_tl', $uid);
    if (!$validation['valid']) {
        json_response(false, $validation['message']);
    }

    // Get candidate and TL info
    $stmt = $db->prepare("
        SELECT CONCAT(c.first_name, ' ', c.last_name) as full_name, ja.teamlead_id 
        FROM candidates c
        JOIN job_assignments ja ON ja.job_id = c.job_id AND ja.recruiter_id = c.recruiter_id
        WHERE c.id = ? AND ja.status = 'active'
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $can = $stmt->fetch();

    if (!$can || !$can['teamlead_id']) {
        json_response(false, 'Cannot submit: No active Team Lead assignment found for this job.');
    }

    // Update stage to Internal Review (ID 8) - Step 8: Recruiters share progress
    $stmt = $db->prepare("UPDATE candidates SET current_stage_id = 8, updated_at=NOW() WHERE id = ?");
    $stmt->execute([$id]);

    // Log in pipeline history
    $ins = $db->prepare("INSERT INTO candidate_pipeline (candidate_id, stage_id, moved_by, comment, status, moved_at) VALUES (?, 8, ?, 'Recruiter submitted to Team Lead for review', 'pending', NOW())");
    $ins->execute([$id, $uid]);

    create_notification($can['teamlead_id'], 'Candidate Submitted', "A new candidate profile '{$can['full_name']}' has been submitted for your review (Step 9: Team Leads review candidate data).", 'info', "pages/candidate-detail.php?id=$id");

    log_activity("Submitted candidate '{$can['full_name']}' to TL (Workflow Step 8)", 'candidate', $id);
    json_response(true, 'Candidate submitted to Team Lead successfully.');
}

if ($action === 'forward_to_seniortl') {
    require_role_api(['admin', 'teamlead', 'seniortl', 'department']);
    $id = (int) ($_POST['id'] ?? 0);

    // Step 10: Workflow validation - Team Leads forward consolidated info to Senior TL
    $validation = validate_workflow_step($id, 'forward_to_seniortl', $uid);
    if (!$validation['valid']) {
        json_response(false, $validation['message']);
    }

    // Find Senior TL in the candidate's department
    $stmt = $db->prepare("
        SELECT CONCAT(c.first_name, ' ', c.last_name) as full_name, u_rec.department_id
        FROM candidates c
        JOIN users u_rec ON u_rec.id = c.recruiter_id
        WHERE c.id = ?
    ");
    $stmt->execute([$id]);
    $can = $stmt->fetch();

    if (!$can)
        json_response(false, 'Candidate not found.');

    $dept_id = $can['department_id'];
    $stmt = $db->prepare("SELECT id FROM users WHERE department_id = ? AND role = 'seniortl' AND is_active = 1 LIMIT 1");
    $stmt->execute([$dept_id]);
    $stl_id = $stmt->fetchColumn();

    if (!$stl_id) {
        // Fallback to department head if no Senior TL
        $stmt = $db->prepare("SELECT id FROM users WHERE department_id = ? AND role = 'department' AND is_active = 1 LIMIT 1");
        $stmt->execute([$dept_id]);
        $stl_id = $stmt->fetchColumn();
    }

    if (!$stl_id)
        json_response(false, 'Cannot forward: No Senior TL or Department Head found for this department.');

    // Step 10: Update stage to Senior TL Verification (ID 9)
    $stmt = $db->prepare("UPDATE candidates SET current_stage_id = 9, updated_at=NOW() WHERE id = ?");
    $stmt->execute([$id]);

    // Log in pipeline history
    $ins = $db->prepare("INSERT INTO candidate_pipeline (candidate_id, stage_id, moved_by, comment, status, moved_at) VALUES (?, 9, ?, 'Team Lead forwarded consolidated information to Senior TL for verification', 'pending', NOW())");
    $ins->execute([$id, $uid]);

    create_notification($stl_id, 'Profile for Review', "Candidate profile '{$can['full_name']}' forwarded for your final verification (Step 11: Senior Team Leads analyze and finalize).", 'info', "pages/candidate-detail.php?id=$id");

    log_activity("Forwarded candidate '{$can['full_name']}' to Senior TL (Workflow Step 10)", 'candidate', $id);
    json_response(true, 'Profile forwarded to Senior TL successfully.');
}

if ($action === 'finalize_candidate') {
    require_role_api(['admin', 'seniortl', 'department']);
    $id = (int) ($_POST['id'] ?? 0);

    // Step 11: Workflow validation - Senior Team Leads analyze and finalize
    $validation = validate_workflow_step($id, 'finalize_candidate', $uid);
    if (!$validation['valid']) {
        json_response(false, $validation['message']);
    }

    $stmt = $db->prepare("SELECT CONCAT(first_name, ' ', last_name) as full_name, recruiter_id FROM candidates WHERE id = ?");
    $stmt->execute([$id]);
    $can = $stmt->fetch();

    // Step 11: Senior TL finalizes - Move to Technical Round (stage 4) as finalized candidate
    // This makes them ready for BDE review
    $finalized_stage = $db->query("SELECT id FROM pipeline_stages WHERE name = 'Technical Round' ORDER BY sort_order LIMIT 1")->fetchColumn();
    if (!$finalized_stage) {
        $finalized_stage = 4; // Default to Technical Round
    }
    
    $stmt = $db->prepare("UPDATE candidates SET current_stage_id = ?, updated_at=NOW() WHERE id = ?");
    $stmt->execute([$finalized_stage, $id]);

    // Log in pipeline history
    $ins = $db->prepare("INSERT INTO candidate_pipeline (candidate_id, stage_id, moved_by, comment, status, moved_at) VALUES (?, ?, ?, 'Senior TL finalized candidate - Ready for BDE review', 'passed', NOW())");
    $ins->execute([$finalized_stage, $id, $uid]);

    // Step 4: Store approved information in ATS - Senior TL verification and approval
    $approval_notes = sanitize($_POST['approval_notes'] ?? '');
    try {
        $ins_approval = $db->prepare("
            INSERT INTO candidate_seniortl_approvals (candidate_id, approved_by, approval_notes, approved_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE approved_by = VALUES(approved_by), approval_notes = VALUES(approval_notes), approved_at = NOW()
        ");
        $ins_approval->execute([$id, $uid, $approval_notes]);
    } catch (PDOException $e) {
        // Table may not exist if migration not run
    }

    // Step 12: System automatically updates dashboard so BDE team sees candidates
    auto_update_bde_on_finalization($id);

    // Notify recruiter
    create_notification($can['recruiter_id'], 'Candidate Finalized', "Your candidate '{$can['full_name']}' has been finalized by Senior TL and is now visible to BDE team.", 'success', "pages/candidate-detail.php?id=$id");

    log_activity("Finalized candidate '{$can['full_name']}' - Senior TL verified and approved (Workflow Step 11-12)", 'candidate', $id);
    json_response(true, 'Candidate verified and approved. Approval stored in ATS.');
}

if ($action === 'submit_to_client') {
    require_role_api(['admin', 'bde']);
    $id = (int) ($_POST['id'] ?? 0);

    // Fetch candidate and client info
    $stmt = $db->prepare("SELECT CONCAT(c.first_name, ' ', c.last_name) as full_name, j.client_id FROM candidates c JOIN jobs j ON j.id = c.job_id WHERE c.id = ?");
    $stmt->execute([$id]);
    $can = $stmt->fetch();
    if (!$can)
        json_response(false, 'Candidate not found.');

    // Update stage to Client Review (ID 10)
    $stmt = $db->prepare("UPDATE candidates SET current_stage_id = 10, updated_at=NOW() WHERE id = ?");
    $stmt->execute([$id]);

    // Record submission
    $stmt = $db->prepare("INSERT INTO client_submissions (candidate_id, client_id, bde_id, status) VALUES (?, ?, ?, 'submitted')");
    $stmt->execute([$id, $can['client_id'], $uid]);

    // Log history
    $ins = $db->prepare("INSERT INTO candidate_pipeline (candidate_id, stage_id, moved_by, comment, status) VALUES (?, 10, ?, 'System: Shared with client for review', 'pending')");
    $ins->execute([$id, $uid]);

    log_activity("Shared candidate '{$can['full_name']}' with client", 'candidate', $id);
    json_response(true, 'Candidate shared with client successfully.');
}

if ($action === 'record_client_feedback') {
    require_role_api(['admin', 'bde']);
    $id = (int) ($_POST['id'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'submitted');
    $feedback = sanitize($_POST['feedback'] ?? '');

    // Update submission record
    $stmt = $db->prepare("UPDATE client_submissions SET status = ?, feedback = ? WHERE candidate_id = ? ORDER BY submitted_at DESC LIMIT 1");
    $stmt->execute([$status, $feedback, $id]);

    // Log in pipeline history
    $comment = "Client Feedback: " . $feedback;
    $ins = $db->prepare("INSERT INTO candidate_pipeline (candidate_id, stage_id, moved_by, comment, status) VALUES (?, 10, ?, ?, ?)");
    $ins->execute([$id, $uid, $comment, ($status === 'approved' ? 'passed' : ($status === 'rejected' ? 'failed' : 'pending'))]);

    log_activity("Recorded client feedback for candidate ID $id", 'candidate', $id);
    json_response(true, 'Client feedback recorded successfully.');
}

if ($action === 'update_stage') {
    $cid = (int) ($_POST['candidate_id'] ?? 0);
    $stage_id = (int) ($_POST['stage_id'] ?? 0);
    $comment = sanitize($_POST['comment'] ?? '');
    $status = sanitize($_POST['status'] ?? 'pending');
    $interview_date = $_POST['interview_date'] ?? null;

    if (!$cid || !$stage_id) {
        json_response(false, 'Invalid candidate or stage.');
    }

    $db->beginTransaction();
    try {
        // Update candidate
        $stmt = $db->prepare("UPDATE candidates SET current_stage_id = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$stage_id, $cid]);

        // Insert into pipeline history
        $stmt = $db->prepare("
            INSERT INTO candidate_pipeline (candidate_id, stage_id, moved_by, comment, status, interview_date)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$cid, $stage_id, $uid, $comment, $status, $interview_date ?: null]);

        // Notify TL of automatic stage update (real-time status)
        $cand = $db->prepare("SELECT CONCAT(first_name, ' ', last_name) as full_name, recruiter_id, job_id FROM candidates WHERE id = ?");
        $cand->execute([$cid]);
        $cand = $cand->fetch();
        $stage = $db->prepare("SELECT name FROM pipeline_stages WHERE id = ?");
        $stage->execute([$stage_id]);
        $stage = $stage->fetch();
        if ($cand && $stage) {
            notify_stage_change($cid, $cand['full_name'], $stage['name'], (int)$cand['recruiter_id'], (int)$cand['job_id']);
        }

        $db->commit();
        log_activity("Moved candidate ID $cid to stage ID $stage_id", 'candidate', $cid);
        json_response(true, 'Stage updated successfully.');
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, 'Error updating stage: ' . $e->getMessage());
    }
}

if ($action === 'reactivate') {
    require_role_api(['admin', 'recruiter', 'teamlead', 'bde']);
    $cid = (int) ($_POST['candidate_id'] ?? 0);
    $job_id = (int) ($_POST['job_id'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');

    if (!$cid || !$job_id) {
        json_response(false, 'Candidate ID and Job ID are required.');
    }

    // Verify candidate exists and is rejected
    $stmt = $db->prepare("SELECT CONCAT(first_name, ' ', last_name) as full_name, overall_status FROM candidates WHERE id = ?");
    $stmt->execute([$cid]);
    $cand = $stmt->fetch();

    if (!$cand) {
        json_response(false, 'Candidate not found.');
    }

    if ($cand['overall_status'] !== 'rejected') {
        json_response(false, 'Candidate is not in rejected status.');
    }

    // Verify job exists and is open
    $stmt = $db->prepare("SELECT title, status FROM jobs WHERE id = ?");
    $stmt->execute([$job_id]);
    $job = $stmt->fetch();

    if (!$job) {
        json_response(false, 'Job not found.');
    }

    if ($job['status'] !== 'open') {
        json_response(false, 'Job is not open. Cannot reactivate candidate for closed jobs.');
    }

    // Get first stage (Resume Screening)
    $first_stage = $db->query("SELECT id FROM pipeline_stages ORDER BY sort_order LIMIT 1")->fetchColumn();

    $db->beginTransaction();
    try {
        // Update candidate: change status to active, update job, reset stage, set allocated_at
        $stmt = $db->prepare("
            UPDATE candidates 
            SET overall_status = 'active', 
                current_stage_id = ?, 
                job_id = ?,
                allocated_at = NOW(),
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$first_stage, $job_id, $cid]);

        // Log reactivation in pipeline history
        $reactivation_comment = "Candidate reactivated for job: {$job['title']}";
        if ($notes) {
            $reactivation_comment .= " | Notes: $notes";
        }
        
        $stmt = $db->prepare("
            INSERT INTO candidate_pipeline (candidate_id, stage_id, moved_by, comment, status, moved_at)
            VALUES (?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$cid, $first_stage, $uid, $reactivation_comment]);

        // Update notes if provided
        if ($notes) {
            $stmt = $db->prepare("UPDATE candidates SET notes = CONCAT(COALESCE(notes, ''), '\n[Reactivation] ', ?) WHERE id = ?");
            $stmt->execute([$notes, $cid]);
        }

        $db->commit();

        // Notify recruiter if different
        $stmt = $db->prepare("SELECT recruiter_id FROM candidates WHERE id = ?");
        $stmt->execute([$cid]);
        $recruiter_id = $stmt->fetchColumn();
        
        if ($recruiter_id && $recruiter_id != $uid) {
            create_notification($recruiter_id, 'Candidate Reactivated', 
                "Candidate '{$cand['full_name']}' has been reactivated for job: {$job['title']}", 
                'info', "pages/candidate-detail.php?id=$cid");
        }

        log_activity("Reactivated candidate '{$cand['full_name']}' for job: {$job['title']}", 'candidate', $cid);
        json_response(true, 'Candidate reactivated successfully and moved to Resume Screening stage.');
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, 'Error reactivating candidate: ' . $e->getMessage());
    }
}

if ($action === 'bulk_reactivate') {
    require_role_api(['admin', 'recruiter', 'teamlead', 'bde']);
    $candidate_ids = json_decode($_POST['candidate_ids'] ?? '[]', true);
    $job_id = (int) ($_POST['job_id'] ?? 0);

    if (empty($candidate_ids) || !$job_id) {
        json_response(false, 'Candidate IDs and Job ID are required.');
    }

    // Verify job
    $stmt = $db->prepare("SELECT title, status FROM jobs WHERE id = ?");
    $stmt->execute([$job_id]);
    $job = $stmt->fetch();

    if (!$job || $job['status'] !== 'open') {
        json_response(false, 'Job not found or not open.');
    }

    $first_stage = $db->query("SELECT id FROM pipeline_stages ORDER BY sort_order LIMIT 1")->fetchColumn();
    $success_count = 0;
    $failed_count = 0;

    $db->beginTransaction();
    try {
        foreach ($candidate_ids as $cid) {
            $cid = (int) $cid;
            
            // Verify candidate is rejected
            $stmt = $db->prepare("SELECT CONCAT(first_name, ' ', last_name) as full_name, overall_status FROM candidates WHERE id = ?");
            $stmt->execute([$cid]);
            $cand = $stmt->fetch();

            if (!$cand || $cand['overall_status'] !== 'rejected') {
                $failed_count++;
                continue;
            }

            // Reactivate
            $stmt = $db->prepare("
                UPDATE candidates 
                SET overall_status = 'active', 
                    current_stage_id = ?, 
                    job_id = ?,
                    allocated_at = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$first_stage, $job_id, $cid]);

            // Log reactivation
            $stmt = $db->prepare("
                INSERT INTO candidate_pipeline (candidate_id, stage_id, moved_by, comment, status, moved_at)
                VALUES (?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$cid, $first_stage, $uid, "Bulk reactivated for job: {$job['title']}"]);

            $success_count++;
        }

        $db->commit();
        log_activity("Bulk reactivated $success_count candidate(s) for job: {$job['title']}", 'candidate', null);
        json_response(true, "Successfully reactivated $success_count candidate(s)." . ($failed_count > 0 ? " $failed_count failed." : ""));
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, 'Error during bulk reactivation: ' . $e->getMessage());
    }
}

if ($action === 'update') {
    require_role_api(['admin', 'recruiter', 'teamlead', 'seniortl', 'department']);
    $cid = (int) ($_POST['id'] ?? 0);
    
    if (!$cid)
        json_response(false, 'Candidate ID required.');

    // Get current candidate data
    $current = $db->prepare("SELECT job_id, recruiter_id FROM candidates WHERE id = ?");
    $current->execute([$cid]);
    $current_data = $current->fetch(PDO::FETCH_ASSOC);
    
    if (!$current_data) {
        json_response(false, 'Candidate not found.');
    }

    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $primary_email = sanitize($_POST['primary_email'] ?? '');
    $secondary_email = sanitize($_POST['secondary_email'] ?? '');
    $primary_phone = sanitize($_POST['primary_phone'] ?? '');
    $secondary_phone = sanitize($_POST['secondary_phone'] ?? '');
    $new_job_id = (int) ($_POST['job_id'] ?? 0);
    
    if (!$first_name || !$last_name || !$primary_email || !$primary_phone || !$new_job_id)
        json_response(false, 'First Name, Last Name, Primary Email, Primary Phone, and Job are required.');

    // Role-based validation for job assignment
    if ($role === 'recruiter') {
        // Recruiters can only assign to jobs they're assigned to
        $check = $db->prepare("SELECT 1 FROM job_assignments WHERE job_id=? AND recruiter_id=? AND status='active'");
        $check->execute([$new_job_id, $uid]);
        if (!$check->fetchColumn()) {
            json_response(false, 'You are not assigned to this job. You can only assign candidates to your assigned jobs.');
        }
    } elseif ($role === 'teamlead') {
        // Team Leads can assign to jobs in their department or where they're assigned as TL
        $dept_id = (int) ($_SESSION['dept_id'] ?? 0);
        $check = $db->prepare("
            SELECT 1 FROM jobs j 
            WHERE j.id = ? AND (
                j.department_id = ? OR 
                EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id = j.id AND jc.department_id = ?) OR
                EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id = j.id AND ja.teamlead_id = ? AND ja.status = 'active')
            )
        ");
        $check->execute([$new_job_id, $dept_id, $dept_id, $uid]);
        if (!$check->fetchColumn()) {
            json_response(false, 'You can only assign candidates to jobs in your department or where you are assigned as Team Lead.');
        }
    } elseif (in_array($role, ['department', 'seniortl'])) {
        // Department Head and Senior TL can assign to jobs in their department
        $dept_id = (int) ($_SESSION['dept_id'] ?? 0);
        $check = $db->prepare("
            SELECT 1 FROM jobs j 
            WHERE j.id = ? AND (
                j.department_id = ? OR 
                EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id = j.id AND jc.department_id = ?)
            )
        ");
        $check->execute([$new_job_id, $dept_id, $dept_id]);
        if (!$check->fetchColumn()) {
            json_response(false, 'You can only assign candidates to jobs in your department.');
        }
    }
    // Admin and BDE can assign to any job (no restriction)

    // Check if job is valid and open
    $job_check = $db->prepare("SELECT id, status FROM jobs WHERE id = ? AND is_requirement = 0");
    $job_check->execute([$new_job_id]);
    $job = $job_check->fetch();
    
    if (!$job) {
        json_response(false, 'Selected job does not exist or is a requirement.');
    }
    
    if ($job['status'] !== 'open') {
        json_response(false, 'Cannot assign candidate to a closed job.');
    }

    // Get recruiter for new job (if job changed)
    $new_recruiter_id = $current_data['recruiter_id'];
    if ($new_job_id != $current_data['job_id']) {
        // Job changed - get recruiter from job assignment
        // If multiple assignments exist, use the first active one
        $rec_stmt = $db->prepare("
            SELECT recruiter_id FROM job_assignments 
            WHERE job_id = ? AND status = 'active' 
            ORDER BY assigned_at DESC 
            LIMIT 1
        ");
        $rec_stmt->execute([$new_job_id]);
        $new_recruiter = $rec_stmt->fetchColumn();
        
        if ($new_recruiter) {
            $new_recruiter_id = (int) $new_recruiter;
        } else {
            // No active assignment - if recruiter, use current user; otherwise keep existing
            if ($role === 'recruiter') {
                $new_recruiter_id = $uid;
            } else {
                json_response(false, 'No active recruiter assignment found for this job. Please assign a team first.');
            }
        }
    }

    $db->beginTransaction();
    try {
        // Update candidate details
        $stmt = $db->prepare("
            UPDATE candidates SET 
                first_name = ?, last_name = ?, primary_email = ?, secondary_email = ?, primary_phone = ?, secondary_phone = ?, permanent_location = ?, current_location = ?,
                current_company = ?, current_company_location = ?, current_designation = ?, experience_years = ?,
                notice_period = ?, current_ctc = ?, expected_ctc = ?,
                skills = ?, notes = ?, linkedin_url = ?, resume_url = ?,
                source = ?, overall_status = ?, job_id = ?, recruiter_id = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $first_name,
            $last_name,
            $primary_email,
            $secondary_email,
            $primary_phone,
            $secondary_phone,
            sanitize($_POST['permanent_location'] ?? ''),
            sanitize($_POST['current_location'] ?? ''),
            sanitize($_POST['current_company'] ?? ''),
            sanitize($_POST['current_company_location'] ?? ''),
            sanitize($_POST['current_designation'] ?? ''),
            (float) ($_POST['experience_years'] ?? 0),
            (int) ($_POST['notice_period'] ?? 0) ?: null,
            (float) ($_POST['current_ctc'] ?? 0) ?: null,
            (float) ($_POST['expected_ctc'] ?? 0) ?: null,
            sanitize($_POST['skills'] ?? ''),
            sanitize($_POST['notes'] ?? ''),
            sanitize($_POST['linkedin_url'] ?? ''),
            sanitize($_POST['resume_url'] ?? ''),
            sanitize($_POST['source'] ?? 'direct'),
            sanitize($_POST['overall_status'] ?? 'active'),
            $new_job_id,
            $new_recruiter_id,
            $cid
        ]);

        // If job changed, log the change
        if ($new_job_id != $current_data['job_id']) {
            $job_title = $db->prepare("SELECT title FROM jobs WHERE id = ?");
            $job_title->execute([$new_job_id]);
            $job_title = $job_title->fetchColumn();
            
            // Add note about job change
            $current_notes = $db->prepare("SELECT notes FROM candidates WHERE id = ?");
            $current_notes->execute([$cid]);
            $notes = $current_notes->fetchColumn();
            $user_name = $_SESSION['user_name'] ?? 'System';
            $new_note = ($notes ? $notes . "\n" : '') . "[Job Reassignment] " . date('Y-m-d H:i:s') . " - Assigned to job: $job_title (ID: $new_job_id) by $user_name";
            
            $update_notes = $db->prepare("UPDATE candidates SET notes = ? WHERE id = ?");
            $update_notes->execute([$new_note, $cid]);
            
            // Log activity
            log_activity("Reassigned candidate ID $cid to job: $job_title", 'candidate', $cid);
            
            // Notify new recruiter if different
            if ($new_recruiter_id != $current_data['recruiter_id']) {
                create_notification(
                    $new_recruiter_id,
                    'Candidate Assigned',
                    "Candidate '$first_name $last_name' has been assigned to you for job: $job_title",
                    'info',
                    BASE_URL . "/pages/candidate-detail.php?id=$cid"
                );
            }
        }

        $db->commit();
        log_activity("Updated candidate: $first_name $last_name", 'candidate', $cid);
        json_response(true, 'Candidate updated successfully.');
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, 'Error updating candidate: ' . $e->getMessage());
    }
}

json_response(false, 'Invalid action.');
