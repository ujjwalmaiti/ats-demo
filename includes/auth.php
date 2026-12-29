<?php
/**
 * Authentication Functions
 * ATS - Applicant Tracking System
 */

function login_user(string $email, string $password): array
{
    $db = Database::get();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Update session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['dept_id'] = isset($user['department_id']) ? (int)$user['department_id'] : 0;
        $_SESSION['client_id'] = isset($user['client_id']) ? (int)$user['client_id'] : 0;
        $_SESSION['logged_in'] = true;

        // Log activity
        log_activity($user['id'], 'login', 'user', $user['id'], 'User logged in');

        $dashboards = [
            'admin' => BASE_URL . '/dashboard/admin.php',
            'bde' => BASE_URL . '/dashboard/bde.php',
            'department' => BASE_URL . '/dashboard/department.php',
            'teamlead' => BASE_URL . '/dashboard/teamlead.php',
            'recruiter' => BASE_URL . '/dashboard/recruiter.php',
        ];

        return ['success' => true, 'redirect' => $dashboards[$user['role']] ?? BASE_URL . '/index.php'];
    }

    return ['success' => false, 'message' => 'Invalid email or password.'];
}

function logout_user(): void
{
    if (isset($_SESSION['user_id'])) {
        log_activity($_SESSION['user_id'], 'logout', 'user', $_SESSION['user_id'], 'User logged out');
    }
    session_unset();
    session_destroy();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function require_role($roles): void
{
    require_login();
    $roles = (array) $roles;
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        http_response_code(403);
        die('<h2 style="font-family:sans-serif;color:#dc3545;padding:2rem;">403 - Access Denied. You do not have permission to view this page.</h2>');
    }
}

function current_user(): array
{
    if (!is_logged_in())
        return [];
    $db = Database::get();
    $stmt = $db->prepare("SELECT u.*, d.name as dept_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.id=? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: [];
}

function get_session_role(): string
{
    return $_SESSION['role'] ?? '';
}

function get_session_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

/**
 * Role check for AJAX/API responses
 */
function require_role_api($roles): void
{
    $roles = (array) $roles;
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        json_response(false, 'Access Denied: You do not have permission for this action.');
    }
}
