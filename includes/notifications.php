<?php
/**
 * Notification Functions
 * ATS - Applicant Tracking System
 */

function create_notification(int $user_id, string $title, string $message, string $type = 'info', string $link = ''): void
{
    try {
        $db = Database::get();
        $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?,?,?,?,?)");
        $stmt->execute([$user_id, $title, $message, $type, $link]);
    } catch (Exception $e) {
        error_log("Notification error: " . $e->getMessage());
    }
}

function notify_role(string $role, string $title, string $message, string $type = 'info', string $link = ''): void
{
    try {
        $db = Database::get();
        $stmt = $db->prepare("SELECT id FROM users WHERE role = ? AND is_active = 1");
        $stmt->execute([$role]);
        $users = $stmt->fetchAll();
        foreach ($users as $user) {
            create_notification($user['id'], $title, $message, $type, $link);
        }
    } catch (Exception $e) {
        error_log("Notify role error: " . $e->getMessage());
    }
}

function get_unread_count(int $user_id): int
{
    try {
        $db = Database::get();
        $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    } catch (Exception) {
        return 0;
    }
}

function get_notifications(int $user_id, int $limit = 10): array
{
    try {
        $db = Database::get();
        $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$user_id, $limit]);
        return $stmt->fetchAll();
    } catch (Exception) {
        return [];
    }
}

function mark_notification_read(int $notification_id, int $user_id): void
{
    try {
        $db = Database::get();
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
    } catch (Exception $e) {
        error_log("Mark read error: " . $e->getMessage());
    }
}

function mark_all_read(int $user_id): void
{
    try {
        $db = Database::get();
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
    } catch (Exception $e) {
        error_log("Mark all read error: " . $e->getMessage());
    }
}

function notify_stage_change(int $candidate_id, string $candidate_name, string $stage_name, int $recruiter_id, int $job_id): void
{
    $db = Database::get();

    // Notify recruiter's TL
    $stmt = $db->prepare("
        SELECT DISTINCT ja.teamlead_id, ja.recruiter_id
        FROM job_assignments ja
        WHERE ja.recruiter_id = ? AND ja.job_id = ? AND ja.status = 'active'
    ");
    $stmt->execute([$recruiter_id, $job_id]);
    $assignment = $stmt->fetch();

    if ($assignment && $assignment['teamlead_id']) {
        create_notification(
            $assignment['teamlead_id'],
            'Candidate Stage Update',
            "Candidate <strong>$candidate_name</strong> moved to <strong>$stage_name</strong>.",
            'info',
            BASE_URL . "/pages/candidate-detail.php?id=$candidate_id"
        );
    }

    // Notify dept head if moved to final stages
    if (in_array(strtolower($stage_name), ['offer', 'joined', 'rejected'])) {
        $stmt2 = $db->prepare("
            SELECT c.job_id, j.department_id, d.head_user_id
            FROM candidates c
            JOIN jobs j ON j.id = c.job_id
            JOIN departments d ON d.id = j.department_id
            WHERE c.id = ?
        ");
        $stmt2->execute([$candidate_id]);
        $info = $stmt2->fetch();
        if ($info && $info['head_user_id']) {
            create_notification(
                $info['head_user_id'],
                'Pipeline Update',
                "Candidate <strong>$candidate_name</strong> has reached <strong>$stage_name</strong> stage.",
                $stage_name === 'Joined' ? 'success' : 'info',
                BASE_URL . "/pages/candidate-detail.php?id=$candidate_id"
            );
        }
    }
}
