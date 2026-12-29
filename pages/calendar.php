<?php
/**
 * Interview Calendar
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$GLOBALS['page_title'] = 'Interview Calendar';
$GLOBALS['breadcrumb'] = 'Recruitment » Calendar';

$db = Database::get();
$role = get_session_role();
$uid = get_session_user_id();

// Fetch data for scheduling modal
$candidates = $db->query("SELECT id, full_name FROM candidates WHERE overall_status='active' ORDER BY full_name")->fetchAll();
$interviewers = $db->query("SELECT id, name FROM users WHERE role IN ('admin', 'teamlead', 'seniortl', 'department') AND is_active=1 ORDER BY name")->fetchAll();
$jobs = $db->query("SELECT id, title FROM jobs WHERE status='open' ORDER BY title")->fetchAll();

require_once dirname(__DIR__) . '/layouts/header.php';
?>

<!-- FullCalendar CDN -->
<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>

<div class="page-header">
    <div>
        <div class="page-header-title">Interview Calendar 📅</div>
        <div class="page-header-sub">Visual schedule for all recruitment interviews.</div>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= BASE_URL ?>/pages/interviews.php" class="btn btn-outline"><i class="bi bi-list-ul"></i> List
            View</a>
        <?php if ($role !== 'candidate'): ?>
            <button class="btn btn-primary" onclick="openModal('scheduleInterviewModal')">
                <i class="bi bi-calendar-plus"></i> Schedule Interview
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div id='calendar' style="min-height: 700px;"></div>
    </div>
</div>

<!-- Schedule Interview Modal -->
<div class="modal-overlay" id="scheduleInterviewModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-calendar-plus" style="color:var(--primary);"></i> Schedule Interview
            </h3>
            <button class="btn-close" onclick="closeModal('scheduleInterviewModal')">✕</button>
        </div>
        <form id="scheduleInterviewForm">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="grid-2">
                    <div class="form-group" style="grid-column: span 2;">
                        <label class="form-label">Candidate <span style="color:red;">*</span></label>
                        <select name="candidate_id" class="form-control form-select" required>
                            <option value="">— Select Candidate —</option>
                            <?php foreach ($candidates as $c): ?>
                                <option value="<?= $c['id'] ?>">
                                    <?= sanitize($c['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Job <span style="color:red;">*</span></label>
                        <select name="job_id" class="form-control form-select" required>
                            <option value="">— Select Job —</option>
                            <?php foreach ($jobs as $j): ?>
                                <option value="<?= $j['id'] ?>">
                                    <?= sanitize($j['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Interviewer <span style="color:red;">*</span></label>
                        <select name="interviewer_id" class="form-control form-select" required>
                            <option value="">— Select Interviewer —</option>
                            <?php foreach ($interviewers as $u): ?>
                                <option value="<?= $u['id'] ?>">
                                    <?= sanitize($u['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date & Time <span style="color:red;">*</span></label>
                        <input type="datetime-local" name="interview_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-control form-select">
                            <option value="HR Screening">HR Screening</option>
                            <option value="Technical Round 1">Technical Round 1</option>
                            <option value="Technical Round 2">Technical Round 2</option>
                            <option value="Managerial">Managerial</option>
                            <option value="Client Interview">Client Interview</option>
                            <option value="Final Round">Final Round</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label class="form-label">Location / Meeting Link</label>
                        <input type="text" name="location_url" class="form-control"
                            placeholder="e.g. Google Meet link or Room 101">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline"
                    onclick="closeModal('scheduleInterviewModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveInterviewBtn">Schedule Interview</button>
            </div>
        </form>
    </div>
</div>

<!-- Interview Detail Modal -->
<div class="modal-overlay" id="viewInterviewModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-info-circle" style="color:var(--info);"></i> Interview Details</h3>
            <button class="btn-close" onclick="closeModal('viewInterviewModal')">✕</button>
        </div>
        <div class="modal-body" id="interviewDetailBody">
            <!-- Content loaded via JS -->
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('viewInterviewModal')">Close</button>
            <button type="button" class="btn btn-success" id="markDoneBtn">Mark as Completed</button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var calendarEl = document.getElementById('calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            themeSystem: 'standard',
            events: '<?= BASE_URL ?>/modules/interviews.php?action=list&format=calendar',
            eventClick: function (info) {
                const data = info.event.extendedProps;
                let html = `
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <div>
                        <label style="font-weight:700; font-size:11px; text-transform:uppercase; color:var(--text-muted);">Candidate</label>
                        <div style="font-size:15px; font-weight:600;">${data.candidate}</div>
                    </div>
                    <div>
                        <label style="font-weight:700; font-size:11px; text-transform:uppercase; color:var(--text-muted);">Job Position</label>
                        <div>${data.job}</div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div>
                            <label style="font-weight:700; font-size:11px; text-transform:uppercase; color:var(--text-muted);">Interviewer</label>
                            <div>${data.interviewer}</div>
                        </div>
                        <div>
                            <label style="font-weight:700; font-size:11px; text-transform:uppercase; color:var(--text-muted);">Round</label>
                            <div><span class="badge bg-primary">${data.type}</span></div>
                        </div>
                    </div>
                    <div>
                        <label style="font-weight:700; font-size:11px; text-transform:uppercase; color:var(--text-muted);">Location / Link</label>
                        <div>${data.url ? `<a href="${data.url}" target="_blank" class="text-primary">${data.url}</a>` : 'Not specified'}</div>
                    </div>
                    <div>
                        <label style="font-weight:700; font-size:11px; text-transform:uppercase; color:var(--text-muted);">Status</label>
                        <div><span class="badge bg-${getStatusColor(data.status)}">${data.status.toUpperCase()}</span></div>
                    </div>
                </div>
            `;
                document.getElementById('interviewDetailBody').innerHTML = html;
                document.getElementById('markDoneBtn').onclick = () => updateStatus(info.event.id, 'completed');
                if (data.status === 'completed') document.getElementById('markDoneBtn').style.display = 'none';
                else document.getElementById('markDoneBtn').style.display = 'block';

                openModal('viewInterviewModal');
            },
            eventTimeFormat: {
                hour: 'numeric',
                minute: '2-digit',
                meridiem: 'short'
            }
        });
        calendar.render();

        function getStatusColor(status) {
            if (status === 'completed') return 'success';
            if (status === 'cancelled') return 'danger';
            if (status === 'rescheduled') return 'warning';
            return 'primary';
        }

        // Form Handling
        document.getElementById('scheduleInterviewForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const fd = new FormData(this);
            const btn = document.getElementById('saveInterviewBtn');
            btn.disabled = true; btn.innerHTML = '<span class="spinner"></span> Scheduling...';

            try {
                const res = await fetch('<?= BASE_URL ?>/modules/interviews.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (json.success) {
                    showToast('Interview scheduled!', 'success');
                    closeModal('scheduleInterviewModal');
                    calendar.refetchEvents();
                    this.reset();
                } else {
                    showToast(json.message, 'danger');
                }
            } catch (err) {
                showToast('Connection error', 'danger');
            } finally {
                btn.disabled = false; btn.innerHTML = 'Schedule Interview';
            }
        });

        async function updateStatus(id, status) {
            const fd = new FormData();
            fd.append('action', 'update');
            fd.append('id', id);
            fd.append('status', status);

            const res = await fetch('<?= BASE_URL ?>/modules/interviews.php', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.success) {
                showToast('Status updated!', 'success');
                closeModal('viewInterviewModal');
                calendar.refetchEvents();
            }
        }
    });
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>