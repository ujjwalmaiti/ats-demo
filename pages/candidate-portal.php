<?php
/**
 * Candidate Portal
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role(ROLE_CANDIDATE);

$GLOBALS['page_title'] = 'My Career Portal';
$GLOBALS['breadcrumb'] = 'Candidate » Portal';

$db = Database::get();
$uid = get_session_user_id();

// Fetch candidate profile
$stmt = $db->prepare("
    SELECT CONCAT(c.first_name, ' ', c.last_name) as full_name, c.*, ps.name as stage_name, ps.color as stage_color, j.title as job_title, cl.company_name
    FROM candidates c
    JOIN pipeline_stages ps ON ps.id = c.current_stage_id
    JOIN jobs j ON j.id = c.job_id
    JOIN clients cl ON cl.id = j.client_id
    WHERE c.user_id = ?
");
$stmt->execute([$uid]);
$c = $stmt->fetch();

if (!$c) {
    die('<div class="container" style="padding:40px;"><h2>Profile Not Found</h2><p>Your candidate profile has not been linked to your user account yet. Please contact support.</p></div>');
}

$cid = $c['id'];

// Fetch uploaded documents
$stmt = $db->prepare("SELECT * FROM candidate_documents WHERE candidate_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$cid]);
$docs = $stmt->fetchAll();

// Fetch scheduled interviews (includes candidate_confirmed_at for participation)
$stmt = $db->prepare("
    SELECT i.*, u.name as interviewer_name, j.title as job_title
    FROM interviews i
    JOIN users u ON u.id = i.interviewer_id
    JOIN jobs j ON j.id = i.job_id
    WHERE i.candidate_id = ?
    ORDER BY i.interview_date ASC
");
$stmt->execute([$cid]);
$interviews = $stmt->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title">Welcome, <?= sanitize($c['full_name']) ?> 👋</div>
        <div class="page-header-sub">Share resumes, participate in interviews, and provide required information. All updates are saved directly to the ATS.</div>
    </div>
</div>

<!-- Required Information / Profile (Provide required information) -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-person-vcard" style="color:var(--primary);"></i> Required Information & Documents</h3>
        <small style="color:var(--text-muted);">All updates entered directly into ATS</small>
    </div>
    <div class="card-body">
        <form id="profileForm">
            <input type="hidden" name="action" value="candidate_update_profile">
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Primary Phone *</label>
                    <input type="text" name="primary_phone" id="profilePhone" class="form-control" value="<?= sanitize($c['primary_phone'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Permanent Location</label>
                    <input type="text" name="permanent_location" id="profileLocation" class="form-control" value="<?= sanitize($c['permanent_location'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Current Company</label>
                    <input type="text" name="current_company" class="form-control" value="<?= sanitize($c['current_company'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Company Location</label>
                    <input type="text" name="current_company_location" class="form-control" value="<?= sanitize($c['current_company_location'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Current Designation</label>
                    <input type="text" name="current_designation" class="form-control" value="<?= sanitize($c['current_designation'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Experience (Years)</label>
                    <input type="number" name="experience_years" class="form-control" min="0" step="0.1" value="<?= (float)($c['experience_years'] ?? 0) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Notice Period (Days)</label>
                    <input type="number" name="notice_period" class="form-control" min="0" value="<?= (int)($c['notice_period'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Current CTC (₹)</label>
                    <input type="number" name="current_ctc" class="form-control" min="0" value="<?= (float)($c['current_ctc'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Expected CTC (₹)</label>
                    <input type="number" name="expected_ctc" class="form-control" min="0" value="<?= (float)($c['expected_ctc'] ?? '') ?>">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label class="form-label">Skills (comma-separated)</label>
                    <input type="text" name="skills" class="form-control" value="<?= sanitize($c['skills'] ?? '') ?>" placeholder="e.g. PHP, MySQL, JavaScript">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label class="form-label">LinkedIn URL</label>
                    <input type="url" name="linkedin_url" class="form-control" value="<?= sanitize($c['linkedin_url'] ?? '') ?>" placeholder="https://linkedin.com/in/...">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <button type="submit" class="btn btn-primary" id="profileSaveBtn">
                        <i class="bi bi-check2"></i> Save Information (Updates ATS)
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="grid-2">
    <!-- Application Status -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-info-circle" style="color:var(--primary);"></i> Current Application
            </h3>
        </div>
        <div class="card-body">
            <div style="margin-bottom:20px;padding:15px;background:var(--bg-light);border-radius:12px;">
                <div style="font-size:12px;color:var(--text-muted);font-weight:600;text-transform:uppercase;">Applied
                    For</div>
                <div style="font-size:18px;font-weight:700;margin-top:4px;"><?= sanitize($c['job_title']) ?></div>
                <div style="font-size:14px;color:var(--text-muted);"><?= sanitize($c['company_name']) ?></div>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;">
                <div style="font-weight:600;">Status</div>
                <span class="badge"
                    style="background:<?= $c['stage_color'] ?>;color:#fff;font-size:14px;padding:6px 14px;">
                    <?= sanitize($c['stage_name']) ?>
                </span>
            </div>

            <div style="margin-top:20px;font-size:13.5px;color:var(--text-muted);line-height:1.6;">
                <p>Our team is currently reviewing your application. You will be notified via email for any updates or
                    interview schedules.</p>
            </div>
        </div>
    </div>

    <!-- Share Resumes & Documents -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-file-earmark-pdf" style="color:var(--success);"></i> Share Resumes & Documents</h3>
            <small style="color:var(--text-muted);">Saved directly to ATS</small>
        </div>
        <div class="card-body">
            <form id="uploadForm" enctype="multipart/form-data">
                <input type="hidden" name="candidate_id" value="<?= $cid ?>">
                <div class="form-group">
                    <label class="form-label">Document Type *</label>
                    <select name="document_type" class="form-control form-select" required>
                        <option value="Resume" selected>Resume / CV</option>
                        <option value="ID Proof">Government ID (Aadhar/Passport)</option>
                        <option value="Academic">Educational Certificates</option>
                        <option value="Other">Other Documents</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Select File</label>
                    <input type="file" name="file" class="form-control" required>
                    <small class="text-muted">Allowed: PDF, DOC, JPG. Max 5MB.</small>
                </div>
                <button type="submit" class="btn btn-success" id="uploadBtn" style="width:100%;">
                    <i class="bi bi-check2-circle"></i> Upload Document
                </button>
            </form>

            <div style="margin-top:30px;">
                <h4 style="font-size:14px;margin-bottom:12px;display:flex;align-items:center;gap:8px;">
                    <i class="bi bi-file-earmark-check"></i> Your Uploads
                </h4>
                <div id="docsList">
                    <?php if (empty($docs)): ?>
                        <div style="font-size:12.5px;color:var(--text-muted);font-style:italic;">No documents uploaded yet.
                        </div>
                    <?php else: ?>
                        <?php foreach ($docs as $d): ?>
                            <div
                                style="padding:10px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
                                <div>
                                    <div style="font-size:13px;font-weight:600;"><?= sanitize($d['document_type']) ?></div>
                                    <div style="font-size:11px;color:var(--text-muted);"><?= sanitize($d['file_name']) ?></div>
                                </div>
                                <a href="<?= BASE_URL ?>/<?= $d['file_path'] ?>" target="_blank"
                                    class="btn btn-sm btn-outline">View</a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Interview Schedule (Participate in screening and interviews) -->
<div class="card" style="margin-top:24px;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3 class="card-title"><i class="bi bi-calendar3" style="color:var(--primary);"></i> Screening & Interview Schedule</h3>
        <div style="display:flex;gap:4px;background:var(--bg-light);padding:4px;border-radius:8px;">
            <button class="btn btn-sm btn-primary" id="listToggle" onclick="switchPortalTab('list')">List View</button>
            <button class="btn btn-sm btn-outline" id="calToggle"
                onclick="switchPortalTab('calendar')">Calendar</button>
        </div>
    </div>
    <div class="card-body">
        <!-- List View -->
        <div id="portalListView">
            <?php if (empty($interviews)): ?>
                <div style="padding:40px; text-align:center; color:var(--text-muted);">
                    <i class="bi bi-calendar-x" style="font-size:32px; opacity:0.5;"></i>
                    <p style="margin-top:10px;">No interviews scheduled yet. We'll notify you once a round is confirmed.</p>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Interview Type</th>
                                <th>Interviewer</th>
                                <th>Join Link</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($interviews as $iv): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600;"><?= date('M d, Y', strtotime($iv['interview_date'])) ?>
                                        </div>
                                        <div style="font-size:11px;color:var(--text-muted);">
                                            <?= date('h:i A', strtotime($iv['interview_date'])) ?></div>
                                    </td>
                                    <td><strong><?= sanitize($iv['type']) ?></strong></td>
                                    <td><?= sanitize($iv['interviewer_name']) ?></td>
                                    <td>
                                        <?php if ($iv['location_url']): ?>
                                            <a href="<?= $iv['location_url'] ?>" target="_blank" class="btn btn-sm btn-primary">
                                                <i class="bi bi-camera-video"></i> Join Now
                                            </a>
                                        <?php else: ?>
                                            <span style="font-size:12px;color:var(--text-muted);">TBD</span>
                                        <?php endif; ?>
                                        <?php if ($iv['status'] === 'scheduled' && empty($iv['candidate_confirmed_at'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline mt-1" onclick="confirmAttendance(<?= (int)$iv['id'] ?>)" id="confirmBtn<?= (int)$iv['id'] ?>">
                                                <i class="bi bi-check-circle"></i> Confirm
                                            </button>
                                        <?php elseif (!empty($iv['candidate_confirmed_at'])): ?>
                                            <span class="badge bg-success" style="font-size:10px;"><i class="bi bi-check"></i> Confirmed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span
                                            class="badge bg-<?= $iv['status'] === 'scheduled' ? 'info' : ($iv['status'] === 'completed' ? 'success' : 'danger') ?>">
                                            <?= strtoupper($iv['status']) ?>
                                        </span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Calendar View -->
        <div id="portalCalendarView" style="display:none;">
            <!-- FullCalendar CDN -->
            <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />
            <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
            <div id='portalCalendar' style="min-height: 500px;"></div>
        </div>
    </div>
</div>

<script>
    // Profile form - save required information directly to ATS
    document.getElementById('profileForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('profileSaveBtn');
        const orig = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-sm"></span> Saving...'; btn.disabled = true;
        const res = await atsRequest('<?= BASE_URL ?>/modules/candidates.php', Object.fromEntries(new FormData(this)));
        if (res.success) {
            showToast('Profile updated. All changes saved to ATS.', 'success');
            btn.innerHTML = orig; btn.disabled = false;
        } else {
            showToast(res.message || 'Failed to save.', 'danger');
            btn.innerHTML = orig; btn.disabled = false;
        }
    });

    // Confirm interview attendance - participate in screening/interviews
    async function confirmAttendance(interviewId) {
        const btn = document.getElementById('confirmBtn' + interviewId);
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-sm"></span>'; }
        const res = await atsRequest('<?= BASE_URL ?>/modules/interviews.php', {
            action: 'candidate_confirm_attendance',
            interview_id: interviewId
        });
        if (res.success) {
            showToast('Attendance confirmed. Saved to ATS.', 'success');
            setTimeout(() => window.location.reload(), 800);
        } else {
            showToast(res.message || 'Failed.', 'danger');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-circle"></i> Confirm'; }
        }
    }

    document.getElementById('uploadForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('uploadBtn');
        const oldHtml = btn.innerHTML;
        btn.innerHTML = '<span class="spinner"></span> Uploading...'; btn.disabled = true;

        try {
            const formData = new FormData(this);
            const res = await fetch('<?= BASE_URL ?>/modules/uploads.php', {
                method: 'POST',
                body: formData
            }).then(r => r.json());

            if (res.success) {
                showToast('Document uploaded successfully!', 'success');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast(res.message || 'Upload failed.', 'danger');
                btn.innerHTML = oldHtml; btn.disabled = false;
            }
        } catch (err) {
            showToast('System error occurred.', 'danger');
            btn.innerHTML = oldHtml; btn.disabled = false;
        }
    });

    function switchPortalTab(tab) {
        const list = document.getElementById('portalListView');
        const cal = document.getElementById('portalCalendarView');
        const listBtn = document.getElementById('listToggle');
        const calBtn = document.getElementById('calToggle');

        if (tab === 'list') {
            list.style.display = 'block';
            cal.style.display = 'none';
            listBtn.className = 'btn btn-sm btn-primary';
            calBtn.className = 'btn btn-sm btn-outline';
        } else {
            list.style.display = 'none';
            cal.style.display = 'block';
            listBtn.className = 'btn btn-sm btn-outline';
            calBtn.className = 'btn btn-sm btn-primary';

            // Initialize Calendar if needed
            if (!window.portalCal) {
                initPortalCalendar();
            }
        }
    }

    function initPortalCalendar() {
        var calendarEl = document.getElementById('portalCalendar');
        window.portalCal = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek'
            },
            themeSystem: 'standard',
            events: '<?= BASE_URL ?>/modules/interviews.php?action=list&format=calendar',
            eventClick: function (info) {
                const data = info.event.extendedProps;
                if (data.url) {
                    window.open(data.url, '_blank');
                } else {
                    showToast('Meeting link not available yet.', 'info');
                }
            }
        });
        window.portalCal.render();
    }
</script>

<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>