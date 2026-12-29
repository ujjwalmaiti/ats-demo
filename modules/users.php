<?php
/**
 * Users AJAX Module
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();
header('Content-Type: application/json');

$db = Database::get();
$uid = get_session_user_id();
$role = strtolower(get_session_role());
$action = $_POST['action'] ?? '';

/**
 * Check if the current user can manage the target user
 */
function can_manage_target($db, $uid, $role, $target_id) {
    if ($role === 'admin') return true;
    if ($role !== 'bde') return false;
    if ($uid === $target_id) return true; // Can manage self

    $stmt = $db->prepare("SELECT role, client_id FROM users WHERE id = ?");
    $stmt->execute([$target_id]);
    $u = $stmt->fetch();
    if (!$u || $u['role'] !== 'client') return false;

    $c_stmt = $db->prepare("SELECT bde_id FROM clients WHERE id = ?");
    $c_stmt->execute([$u['client_id']]);
    return (int)$c_stmt->fetchColumn() === $uid;
}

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
    if ($role !== 'admin' && ($role !== 'bde' || ($_POST['role'] ?? '') !== 'client')) {
        json_response(false, 'Unauthorized: BDE can only create client users.');
    }
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $u_role = sanitize($_POST['role'] ?? '');
    $pwd = $_POST['password'] ?? '';
    if (!$name || !$email || !$u_role || strlen($pwd) < 6)
        json_response(false, 'All fields required. Password min 6 characters.');

    // Check duplicate email
    $check = $db->prepare("SELECT id FROM users WHERE email=?");
    $check->execute([$email]);
    if ($check->fetchColumn())
        json_response(false, 'Email already registered.');

    $db->beginTransaction();
    try {
        $stmt = $db->prepare("INSERT INTO users (name,email,password,role,department_id,phone,is_active,created_at) VALUES (?,?,?,?,?,?,1,NOW())");
        $stmt->execute([
            $name,
            $email,
            password_hash($pwd, PASSWORD_BCRYPT),
            $u_role,
            (int) ($_POST['department_id'] ?? 0) ?: null,
            sanitize($_POST['phone'] ?? ''),
        ]);
        $user_id = $db->lastInsertId();

        // If role is client, create a record in clients table too
        if ($u_role === 'client') {
            $bde_id = ($role === 'bde') ? $uid : (int) ($_POST['client_bde_id'] ?? 0);
            if (!$bde_id) throw new Exception('BDE assignment is required for client role.');

            $c_stmt = $db->prepare("INSERT INTO clients (company_name, email, bde_id, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
            $c_stmt->execute([$name, $email, $bde_id]);
            $client_id = $db->lastInsertId();

            // Update user with client_id
            $db->prepare("UPDATE users SET client_id = ? WHERE id = ?")->execute([$client_id, $user_id]);
        }

        $db->commit();
        log_activity("Created user: $name ($u_role)", 'user', $user_id);
        json_response(true, 'User created successfully.');
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, $e->getMessage());
    }
}

if ($action === 'update') {
    $id = (int) ($_POST['id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');

    // Security check: only admin, the user themselves, or their managing BDE can update
    if (!can_manage_target($db, $uid, $role, $id)) {
        json_response(false, 'Unauthorized access.');
    }

    if (!$id || !$name || !$email)
        json_response(false, 'Invalid data.');

    $pwd = $_POST['password'] ?? '';
    $hash = $pwd ? password_hash($pwd, PASSWORD_BCRYPT) : null;

    $db->beginTransaction();
    try {
        // Determine fields allowed to be updated
        if ($role === 'admin') {
            $u_role = sanitize($_POST['role'] ?? 'recruiter');
            $dept_id = (int) ($_POST['department_id'] ?? 0) ?: null;
            $phone = sanitize($_POST['phone'] ?? '');

            if ($hash) {
                $stmt = $db->prepare("UPDATE users SET name=?, email=?, role=?, department_id=?, phone=?, password=? WHERE id=?");
                $stmt->execute([$name, $email, $u_role, $dept_id, $phone, $hash, $id]);
            } else {
                $stmt = $db->prepare("UPDATE users SET name=?, email=?, role=?, department_id=?, phone=? WHERE id=?");
                $stmt->execute([$name, $email, $u_role, $dept_id, $phone, $id]);
            }

            // Sync with clients table if role is client
            if ($u_role === 'client') {
                $bde_id = (int) ($_POST['client_bde_id'] ?? 0);
                
                // Check if client record already exists
                $c_check = $db->prepare("SELECT client_id FROM users WHERE id = ?");
                $c_check->execute([$id]);
                $client_id = $c_check->fetchColumn();

                if ($client_id) {
                    $c_update = $db->prepare("UPDATE clients SET company_name = ?, email = ?, bde_id = ?, updated_at = NOW() WHERE id = ?");
                    $c_update->execute([$name, $email, $bde_id ?: null, $client_id]);
                } else if ($bde_id) {
                    // Create client record if missing
                    $c_stmt = $db->prepare("INSERT INTO clients (company_name, email, bde_id, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $c_stmt->execute([$name, $email, $bde_id]);
                    $new_client_id = $db->lastInsertId();
                    $db->prepare("UPDATE users SET client_id = ? WHERE id = ?")->execute([$new_client_id, $id]);
                }
            }
        } else {
            // Regular user updating their own profile
            $phone = sanitize($_POST['phone'] ?? '');
            if ($hash) {
                $stmt = $db->prepare("UPDATE users SET name=?, email=?, phone=?, password=? WHERE id=?");
                $stmt->execute([$name, $email, $phone, $hash, $id]);
            } else {
                $stmt = $db->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?");
                $stmt->execute([$name, $email, $phone, $id]);
            }

            // Sync with clients table if role is client
            if ($role === 'client') {
                $stmt_cid = $db->prepare("SELECT client_id FROM users WHERE id = ?");
                $stmt_cid->execute([$id]);
                $client_id = $stmt_cid->fetchColumn();

                if ($client_id) {
                    $company_name = sanitize($_POST['company_name'] ?? $name);
                    $website = sanitize($_POST['company_website'] ?? '');
                    $industry = sanitize($_POST['industry'] ?? '');
                    $landline = sanitize($_POST['landline_number'] ?? '');
                    $s_contact = sanitize($_POST['secondary_contact_name'] ?? '');
                    $s_phone = sanitize($_POST['secondary_contact_number'] ?? '');
                    $s_mail = sanitize($_POST['secondary_mail_id'] ?? '');
                    $year = sanitize($_POST['year_established'] ?? '');
                    $agreement_date = sanitize($_POST['date_of_agreement'] ?? '') ?: null;
                    $agreement_type = sanitize($_POST['type_of_agreement'] ?? '');
                    $auth_capital = sanitize($_POST['authorized_capital'] ?? '');
                    $paid_capital = sanitize($_POST['paid_capital'] ?? '');
                    $gst_number = sanitize($_POST['client_gst_number'] ?? '');
                    $gst_pct = sanitize($_POST['client_gst'] ?? '');
                    $tds_pct = sanitize($_POST['client_tds'] ?? '');
                    $lang_p1 = sanitize($_POST['primary_language_priority'] ?? '');
                    $lang_p2 = sanitize($_POST['secondary_language_priority'] ?? '');
                    $c_type = sanitize($_POST['client_type'] ?? '');
                    $charges = sanitize($_POST['charges'] ?? '');
                    $replacement = sanitize($_POST['replacement'] ?? '');
                    $payment = sanitize($_POST['payment_duration'] ?? '');
                    $address = sanitize($_POST['address'] ?? '');
                    $notes = sanitize($_POST['notes'] ?? '');
                    
                    // Requirements fields
                    $qualification = sanitize($_POST['qualification'] ?? '');
                    $specialization = sanitize($_POST['specialization'] ?? '');
                    $exp_desc = sanitize($_POST['experience_desc'] ?? '');
                    $sal_fresher = sanitize($_POST['salary_fresher'] ?? '');
                    $sal_exp = sanitize($_POST['salary_experience'] ?? '');
                    $gender = sanitize($_POST['gender'] ?? '');
                    $age_limit = sanitize($_POST['age_limit'] ?? '');
                    $req_skills = sanitize($_POST['required_skills'] ?? '');
                    $int_mode = sanitize($_POST['interview_mode'] ?? '');
                    $int_rounds = sanitize($_POST['interview_rounds'] ?? '');
                    $sel_ratio = sanitize($_POST['selection_ratio'] ?? '');
                    $jd_date = sanitize($_POST['jd_date'] ?? '') ?: null;

                    $attach = handle_client_upload('agreement_attachment');

                    $sql_client = "UPDATE clients SET 
                        company_name=?, company_website=?, contact_person=?, email=?, phone=?, 
                        landline_number=?, secondary_contact_name=?, secondary_contact_number=?, secondary_mail_id=?, 
                        primary_language_priority=?, secondary_language_priority=?, client_type=?, industry=?, 
                        date_of_agreement=?, type_of_agreement=?, year_established=?, authorized_capital=?, 
                        paid_capital=?, client_gst=?, client_tds=?, client_gst_number=?, charges=?, 
                        replacement=?, payment_duration=?, address=?, notes=?,
                        qualification=?, specialization=?, experience_desc=?, salary_fresher=?, salary_experience=?,
                        gender=?, age_limit=?, required_skills=?, interview_mode=?, interview_rounds=?,
                        selection_ratio=?, jd_date=?, updated_at=NOW()";
                    
                    $params_client = [
                        $company_name, $website, $name, $email, $phone,
                        $landline, $s_contact, $s_phone, $s_mail,
                        $lang_p1, $lang_p2, $c_type, $industry,
                        $agreement_date, $agreement_type, $year, $auth_capital,
                        $paid_capital, $gst_pct, $tds_pct, $gst_number, $charges,
                        $replacement, $payment, $address, $notes,
                        $qualification, $specialization, $exp_desc, $sal_fresher, $sal_exp,
                        $gender, $age_limit, $req_skills, $int_mode, $int_rounds,
                        $sel_ratio, $jd_date
                    ];

                    if ($attach) {
                        $sql_client = str_replace("updated_at=NOW()", "agreement_attachment=?, updated_at=NOW()", $sql_client);
                        $params_client[] = $attach;
                    }

                    $sql_client .= " WHERE id=?";
                    $params_client[] = $client_id;

                    $db->prepare($sql_client)->execute($params_client);
                }
            }
        }

        $db->commit();
        log_activity("Updated user ID $id", 'user', $id);
        json_response(true, 'Profile updated successfully.');
    } catch (Exception $e) {
        $db->rollBack();
        json_response(false, $e->getMessage());
    }
}

if ($action === 'toggle') {
    $id = (int) ($_POST['id'] ?? 0);
    $active = (int) ($_POST['is_active'] ?? 0);
    if (!can_manage_target($db, $uid, $role, $id)) {
        json_response(false, 'Unauthorized access.');
    }
    $stmt = $db->prepare("UPDATE users SET is_active=? WHERE id=?");
    $stmt->execute([$active, $id]);
    json_response(true, $active ? 'User activated.' : 'User deactivated.');
}

if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);

    if (!$id) json_response(false, 'Invalid ID.');
    if ($id === $uid) json_response(false, 'You cannot delete your own account.');
    if (!can_manage_target($db, $uid, $role, $id)) {
        json_response(false, 'Unauthorized access.');
    }

    $stmt = $db->prepare("DELETE FROM users WHERE id=?");
    $stmt->execute([$id]);

    log_activity("Deleted user ID $id", 'user', $id);
    json_response(true, 'User deleted successfully.');
}

json_response(false, 'Invalid action.');
