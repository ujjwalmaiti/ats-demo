<?php
/**
 * Uploads AJAX Module
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();
header('Content-Type: application/json');

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();

// Candidates can only upload for themselves
// Others (Admin/Recruiter) might upload for candidates too
$candidate_id = (int)($_POST['candidate_id'] ?? 0);

if ($role === ROLE_CANDIDATE) {
    // Verify this user owns this candidate record
    $stmt = $db->prepare("SELECT id FROM candidates WHERE user_id = ?");
    $stmt->execute([$uid]);
    $own_id = (int)$stmt->fetchColumn();
    if (!$own_id || $own_id !== $candidate_id) {
        json_response(false, 'Access Denied: You can only upload files for your own profile.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $type = sanitize($_POST['document_type'] ?? 'Other');
    $file = $_FILES['file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        json_response(false, 'Upload failed with error code: ' . $file['error']);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowed)) {
        json_response(false, 'Invalid file type. Allowed: ' . implode(', ', $allowed));
    }

    // Create candidate directory
    $target_dir = UPLOAD_PATH . "candidates/$candidate_id/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $new_name = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $file['name']);
    $target_path = $target_dir . $new_name;
    $relative_path = "assets/uploads/candidates/$candidate_id/" . $new_name;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        // Record in DB
        $stmt = $db->prepare("INSERT INTO candidate_documents (candidate_id, document_type, file_name, file_path) VALUES (?, ?, ?, ?)");
        $stmt->execute([$candidate_id, $type, $file['name'], $relative_path]);
        
        log_activity("Uploaded $type: " . $file['name'], 'candidate', $candidate_id);
        json_response(true, 'File uploaded successfully!', ['path' => $relative_path]);
    } else {
        json_response(false, 'Failed to save uploaded file.');
    }
}

json_response(false, 'No file uploaded.');
