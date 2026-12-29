<?php
/**
 * Jobs AJAX Module
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();
header('Content-Type: application/json');

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();
$action = $_POST['action'] ?? '';

function handle_job_upload($field_name) {
    if (isset($_FILES[$field_name]) && $_FILES[$field_name]['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES[$field_name];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        if (!in_array($ext, $allowed)) return null;

        $target_dir = UPLOAD_PATH . "agreements/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        $new_name = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $file['name']);
        if (move_uploaded_file($file['tmp_name'], $target_dir . $new_name)) {
            return "assets/uploads/agreements/" . $new_name;
        }
    }
    return null;
}

if ($action === 'create') {
    require_role_api(['admin', 'bde', 'client']);
    $title = sanitize($_POST['title'] ?? '');
    $client_id = (int) ($_POST['client_id'] ?? 0);
    
    // Handle both department_ids (array from BDE) and department_id (single from client)
    if (isset($_POST['department_ids']) && is_array($_POST['department_ids'])) {
        $dept_ids = $_POST['department_ids'];
    } elseif (isset($_POST['department_id']) && !empty($_POST['department_id'])) {
        $dept_ids = [(int) $_POST['department_id']]; // Convert single to array
    } else {
        $dept_ids = [];
    }

    if (!$title || !$client_id || empty($dept_ids))
        json_response(false, 'Title, Client, and at least one Department are required.');

    $primary_dept_id = (int) $dept_ids[0];

    // Determine if this is a requirement (client) or job (BDE/Admin)
    $is_requirement = ($role === 'client') ? 1 : 0;
    $status = ($role === 'client') ? 'requirement' : 'open';

    $agreement_path = handle_job_upload('agreement_attachment');

    $stmt = $db->prepare("
        INSERT INTO jobs (title, job_role, client_id, department_id, created_by, location, job_type, openings,
            experience_min, experience_max, experience_desc, salary_min, salary_max, salary_fresher, salary_experience,
            priority, status, deadline, description, requirements, qualification, specialization, required_skills,
            jd_finalized, workflow_initiated, 
            company_website, primary_contact_name, primary_contact_number, primary_mail_id,
            landline_number, secondary_contact_name, secondary_contact_number, secondary_mail_id,
            primary_language_priority, secondary_language_priority, client_type, industry,
            date_of_agreement, type_of_agreement, year_established, authorized_capital,
            paid_capital, client_gst, client_tds, client_gst_number, charges,
            replacement, payment_duration, client_address,
            gender, age_limit, interview_mode, interview_rounds, selection_ratio, jd_date,
            agreement_attachment, is_requirement, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())
    ");
    $stmt->execute([
        sanitize($_POST['title'] ?? ''),
        sanitize($_POST['job_role'] ?? ''),
        $client_id,
        $primary_dept_id,
        $uid,
        sanitize($_POST['location'] ?? ''),
        sanitize($_POST['job_type'] ?? 'full-time'),
        (int) ($_POST['openings'] ?? 1),
        (float) ($_POST['experience_min'] ?? 0),
        (float) ($_POST['experience_max'] ?? 5),
        sanitize($_POST['experience_desc'] ?? ''),
        (float) ($_POST['salary_min'] ?? 0) ?: null,
        (float) ($_POST['salary_max'] ?? 0) ?: null,
        sanitize($_POST['salary_fresher'] ?? ''),
        sanitize($_POST['salary_experience'] ?? ''),
        sanitize($_POST['priority'] ?? 'medium'),
        $status,
        (sanitize($_POST['deadline'] ?? '') ?: null),
        sanitize($_POST['description'] ?? ''),
        sanitize($_POST['requirements'] ?? ''),
        sanitize($_POST['qualification'] ?? ''),
        sanitize($_POST['specialization'] ?? ''),
        sanitize($_POST['required_skills'] ?? ''),
        isset($_POST['jd_finalized']) ? 1 : 0,
        isset($_POST['workflow_initiated']) ? 1 : 0,
        sanitize($_POST['company_website'] ?? ''),
        sanitize($_POST['primary_contact_name'] ?? ''),
        sanitize($_POST['primary_contact_number'] ?? ''),
        sanitize($_POST['primary_mail_id'] ?? ''),
        sanitize($_POST['landline_number'] ?? ''),
        sanitize($_POST['secondary_contact_name'] ?? ''),
        sanitize($_POST['secondary_contact_number'] ?? ''),
        sanitize($_POST['secondary_mail_id'] ?? ''),
        sanitize($_POST['primary_language_priority'] ?? ''),
        sanitize($_POST['secondary_language_priority'] ?? ''),
        sanitize($_POST['client_type'] ?? ''),
        sanitize($_POST['industry'] ?? ''),
        (sanitize($_POST['date_of_agreement'] ?? '') ?: null),
        sanitize($_POST['type_of_agreement'] ?? ''),
        (int) ($_POST['year_established'] ?? 0),
        (float) ($_POST['authorized_capital'] ?? 0),
        (float) ($_POST['paid_capital'] ?? 0),
        sanitize($_POST['client_gst'] ?? ''),
        sanitize($_POST['client_tds'] ?? ''),
        sanitize($_POST['client_gst_number'] ?? ''),
        sanitize($_POST['charges'] ?? ''),
        sanitize($_POST['replacement'] ?? ''),
        sanitize($_POST['payment_duration'] ?? ''),
        sanitize($_POST['client_address'] ?? ''),
        sanitize($_POST['gender'] ?? ''),
        sanitize($_POST['age_limit'] ?? ''),
        sanitize($_POST['interview_mode'] ?? ''),
        sanitize($_POST['interview_rounds'] ?? ''),
        sanitize($_POST['selection_ratio'] ?? ''),
        (sanitize($_POST['jd_date'] ?? '') ?: null),
        $agreement_path,
        $is_requirement,
    ]);

    $jid = $db->lastInsertId();

    // Add additional departments to collaborations
    if (count($dept_ids) > 1) {
        $coll_stmt = $db->prepare("INSERT INTO job_collaborations (job_id, department_id, shared_by) VALUES (?, ?, ?)");
        for ($i = 1; $i < count($dept_ids); $i++) {
            $coll_stmt->execute([$jid, (int) $dept_ids[$i], $uid]);
        }
    }

    log_activity('Posted job: ' . $title, 'job', $jid);

    // Step 3 & 4: BDE assigns to departments - System segregates data department-wise
    // Notify primary department head
    $dept = $db->prepare("SELECT head_user_id FROM departments WHERE id=?");
    $dept->execute([$primary_dept_id]);
    $dh = $dept->fetchColumn();
    if ($dh)
        create_notification($dh, 'New Job Posted', "New job '$title' has been assigned to your department.", 'info', 'pages/jobs.php');

    // Step 5: Notify ALL Team Leads in the department (workflow.md requirement)
    notify_team_leads_on_job_assignment($jid, $primary_dept_id);

    // Notify other department heads for collaborations
    for ($i = 1; $i < count($dept_ids); $i++) {
        $other_dept_id = (int) $dept_ids[$i];
        $stmt_dh = $db->prepare("SELECT head_user_id FROM departments WHERE id=?");
        $stmt_dh->execute([$other_dept_id]);
        $odh = $stmt_dh->fetchColumn();
        if ($odh) {
            create_notification($odh, 'New Collaboration Job', "A new job '$title' has been shared with your department.", 'info', 'pages/jobs.php');
        }
        // Also notify Team Leads in collaborating departments
        notify_team_leads_on_job_assignment($jid, $other_dept_id);
    }

    // Notify BDE if client created a requirement (not a job)
    if ($role === 'client') {
        $stmt_bde = $db->prepare("SELECT bde_id FROM clients WHERE id=?");
        $stmt_bde->execute([$client_id]);
        $bde_id = $stmt_bde->fetchColumn();
        if ($bde_id) {
            create_notification($bde_id, 'New Client Requirement', "Client has submitted a new hiring requirement: $title", 'warning', "pages/client-requirements.php");
        }
        json_response(true, 'Requirement submitted successfully. BDE will review and create a job posting.', ['id' => $jid]);
    } else {
        json_response(true, 'Job posted successfully.', ['id' => $jid]);
    }
}

// New action: Convert requirement to job (BDE only)
if ($action === 'convert_requirement') {
    require_role_api(['admin', 'bde']);
    $requirement_id = (int) ($_POST['requirement_id'] ?? 0);
    
    if (!$requirement_id)
        json_response(false, 'Requirement ID is required.');

    // Check if requirement exists and is actually a requirement
    $req_check = $db->prepare("SELECT * FROM jobs WHERE id = ? AND is_requirement = 1");
    $req_check->execute([$requirement_id]);
    $requirement = $req_check->fetch(PDO::FETCH_ASSOC);
    
    if (!$requirement) {
        json_response(false, 'Requirement not found or already converted.');
    }

    // Check if already converted
    if ($requirement['converted_to_job_id']) {
        json_response(false, 'This requirement has already been converted to a job.');
    }

    // Get department_ids from form or use requirement's department
    if (isset($_POST['department_ids']) && is_array($_POST['department_ids']) && !empty($_POST['department_ids'])) {
        $dept_ids = array_map('intval', $_POST['department_ids']);
    } else {
        $dept_ids = [(int) $requirement['department_id']];
    }

    $primary_dept_id = (int) $dept_ids[0];

    $db->beginTransaction();
    try {
        // Create new job from requirement
        $agreement_path = handle_job_upload('agreement_attachment') ?: $requirement['agreement_attachment'];

        $stmt = $db->prepare("
            INSERT INTO jobs (title, job_role, client_id, department_id, created_by, location, job_type, openings,
                experience_min, experience_max, experience_desc, salary_min, salary_max, salary_fresher, salary_experience,
                priority, status, deadline, description, requirements, qualification, specialization, required_skills,
                jd_finalized, workflow_initiated, 
                company_website, primary_contact_name, primary_contact_number, primary_mail_id,
                landline_number, secondary_contact_name, secondary_contact_number, secondary_mail_id,
                primary_language_priority, secondary_language_priority, client_type, industry,
                date_of_agreement, type_of_agreement, year_established, authorized_capital,
                paid_capital, client_gst, client_tds, client_gst_number, charges,
                replacement, payment_duration, client_address,
                gender, age_limit, interview_mode, interview_rounds, selection_ratio, jd_date,
                agreement_attachment, is_requirement, created_at, updated_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,NOW(),NOW())
        ");
        $stmt->execute([
            $requirement['title'],
            sanitize($_POST['job_role'] ?? $requirement['job_role'] ?? ''),
            $requirement['client_id'],
            $primary_dept_id,
            $uid,
            $requirement['location'] ?? sanitize($_POST['location'] ?? ''),
            $requirement['job_type'] ?? sanitize($_POST['job_type'] ?? 'full-time'),
            (int) ($_POST['openings'] ?? $requirement['openings'] ?? 1),
            (float) ($_POST['experience_min'] ?? $requirement['experience_min'] ?? 0),
            (float) ($_POST['experience_max'] ?? $requirement['experience_max'] ?? 5),
            sanitize($_POST['experience_desc'] ?? $requirement['experience_desc'] ?? ''),
            (float) ($_POST['salary_min'] ?? $requirement['salary_min'] ?? 0) ?: null,
            (float) ($_POST['salary_max'] ?? $requirement['salary_max'] ?? 0) ?: null,
            sanitize($_POST['salary_fresher'] ?? $requirement['salary_fresher'] ?? ''),
            sanitize($_POST['salary_experience'] ?? $requirement['salary_experience'] ?? ''),
            sanitize($_POST['priority'] ?? $requirement['priority'] ?? 'medium'),
            'open',
            $requirement['deadline'] ?? (sanitize($_POST['deadline'] ?? '') ?: null),
            $requirement['description'] ?? sanitize($_POST['description'] ?? ''),
            $requirement['requirements'] ?? sanitize($_POST['requirements'] ?? ''),
            sanitize($_POST['qualification'] ?? $requirement['qualification'] ?? ''),
            sanitize($_POST['specialization'] ?? $requirement['specialization'] ?? ''),
            sanitize($_POST['required_skills'] ?? $requirement['required_skills'] ?? ''),
            isset($_POST['jd_finalized']) ? 1 : 0,
            isset($_POST['workflow_initiated']) ? 1 : 0,
            $requirement['company_website'] ?? sanitize($_POST['company_website'] ?? ''),
            $requirement['primary_contact_name'] ?? sanitize($_POST['primary_contact_name'] ?? ''),
            $requirement['primary_contact_number'] ?? sanitize($_POST['primary_contact_number'] ?? ''),
            $requirement['primary_mail_id'] ?? sanitize($_POST['primary_mail_id'] ?? ''),
            $requirement['landline_number'] ?? sanitize($_POST['landline_number'] ?? ''),
            $requirement['secondary_contact_name'] ?? sanitize($_POST['secondary_contact_name'] ?? ''),
            $requirement['secondary_contact_number'] ?? sanitize($_POST['secondary_contact_number'] ?? ''),
            $requirement['secondary_mail_id'] ?? sanitize($_POST['secondary_mail_id'] ?? ''),
            $requirement['primary_language_priority'] ?? sanitize($_POST['primary_language_priority'] ?? ''),
            $requirement['secondary_language_priority'] ?? sanitize($_POST['secondary_language_priority'] ?? ''),
            $requirement['client_type'] ?? sanitize($_POST['client_type'] ?? ''),
            $requirement['industry'] ?? sanitize($_POST['industry'] ?? ''),
            $requirement['date_of_agreement'] ?? (sanitize($_POST['date_of_agreement'] ?? '') ?: null),
            $requirement['type_of_agreement'] ?? sanitize($_POST['type_of_agreement'] ?? ''),
            (int) ($requirement['year_established'] ?? $_POST['year_established'] ?? 0),
            (float) ($requirement['authorized_capital'] ?? $_POST['authorized_capital'] ?? 0),
            (float) ($requirement['paid_capital'] ?? $_POST['paid_capital'] ?? 0),
            $requirement['client_gst'] ?? sanitize($_POST['client_gst'] ?? ''),
            $requirement['client_tds'] ?? sanitize($_POST['client_tds'] ?? ''),
            $requirement['client_gst_number'] ?? sanitize($_POST['client_gst_number'] ?? ''),
            $requirement['charges'] ?? sanitize($_POST['charges'] ?? ''),
            $requirement['replacement'] ?? sanitize($_POST['replacement'] ?? ''),
            $requirement['payment_duration'] ?? sanitize($_POST['payment_duration'] ?? ''),
            $requirement['client_address'] ?? sanitize($_POST['client_address'] ?? ''),
            sanitize($_POST['gender'] ?? $requirement['gender'] ?? ''),
            sanitize($_POST['age_limit'] ?? $requirement['age_limit'] ?? ''),
            sanitize($_POST['interview_mode'] ?? $requirement['interview_mode'] ?? ''),
            sanitize($_POST['interview_rounds'] ?? $requirement['interview_rounds'] ?? ''),
            sanitize($_POST['selection_ratio'] ?? $requirement['selection_ratio'] ?? ''),
            (sanitize($_POST['jd_date'] ?? '') ?: $requirement['jd_date'] ?? null),
            $agreement_path,
        ]);

        $new_job_id = $db->lastInsertId();

        // Update requirement to mark it as converted
        $update_req = $db->prepare("UPDATE jobs SET converted_to_job_id = ?, status = 'closed', updated_at = NOW() WHERE id = ?");
        $update_req->execute([$new_job_id, $requirement_id]);

        // Add additional departments to collaborations
        if (count($dept_ids) > 1) {
            $coll_stmt = $db->prepare("INSERT INTO job_collaborations (job_id, department_id, shared_by) VALUES (?, ?, ?)");
            for ($i = 1; $i < count($dept_ids); $i++) {
                $coll_stmt->execute([$new_job_id, (int) $dept_ids[$i], $uid]);
            }
        }

        // Step 3 & 4: BDE assigns to departments - System segregates data department-wise
        // Notify primary department head
        $dept = $db->prepare("SELECT head_user_id FROM departments WHERE id=?");
        $dept->execute([$primary_dept_id]);
        $dh = $dept->fetchColumn();
        if ($dh)
            create_notification($dh, 'New Job Posted', "New job '{$requirement['title']}' has been assigned to your department.", 'info', 'pages/jobs.php');

        // Step 5: Notify ALL Team Leads in the department (workflow.md requirement)
        notify_team_leads_on_job_assignment($new_job_id, $primary_dept_id);

        // Notify other department heads for collaborations
        for ($i = 1; $i < count($dept_ids); $i++) {
            $other_dept_id = (int) $dept_ids[$i];
            $stmt_dh = $db->prepare("SELECT head_user_id FROM departments WHERE id=?");
            $stmt_dh->execute([$other_dept_id]);
            $odh = $stmt_dh->fetchColumn();
            if ($odh) {
                create_notification($odh, 'New Collaboration Job', "A new job '{$requirement['title']}' has been shared with your department.", 'info', 'pages/jobs.php');
            }
            // Also notify Team Leads in collaborating departments
            notify_team_leads_on_job_assignment($new_job_id, $other_dept_id);
        }

        $db->commit();
        log_activity('Converted requirement to job: ' . $requirement['title'], 'job', $new_job_id);
        json_response(true, 'Requirement converted to job successfully.', ['id' => $new_job_id]);
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, 'Error converting requirement: ' . $e->getMessage());
    }
}

if ($action === 'update') {
    require_role_api(['admin', 'bde', 'client']);
    $jid = (int) ($_POST['id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $client_id = (int) ($_POST['client_id'] ?? 0);
    
    // Handle both department_ids (array) and department_id (single)
    if (isset($_POST['department_ids']) && is_array($_POST['department_ids'])) {
        $dept_ids = $_POST['department_ids'];
    } elseif (isset($_POST['department_id']) && !empty($_POST['department_id'])) {
        $dept_ids = [(int) $_POST['department_id']]; // Convert single to array
    } else {
        $dept_ids = [];
    }

    if (!$jid || !$title || !$client_id || empty($dept_ids))
        json_response(false, 'All required fields must be filled.');

    $primary_dept_id = (int) $dept_ids[0];

    // For clients, ensure they only update their own requirements
    if ($role === 'client') {
        $stmt_check = $db->prepare("SELECT created_by, is_requirement, converted_to_job_id FROM jobs WHERE id = ?");
        $stmt_check->execute([$jid]);
        $job_check = $stmt_check->fetch();
        if (!$job_check || $job_check['created_by'] != $uid || $job_check['is_requirement'] != 1 || $job_check['converted_to_job_id']) {
            json_response(false, 'Unauthorized or requirement already converted.');
        }
    }

    $agreement_path = handle_job_upload('agreement_attachment');
    $agreement_update = "";
    if ($agreement_path) {
        $agreement_update = "agreement_attachment=?,";
    }

    $stmt = $db->prepare("
        UPDATE jobs SET 
            title=?, job_role=?, client_id=?, department_id=?, location=?, job_type=?, openings=?,
            experience_min=?, experience_max=?, experience_desc=?, salary_min=?, salary_max=?, 
            salary_fresher=?, salary_experience=?, priority=?, 
            deadline=?, description=?, requirements=?, qualification=?, specialization=?, required_skills=?,
            jd_finalized=?, workflow_initiated=?, 
            company_website=?, primary_contact_name=?, primary_contact_number=?, primary_mail_id=?,
            landline_number=?, secondary_contact_name=?, secondary_contact_number=?, secondary_mail_id=?,
            primary_language_priority=?, secondary_language_priority=?, client_type=?, industry=?,
            date_of_agreement=?, type_of_agreement=?, year_established=?, authorized_capital=?,
            paid_capital=?, client_gst=?, client_tds=?, client_gst_number=?, charges=?,
            replacement=?, payment_duration=?, client_address=?,
            gender=?, age_limit=?, interview_mode=?, interview_rounds=?, selection_ratio=?, jd_date=?,
            $agreement_update
            updated_at=NOW()
        WHERE id=?
    ");

    $params = [
        $title,
        sanitize($_POST['job_role'] ?? ''),
        $client_id,
        $primary_dept_id,
        sanitize($_POST['location'] ?? ''),
        sanitize($_POST['job_type'] ?? 'full-time'),
        (int) ($_POST['openings'] ?? 1),
        (float) ($_POST['experience_min'] ?? 0),
        (float) ($_POST['experience_max'] ?? 5),
        sanitize($_POST['experience_desc'] ?? ''),
        (float) ($_POST['salary_min'] ?? 0) ?: null,
        (float) ($_POST['salary_max'] ?? 0) ?: null,
        sanitize($_POST['salary_fresher'] ?? ''),
        sanitize($_POST['salary_experience'] ?? ''),
        sanitize($_POST['priority'] ?? 'medium'),
        (sanitize($_POST['deadline'] ?? '') ?: null),
        sanitize($_POST['description'] ?? ''),
        sanitize($_POST['requirements'] ?? ''),
        sanitize($_POST['qualification'] ?? ''),
        sanitize($_POST['specialization'] ?? ''),
        sanitize($_POST['required_skills'] ?? ''),
        isset($_POST['jd_finalized']) ? 1 : 0,
        isset($_POST['workflow_initiated']) ? 1 : 0,
        sanitize($_POST['company_website'] ?? ''),
        sanitize($_POST['primary_contact_name'] ?? ''),
        sanitize($_POST['primary_contact_number'] ?? ''),
        sanitize($_POST['primary_mail_id'] ?? ''),
        sanitize($_POST['landline_number'] ?? ''),
        sanitize($_POST['secondary_contact_name'] ?? ''),
        sanitize($_POST['secondary_contact_number'] ?? ''),
        sanitize($_POST['secondary_mail_id'] ?? ''),
        sanitize($_POST['primary_language_priority'] ?? ''),
        sanitize($_POST['secondary_language_priority'] ?? ''),
        sanitize($_POST['client_type'] ?? ''),
        sanitize($_POST['industry'] ?? ''),
        (sanitize($_POST['date_of_agreement'] ?? '') ?: null),
        sanitize($_POST['type_of_agreement'] ?? ''),
        (int) ($_POST['year_established'] ?? 0),
        (float) ($_POST['authorized_capital'] ?? 0),
        (float) ($_POST['paid_capital'] ?? 0),
        sanitize($_POST['client_gst'] ?? ''),
        sanitize($_POST['client_tds'] ?? ''),
        sanitize($_POST['client_gst_number'] ?? ''),
        sanitize($_POST['charges'] ?? ''),
        sanitize($_POST['replacement'] ?? ''),
        sanitize($_POST['payment_duration'] ?? ''),
        sanitize($_POST['client_address'] ?? ''),
        sanitize($_POST['gender'] ?? ''),
        sanitize($_POST['age_limit'] ?? ''),
        sanitize($_POST['interview_mode'] ?? ''),
        sanitize($_POST['interview_rounds'] ?? ''),
        sanitize($_POST['selection_ratio'] ?? ''),
        (sanitize($_POST['jd_date'] ?? '') ?: null),
    ];

    if ($agreement_path) {
        $params[] = $agreement_path;
    }
    $params[] = $jid;

    $stmt->execute($params);

    // Sync collaborations
    $db->prepare("DELETE FROM job_collaborations WHERE job_id=?")->execute([$jid]);
    if (count($dept_ids) > 1) {
        $coll_stmt = $db->prepare("INSERT INTO job_collaborations (job_id, department_id, shared_by) VALUES (?, ?, ?)");
        for ($i = 1; $i < count($dept_ids); $i++) {
            $coll_stmt->execute([$jid, (int) $dept_ids[$i], $uid]);
        }
    }

    log_activity('Updated job: ' . $title, 'job', $jid);
    json_response(true, 'Job updated successfully.');
}

if ($action === 'delete') {
    require_role_api(['admin', 'bde', 'client']);
    $jid = (int) ($_POST['id'] ?? 0);
    if (!$jid)
        json_response(false, 'Invalid ID.');

    $stmt = $db->prepare("SELECT created_by, is_requirement, converted_to_job_id, title FROM jobs WHERE id = ?");
    $stmt->execute([$jid]);
    $job = $stmt->fetch();

    if (!$job)
        json_response(false, 'Record not found.');

    // Restricted for clients
    if ($role === 'client') {
        if ($job['created_by'] != $uid || $job['is_requirement'] != 1 || $job['converted_to_job_id']) {
            json_response(false, 'Unauthorized or record already converted.');
        }
    } elseif ($role === 'bde') {
        if ($job['created_by'] != $uid) {
            json_response(false, 'Unauthorized: You can only delete your own jobs.');
        }
    }

    $db->prepare("DELETE FROM jobs WHERE id = ?")->execute([$jid]);
    log_activity('Deleted job: ' . $job['title'], 'job', $jid);
    json_response(true, 'Requirement/Job deleted successfully.');
}

if ($action === 'share') {
    require_role_api(['admin', 'department', 'seniortl']);
    $job_id = (int) ($_POST['job_id'] ?? 0);
    $target_dept_id = (int) ($_POST['department_id'] ?? 0);

    if (!$job_id || !$target_dept_id) {
        json_response(false, 'Job and target department are required.');
    }

    // Check if already shared
    $exists = $db->prepare("SELECT id FROM job_collaborations WHERE job_id = ? AND department_id = ?");
    $exists->execute([$job_id, $target_dept_id]);
    if ($exists->fetchColumn()) {
        json_response(false, 'This job is already shared with the selected department.');
    }

    $stmt = $db->prepare("INSERT INTO job_collaborations (job_id, department_id, shared_by) VALUES (?, ?, ?)");
    $stmt->execute([$job_id, $target_dept_id, $uid]);

    $job = $db->prepare("SELECT title FROM jobs WHERE id = ?");
    $job->execute([$job_id]);
    $job_title = $job->fetchColumn();

    // Notify Department Head of target department
    $dept = $db->prepare("SELECT head_user_id FROM departments WHERE id = ?");
    $dept->execute([$target_dept_id]);
    $dh = $dept->fetchColumn();
    if ($dh) {
        create_notification($dh, 'New Job Shared', "A new job '$job_title' has been shared with your department for collaboration.", 'info', 'pages/jobs.php');
    }

    log_activity("Shared job '$job_title' with department ID $target_dept_id", 'job', $job_id);
    json_response(true, 'Job shared successfully.');
}

if ($action === 'get_assignments') {
    require_role_api(['admin', 'department', 'seniortl', 'teamlead', 'bde']);
    $job_id = (int) ($_POST['job_id'] ?? $_GET['job_id'] ?? 0);
    
    if (!$job_id)
        json_response(false, 'Job ID required.');

    // Get all active assignments for this job
    $assignments_stmt = $db->prepare("
        SELECT ja.*, 
               tl.name as teamlead_name, 
               rec.name as recruiter_name,
               tl.email as teamlead_email,
               rec.email as recruiter_email
        FROM job_assignments ja
        LEFT JOIN users tl ON tl.id = ja.teamlead_id
        LEFT JOIN users rec ON rec.id = ja.recruiter_id
        WHERE ja.job_id = ? AND ja.status = 'active'
        ORDER BY ja.assigned_at DESC
    ");
    $assignments_stmt->execute([$job_id]);
    $assignments = $assignments_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    json_response(true, 'Assignments retrieved.', ['assignments' => $assignments]);
}

if ($action === 'assign') {
    require_role_api(['admin', 'department', 'seniortl', 'teamlead']);
    $job_id = (int) ($_POST['job_id'] ?? 0);
    $tl_id = (int) ($_POST['teamlead_id'] ?? 0);
    $recruiter_id = (int) ($_POST['recruiter_id'] ?? 0);
    if (!$job_id || !$tl_id || !$recruiter_id)
        json_response(false, 'All fields required.');

    // Security check for TL/SeniorTL/Dept: Must be their department
    if (!in_array($role, ['admin', 'bde'])) {
        $stmt_check = $db->prepare("SELECT department_id FROM jobs WHERE id=?");
        $stmt_check->execute([$job_id]);
        $job_dept = (int) $stmt_check->fetchColumn();
        $user_dept = (int) ($_SESSION['dept_id'] ?? 0);
        if ($job_dept !== $user_dept && !is_job_shared_with_dept($job_id, $user_dept)) {
            json_response(false, 'Access Denied: Job belongs to another department and is not shared with you.');
        }

        // If TL is assigning, ensure they assign themselves as TL or it's within their dept
        if ($role === 'teamlead' && $tl_id !== $uid) {
            // Optional: Allow TLs to assign other TLs in same dept? Usually a TL assigns to their own team.
            // For now, let's keep it that they MUST assign themselves or be admin/dept head to pick any TL.
            // Requirement says "Assign tasks to recruiters".
        }
    }

    // Check existing
    $exists = $db->prepare("SELECT id FROM job_assignments WHERE job_id=? AND recruiter_id=? AND teamlead_id=? AND status='active'");
    $exists->execute([$job_id, $recruiter_id, $tl_id]);
    if ($exists->fetchColumn())
        json_response(false, 'This assignment already exists.');

    $stmt = $db->prepare("INSERT INTO job_assignments (job_id, teamlead_id, recruiter_id, assigned_by, status, assigned_at) VALUES (?,?,?,?,'active',NOW())");
    if (!$stmt->execute([$job_id, $tl_id, $recruiter_id, $uid])) {
        json_response(false, 'Failed to assign team. Please try again.');
    }

    // Save TL analysis notes (hiring needs) if provided
    $analysis_notes = trim(sanitize($_POST['analysis_notes'] ?? ''));
    if ($analysis_notes) {
        try {
            $ins = $db->prepare("
                INSERT INTO job_tl_analysis (job_id, teamlead_id, analysis_notes, analyzed_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE analysis_notes = VALUES(analysis_notes), analyzed_at = NOW()
            ");
            $ins->execute([$job_id, $tl_id, $analysis_notes]);
        } catch (PDOException $e) {
            // Table may not exist if migration not run
        }
    }

    $job = $db->prepare("SELECT title FROM jobs WHERE id=?");
    $job->execute([$job_id]);
    $jt = $job->fetchColumn();

    create_notification($tl_id, 'Job Assigned', "You have been assigned as TL for: $jt", 'info', 'pages/jobs.php');
    create_notification($recruiter_id, 'Job Assigned', "You have been assigned to recruit for: $jt", 'info', 'pages/jobs.php');
    log_activity("Assigned job '$jt' to recruiter ID $recruiter_id", 'job', $job_id);

    json_response(true, 'Team assigned successfully.');
}


json_response(false, 'Invalid action.');
