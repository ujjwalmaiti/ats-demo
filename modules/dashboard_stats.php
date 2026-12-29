<?php
/**
 * Dashboard Stats API - Real-time Data Source
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();
header('Content-Type: application/json');

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();
$dept_id = $_SESSION['dept_id'] ?? null;

$stats = [];

if ($role === 'admin' || $role === 'bde') {
    // BDE / Admin Stats
    $stmt = ($role === 'admin')
        ? $db->prepare("SELECT COUNT(*) FROM clients WHERE status='active'")
        : $db->prepare("SELECT COUNT(*) FROM clients WHERE bde_id=? AND status='active'");

    if ($role === 'admin')
        $stmt->execute();
    else
        $stmt->execute([$uid]);
    $stats['clients'] = (int) $stmt->fetchColumn();

    $stmt = ($role === 'admin')
        ? $db->prepare("SELECT COUNT(*) FROM jobs WHERE status='open'")
        : $db->prepare("SELECT COUNT(*) FROM jobs j JOIN clients c ON c.id=j.client_id WHERE c.bde_id=? AND j.status='open'");

    if ($role === 'admin')
        $stmt->execute();
    else
        $stmt->execute([$uid]);
    $stats['jobs'] = (int) $stmt->fetchColumn();

    $stmt = ($role === 'admin')
        ? $db->prepare("SELECT COUNT(*) FROM candidates")
        : $db->prepare("SELECT COUNT(*) FROM candidates can JOIN jobs j ON j.id=can.job_id JOIN clients c ON c.id=j.client_id WHERE c.bde_id=?");

    if ($role === 'admin')
        $stmt->execute();
    else
        $stmt->execute([$uid]);
    $stats['candidates'] = (int) $stmt->fetchColumn();

    $stmt = ($role === 'admin')
        ? $db->prepare("SELECT COUNT(*) FROM candidates WHERE overall_status='joined'")
        : $db->prepare("SELECT COUNT(*) FROM candidates can JOIN jobs j ON j.id=can.job_id JOIN clients c ON c.id=j.client_id WHERE c.bde_id=? AND can.overall_status='joined'");

    if ($role === 'admin')
        $stmt->execute();
    else
        $stmt->execute([$uid]);
    $stats['joined'] = (int) $stmt->fetchColumn();

    // Performance: Successful joins per department
    $stats['dept_performance'] = $db->query("
        SELECT d.name, COUNT(c.id) as joins 
        FROM departments d 
        LEFT JOIN jobs j ON j.department_id = d.id 
        LEFT JOIN candidates c ON c.job_id = j.id AND c.overall_status = 'joined'
        GROUP BY d.id
    ")->fetchAll();
}

if (in_array($role, ['teamlead', 'seniortl', 'department'])) {
    // Assigned Jobs Count (Only Open Jobs)
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT ja.job_id) 
        FROM job_assignments ja 
        JOIN jobs j ON j.id = ja.job_id
        WHERE ja.teamlead_id = ? AND ja.status = 'active' AND j.status = 'open'
    ");
    $stmt->execute([$uid]);
    $stats['assigned_jobs'] = (int) $stmt->fetchColumn();

    // Active Candidates in those jobs
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT c.id) FROM candidates c 
        JOIN job_assignments ja ON ja.job_id = c.job_id AND ja.recruiter_id = c.recruiter_id
        JOIN jobs j ON j.id = c.job_id
        WHERE ja.teamlead_id = ? AND ja.status = 'active' AND c.overall_status = 'active' AND j.status = 'open'
    ");
    $stmt->execute([$uid]);
    $stats['active_candidates'] = (int) $stmt->fetchColumn();

    // Candidates who have joined
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT c.id) FROM candidates c 
        JOIN job_assignments ja ON ja.job_id = c.job_id AND ja.recruiter_id = c.recruiter_id
        JOIN jobs j ON j.id = c.job_id
        WHERE ja.teamlead_id = ? AND ja.status = 'active' AND c.overall_status = 'joined' AND j.status = 'open'
    ");
    $stmt->execute([$uid]);
    $stats['joined'] = (int) $stmt->fetchColumn();

    $stats['live_feed'] = [];
    if ($dept_id) {
        $stmt = $db->prepare("
            SELECT c.full_name, ps.name as stage_name, c.updated_at 
            FROM candidates c 
            JOIN pipeline_stages ps ON ps.id = c.current_stage_id
            JOIN users u ON u.id = c.recruiter_id
            WHERE u.department_id = ?
            ORDER BY c.updated_at DESC LIMIT 5
        ");
        $stmt->execute([$dept_id]);
        $stats['live_feed'] = $stmt->fetchAll();
    }

    // TL-specific: Candidate progress, Interview status, Hiring updates (automatic ATS updates)
    if ($role === 'teamlead') {
        // Candidate progress - recent stage updates for TL's team
        $stmt = $db->prepare("
            SELECT c.id, c.full_name, ps.name as stage_name, j.title as job_title, u.name as recruiter_name, c.updated_at
            FROM candidates c
            JOIN pipeline_stages ps ON ps.id = c.current_stage_id
            JOIN jobs j ON j.id = c.job_id
            JOIN users u ON u.id = c.recruiter_id
            WHERE EXISTS (
                SELECT 1 FROM job_assignments ja
                WHERE ja.job_id = c.job_id AND ja.recruiter_id = c.recruiter_id
                AND ja.teamlead_id = ? AND ja.status = 'active'
            )
            ORDER BY c.updated_at DESC LIMIT 8
        ");
        $stmt->execute([$uid]);
        $stats['candidate_progress'] = $stmt->fetchAll();

        // Interview status - upcoming interviews for TL's team
        $stmt = $db->prepare("
            SELECT i.id, i.interview_date, i.type, i.status, c.full_name, j.title as job_title
            FROM interviews i
            JOIN candidates c ON c.id = i.candidate_id
            JOIN jobs j ON j.id = i.job_id
            WHERE i.status IN ('scheduled')
            AND EXISTS (
                SELECT 1 FROM job_assignments ja
                WHERE ja.job_id = i.job_id
                AND ja.teamlead_id = ? AND ja.status = 'active'
            )
            AND i.interview_date >= NOW()
            ORDER BY i.interview_date ASC LIMIT 6
        ");
        $stmt->execute([$uid]);
        $stats['interview_status'] = $stmt->fetchAll();

        // Hiring updates - joined, offer, client review
        $stmt = $db->prepare("
            SELECT c.id, c.full_name, j.title as job_title, c.overall_status, c.updated_at
            FROM candidates c
            JOIN jobs j ON j.id = c.job_id
            JOIN pipeline_stages ps ON ps.id = c.current_stage_id
            WHERE EXISTS (
                SELECT 1 FROM job_assignments ja
                WHERE ja.job_id = c.job_id AND ja.recruiter_id = c.recruiter_id
                AND ja.teamlead_id = ? AND ja.status = 'active'
            )
            AND (c.overall_status = 'joined' OR ps.name IN ('Offer', 'Client Review'))
            ORDER BY c.updated_at DESC LIMIT 5
        ");
        $stmt->execute([$uid]);
        $stats['hiring_updates'] = $stmt->fetchAll();
    }
}

json_response(true, 'Stats fetched successfully.', $stats);
