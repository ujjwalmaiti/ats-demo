<?php
/**
 * Clients AJAX Module
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['admin', 'bde']);
header('Content-Type: application/json');

$db = Database::get();
$uid = get_session_user_id();
$action = $_REQUEST['action'] ?? '';

function handle_client_upload($field_name) {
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
    $company = sanitize($_POST['company_name'] ?? '');
    if (!$company)
        json_response(false, 'Company name is required.');

    $db->beginTransaction();
    try {
        $agreement_path = handle_client_upload('agreement_attachment');

        $stmt = $db->prepare("
            INSERT INTO clients (
                company_name, contact_person, email, phone, industry, address, notes, status, bde_id,
                company_website, secondary_contact_name, secondary_contact_number, secondary_mail_id,
                landline_number, year_established, client_type, primary_language_priority, secondary_language_priority,
                agreement_attachment, type_of_agreement, date_of_agreement, authorized_capital,
                paid_capital, client_gst_number, client_gst, client_tds, charges,
                replacement, payment_duration, qualification, specialization, experience_desc,
                salary_fresher, salary_experience, gender, age_limit, required_skills,
                interview_mode, interview_rounds, selection_ratio, jd_date,
                created_at, updated_at
            )
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())
        ");
        $stmt->execute([
            $company,
            sanitize($_POST['contact_person'] ?? ''),
            sanitize($_POST['email'] ?? ''),
            sanitize($_POST['phone'] ?? ''),
            sanitize($_POST['industry'] ?? ''),
            sanitize($_POST['address'] ?? ''),
            sanitize($_POST['notes'] ?? ''),
            sanitize($_POST['status'] ?? 'active'),
            $uid,
            sanitize($_POST['company_website'] ?? ''),
            sanitize($_POST['secondary_contact_name'] ?? ''),
            sanitize($_POST['secondary_contact_number'] ?? ''),
            sanitize($_POST['secondary_mail_id'] ?? ''),
            sanitize($_POST['landline_number'] ?? ''),
            sanitize($_POST['year_established'] ?? ''),
            sanitize($_POST['client_type'] ?? ''),
            sanitize($_POST['primary_language_priority'] ?? ''),
            sanitize($_POST['secondary_language_priority'] ?? ''),
            $agreement_path,
            sanitize($_POST['type_of_agreement'] ?? ''),
            (sanitize($_POST['date_of_agreement'] ?? '') ?: null),
            sanitize($_POST['authorized_capital'] ?? ''),
            sanitize($_POST['paid_capital'] ?? ''),
            sanitize($_POST['client_gst_number'] ?? ''),
            sanitize($_POST['client_gst'] ?? ''),
            sanitize($_POST['client_tds'] ?? ''),
            sanitize($_POST['charges'] ?? ''),
            sanitize($_POST['replacement'] ?? ''),
            sanitize($_POST['payment_duration'] ?? ''),
            sanitize($_POST['qualification'] ?? ''),
            sanitize($_POST['specialization'] ?? ''),
            sanitize($_POST['experience_desc'] ?? ''),
            sanitize($_POST['salary_fresher'] ?? ''),
            sanitize($_POST['salary_experience'] ?? ''),
            sanitize($_POST['gender'] ?? ''),
            sanitize($_POST['age_limit'] ?? ''),
            sanitize($_POST['required_skills'] ?? ''),
            sanitize($_POST['interview_mode'] ?? ''),
            sanitize($_POST['interview_rounds'] ?? ''),
            sanitize($_POST['selection_ratio'] ?? ''),
            (sanitize($_POST['jd_date'] ?? '') ?: null),
        ]);
        $client_id = $db->lastInsertId();

        // Create user account if email and password provided
        $user_email = sanitize($_POST['user_email'] ?? '');
        $user_pass = $_POST['user_password'] ?? '';
        $user_name = sanitize($_POST['user_name'] ?? $company);

        if ($user_email && $user_pass) {
            $check = $db->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$user_email]);
            if ($check->fetch()) {
                throw new Exception('A user with this email already exists.');
            }

            $u_stmt = $db->prepare("
                INSERT INTO users (name, email, password, role, client_id, created_at)
                VALUES (?, ?, ?, 'client', ?, NOW())
            ");
            $u_stmt->execute([
                $user_name,
                $user_email,
                password_hash($user_pass, PASSWORD_DEFAULT),
                $client_id
            ]);
        }

        $db->commit();
        log_activity('Added client: ' . $company, 'client', $client_id);
        json_response(true, 'Client and user account added successfully.');
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, $e->getMessage());
    }
}

if ($action === 'update') {
    $id = (int) ($_POST['id'] ?? 0);
    $company = sanitize($_POST['company_name'] ?? '');
    if (!$id || !$company)
        json_response(false, 'Invalid data.');

    $db->beginTransaction();
    try {
        $agreement_path = handle_client_upload('agreement_attachment');
        $agreement_sql = "";
        $params = [
            $company,
            sanitize($_POST['contact_person'] ?? ''),
            sanitize($_POST['email'] ?? ''),
            sanitize($_POST['phone'] ?? ''),
            sanitize($_POST['industry'] ?? ''),
            sanitize($_POST['address'] ?? ''),
            sanitize($_POST['notes'] ?? ''),
            sanitize($_POST['status'] ?? 'active'),
            sanitize($_POST['company_website'] ?? ''),
            sanitize($_POST['secondary_contact_name'] ?? ''),
            sanitize($_POST['secondary_contact_number'] ?? ''),
            sanitize($_POST['secondary_mail_id'] ?? ''),
            sanitize($_POST['landline_number'] ?? ''),
            sanitize($_POST['year_established'] ?? ''),
            sanitize($_POST['client_type'] ?? ''),
            sanitize($_POST['primary_language_priority'] ?? ''),
            sanitize($_POST['secondary_language_priority'] ?? ''),
            sanitize($_POST['type_of_agreement'] ?? ''),
            (sanitize($_POST['date_of_agreement'] ?? '') ?: null),
            sanitize($_POST['authorized_capital'] ?? ''),
            sanitize($_POST['paid_capital'] ?? ''),
            sanitize($_POST['client_gst_number'] ?? ''),
            sanitize($_POST['client_gst'] ?? ''),
            sanitize($_POST['client_tds'] ?? ''),
            sanitize($_POST['charges'] ?? ''),
            sanitize($_POST['replacement'] ?? ''),
            sanitize($_POST['payment_duration'] ?? ''),
            sanitize($_POST['qualification'] ?? ''),
            sanitize($_POST['specialization'] ?? ''),
            sanitize($_POST['experience_desc'] ?? ''),
            sanitize($_POST['salary_fresher'] ?? ''),
            sanitize($_POST['salary_experience'] ?? ''),
            sanitize($_POST['gender'] ?? ''),
            sanitize($_POST['age_limit'] ?? ''),
            sanitize($_POST['required_skills'] ?? ''),
            sanitize($_POST['interview_mode'] ?? ''),
            sanitize($_POST['interview_rounds'] ?? ''),
            sanitize($_POST['selection_ratio'] ?? ''),
            (sanitize($_POST['jd_date'] ?? '') ?: null),
        ];

        if ($agreement_path) {
            $agreement_sql = ", agreement_attachment = ?";
            $params[] = $agreement_path;
        }
        $params[] = $id;

        $stmt = $db->prepare("
            UPDATE clients SET 
                company_name=?, contact_person=?, email=?, phone=?, industry=?, address=?, notes=?, status=?,
                company_website=?, secondary_contact_name=?, secondary_contact_number=?, secondary_mail_id=?,
                landline_number=?, year_established=?, client_type=?, primary_language_priority=?, secondary_language_priority=?,
                type_of_agreement=?, date_of_agreement=?, authorized_capital=?,
                paid_capital=?, client_gst_number=?, client_gst=?, client_tds=?, charges=?,
                replacement=?, payment_duration=?, qualification=?, specialization=?, experience_desc=?,
                salary_fresher=?, salary_experience=?, gender=?, age_limit=?, required_skills=?,
                interview_mode=?, interview_rounds=?, selection_ratio=?, jd_date=?,
                updated_at=NOW() $agreement_sql
            WHERE id=?
        ");
        $stmt->execute($params);

        // Update or create user account
        $user_email = sanitize($_POST['user_email'] ?? '');
        $user_name = sanitize($_POST['user_name'] ?? '');
        $user_pass = $_POST['user_password'] ?? '';

        if ($user_email) {
            $u_check = $db->prepare("SELECT id FROM users WHERE client_id = ? AND role = 'client'");
            $u_check->execute([$id]);
            $existing_user = $u_check->fetch();

            if ($existing_user) {
                // Update existing
                $sql = "UPDATE users SET name = ?, email = ? WHERE id = ?";
                $params = [$user_name ?: $company, $user_email, $existing_user['id']];
                
                if ($user_pass) {
                    $sql = "UPDATE users SET name = ?, email = ?, password = ? WHERE id = ?";
                    $params = [$user_name ?: $company, $user_email, password_hash($user_pass, PASSWORD_DEFAULT), $existing_user['id']];
                }
                
                $db->prepare($sql)->execute($params);
            } else if ($user_pass) {
                // Create new user for existing client
                $check = $db->prepare("SELECT id FROM users WHERE email = ?");
                $check->execute([$user_email]);
                if ($check->fetch()) {
                    throw new Exception('A user with this email already exists.');
                }

                $u_stmt = $db->prepare("
                    INSERT INTO users (name, email, password, role, client_id, created_at)
                    VALUES (?, ?, ?, 'client', ?, NOW())
                ");
                $u_stmt->execute([
                    $user_name ?: $company,
                    $user_email,
                    password_hash($user_pass, PASSWORD_DEFAULT),
                    $id
                ]);
            }
        }

        $db->commit();
        log_activity('Updated client: ' . $company, 'client', $id);
        json_response(true, 'Client and user account updated successfully.');
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, $e->getMessage());
    }
}

if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id) json_response(false, 'Invalid ID.');

    // Permission check
    $stmt = $db->prepare("SELECT bde_id, company_name FROM clients WHERE id = ?");
    $stmt->execute([$id]);
    $client = $stmt->fetch();

    if (!$client) json_response(false, 'Client not found.');

    $session_role = get_session_role();
    $session_uid = get_session_user_id();

    if ($session_role !== 'admin' && (int)$client['bde_id'] !== $session_uid) {
        json_response(false, 'Unauthorized: You can only delete your own clients.');
    }

    $db->beginTransaction();
    try {
        // Find linked user and delete them too or nullify
        $db->prepare("DELETE FROM users WHERE client_id = ? AND role = 'client'")->execute([$id]);
        
        // Delete client
        $db->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);

        $db->commit();
        log_activity("Deleted client: " . $client['company_name'], 'client', $id);
        json_response(true, 'Client and associated user account deleted.');
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, 'Failed to delete: ' . $e->getMessage());
    }
}

if ($action === 'get') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$id]);
    $client = $stmt->fetch();
    if ($client) {
        json_response(true, 'Client found.', $client);
    } else {
        json_response(false, 'Client not found.');
    }
}
