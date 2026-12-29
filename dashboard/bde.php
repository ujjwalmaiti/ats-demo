<?php
/**
 * BDE Dashboard
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(['bde', 'admin']);

$GLOBALS['page_title'] = 'BDE Dashboard';
$GLOBALS['breadcrumb'] = 'Business Development » Dashboard';

$db = Database::get();
$uid = get_session_user_id();

$my_clients = $db->prepare("SELECT COUNT(*) FROM clients WHERE bde_id=? AND status='active'");
$my_clients->execute([$uid]);
$my_clients = $my_clients->fetchColumn();

$my_jobs = $db->prepare("SELECT COUNT(*) FROM jobs j JOIN clients c ON c.id=j.client_id WHERE c.bde_id=? AND j.status='open'");
$my_jobs->execute([$uid]);
$my_jobs = $my_jobs->fetchColumn();

$my_candidates = $db->prepare("SELECT COUNT(*) FROM candidates can JOIN jobs j ON j.id=can.job_id JOIN clients c ON c.id=j.client_id WHERE c.bde_id=?");
$my_candidates->execute([$uid]);
$my_candidates = $my_candidates->fetchColumn();

$joined_total = $db->prepare("SELECT COUNT(*) FROM candidates can JOIN jobs j ON j.id=can.job_id JOIN clients c ON c.id=j.client_id WHERE c.bde_id=? AND can.overall_status='joined'");
$joined_total->execute([$uid]);
$joined_total = $joined_total->fetchColumn();

// Requirement Pipeline Metrics
$jd_pending = $db->prepare("SELECT COUNT(*) FROM jobs j JOIN clients c ON c.id=j.client_id WHERE c.bde_id=? AND j.jd_finalized=0 AND j.status='open'");
$jd_pending->execute([$uid]);
$jd_pending = $jd_pending->fetchColumn();

$initiation_pending = $db->prepare("SELECT COUNT(*) FROM jobs j JOIN clients c ON c.id=j.client_id WHERE c.bde_id=? AND j.jd_finalized=1 AND j.workflow_initiated=0 AND j.status='open'");
$initiation_pending->execute([$uid]);
$initiation_pending = $initiation_pending->fetchColumn();

// My clients list
$clients = $db->prepare("SELECT cl.*, COUNT(j.id) as job_count FROM clients cl LEFT JOIN jobs j ON j.client_id=cl.id AND j.status='open' WHERE cl.bde_id=? GROUP BY cl.id ORDER BY cl.created_at DESC LIMIT 5");
$clients->execute([$uid]);
$clients = $clients->fetchAll();

// My open jobs
$jobs = $db->prepare("
    SELECT j.*, c.company_name, d.name as dept_name, COALESCE(can_cnt.cnt, 0) as candidate_count
    FROM jobs j JOIN clients c ON c.id=j.client_id JOIN departments d ON d.id=j.department_id
    LEFT JOIN (SELECT job_id, COUNT(*) as cnt FROM candidates GROUP BY job_id) can_cnt ON can_cnt.job_id=j.id
    WHERE c.bde_id=? AND j.status='open'
    ORDER BY j.priority DESC, j.created_at DESC LIMIT 6
");
$jobs->execute([$uid]);
$jobs = $jobs->fetchAll();


// Step 12: Candidates finalized by Senior TL - Auto-visible to BDE
// Candidates ready for BDE review (Finalized by Senior TL - Step 11)
$ready_for_client = $db->prepare("
    SELECT c.*, j.title as job_title, cl.company_name,
           (SELECT comment FROM candidate_pipeline 
            WHERE candidate_id = c.id 
            AND comment LIKE '%Senior TL finalized%' 
            ORDER BY moved_at DESC LIMIT 1) as finalized_note
    FROM candidates c 
    JOIN jobs j ON j.id = c.job_id
    JOIN clients cl ON cl.id = j.client_id
    WHERE cl.bde_id = ? 
    AND c.current_stage_id IN (4, 5) -- Technical Round or Final Interview
    AND EXISTS (
        SELECT 1 FROM candidate_pipeline cp 
        WHERE cp.candidate_id = c.id 
        AND cp.comment LIKE '%Senior TL finalized%'
    )
    AND NOT EXISTS (
        SELECT 1 FROM client_submissions cs WHERE cs.candidate_id = c.id
    )
    ORDER BY c.updated_at DESC
");
$ready_for_client->execute([$uid]);
$ready_for_client = $ready_for_client->fetchAll();

// Candidates under Client Review (Stage 10)
$client_review = $db->prepare("
    SELECT c.*, j.title as job_title, cl.company_name, cs.status as client_status, cs.feedback as client_feedback
    FROM candidates c
    JOIN jobs j ON j.id = c.job_id
    JOIN clients cl ON cl.id = j.client_id
    JOIN client_submissions cs ON cs.candidate_id = c.id
    WHERE cl.bde_id = ? AND c.current_stage_id = 10
    ORDER BY cs.submitted_at DESC
");
$client_review->execute([$uid]);
$client_review = $client_review->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Welcome,
            <?= sanitize($_SESSION['user_name']) ?> 👋
        </div>
        <div class="page-header-sub">Your client portfolio and active job openings at a glance.</div>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= BASE_URL ?>/pages/clients.php" class="btn btn-outline"><i class="bi bi-building"></i> Clients</a>
        <a href="<?= BASE_URL ?>/pages/jobs.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> New Job</a>
    </div>
</div>

<!-- Stats -->
<div class="dashboard-stats" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:20px; margin-bottom:24px;">
    <div class="stat-card" style="--stat-color:#4f46e5;--stat-light:#e0e7ff;">
        <div class="stat-icon"><i class="fas fa-building"></i></div>
        <div class="stat-info">
            <div class="stat-value" id="stat-clients">
                <?= $my_clients ?>
            </div>
            <div class="stat-label">Active Clients</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#10b981;--stat-light:#d1fae5;">
        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
        <div class="stat-info">
            <div class="stat-value" id="stat-jobs">
                <?= $my_jobs ?>
            </div>
            <div class="stat-label">Open Jobs</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#f59e0b;--stat-light:#fef3c7;">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value" id="stat-candidates">
                <?= $my_candidates ?>
            </div>
            <div class="stat-label">Total Candidates</div>
        </div>
    </div>
    <div class="stat-card" style="--stat-color:#14b8a6;--stat-light:#ccfbf1;">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value" id="stat-joined">
                <?= $joined_total ?>
            </div>
            <div class="stat-label">Successful Joins</div>
        </div>
    </div>
</div>

<!-- Departmental Performance Widget -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-bar-chart-fill" style="color:var(--purple);"></i> Departmental Hiring Performance</h3>
        <div style="font-size:12px; color:var(--text-muted);">Real-time hiring success across departments</div>
    </div>
    <div class="card-body">
        <div id="performance-container" style="display:flex; gap:12px; flex-wrap:wrap;">
            <!-- Will be populated by JS -->
            <div class="empty-state" style="padding:10px; width:100%;">
                <div class="spinner-sm"></div> Loading performance data...
            </div>
        </div>
    </div>
</div>

<!-- Requirement Workflow Bridge -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-shuffle" style="color:var(--primary);"></i> Client-to-Recruitment Bridge</h3>
        <div style="font-size:12px; color:var(--text-muted);">Tracking requirement collection & initiation status</div>
    </div>
    <div class="card-body" style="padding:20px 25px;">
        <div style="display:grid; grid-template-columns: 1fr auto 1fr auto 1fr; gap:10px; align-items:center;">
            <!-- Step 1 -->
            <div style="padding:15px; background:#fff1f2; border-radius:12px; border:1px solid #fecdd3; text-align:center;">
                <div style="font-size:24px; font-weight:800; color:#e11d48;"><?= $jd_pending ?></div>
                <div style="font-size:13px; font-weight:600; color:#881337;">Collection / JD Pending</div>
                <div style="font-size:11px; color:#be123c; margin-top:4px;">Defining with Client</div>
            </div>
            
            <i class="bi bi-chevron-right" style="font-size:20px; color:#cbd5e1;"></i>
            
            <!-- Step 2 -->
            <div style="padding:15px; background:#fff7ed; border-radius:12px; border:1px solid #ffedd5; text-align:center;">
                <div style="font-size:24px; font-weight:800; color:#ea580c;"><?= $initiation_pending ?></div>
                <div style="font-size:13px; font-weight:600; color:#9a3412;">Ready to Initiate</div>
                <div style="font-size:11px; color:#c2410c; margin-top:4px;">Handover Pending</div>
            </div>

            <i class="bi bi-chevron-right" style="font-size:20px; color:#cbd5e1;"></i>

            <!-- Step 3 -->
            <div style="padding:15px; background:#f0fdf4; border-radius:12px; border:1px solid #dcfce7; text-align:center;">
                <div style="font-size:24px; font-weight:800; color:#16a34a;"><?= max(0, $my_jobs - ($jd_pending + $initiation_pending)) ?></div>
                <div style="font-size:13px; font-weight:600; color:#166534;">Sourcing Active</div>
                <div style="font-size:11px; color:#15803d; margin-top:4px;">Recruitment in Progress</div>
            </div>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:24px;">
    <!-- Ready for Client Submission -->
    <div class="card" style="border-top:3px solid var(--primary);">
        <div class="card-header">
            <h3 class="card-title text-primary"><i class="bi bi-person-check-fill"></i> Ready for Client</h3>
            <span class="badge bg-primary"><?= count($ready_for_client) ?></span>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($ready_for_client)): ?>
                <div style="padding:20px; text-align:center; color:var(--text-muted);">No candidates ready to be shared.</div>
            <?php else: ?>
                <table class="data-table">
                    <tbody>
                        <?php foreach ($ready_for_client as $rc): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600; font-size:13px;"><?= sanitize($rc['full_name']) ?></div>
                                    <div style="font-size:11px; color:var(--text-muted);"><?= sanitize($rc['company_name']) ?> | <?= sanitize($rc['job_title']) ?></div>
                                </td>
                                <td style="text-align:right;">
                                    <button class="btn btn-sm btn-primary" onclick="shareWithClient(<?= $rc['id'] ?>, this)">
                                        <i class="bi bi-share"></i> Share
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Active Client Reviews -->
    <div class="card" style="border-top:3px solid var(--indigo);">
        <div class="card-header">
            <h3 class="card-title text-indigo"><i class="bi bi-chat-dots-fill"></i> Active Client Reviews</h3>
            <span class="badge bg-indigo"><?= count($client_review) ?></span>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($client_review)): ?>
                <div style="padding:20px; text-align:center; color:var(--text-muted);">No active client reviews.</div>
            <?php else: ?>
                <table class="data-table">
                    <tbody>
                        <?php foreach ($client_review as $cr): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600; font-size:13px;"><?= sanitize($cr['full_name']) ?></div>
                                    <div style="font-size:11px; color:var(--text-muted);"><?= sanitize($cr['company_name']) ?></div>
                                    <span class="badge" style="font-size:10px; padding:2px 6px; margin-top:4px;">
                                        <?= strtoupper($cr['client_status']) ?>
                                    </span>
                                </td>
                                <td style="text-align:right;">
                                    <button class="btn btn-sm btn-outline" onclick="openFeedbackModal(<?= $cr['id'] ?>, '<?= sanitize($cr['full_name']) ?>', '<?= $cr['client_status'] ?>')">
                                        <i class="bi bi-pencil-square"></i> Feedback
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- My Clients -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-building" style="color:var(--primary);"></i> My Clients</h3>
            <a href="<?= BASE_URL ?>/pages/clients.php" class="btn btn-sm btn-outline">View All</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($clients)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🏢</div>
                    <h4>No clients yet</h4>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th>Industry</th>
                            <th>Open Jobs</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clients as $c): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600;">
                                        <?= sanitize($c['company_name']) ?>
                                    </div>
                                    <div style="font-size:11.5px;color:var(--text-muted);">
                                        <?= sanitize($c['contact_person']) ?>
                                    </div>
                                </td>
                                <td>
                                    <?= sanitize($c['industry']) ?>
                                </td>
                                <td><span class="badge bg-primary">
                                        <?= $c['job_count'] ?>
                                    </span></td>
                                <td>
                                    <?= get_status_badge($c['status']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- My Jobs -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-briefcase" style="color:var(--warning);"></i> Open Job Positions</h3>
            <a href="<?= BASE_URL ?>/pages/jobs.php" class="btn btn-sm btn-outline">View All</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($jobs)): ?>
                <div class="empty-state">
                    <div class="empty-icon">💼</div>
                    <h4>No open jobs</h4>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Job</th>
                            <th>Client</th>
                            <th>Priority</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jobs as $j): ?>
                            <tr style="cursor:pointer;"
                                onclick="window.location='<?= BASE_URL ?>/pages/jobs.php?id=<?= $j['id'] ?>';">
                                <td>
                                    <div style="font-weight:600;">
                                        <?= sanitize($j['title']) ?>
                                    </div>
                                    <div style="font-size:11.5px;color:var(--text-muted);">
                                        <?= sanitize($j['location']) ?>
                                    </div>
                                </td>
                                <td style="font-size:12.5px;">
                                    <?= sanitize($j['company_name']) ?>
                                </td>
                                <td>
                                    <?= get_priority_badge($j['priority']) ?>
                                </td>
                                <td>
                                    <?= get_status_badge($j['status']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Feedback Modal -->
<div class="modal fade" id="feedbackModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:15px; border:none; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header" style="background:var(--bg-light); border-bottom:1px solid var(--border-color); border-radius:15px 15px 0 0;">
                <h5 class="modal-title" style="font-weight:700;"><i class="bi bi-chat-left-dots text-primary"></i> Client Feedback: <span id="modalCanName" style="color:var(--primary);"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:25px;">
                <form id="feedbackForm">
                    <input type="hidden" name="id" id="modalCanId">
                    <div class="mb-4">
                        <label class="form-label" style="font-weight:600;">Client Status</label>
                        <select class="form-select" name="status" id="modalStatus" style="border-radius:8px;">
                            <option value="submitted">Submitted / Pending</option>
                            <option value="interviewing">Client Interviewing</option>
                            <option value="rejected">Client Rejected</option>
                            <option value="approved">Approved for Offer</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" style="font-weight:600;">Feedback / Comments</label>
                        <textarea class="form-control" name="feedback" rows="4" style="border-radius:8px;" placeholder="Enter what the client said..."></textarea>
                    </div>
                    <div class="text-end" style="gap:10px; display:flex; justify-content:flex-end;">
                        <button type="button" class="btn btn-outline" data-bs-dismiss="modal" style="border-radius:8px;">Cancel</button>
                        <button type="submit" class="btn btn-primary" style="border-radius:8px; padding-left:25px; padding-right:25px;">Save Feedback</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
async function shareWithClient(id, btn) {
    const confirmed = await showConfirm({
        title: 'Share with Client',
        message: 'Share this shortlisted candidate with the client?',
        type: 'primary',
        okText: 'Share'
    });
    if (!confirmed) return;
    const oldHtml = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-sm"></span>'; btn.disabled = true;
    
    const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', {
        action: 'submit_to_client',
        id: id
    });
    if (res.success) {
        showToast('Shared with client!', 'success');
        setTimeout(() => window.location.reload(), 1000);
    } else {
        showToast(res.message || 'Action failed', 'danger');
        btn.innerHTML = oldHtml; btn.disabled = false;
    }
}

function openFeedbackModal(id, name, status) {
    document.getElementById('modalCanId').value = id;
    document.getElementById('modalCanName').textContent = name;
    document.getElementById('modalStatus').value = status;
    new bootstrap.Modal(document.getElementById('feedbackModal')).show();
}

document.getElementById('feedbackForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', {
        action: 'record_client_feedback',
        ...Object.fromEntries(formData)
    });
    if (res.success) {
        showToast('Feedback recorded!', 'success');
        setTimeout(() => window.location.reload(), 1000);
    } else {
        showToast(res.message || 'Action failed', 'danger');
    }
});

async function refreshBDEStats() {
    try {
        const res = await fetch('<?= BASE_URL ?>/modules/dashboard_stats.php').then(r => r.json());
        if (res.success && res.data) {
            const d = res.data;
            if (document.getElementById('stat-clients')) document.getElementById('stat-clients').textContent = d.clients;
            if (document.getElementById('stat-jobs')) document.getElementById('stat-jobs').textContent = d.jobs;
            if (document.getElementById('stat-candidates')) document.getElementById('stat-candidates').textContent = d.candidates;
            if (document.getElementById('stat-joined')) document.getElementById('stat-joined').textContent = d.joined;
            
            const perfWrap = document.getElementById('performance-container');
            if (d.dept_performance && perfWrap) {
                perfWrap.innerHTML = d.dept_performance.map(p => `
                    <div style="flex:1; min-width:140px; padding:12px; background:var(--bg-light); border-radius:10px; border-left:4px solid var(--primary);">
                        <div style="font-size:11px; font-weight:700; color:var(--text-muted); text-transform:uppercase;">${p.name}</div>
                        <div style="font-size:20px; font-weight:800; margin-top:4px;">${p.joins} <span style="font-size:12px; font-weight:400; color:var(--text-muted);">Joins</span></div>
                    </div>
                `).join('');
            }
        }
    } catch (e) { }
}
refreshBDEStats();
setInterval(refreshBDEStats, 30000);
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>