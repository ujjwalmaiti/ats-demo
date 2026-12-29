<?php
/**
 * Workflow Enforcement Functions
 * Ensures strict adherence to workflow.md hierarchy
 */

/**
 * Check if candidate can proceed to next stage based on workflow
 */
function can_proceed_to_stage(int $candidate_id, int $new_stage_id, int $user_id): array
{
    $db = Database::get();
    $role = get_session_role();
    
    // Get candidate info
    $stmt = $db->prepare("
        SELECT c.*, j.department_id, j.id as job_id, u.department_id as recruiter_dept_id
        FROM candidates c
        JOIN jobs j ON j.id = c.job_id
        JOIN users u ON u.id = c.recruiter_id
        WHERE c.id = ?
    ");
    $stmt->execute([$candidate_id]);
    $candidate = $stmt->fetch();
    
    if (!$candidate) {
        return ['allowed' => false, 'message' => 'Candidate not found'];
    }
    
    $current_stage_id = $candidate['current_stage_id'];
    
    // Get stage info
    $stage_stmt = $db->prepare("SELECT * FROM pipeline_stages WHERE id = ?");
    $stage_stmt->execute([$new_stage_id]);
    $new_stage = $stage_stmt->fetch();
    
    // Get current stage
    $current_stage_stmt = $db->prepare("SELECT * FROM pipeline_stages WHERE id = ?");
    $current_stage_stmt->execute([$current_stage_id]);
    $current_stage = $current_stage_stmt->fetch();
    
    // Workflow enforcement rules based on workflow.md
    
    // Rule 1: Recruiters can only move candidates to "Internal Review" (stage 8) after submitting to TL
    if ($role === 'recruiter' && $candidate['recruiter_id'] != $user_id) {
        return ['allowed' => false, 'message' => 'You can only manage your own assigned candidates'];
    }
    
    // Rule 2: Recruiters must submit to TL before moving beyond certain stages
    if ($role === 'recruiter') {
        // Check if candidate has been submitted to TL (stage 8)
        $submitted_check = $db->prepare("
            SELECT COUNT(*) FROM candidate_pipeline 
            WHERE candidate_id = ? AND stage_id = 8 AND status = 'passed'
        ");
        $submitted_check->execute([$candidate_id]);
        $has_been_submitted = $submitted_check->fetchColumn() > 0;
        
        // If trying to move to stage beyond "Internal Review" without submission
        if ($new_stage['sort_order'] > 8 && !$has_been_submitted && $current_stage_id != 8) {
            return [
                'allowed' => false, 
                'message' => 'You must submit this candidate to Team Lead first (Step 8: Recruiters update and share progress with Team Leads)'
            ];
        }
    }
    
    // Rule 3: Team Leads can only forward to Senior TL after reviewing
    if ($role === 'teamlead') {
        // Check if candidate is in Internal Review stage (8)
        if ($current_stage_id != 8 && $new_stage_id == 9) {
            return [
                'allowed' => false,
                'message' => 'Candidate must be in Internal Review stage before forwarding to Senior TL'
            ];
        }
    }
    
    // Rule 4: Senior TL must finalize before candidates become visible to BDE
    if ($role === 'seniortl' || $role === 'department') {
        // Check if trying to move to client review without finalization
        if ($new_stage_id == 10 && $current_stage_id != 9) {
            return [
                'allowed' => false,
                'message' => 'Candidate must be in Senior TL Verification stage before client review'
            ];
        }
    }
    
    return ['allowed' => true, 'message' => ''];
}

/**
 * Notify all Team Leads in a department when job is assigned
 * Step 5: Team Leads receive assigned job requirements
 * 
 * IMPORTANT: Only Team Leads (role='teamlead') in the specified department receive notifications.
 * Other department users (recruiters, department heads, etc.) do NOT receive notifications here.
 */
function notify_team_leads_on_job_assignment(int $job_id, int $department_id): void
{
    $db = Database::get();
    
    // Get job info
    $job_stmt = $db->prepare("SELECT title FROM jobs WHERE id = ?");
    $job_stmt->execute([$job_id]);
    $job_title = $job_stmt->fetchColumn();
    
    // Get ONLY Team Leads in the specified department
    // Filter: department_id = selected department, role = 'teamlead', is_active = 1
    // This ensures ONLY Team Leads of the selected department receive notifications
    $tls_stmt = $db->prepare("
        SELECT id, name, email FROM users 
        WHERE department_id = ? AND role = 'teamlead' AND is_active = 1
        ORDER BY name
    ");
    $tls_stmt->execute([$department_id]);
    $team_leads = $tls_stmt->fetchAll();
    
    // Notify each Team Lead in the selected department only
    foreach ($team_leads as $tl) {
        create_notification(
            $tl['id'],
            'New Job Requirement Assigned',
            "A new job requirement '$job_title' has been assigned to your department. Please review and assign recruiters.",
            'info',
            BASE_URL . "/pages/jobs.php?id=$job_id"
        );
    }
    
    // Log which Team Leads were notified (for verification)
    $tl_names = array_column($team_leads, 'name');
    $tl_list = !empty($tl_names) ? implode(', ', $tl_names) : 'None';
    log_activity("Notified " . count($team_leads) . " Team Lead(s) in department ID $department_id about job assignment: $tl_list", 'job', $job_id);
}

/**
 * Auto-update BDE dashboard when Senior TL finalizes candidate
 * Step 12: System automatically updates dashboard so BDE team sees candidates
 */
function auto_update_bde_on_finalization(int $candidate_id): void
{
    $db = Database::get();
    
    // Get candidate and job info
    $stmt = $db->prepare("
        SELECT c.full_name, j.id as job_id, j.title as job_title, j.client_id, cl.bde_id
        FROM candidates c
        JOIN jobs j ON j.id = c.job_id
        JOIN clients cl ON cl.id = j.client_id
        WHERE c.id = ?
    ");
    $stmt->execute([$candidate_id]);
    $info = $stmt->fetch();
    
    if (!$info || !$info['bde_id']) {
        return;
    }
    
    // Notify BDE that candidate is finalized and ready for review
    create_notification(
        $info['bde_id'],
        'Candidate Finalized - Ready for Review',
        "Candidate '{$info['full_name']}' for job '{$info['job_title']}' has been finalized by Senior TL and is ready for your review.",
        'success',
        BASE_URL . "/pages/candidate-detail.php?id=$candidate_id"
    );
    
    log_activity("Auto-updated BDE dashboard for finalized candidate", 'candidate', $candidate_id);
}

/**
 * Validate workflow step progression
 */
function validate_workflow_step(int $candidate_id, string $action, int $user_id): array
{
    $db = Database::get();
    $role = get_session_role();
    
    // Get candidate current state
    $stmt = $db->prepare("
        SELECT c.*, j.department_id, ps.name as current_stage_name
        FROM candidates c
        JOIN jobs j ON j.id = c.job_id
        JOIN pipeline_stages ps ON ps.id = c.current_stage_id
        WHERE c.id = ?
    ");
    $stmt->execute([$candidate_id]);
    $candidate = $stmt->fetch();
    
    if (!$candidate) {
        return ['valid' => false, 'message' => 'Candidate not found'];
    }
    
    // Workflow step validation based on workflow.md
    
    // Step 8: Recruiters must submit to TL
    if ($action === 'submit_to_tl') {
        if ($role !== 'recruiter' && $role !== 'admin') {
            return ['valid' => false, 'message' => 'Only recruiters can submit candidates to Team Lead'];
        }
        
        if ($candidate['recruiter_id'] != $user_id && $role !== 'admin') {
            return ['valid' => false, 'message' => 'You can only submit your own candidates'];
        }
        
        return ['valid' => true, 'message' => ''];
    }
    
    // Step 10: Team Leads forward to Senior TL
    if ($action === 'forward_to_seniortl') {
        if (!in_array($role, ['teamlead', 'seniortl', 'admin', 'department'])) {
            return ['valid' => false, 'message' => 'Only Team Leads can forward to Senior TL'];
        }
        
        // Check if candidate is in Internal Review (stage 8)
        if ($candidate['current_stage_id'] != 8) {
            return ['valid' => false, 'message' => 'Candidate must be in Internal Review stage before forwarding to Senior TL'];
        }
        
        return ['valid' => true, 'message' => ''];
    }
    
    // Step 11: Senior TL finalizes
    if ($action === 'finalize_candidate') {
        if (!in_array($role, ['seniortl', 'department', 'admin'])) {
            return ['valid' => false, 'message' => 'Only Senior TL or Department Head can finalize candidates'];
        }
        
        // Check if candidate is in Senior TL Verification (stage 9)
        if ($candidate['current_stage_id'] != 9) {
            return ['valid' => false, 'message' => 'Candidate must be in Senior TL Verification stage before finalization'];
        }
        
        return ['valid' => true, 'message' => ''];
    }
    
    return ['valid' => true, 'message' => ''];
}

/**
 * Get workflow status for a candidate
 */
function get_candidate_workflow_status(int $candidate_id): array
{
    $db = Database::get();
    
    $stmt = $db->prepare("
        SELECT 
            c.*,
            ps.name as current_stage_name,
            j.title as job_title,
            j.department_id,
            u.name as recruiter_name,
            (SELECT COUNT(*) FROM candidate_pipeline WHERE candidate_id = c.id AND stage_id = 8) as submitted_to_tl,
            (SELECT COUNT(*) FROM candidate_pipeline WHERE candidate_id = c.id AND stage_id = 9) as forwarded_to_stl,
            (SELECT COUNT(*) FROM candidate_pipeline WHERE candidate_id = c.id AND stage_id = 10) as shared_with_client
        FROM candidates c
        JOIN pipeline_stages ps ON ps.id = c.current_stage_id
        JOIN jobs j ON j.id = c.job_id
        JOIN users u ON u.id = c.recruiter_id
        WHERE c.id = ?
    ");
    $stmt->execute([$candidate_id]);
    $status = $stmt->fetch();
    
    return $status ?: [];
}

