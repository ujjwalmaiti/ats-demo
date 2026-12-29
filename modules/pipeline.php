<?php
/**
 * Pipeline AJAX Module — stage updates
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();
header('Content-Type: application/json');

$db = Database::get();
$uid = get_session_user_id();
$action = $_POST['action'] ?? '';

if ($action === 'update_stage') {
    $cid = (int) ($_POST['candidate_id'] ?? 0);
    $stage_id = (int) ($_POST['stage_id'] ?? 0);
    if (!$cid || !$stage_id)
        json_response(false, 'Invalid data.');

    // Fetch candidate
    $cand = $db->prepare("SELECT * FROM candidates WHERE id=?");
    $cand->execute([$cid]);
    $cand = $cand->fetch();
    if (!$cand)
        json_response(false, 'Candidate not found.');

    // Permission check
    $role = get_session_role();
    if ($role === 'recruiter' && $cand['recruiter_id'] != $uid)
        json_response(false, 'Access denied.');

    // Workflow enforcement - Check if stage progression is allowed
    $workflow_check = can_proceed_to_stage($cid, $stage_id, $uid);
    if (!$workflow_check['allowed']) {
        json_response(false, $workflow_check['message']);
    }

    // Stage info
    $stage = $db->prepare("SELECT * FROM pipeline_stages WHERE id=?");
    $stage->execute([$stage_id]);
    $stage = $stage->fetch();

    $interview_date = sanitize($_POST['interview_date'] ?? '') ?: null;
    $comment = sanitize($_POST['comment'] ?? '');
    $status_val = sanitize($_POST['status'] ?? 'pending');

    // Update final status if is_final
    $new_overall = $cand['overall_status'];
    if ($stage['is_final']) {
        if (in_array($stage['name'], ['Offer Accepted', 'Joined']))
            $new_overall = 'joined';
        elseif (in_array($stage['name'], ['Rejected', 'Not Interested']))
            $new_overall = 'rejected';
    }

    // Update candidate
    $upd = $db->prepare("UPDATE candidates SET current_stage_id=?, overall_status=?, updated_at=NOW() WHERE id=?");
    $upd->execute([$stage_id, $new_overall, $cid]);

    // System Automation: Auto-transition if status is 'passed' and it's not a final stage
    $auto_moved = false;
    $next_stage_name = '';
    if ($status_val === 'passed' && !$stage['is_final']) {
        // Find next stage by sort_order
        $next = $db->prepare("SELECT * FROM pipeline_stages WHERE sort_order > ? ORDER BY sort_order ASC LIMIT 1");
        $next->execute([$stage['sort_order']]);
        $next_stage = $next->fetch();
        
        if ($next_stage) {
            $upd_auto = $db->prepare("UPDATE candidates SET current_stage_id=?, updated_at=NOW() WHERE id=?");
            $upd_auto->execute([$next_stage['id'], $cid]);
            $auto_moved = true;
            $next_stage_name = $next_stage['name'];
            
            // Log the automated move
            $ins_auto = $db->prepare("INSERT INTO candidate_pipeline (candidate_id,stage_id,moved_by,moved_at,comment,status) VALUES (?,?,0,NOW(),?,?)");
            $ins_auto->execute([$cid, $next_stage['id'], "System: Automated move after passing " . $stage['name'], 'pending']);
            
            log_activity("System moved candidate ID $cid to stage: " . $next_stage['name'], 'candidate', $cid);
        }
    }

    // Log pipeline history
    $ins = $db->prepare("INSERT INTO candidate_pipeline (candidate_id,stage_id,moved_by,moved_at,comment,status,interview_date) VALUES (?,?,?,NOW(),?,?,?)");
    $ins->execute([$cid, $stage_id, $uid, $comment, $status_val, $interview_date]);

    // Notify TL of automatic stage update (real-time status)
    notify_stage_change($cid, $cand['full_name'], $stage['name'], (int)$cand['recruiter_id'], (int)$cand['job_id']);
    log_activity("Moved candidate ID $cid to stage: " . $stage['name'], 'candidate', $cid);

    $msg = 'Stage updated to: ' . $stage['name'];
    if ($auto_moved) $msg .= " and automatically promoted to $next_stage_name.";

    json_response(true, $msg, ['new_status' => $new_overall]);
}

json_response(false, 'Invalid action.');
