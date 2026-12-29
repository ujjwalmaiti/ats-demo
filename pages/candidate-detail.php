<?php
/**
 * Candidate Detail Page
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$GLOBALS['page_title'] = 'Candidate Detail';
$GLOBALS['breadcrumb'] = 'Candidates » Profile';

$db = Database::get();
$uid = get_session_user_id();
$role = get_session_role();
$cid = (int) ($_GET['id'] ?? 0);

if (!$cid) {
    header('Location: candidates.php');
    exit;
}

$stmt = $db->prepare("
    SELECT c.*, ps.name as stage_name, ps.color as stage_color, ps.sort_order as stage_order,
           j.title as job_title, j.deadline, j.location as job_location, j.job_type, j.description as job_desc, j.requirements as job_req,
           j.department_id,
           cl.company_name, u.name as recruiter_name
    FROM candidates c
    JOIN pipeline_stages ps ON ps.id=c.current_stage_id
    JOIN jobs j ON j.id=c.job_id
    JOIN clients cl ON cl.id=j.client_id
    JOIN users u ON u.id=c.recruiter_id
    WHERE c.id=?
");
$stmt->execute([$cid]);
$c = $stmt->fetch();
if (!$c) {
    http_response_code(404);
    die('Candidate not found');
}

// Security Check: Departmental & Role isolation
if ($role !== 'admin' && $role !== 'bde') {
    if ($role === 'recruiter' && (int) $c['recruiter_id'] !== $uid) {
        die('Access Denied: Not your assigned candidate.');
    }
    if (in_array($role, ['department', 'seniortl', 'teamlead']) && (int) $c['department_id'] !== (int) $_SESSION['dept_id']) {
        die('Access Denied: Candidate belongs to another department.');
    }
}

// Pipeline history timeline
$history = $db->prepare("
    SELECT cp.*, ps.name as stage_name, ps.color, u.name as moved_by_name
    FROM candidate_pipeline cp
    JOIN pipeline_stages ps ON ps.id=cp.stage_id
    JOIN users u ON u.id=cp.moved_by
    WHERE cp.candidate_id=?
    ORDER BY cp.moved_at ASC
");
$history->execute([$cid]);
$history = $history->fetchAll();

// Fetch uploaded documents
$stmt_docs = $db->prepare("SELECT * FROM candidate_documents WHERE candidate_id = ? ORDER BY uploaded_at DESC");
$stmt_docs->execute([$cid]);
$can_docs = $stmt_docs->fetchAll();

// Fetch Senior TL approval (stored in ATS)
$stl_approval = null;
try {
    $stmt_stl = $db->prepare("
        SELECT csa.*, u.name as approved_by_name
        FROM candidate_seniortl_approvals csa
        JOIN users u ON u.id = csa.approved_by
        WHERE csa.candidate_id = ?
    ");
    $stmt_stl->execute([$cid]);
    $stl_approval = $stmt_stl->fetch();
} catch (PDOException $e) {}

// Fetch communication log (sourcing & communication by recruiters)
$comms = [];
try {
    $stmt_comms = $db->prepare("
        SELECT cc.*, u.name as recorder_name
        FROM candidate_communications cc
        JOIN users u ON u.id = cc.recruiter_id
        WHERE cc.candidate_id = ?
        ORDER BY cc.created_at DESC
    ");
    $stmt_comms->execute([$cid]);
    $comms = $stmt_comms->fetchAll();
} catch (PDOException $e) {
    // Table may not exist if migration not run
}

$all_stages = $db->query("SELECT * FROM pipeline_stages ORDER BY sort_order")->fetchAll();

$can_edit = in_array($role, ['admin', 'recruiter', 'teamlead', 'seniortl', 'department']);

// Get available jobs for assignment (role-based)
if ($role === 'recruiter') {
    $available_jobs = $db->prepare("SELECT j.id, j.title FROM jobs j JOIN job_assignments ja ON ja.job_id=j.id WHERE ja.recruiter_id=? AND ja.status='active' AND j.status='open' ORDER BY j.title");
    $available_jobs->execute([$uid]);
    $available_jobs = $available_jobs->fetchAll();
} elseif ($role === 'teamlead') {
    $available_jobs = $db->prepare("SELECT DISTINCT j.id, j.title FROM jobs j JOIN job_assignments ja ON ja.job_id=j.id WHERE ja.teamlead_id=? AND ja.status='active' AND j.status='open' ORDER BY j.title");
    $available_jobs->execute([$uid]);
    $available_jobs = $available_jobs->fetchAll();
} elseif (in_array($role, ['department', 'seniortl'])) {
    $dept_id = (int) $_SESSION['dept_id'];
    $available_jobs = $db->prepare("SELECT DISTINCT j.id, j.title FROM jobs j WHERE (j.department_id = ? OR EXISTS (SELECT 1 FROM job_collaborations jc WHERE jc.job_id = j.id AND jc.department_id = ?)) AND j.status='open' ORDER BY j.title");
    $available_jobs->execute([$dept_id, $dept_id]);
    $available_jobs = $available_jobs->fetchAll();
} else {
    // Admin and BDE can see all open jobs
    $available_jobs = $db->query("SELECT id, title FROM jobs WHERE status='open' AND is_requirement=0 ORDER BY title")->fetchAll();
}

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div style="display:flex;align-items:center;gap:16px;">
        <a href="candidates.php" class="btn btn-outline btn-icon"><i class="bi bi-arrow-left"></i></a>
        <div>
            <div class="page-header-title">
                <?= sanitize($c['first_name'] . ' ' . $c['last_name']) ?>
            </div>
            <div class="page-header-sub">
                <?= sanitize($c['current_designation'] ?? '') ?>
                <?= $c['current_company'] ? '@ ' . sanitize($c['current_company']) : '' ?>
            </div>
        </div>
    </div>
    <div style="display:flex;gap:12px;align-items:center;">
        <?php if ($can_edit): ?>
            <button class="btn btn-outline" onclick="editCandidate(<?= htmlspecialchars(json_encode($c), ENT_QUOTES) ?>)">
                <i class="bi bi-pencil"></i> Edit Candidate
            </button>
        <?php endif; ?>
        
        <?php if ($role === 'recruiter' && $c['current_stage_id'] == 1): ?>
            <button class="btn btn-success" onclick="submitToTL(<?= $cid ?>)" id="submitTlBtn">
                <i class="bi bi-send-fill"></i> Submit to Team Lead
            </button>
        <?php endif; ?>

        <?php if (in_array($role, ['teamlead', 'seniortl', 'admin']) && $c['current_stage_id'] == 8): ?>
            <button class="btn btn-primary" onclick="forwardToSTL(<?= $cid ?>)" id="forwardTlBtn">
                <i class="bi bi-arrow-right-short"></i> Forward to Senior TL
            </button>
        <?php endif; ?>

        <?php if (in_array($role, ['seniortl', 'department', 'admin']) && $c['current_stage_id'] == 9): ?>
            <button class="btn btn-success" onclick="openModal('seniortlApprovalModal')" id="finalizeBtn">
                <i class="bi bi-check2-all"></i> Verify & Approve
            </button>
        <?php endif; ?>
        <span class="badge" style="background:<?= $c['stage_color'] ?>;color:#fff;font-size:13px;padding:5px 12px;">
            <?= sanitize($c['stage_name']) ?>
        </span>
        <?= get_status_badge($c['overall_status']) ?>
    </div>
</div>

<div class="grid-2">
    <!-- Profile Info -->
    <div>
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-person" style="color:var(--primary);"></i> Candidate Info</h3>
            </div>
            <div class="card-body">
                <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
                    <div class="avatar"
                        style="width:64px;height:64px;font-size:24px;background:linear-gradient(135deg,var(--primary),var(--purple));">
                        <?= strtoupper(substr($c['first_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <div style="font-size:18px;font-weight:800;">
                            <?= sanitize($c['first_name'] . ' ' . $c['last_name']) ?>
                        </div>
                        <div style="color:var(--text-muted);font-size:13px;line-height:1.6;">
                            <i class="bi bi-envelope"></i> <?= sanitize($c['primary_email']) ?>
                            <?php if (!empty($c['secondary_email'])): ?>
                                <br><i class="bi bi-envelope"></i> <?= sanitize($c['secondary_email']) ?> <span style="font-size:10px;color:#999;">(Secondary)</span>
                            <?php endif; ?>
                            <br>
                            <i class="bi bi-telephone"></i> <?= sanitize($c['primary_phone']) ?>
                            <?php if (!empty($c['secondary_phone'])): ?>
                                <br><i class="bi bi-telephone"></i> <?= sanitize($c['secondary_phone']) ?> <span style="font-size:10px;color:#999;">(Secondary)</span>
                            <?php endif; ?>
                        </div>
                        <div style="margin-top:8px;display:flex;gap:8px;">
                            <?php if ($c['linkedin_url']): ?>
                                <a href="<?= sanitize($c['linkedin_url']) ?>" target="_blank" class="btn btn-sm btn-outline"
                                    style="font-size:11px;padding:2px 8px;">
                                    <i class="bi bi-linkedin" style="color:#0077b5;"></i> LinkedIn Profile
                                </a>
                            <?php endif; ?>
                            <?php if ($c['resume_url']): ?>
                                <a href="<?= sanitize($c['resume_url']) ?>" target="_blank" class="btn btn-sm btn-outline"
                                    style="font-size:11px;padding:2px 8px;">
                                    <i class="bi bi-file-earmark-pdf-fill" style="color:#dc3545;"></i> View Resume
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <?php $items = [
                        ['📍', 'Curr Location', $c['current_location']],
                        ['🏠', 'Perm Location', $c['permanent_location']],
                        ['🏢', 'Current Company', $c['current_company']],
                        ['🏢', 'Company Location', $c['current_company_location']],
                        ['💼', 'Designation', $c['current_designation']],
                        ['⏱', 'Experience', $c['experience_years'] . ' years'],
                        ['📅', 'Notice Period', ($c['notice_period'] ?? 'N/A') . ' days'],
                        ['💰', 'Current CTC', $c['current_ctc'] ? format_currency((float) $c['current_ctc']) : 'N/A'],
                        ['💎', 'Expected CTC', $c['expected_ctc'] ? format_currency((float) $c['expected_ctc']) : 'N/A'],
                        ['🔗', 'Source', ucfirst($c['source'])],
                        ['✅', 'Verified', $c['is_verified'] ? 'Yes' : 'No'],
                        ['📌', 'Allocated to', !empty($c['allocated_at']) ? format_date($c['allocated_at'], 'd M Y') : (format_date($c['created_at'], 'd M Y') ?? 'N/A')],
                    ]; ?>
                    <?php foreach ($items as [$icon, $label, $val]): ?>
                        <div style="padding:10px;background:#f8fafc;border-radius:8px;">
                            <div
                                style="font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.6px;font-weight:600;">
                                <?= $icon ?>
                                <?= $label ?>
                            </div>
                            <div style="font-size:13.5px;font-weight:600;color:var(--text-primary);margin-top:2px;">
                                <?= sanitize($val ?? 'N/A') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($c['skills']): ?>
                    <div style="margin-top:14px;">
                        <div style="font-size:12px;color:var(--text-muted);font-weight:600;margin-bottom:6px;">SKILLS</div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            <?php foreach (explode(',', $c['skills']) as $skill): ?>
                                <span
                                    style="background:var(--primary-light);color:var(--primary);padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                                    <?= sanitize(trim($skill)) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Shared Documents -->
                <div style="margin-top:20px; border-top:1px solid var(--border-color); padding-top:15px;">
                    <div
                        style="font-size:12px;color:var(--text-muted);font-weight:600;margin-bottom:8px;display:flex;align-items:center;gap:6px;">
                        <i class="bi bi-file-earmark-check"></i> SHARED DOCUMENTS
                    </div>
                    <?php if (empty($can_docs)): ?>
                        <div style="font-size:12px;color:var(--text-muted);font-style:italic;">No documents uploaded yet.
                        </div>
                    <?php else: ?>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <?php foreach ($can_docs as $d): ?>
                                <div
                                    style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;background:var(--bg-light);border-radius:8px;">
                                    <div>
                                        <div style="font-size:13px;font-weight:600;"><?= sanitize($d['document_type']) ?></div>
                                        <div style="font-size:11px;color:var(--text-muted);max-width:180px;"
                                            class="text-truncate">
                                            <?= sanitize($d['file_name']) ?>
                                        </div>
                                    </div>
                                    <a href="<?= BASE_URL ?>/<?= $d['file_path'] ?>" target="_blank"
                                        class="btn btn-sm btn-outline btn-icon" title="View"><i class="bi bi-download"></i></a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($c['notes']): ?>
                    <div
                        style="margin-top:14px;padding:12px;background:#fffbeb;border-left:3px solid var(--warning);border-radius:6px;">
                        <div style="font-size:11px;font-weight:700;color:var(--warning);margin-bottom:4px;">📝 NOTES</div>
                        <div style="font-size:13px;color:var(--text-secondary);">
                            <?= sanitize($c['notes']) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($c['verification_details']): ?>
                    <div
                        style="margin-top:14px;padding:12px;background:#f0fdf4;border-left:3px solid var(--success);border-radius:6px;">
                        <div style="font-size:11px;font-weight:700;color:var(--success);margin-bottom:4px;">✅ VERIFICATION DETAILS</div>
                        <div style="font-size:13px;color:var(--text-secondary);">
                            <?= sanitize($c['verification_details']) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Job Info -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-briefcase" style="color:var(--warning);"></i> Applied Job</h3>
            </div>
            <div class="card-body">
                <div style="font-size:16px;font-weight:700;">
                    <?= sanitize($c['job_title']) ?>
                </div>
                <div style="color:var(--text-muted);margin:4px 0 12px;font-size:13px;">
                    <?= sanitize($c['company_name']) ?> ·
                    <?= sanitize($c['job_location']) ?>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <span class="badge bg-info">
                        <?= sanitize($c['job_type']) ?>
                    </span>
                    <?php if ($c['deadline']): ?>
                        <span class="badge bg-secondary">Deadline:
                            <?= format_date($c['deadline']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div style="margin-top:10px;font-size:12.5px;color:var(--text-muted);">Recruiter: <strong>
                        <?= sanitize($c['recruiter_name']) ?>
                    </strong></div>
                <?php if ($stl_approval): ?>
                    <div style="margin-top:10px;padding:10px;background:#d1fae5;border-radius:8px;font-size:12px;">
                        <strong><i class="bi bi-shield-check" style="color:var(--success);"></i> Senior TL Approved</strong><br>
                        <span style="color:var(--text-muted);">By <?= sanitize($stl_approval['approved_by_name']) ?> · <?= format_date($stl_approval['approved_at'], 'd M Y, h:i A') ?></span>
                        <?php if (!empty($stl_approval['approval_notes'])): ?>
                            <div style="margin-top:6px;font-size:11.5px;"><?= sanitize($stl_approval['approval_notes']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Communication Log (sourcing & communication) -->
        <div class="card" style="margin-top:20px;">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="card-title"><i class="bi bi-chat-left-text" style="color:var(--primary);"></i> Communication Log</h3>
                <?php if ($can_edit): ?>
                    <button type="button" class="btn btn-sm btn-primary" onclick="openModal('addCommunicationModal')">
                        <i class="bi bi-plus-lg"></i> Add
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($comms)): ?>
                    <div style="font-size:13px;color:var(--text-muted);font-style:italic;">No communication logged yet.</div>
                <?php else: ?>
                    <div class="timeline" style="max-height:240px;overflow-y:auto;">
                        <?php foreach ($comms as $comm): ?>
                            <div class="timeline-item">
                                <div class="timeline-dot" style="background:var(--primary);"></div>
                                <div class="timeline-content">
                                    <div class="timeline-stage">
                                        <?= ucfirst($comm['type']) ?> · <?= ucfirst($comm['direction']) ?>
                                        <span style="font-size:11px;color:var(--text-muted);">by <?= sanitize($comm['recorder_name']) ?></span>
                                    </div>
                                    <?php if ($comm['subject']): ?>
                                        <div style="font-size:12.5px;font-weight:600;margin:2px 0;"><?= sanitize($comm['subject']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($comm['notes']): ?>
                                        <div class="timeline-note"><?= sanitize($comm['notes']) ?></div>
                                    <?php endif; ?>
                                    <div class="timeline-date"><?= format_date($comm['created_at'], 'd M Y, h:i A') ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right: Stage Update + Timeline -->
    <div>
        <?php if ($can_edit && $c['overall_status'] === 'active'): ?>
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-arrow-up-circle" style="color:var(--success);"></i> Update
                        Pipeline Stage</h3>
                </div>
                <div class="card-body">
                    <form id="stageUpdateForm">
                        <input type="hidden" name="action" value="update_stage">
                        <input type="hidden" name="candidate_id" value="<?= $cid ?>">
                        <div class="form-group">
                            <label class="form-label">Move to Stage</label>
                            <select name="stage_id" class="form-control form-select" required>
                                <option value="">— Select Stage —</option>
                                <?php foreach ($all_stages as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= $s['id'] == $c['current_stage_id'] ? 'selected' : '' ?>>
                                        <?= sanitize($s['name']) ?>
                                        <?= $s['is_final'] ? ' ⚑' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Interview Date <small>(if applicable)</small></label>
                            <input type="datetime-local" name="interview_date" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Comment / Feedback</label>
                            <textarea name="comment" class="form-control" rows="3"
                                placeholder="Stage notes, feedback, or observations…"></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Stage Result</label>
                            <select name="status" class="form-control form-select">
                                <option value="pending">Pending</option>
                                <option value="passed">Passed</option>
                                <option value="failed">Failed</option>
                                <option value="scheduled">Scheduled</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%;" id="stageBtn">
                            <i class="bi bi-arrow-right-circle"></i> Update Stage
                        </button>
                    </form>
                </div>
            </div>

            <!-- Verification Widget -->
            <div class="card" style="margin-top:20px;">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-shield-check" style="color:var(--success);"></i> Information
                        Verification</h3>
                </div>
                <div class="card-body">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                        <div style="font-weight:600;font-size:14px;">Status:</div>
                        <div id="verifyBadge">
                            <?php if ($c['is_verified']): ?>
                                <span class="badge bg-success"><i class="bi bi-patch-check-fill"></i> Verified</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Pending Verification</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($can_edit): ?>
                        <div class="form-group">
                            <label class="form-label" style="font-size:12px;">Verification Notes</label>
                            <textarea id="v_notes" class="form-control" rows="2"
                                placeholder="e.g. Identity and experience verified via phone call and LinkedIn..."><?= sanitize($c['verification_details'] ?? '') ?></textarea>
                        </div>
                        <div style="display:flex;gap:8px;">
                            <button class="btn btn-sm btn-success" style="flex:1;" onclick="updateVerification(1)"
                                id="verifyBtn">
                                <i class="bi bi-check-lg"></i> Mark Verified
                            </button>
                            <button class="btn btn-sm btn-outline" style="flex:1;" onclick="updateVerification(0)"
                                id="unverifyBtn">
                                Reset
                            </button>
                        </div>
                    <?php else: ?>
                        <div
                            style="font-size:13px;padding:10px;background:var(--bg-light);border-radius:6px;color:var(--text-muted);font-style:italic;">
                            <?= $c['verification_details'] ? sanitize($c['verification_details']) : 'No verification details provided.' ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Timeline -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-clock-history" style="color:var(--purple);"></i> Pipeline History
                </h3>
            </div>
            <div class="card-body">
                <?php if (empty($history)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📋</div>
                        <h4>No history yet</h4>
                    </div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($history as $h): ?>
                            <div class="timeline-item">
                                <div class="timeline-dot" style="background:<?= $h['color'] ?>;"></div>
                                <div class="timeline-content" style="border-left-color:<?= $h['color'] ?>;">
                                    <div class="timeline-stage">
                                        <?= sanitize($h['stage_name']) ?>
                                        <span style="font-size:11px;font-weight:400;color:var(--text-muted);margin-left:6px;">by
                                            <?= sanitize($h['moved_by_name']) ?>
                                        </span>
                                    </div>
                                    <div class="timeline-date">
                                        <?= format_date($h['moved_at'], 'd M Y, h:i A') ?> ·
                                        <?= ucfirst($h['status']) ?>
                                    </div>
                                    <?php if ($h['comment']): ?>
                                        <div class="timeline-note">"
                                            <?= sanitize($h['comment']) ?>"
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    async function updateVerification(status) {
        const notes = document.getElementById('v_notes')?.value || '';
        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', {
            action: 'verify',
            id: <?= $cid ?>,
            is_verified: status,
            verification_details: notes
        });
        if (res.success) {
            showToast('Verification updated!', 'success');
            setTimeout(() => window.location.reload(), 900);
        } else {
            showToast(res.message || 'Error updating verification.', 'danger');
        }
    }

    async function submitToTL(id) {
        const confirmed = await showConfirm({
            title: 'Submit to Team Lead',
            message: 'Are you sure you want to submit this candidate for Team Lead review?',
            type: 'primary',
            okText: 'Submit'
        });
        if (!confirmed) return;
        const btn = document.getElementById('submitTlBtn');
        const oldHtml = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-sm"></span> Submitting...'; btn.disabled = true;

        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', {
            action: 'submit_to_tl',
            id: id
        });
        if (res.success) {
            showToast('Submitted to Team Lead!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Submission failed.', 'danger');
            btn.innerHTML = oldHtml; btn.disabled = false;
        }
    }

    async function forwardToSTL(id) {
        const confirmed = await showConfirm({
            title: 'Forward to Senior TL',
            message: 'Are you sure you want to forward this candidate to Senior TL for final review?',
            type: 'primary',
            okText: 'Forward'
        });
        if (!confirmed) return;
        const btn = document.getElementById('forwardTlBtn');
        const oldHtml = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-sm"></span> Forwarding...'; btn.disabled = true;

        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', {
            action: 'forward_to_seniortl',
            id: id
        });
        if (res.success) {
            showToast('Forwarded to Senior TL!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Forwarding failed.', 'danger');
            btn.innerHTML = oldHtml; btn.disabled = false;
        }
    }

    async function finalizeApprove(id) {
        const confirmed = await showConfirm({
            title: 'Finalize & Approve',
            message: 'Are you sure you want to finalize and approve this candidate into the recruitment pipeline?',
            type: 'success',
            okText: 'Approve'
        });
        if (!confirmed) return;
        const btn = document.getElementById('finalizeBtn');
        const oldHtml = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-sm"></span> Finalizing...'; btn.disabled = true;

        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', {
            action: 'finalize_candidate',
            id: id
        });
        if (res.success) {
            showToast('Candidate Finalized!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Finalization failed.', 'danger');
            btn.innerHTML = oldHtml; btn.disabled = false;
        }
    }

    document.getElementById('stageUpdateForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('stageBtn');
        const oldHtml = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-sm"></span> Updating...';
        btn.disabled = true;

        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', Object.fromEntries(new FormData(this)));
        if (res.success) {
            showToast('Stage updated successfully!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.message || 'Failed to update stage.', 'danger');
            btn.innerHTML = oldHtml;
            btn.disabled = false;
        }
    });

    function editCandidate(candidate) {
        // Populate form fields
        document.getElementById('editCandidateId').value = candidate.id;
        document.getElementById('editFirstName').value = candidate.first_name || '';
        document.getElementById('editLastName').value = candidate.last_name || '';
        document.getElementById('editPrimaryEmail').value = candidate.primary_email || '';
        document.getElementById('editSecondaryEmail').value = candidate.secondary_email || '';
        document.getElementById('editPrimaryPhone').value = candidate.primary_phone || '';
        document.getElementById('editSecondaryPhone').value = candidate.secondary_phone || '';
        document.getElementById('editPermanentLocation').value = candidate.permanent_location || '';
        document.getElementById('editCurrentLocation').value = candidate.current_location || '';
        document.getElementById('editCurrentCompany').value = candidate.current_company || '';
        document.getElementById('editCurrentCompanyLocation').value = candidate.current_company_location || '';
        document.getElementById('editCurrentDesignation').value = candidate.current_designation || '';
        document.getElementById('editExperienceYears').value = candidate.experience_years || 0;
        document.getElementById('editNoticePeriod').value = candidate.notice_period || '';
        document.getElementById('editCurrentCTC').value = candidate.current_ctc || '';
        document.getElementById('editExpectedCTC').value = candidate.expected_ctc || '';
        document.getElementById('editSkills').value = candidate.skills || '';
        document.getElementById('editNotes').value = candidate.notes || '';
        document.getElementById('editLinkedInUrl').value = candidate.linkedin_url || '';
        document.getElementById('editResumeUrl').value = candidate.resume_url || '';
        document.getElementById('editSource').value = candidate.source || 'direct';
        document.getElementById('editJobId').value = candidate.job_id || '';
        document.getElementById('editOverallStatus').value = candidate.overall_status || 'active';
        
        // Trigger change event for job select to load recruiters
        if (typeof $ !== 'undefined') {
            $('#editJobId').trigger('change');
        }
        
        openModal('editCandidateModal');
    }

    // Auto-open modals based on URL
    window.addEventListener('DOMContentLoaded', function() {
        const params = new URLSearchParams(window.location.search);
        if (params.get('approve') === '1' && document.getElementById('seniortlApprovalModal')) {
            setTimeout(() => openModal('seniortlApprovalModal'), 300);
        } else if (window.location.hash === '#edit') {
            const candidateData = {
                id: <?= $c['id'] ?>,
                first_name: <?= json_encode($c['first_name']) ?>,
                last_name: <?= json_encode($c['last_name']) ?>,
                primary_email: <?= json_encode($c['primary_email']) ?>,
                secondary_email: <?= json_encode($c['secondary_email']) ?>,
                primary_phone: <?= json_encode($c['primary_phone']) ?>,
                secondary_phone: <?= json_encode($c['secondary_phone']) ?>,
                permanent_location: <?= json_encode($c['permanent_location']) ?>,
                current_location: <?= json_encode($c['current_location']) ?>,
                current_company: <?= json_encode($c['current_company']) ?>,
                current_company_location: <?= json_encode($c['current_company_location']) ?>,
                current_designation: <?= json_encode($c['current_designation']) ?>,
                experience_years: <?= $c['experience_years'] ?? 0 ?>,
                notice_period: <?= json_encode($c['notice_period']) ?>,
                current_ctc: <?= json_encode($c['current_ctc']) ?>,
                expected_ctc: <?= json_encode($c['expected_ctc']) ?>,
                skills: <?= json_encode($c['skills']) ?>,
                notes: <?= json_encode($c['notes']) ?>,
                linkedin_url: <?= json_encode($c['linkedin_url']) ?>,
                resume_url: <?= json_encode($c['resume_url']) ?>,
                source: <?= json_encode($c['source']) ?>,
                job_id: <?= $c['job_id'] ?>,
                overall_status: <?= json_encode($c['overall_status']) ?>
            };
            setTimeout(() => editCandidate(candidateData), 300);
        }
    });
</script>

<!-- Senior TL Verification & Approval Modal -->
<?php if (in_array($role, ['seniortl', 'department', 'admin']) && $c['current_stage_id'] == 9): ?>
<div class="modal-overlay" id="seniortlApprovalModal">
    <div class="modal-box" style="max-width:480px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-shield-check" style="color:var(--success);"></i> Senior TL Verify & Approve</h3>
            <button class="btn-close" onclick="closeModal('seniortlApprovalModal')">✕</button>
        </div>
        <form id="seniortlApprovalForm">
            <input type="hidden" name="action" value="finalize_candidate">
            <input type="hidden" name="id" value="<?= $cid ?>">
            <div class="modal-body">
                <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">Review candidate data and approve. Approval will be stored in the ATS.</p>
                <div class="form-group">
                    <label class="form-label">Approval Notes <small>(optional)</small></label>
                    <textarea name="approval_notes" class="form-control" rows="3" placeholder="Verification notes, observations..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('seniortlApprovalModal')">Cancel</button>
                <button type="submit" class="btn btn-success" id="seniortlApproveBtn">
                    <i class="bi bi-check2-all"></i> Verify & Approve (Store in ATS)
                </button>
            </div>
        </form>
    </div>
</div>
<script>
    document.getElementById('seniortlApprovalForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('seniortlApproveBtn');
        const orig = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-sm"></span> Saving...'; btn.disabled = true;
        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', Object.fromEntries(new FormData(this)));
        if (res.success) {
            showToast('Candidate verified and approved. Stored in ATS.', 'success');
            closeModal('seniortlApprovalModal');
            setTimeout(() => window.location.reload(), 800);
        } else {
            showToast(res.message || 'Approval failed.', 'danger');
            btn.innerHTML = orig; btn.disabled = false;
        }
    });
</script>
<?php endif; ?>

<!-- Edit Candidate Modal -->
<?php if ($can_edit): ?>
<div class="modal-overlay" id="editCandidateModal">
    <div class="modal-box" style="max-width:700px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-pencil" style="color:var(--primary);"></i> Edit Candidate</h3>
            <button class="btn-close" onclick="closeModal('editCandidateModal')">✕</button>
        </div>
        <form id="editCandidateForm">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editCandidateId">
            <div class="modal-body">
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" id="editFirstName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" id="editLastName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Primary Email *</label>
                        <input type="email" name="primary_email" id="editPrimaryEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Secondary Email</label>
                        <input type="email" name="secondary_email" id="editSecondaryEmail" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Primary Phone *</label>
                        <input type="text" name="primary_phone" id="editPrimaryPhone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Secondary Phone</label>
                        <input type="text" name="secondary_phone" id="editSecondaryPhone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Permanent Location</label>
                        <input type="text" name="permanent_location" id="editPermanentLocation" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Current Location</label>
                        <input type="text" name="current_location" id="editCurrentLocation" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Source</label>
                        <select name="source" id="editSource" class="form-control form-select">
                            <option value="direct">Direct</option>
                            <option value="linkedin">LinkedIn</option>
                            <option value="naukri">Naukri</option>
                            <option value="referral">Referral</option>
                            <option value="job_portal">Job Portal</option>
                            <option value="social_media">Social Media</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Current Company</label>
                        <input type="text" name="current_company" id="editCurrentCompany" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Company Location</label>
                        <input type="text" name="current_company_location" id="editCurrentCompanyLocation" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Current Designation</label>
                        <input type="text" name="current_designation" id="editCurrentDesignation" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Experience (Years)</label>
                        <input type="number" name="experience_years" id="editExperienceYears" class="form-control" min="0" step="0.1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Notice Period (Days)</label>
                        <input type="number" name="notice_period" id="editNoticePeriod" class="form-control" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Current CTC (₹)</label>
                        <input type="number" name="current_ctc" id="editCurrentCTC" class="form-control" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Expected CTC (₹)</label>
                        <input type="number" name="expected_ctc" id="editExpectedCTC" class="form-control" min="0">
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label class="form-label">Skills (comma-separated)</label>
                        <input type="text" name="skills" id="editSkills" class="form-control" placeholder="PHP, MySQL, JavaScript">
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label class="form-label">LinkedIn URL</label>
                        <input type="url" name="linkedin_url" id="editLinkedInUrl" class="form-control" placeholder="https://linkedin.com/in/...">
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label class="form-label">Resume URL</label>
                        <input type="url" name="resume_url" id="editResumeUrl" class="form-control" placeholder="https://...">
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label class="form-label">Job Assignment *</label>
                        <select name="job_id" id="editJobId" class="form-control form-select" required>
                            <option value="">— Select Job —</option>
                            <?php foreach ($available_jobs as $j): ?>
                                <option value="<?= $j['id'] ?>">
                                    <?= sanitize($j['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color:var(--text-muted); font-size:11px; display:block; margin-top:4px;">
                            <i class="bi bi-info-circle"></i> Changing job will reassign candidate to new job's recruiter
                        </small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Overall Status</label>
                        <select name="overall_status" id="editOverallStatus" class="form-control form-select">
                            <option value="active">Active</option>
                            <option value="rejected">Rejected</option>
                            <option value="joined">Joined</option>
                            <option value="withdrawn">Withdrawn</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" id="editNotes" class="form-control" rows="3" placeholder="Additional notes..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editCandidateModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="editCandidateSaveBtn">
                    <i class="bi bi-check2"></i> Update Candidate
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Handle job change to show assigned recruiters info
    $(document).ready(function() {
        $('#editJobId').on('change', async function() {
            const jobId = $(this).val();
            if (!jobId) {
                $(this).next('small').html('<i class="bi bi-info-circle"></i> Changing job will reassign candidate to new job\'s recruiter');
                return;
            }
            
            // Fetch recruiters assigned to this job
            try {
                const res = await atsRequest('<?= BASE_URL ?>/modules/jobs.php', { 
                    action: 'get_assignments', 
                    job_id: jobId 
                });
                
                if (res.success && res.data && res.data.assignments && res.data.assignments.length > 0) {
                    // Show info about assigned recruiters
                    const recruiterInfo = res.data.assignments.map(a => a.recruiter_name).join(', ');
                    $(this).next('small').html(`
                        <i class="bi bi-info-circle"></i> Assigned recruiters: ${recruiterInfo}. Candidate will be assigned to first recruiter.
                    `);
                } else {
                    $(this).next('small').html('<i class="bi bi-exclamation-triangle"></i> No active recruiter assignment found for this job.');
                }
            } catch (error) {
                console.error('Error fetching job assignments:', error);
            }
        });
    });

    document.getElementById('editCandidateForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('editCandidateSaveBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner"></span> Updating...';
        btn.disabled = true;

        const formData = new FormData(this);
        const data = Object.fromEntries(formData);

        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', data);
        if (res.success) {
            showToast('Candidate updated successfully!', 'success');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            showToast(res.message || 'Error updating candidate.', 'danger');
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    });
</script>
<?php endif; ?>

<!-- Add Communication Modal -->
<?php if ($can_edit): ?>
<div class="modal-overlay" id="addCommunicationModal">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-chat-left-text" style="color:var(--primary);"></i> Log Communication</h3>
            <button class="btn-close" onclick="closeModal('addCommunicationModal')">✕</button>
        </div>
        <form id="addCommunicationForm">
            <input type="hidden" name="action" value="log_communication">
            <input type="hidden" name="candidate_id" value="<?= $cid ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Type *</label>
                    <select name="type" class="form-control form-select" required>
                        <option value="email">Email</option>
                        <option value="call">Call</option>
                        <option value="linkedin_inmail">LinkedIn InMail</option>
                        <option value="portal_message">Portal Message</option>
                        <option value="meeting">Meeting</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Direction *</label>
                    <select name="direction" class="form-control form-select" required>
                        <option value="outbound">Outbound</option>
                        <option value="inbound">Inbound</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Subject</label>
                    <input type="text" name="subject" class="form-control" placeholder="e.g. Initial outreach, Follow-up call">
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Summary of the conversation or message…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addCommunicationModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="addCommBtn">
                    <i class="bi bi-check2"></i> Log Communication
                </button>
            </div>
        </form>
    </div>
</div>
<script>
    document.getElementById('addCommunicationForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('addCommBtn');
        const orig = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-sm"></span> Saving...';
        btn.disabled = true;
        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', Object.fromEntries(new FormData(this)));
        if (res.success) {
            showToast('Communication logged!', 'success');
            closeModal('addCommunicationModal');
            setTimeout(() => window.location.reload(), 800);
        } else {
            showToast(res.message || 'Failed to log communication.', 'danger');
            btn.innerHTML = orig;
            btn.disabled = false;
        }
    });
</script>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>