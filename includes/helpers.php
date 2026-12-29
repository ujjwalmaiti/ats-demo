<?php
/**
 * Helper / Utility Functions
 * ATS - Applicant Tracking System
 */

function sanitize(?string $val): string
{
    if ($val === null) return '';
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function format_date(string $date, string $format = 'd M Y'): string
{
    if (empty($date))
        return 'N/A';
    try {
        return (new DateTime($date))->format($format);
    } catch (Exception) {
        return 'N/A';
    }
}

function time_ago(string $datetime): string
{
    if (empty($datetime))
        return 'N/A';
    try {
        $now = new DateTime();
        $past = new DateTime($datetime);
        $diff = $now->diff($past);
        if ($diff->y > 0)
            return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
        if ($diff->m > 0)
            return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
        if ($diff->d > 0)
            return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
        if ($diff->h > 0)
            return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
        if ($diff->i > 0)
            return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
        return 'just now';
    } catch (Exception) {
        return 'N/A';
    }
}

function get_pipeline_badge(int $stage_id, string $stage_name): string
{
    $colors = [
        1 => 'secondary',
        2 => 'primary',
        3 => 'warning',
        4 => 'purple',
        5 => 'success',
        6 => 'teal',
        7 => 'danger',
    ];
    $color = $colors[$stage_id] ?? 'secondary';
    if ($color === 'purple') {
        return "<span class=\"badge\" style=\"background:#6610f2\">$stage_name</span>";
    }
    if ($color === 'teal') {
        return "<span class=\"badge\" style=\"background:#20c997\">$stage_name</span>";
    }
    return "<span class=\"badge bg-{$color}\">$stage_name</span>";
}

function get_status_badge(string $status): string
{
    return match ($status) {
        'open' => '<span class="badge bg-success">Open</span>',
        'closed' => '<span class="badge bg-secondary">Closed</span>',
        'on-hold' => '<span class="badge bg-warning text-dark">On Hold</span>',
        'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
        'active' => '<span class="badge bg-success">Active</span>',
        'inactive' => '<span class="badge bg-secondary">Inactive</span>',
        'prospect' => '<span class="badge bg-info">Prospect</span>',
        'rejected' => '<span class="badge bg-danger">Rejected</span>',
        'joined' => '<span class="badge" style="background:#20c997">Joined</span>',
        'withdrawn' => '<span class="badge bg-secondary">Withdrawn</span>',
        default => "<span class=\"badge bg-secondary\">$status</span>",
    };
}

function get_priority_badge(string $priority): string
{
    return match ($priority) {
        'urgent' => '<span class="priority-badge priority-urgent">Urgent</span>',
        'high' => '<span class="priority-badge priority-high">High</span>',
        'medium' => '<span class="priority-badge priority-medium">Medium</span>',
        'low' => '<span class="priority-badge priority-low">Low</span>',
        default => '<span class="priority-badge priority-low">' . ucfirst($priority) . '</span>',
    };
}

/**
 * log_activity — convenience wrapper.
 * Can be called as:
 *   log_activity('description', 'entity_type', entity_id)   — uses session user_id
 *   log_activity(user_id, action, entity_type, entity_id, description)  — legacy full form
 */
function log_activity(): void
{
    $args = func_get_args();
    try {
        $db = Database::get();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        // 3-arg form: (description, entity_type, entity_id)
        if (count($args) === 3) {
            [$desc, $entity_type, $entity_id] = $args;
            $user_id = isset($_SESSION) ? ((int) ($_SESSION['user_id'] ?? 0)) : 0;
            $action = 'action';
        } elseif (count($args) === 5) {
            // legacy: (user_id, action, entity_type, entity_id, description)
            [$user_id, $action, $entity_type, $entity_id, $desc] = $args;
        } else {
            return;
        }
        $stmt = $db->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, description, ip_address) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$user_id, $action, $entity_type, $entity_id, $desc, $ip]);
    } catch (Exception $e) {
        error_log('Activity log error: ' . $e->getMessage());
    }
}

function format_currency(float $amount, string $symbol = '₹'): string
{
    return $symbol . number_format($amount, 0, '.', ',');
}

function paginate(int $total, int $per_page, int $page): array
{
    $total_pages = (int) max(1, ceil($total / $per_page));
    $page = max(1, min($page, $total_pages));
    $offset = ($page - 1) * $per_page;
    return [
        'total' => $total,
        'per_page' => $per_page,
        'page' => $page,
        'total_pages' => $total_pages,
        'offset' => $offset,
    ];
}

function render_pagination(int $total_pages, int $current_page, array $query_params = []): string
{
    if ($total_pages <= 1)
        return '';

    $html = '<div class="pagination">';

    // Build query string excluding 'page'
    unset($query_params['page']);
    $qs = !empty($query_params) ? '&' . http_build_query($query_params) : '';

    // Previous
    if ($current_page > 1) {
        $html .= '<a href="?page=' . ($current_page - 1) . $qs . '" class="page-link prev"><i class="bi bi-chevron-left"></i></a>';
    } else {
        $html .= '<span class="page-link disabled"><i class="bi bi-chevron-left"></i></span>';
    }

    // Page numbers
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);

    if ($start > 1) {
        $html .= '<a href="?page=1' . $qs . '" class="page-link">1</a>';
        if ($start > 2)
            $html .= '<span class="page-link dots">...</span>';
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = ($i === $current_page) ? 'active' : '';
        $html .= '<a href="?page=' . $i . $qs . '" class="page-link ' . $active . '">' . $i . '</a>';
    }

    if ($end < $total_pages) {
        if ($end < $total_pages - 1)
            $html .= '<span class="page-link dots">...</span>';
        $html .= '<a href="?page=' . $total_pages . $qs . '" class="page-link">' . $total_pages . '</a>';
    }

    // Next
    if ($current_page < $total_pages) {
        $html .= '<a href="?page=' . ($current_page + 1) . $qs . '" class="page-link next"><i class="bi bi-chevron-right"></i></a>';
    } else {
        $html .= '<span class="page-link disabled"><i class="bi bi-chevron-right"></i></span>';
    }

    $html .= '</div>';
    return $html;
}

/**
 * json_response — supports two call styles:
 *   json_response(bool $success, string $message, array $data = [])  — used by modules
 *   json_response(array $data, int $code = 200)                      — legacy
 */
function json_response(): never
{
    $args = func_get_args();
    if (is_bool($args[0] ?? null)) {
        // Modern style: (bool success, string message, array data = [])
        $success = $args[0];
        $message = $args[1] ?? '';
        $data = $args[2] ?? [];
        header('Content-Type: application/json');
        echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    } else {
        // Legacy style: (array data, int code = 200)
        $payload = $args[0] ?? [];
        $code = $args[1] ?? 200;
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($payload);
    }
    exit;
}

function get_role_icon(string $role): string
{
    return match ($role) {
        'admin' => 'fas fa-shield-alt',
        'bde' => 'fas fa-handshake',
        'department' => 'fas fa-building',
        'teamlead' => 'fas fa-users-cog',
        'recruiter' => 'fas fa-user-tie',
        default => 'fas fa-user',
    };
}
/**
 * Check if a job is shared with a specific department
 */
function is_job_shared_with_dept(int $job_id, int $dept_id): bool
{
    $db = Database::get();
    $stmt = $db->prepare("SELECT 1 FROM job_collaborations WHERE job_id = ? AND department_id = ? LIMIT 1");
    $stmt->execute([$job_id, $dept_id]);
    return (bool) $stmt->fetchColumn();
}
