<?php
/**
 * Interviews AJAX Module
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();
header('Content-Type: application/json');

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();
$dept_id = $_SESSION['dept_id'] ?? 0;
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'list') {
    // Determine visibility based on role
    $query = "
        SELECT i.*, c.full_name as candidate_name, j.title as job_title, u.name as interviewer_name
        FROM interviews i
        JOIN candidates c ON c.id = i.candidate_id
        JOIN jobs j ON j.id = i.job_id
        JOIN users u ON u.id = i.interviewer_id
    ";

    $where = [];
    $params = [];

    if ($role === 'admin') {
        // No restriction
    } elseif ($role === 'bde') {
        $query .= " JOIN clients cl ON cl.id = j.client_id ";
        $where[] = "cl.bde_id = ?";
        $params[] = $uid;
    } elseif ($role === 'department' || $role === 'seniortl') {
        $where[] = "j.department_id = ?";
        $params[] = $dept_id;
    } elseif ($role === 'teamlead') {
        $where[] = "EXISTS (SELECT 1 FROM job_assignments ja WHERE ja.job_id = i.job_id AND ja.teamlead_id = ? AND ja.status = 'active')";
        $params[] = $uid;
    } elseif ($role === 'recruiter') {
        $where[] = "c.recruiter_id = ?";
        $params[] = $uid;
    } elseif ($role === 'candidate') {
        $where[] = "c.user_id = ?";
        $params[] = $uid;
    } else {
        json_response(false, 'Unauthorized');
    }

    if (!empty($where)) {
        $query .= " WHERE " . implode(" AND ", $where);
    }

    $query .= " ORDER BY i.interview_date ASC";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $interviews = $stmt->fetchAll();

    // Format for FullCalendar if requested
    if (isset($_GET['format']) && $_GET['format'] === 'calendar') {
        $events = [];
        foreach ($interviews as $iv) {
            $color = '#4f46e5'; // Primary
            if ($iv['status'] === 'completed')
                $color = '#10b981'; // Success
            if ($iv['status'] === 'cancelled')
                $color = '#ef4444'; // Danger
            if ($iv['status'] === 'rescheduled')
                $color = '#f59e0b'; // Warning

            $events[] = [
                'id' => $iv['id'],
                'title' => $iv['candidate_name'] . ' (' . $iv['type'] . ')',
                'start' => $iv['interview_date'],
                'end' => date('Y-m-d H:i:s', strtotime($iv['interview_date'] . ' + 1 hour')),
                'backgroundColor' => $color,
                'borderColor' => $color,
                'extendedProps' => [
                    'candidate' => $iv['candidate_name'],
                    'job' => $iv['job_title'],
                    'interviewer' => $iv['interviewer_name'],
                    'type' => $iv['type'],
                    'status' => $iv['status'],
                    'url' => $iv['location_url'],
                    'feedback' => $iv['feedback']
                ]
            ];
        }
        echo json_encode($events);
        exit;
    }

    json_response(true, 'Interviews fetched', $interviews);
}

if ($action === 'create') {
    require_role_api(['admin', 'bde', 'teamlead', 'recruiter', 'seniortl', 'department']);

    $candidate_id = (int) ($_POST['candidate_id'] ?? 0);
    $job_id = (int) ($_POST['job_id'] ?? 0);
    $interviewer_id = (int) ($_POST['interviewer_id'] ?? 0);
    $interview_date = sanitize($_POST['interview_date'] ?? '');
    $type = sanitize($_POST['type'] ?? 'Technical Round 1');
    $location_url = sanitize($_POST['location_url'] ?? '');

    if (!$candidate_id || !$job_id || !$interviewer_id || !$interview_date) {
        json_response(false, 'Missing required fields.');
    }

    $stmt = $db->prepare("
        INSERT INTO interviews (candidate_id, job_id, interviewer_id, interview_date, type, status, location_url, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, 'scheduled', ?, NOW(), NOW())
    ");
    $stmt->execute([$candidate_id, $job_id, $interviewer_id, $interview_date, $type, $location_url]);

    $id = $db->lastInsertId();
    log_activity("Scheduled interview ID $id for candidate ID $candidate_id", 'interview', $id);

    // Notify Interviewer
    create_notification($interviewer_id, 'New Interview Scheduled', "You have been assigned to conduct a $type for candidate ID $candidate_id on $interview_date.", 'info', "pages/calendar.php");

    // Notify TL - automatic status update (interview scheduled for their team's candidate)
    $tl_stmt = $db->prepare("
        SELECT ja.teamlead_id, c.full_name FROM job_assignments ja
        JOIN candidates c ON c.job_id = ja.job_id AND c.recruiter_id = ja.recruiter_id
        WHERE c.id = ? AND ja.status = 'active'
    ");
    $tl_stmt->execute([$candidate_id]);
    $tl_row = $tl_stmt->fetch();
    if ($tl_row && $tl_row['teamlead_id']) {
        create_notification(
            $tl_row['teamlead_id'],
            'Interview Scheduled',
            "Interview ($type) scheduled for {$tl_row['full_name']} on " . date('M d, h:i A', strtotime($interview_date)),
            'info',
            BASE_URL . "/pages/candidate-detail.php?id=$candidate_id"
        );
    }

    json_response(true, 'Interview scheduled successfully.', ['id' => $id]);
}

if ($action === 'update') {
    require_role_api(['admin', 'bde', 'teamlead', 'recruiter', 'seniortl', 'department']);

    $id = (int) ($_POST['id'] ?? 0);
    $interview_date = sanitize($_POST['interview_date'] ?? '');
    $interviewer_id = (int) ($_POST['interviewer_id'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'scheduled');
    $feedback = sanitize($_POST['feedback'] ?? '');

    if (!$id)
        json_response(false, 'ID is required.');

    $stmt = $db->prepare("
        UPDATE interviews 
        SET interview_date = ?, interviewer_id = ?, status = ?, feedback = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$interview_date, $interviewer_id, $status, $feedback, $id]);

    log_activity("Updated interview ID $id", 'interview', $id);
    json_response(true, 'Interview updated successfully.');
}

if ($action === 'delete') {
    require_role_api(['admin', 'teamlead', 'seniortl']);
    $id = (int) ($_POST['id'] ?? 0);

    if (!$id)
        json_response(false, 'ID is required.');

    $stmt = $db->prepare("DELETE FROM interviews WHERE id = ?");
    $stmt->execute([$id]);

    log_activity("Deleted interview ID $id", 'interview', $id);
    json_response(true, 'Interview deleted.');
}

if ($action === 'candidate_confirm_attendance') {
    require_role_api([ROLE_CANDIDATE]);
    $uid = get_session_user_id();
    $interview_id = (int) ($_POST['interview_id'] ?? 0);

    if (!$interview_id)
        json_response(false, 'Interview ID required.');

    // Verify candidate owns this interview (via user_id link on candidates)
    $stmt = $db->prepare("
        SELECT i.id FROM interviews i
        JOIN candidates c ON c.id = i.candidate_id
        WHERE i.id = ? AND c.user_id = ?
    ");
    $stmt->execute([$interview_id, $uid]);
    if (!$stmt->fetch()) {
        json_response(false, 'Access denied. This is not your interview.');
    }

    try {
        $upd = $db->prepare("UPDATE interviews SET candidate_confirmed_at = NOW(), updated_at = NOW() WHERE id = ?");
        $upd->execute([$interview_id]);
        log_activity("Candidate confirmed attendance for interview ID $interview_id", 'interview', $interview_id);
        json_response(true, 'Attendance confirmed. Your response has been saved to the ATS.');
    } catch (PDOException $e) {
        json_response(false, 'Unable to save confirmation. Please try again.');
    }
}

json_response(false, 'Invalid action.');
