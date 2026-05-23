<?php
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    redirect(APP_URL . '/login.php');
}

$studentId = $_SESSION['user_id'];
$conn = getConnection();

$stmt = $conn->prepare("SELECT * FROM users WHERE id_number = ? LIMIT 1");
$stmt->bind_param("s", $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

$student_name    = trim($student['first_name'] . ' ' . $student['last_name']);
$student_initial = strtoupper(substr($student_name, 0, 1));

$sessions_stmt = $conn->prepare("SELECT * FROM sit_in_sessions WHERE student_id = ? ORDER BY time_in DESC");
$sessions_stmt->bind_param("s", $studentId);
$sessions_stmt->execute();
$sessions = $sessions_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$feedback_stmt = $conn->prepare("SELECT f.*, s.lab_name FROM feedback f JOIN sit_in_sessions s ON f.session_id = s.id WHERE f.student_id = ? ORDER BY f.submitted_at DESC");
$feedback_stmt->bind_param("s", $studentId);
$feedback_stmt->execute();
$user_feedbacks = $feedback_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$total_seconds = 0;
foreach ($sessions as $session) {
    if ($session['time_out']) {
        $total_seconds += (strtotime($session['time_out']) - strtotime($session['time_in']));
    }
}
$total_hours = round($total_seconds / 3600, 1);

if (isset($_POST['submit_feedback'])) {
    $session_id = intval($_POST['session_id']);
    $comment    = trim($_POST['comment']);
    $rating     = isset($_POST['rating']) ? intval($_POST['rating']) : null;
    if ($rating < 1 || $rating > 5) $rating = null;
    $fb_stmt = $conn->prepare("INSERT INTO feedback (student_id, session_id, comments, rating, submitted_at) VALUES (?, ?, ?, ?, NOW())");
    $fb_stmt->bind_param("sisi", $studentId, $session_id, $comment, $rating);
    $fb_stmt->execute();
    redirect($_SERVER['PHP_SELF']);
}

$pageTitle = 'Sit-in History';
$bodyClass = 'labmonitor-theme';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<style>
.page-outer  { padding: 2rem; font-family: 'Inter', sans-serif; max-width: 1300px; margin: 0 auto; }
.page-title  { font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#1e1b4b; margin:0 0 0.25rem; }
.page-desc   { font-size:0.84rem; color:#9ca3af; margin:0 0 1.25rem; }
.page-wrapper { display:grid; grid-template-columns: 1fr 280px; gap:2rem; align-items:start; width: 100%; box-sizing: border-box; }

.table-controls { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem; }
.entries-control { display:flex; align-items:center; gap:0.4rem; font-size:0.83rem; color:#374151; }
.entries-control select { padding:0.3rem 0.5rem; border:1.5px solid #e5e7eb; border-radius:6px; font-size:0.83rem; font-family:'Inter',sans-serif; outline:none; }
.search-control { display:flex; align-items:center; gap:0.5rem; font-size:0.85rem; color:#374151; }
.search-control input { padding:0.4rem 0.75rem; border:1.5px solid #e5e7eb; border-radius:8px; font-size:0.85rem; font-family:'Inter',sans-serif; outline:none; color:#1e1b4b; }
.search-control input:focus { border-color:#6d28d9; }

.sl-table-wrap { background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(74,29,150,0.08); overflow:hidden; }
table { width:100%; border-collapse:collapse; font-size:0.85rem; }
thead tr { background:#1e1b4b; }
th { padding:0.85rem 1rem; text-align:left; color:#fff; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.04em; white-space:nowrap; }
td { padding:0.75rem 1rem; color:#374151; border-top:1px solid #f3f4f6; vertical-align:middle; }
tr:nth-child(even) td { background:#faf8ff; }
tr:hover td { background:#f5f3ff; }
.no-data { text-align:center; color:#9ca3af; padding:2rem; }

.lab-name    { font-weight:700; color:#1e1b4b; font-size:0.87rem; }
.station-sub { font-size:0.75rem; color:#9ca3af; margin-top:0.1rem; }

.badge-active    { display:inline-block; padding:0.25rem 0.7rem; border-radius:999px; background:#d1fae5; color:#065f46; font-size:0.78rem; font-weight:600; }
.badge-completed { display:inline-block; padding:0.25rem 0.7rem; border-radius:999px; background:#e0e7ff; color:#3730a3; font-size:0.78rem; font-weight:600; }

.btn-feedback { padding:0.32rem 0.85rem; background:#4a1d96; color:#fff; border:none; border-radius:7px; font-size:0.78rem; font-weight:700; font-family:'Inter',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-feedback:hover { background:#6d28d9; }

.sl-pagination { display:flex; align-items:center; justify-content:space-between; margin-top:1rem; font-size:0.83rem; color:#6b7280; flex-wrap:wrap; gap:0.5rem; }
.sl-page-btns { display:flex; gap:0.3rem; flex-wrap:wrap; }
.sl-page-btns button { padding:0.3rem 0.7rem; border:1.5px solid #e5e7eb; border-radius:6px; background:#fff; color:#374151; font-size:0.8rem; cursor:pointer; font-family:'Inter',sans-serif; }
.sl-page-btns button.active { background:#4a1d96; color:#fff; border-color:#4a1d96; font-weight:700; }
.sl-page-btns button:hover:not(.active) { border-color:#4a1d96; color:#4a1d96; }
.sl-page-btns button:disabled { opacity:0.4; cursor:default; }

.history-sidebar { display:flex; flex-direction:column; gap:1.25rem; position: sticky; top: 1.5rem; }
.sidebar-card { background:#fff; border:1px solid #eef0f6; border-radius:12px; padding:1.25rem; box-shadow:0 2px 8px rgba(59,30,120,0.04); }
.sidebar-card-title { font-family:'Poppins',sans-serif; font-size:0.95rem; font-weight:700; color:#1e1b4b; margin-bottom:1rem; padding-bottom:0.75rem; border-bottom:1px solid #eef0f6; display:flex; align-items:center; justify-content:space-between; }
.hours-badge { font-size:0.72rem; font-weight:700; background:#ede9fe; color:#4a1d96; padding:0.2rem 0.6rem; border-radius:999px; }

.tip-card { background:linear-gradient(135deg,#1e0b4a 0%,#3b1e78 100%); border-radius:12px; padding:1.25rem; color:#fff; }
.tip-title { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:rgba(255,255,255,0.6); margin-bottom:0.75rem; }
.tip-item { display:flex; align-items:flex-start; gap:0.5rem; font-size:0.82rem; color:rgba(255,255,255,0.85); margin-bottom:0.5rem; }
.tip-check { color:#a78bfa; flex-shrink:0; }

.fb-item { padding:0.75rem 0; border-bottom:1px solid #f3f0f9; }
.fb-item:last-child { border-bottom:none; }
.fb-meta { display:flex; justify-content:space-between; font-size:0.75rem; color:#9ca3af; margin-bottom:0.3rem; }
.fb-text { font-size:0.82rem; color:#374151; font-style:italic; line-height:1.5; }
.fb-stars { font-size:0.82rem; margin-bottom:0.2rem; }
.no-fb { font-size:0.84rem; color:#9ca3af; text-align:center; padding:1rem 0; }

/* Modal */
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:9999; align-items:center; justify-content:center; font-family:'Inter',sans-serif; }
.modal-overlay.open { display:flex; }
.modal-box { background:#fff; border-radius:16px; width:100%; max-width:460px; box-shadow:0 12px 40px rgba(74,29,150,0.18); overflow:hidden; }
.modal-header { display:flex; align-items:center; justify-content:space-between; padding:1.1rem 1.4rem; border-bottom:1px solid #e5e7eb; }
.modal-title { font-family:'Poppins',sans-serif; font-weight:700; font-size:1rem; color:#1e1b4b; }
.modal-close { background:none; border:1.5px solid #e5e7eb; border-radius:6px; width:28px; height:28px; cursor:pointer; font-size:1rem; color:#6b7280; display:flex; align-items:center; justify-content:center; }
.modal-close:hover { border-color:#4a1d96; color:#4a1d96; }
.modal-body { padding:1.4rem; }
.modal-label { font-size:0.78rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:0.04em; display:block; margin-bottom:0.5rem; }
.modal-textarea { width:100%; height:120px; resize:none; padding:0.65rem 0.9rem; border:1.5px solid #e5e7eb; border-radius:8px; font-size:0.88rem; font-family:'Inter',sans-serif; color:#1e1b4b; outline:none; box-sizing:border-box; transition:border-color 0.15s; }
.modal-textarea:focus { border-color:#6d28d9; }
.modal-footer { display:flex; justify-content:flex-end; gap:0.75rem; padding:1rem 1.4rem; border-top:1px solid #e5e7eb; background:#faf8ff; }
.btn-modal-cancel { padding:0.55rem 1.25rem; border-radius:8px; border:1.5px solid #e5e7eb; background:#fff; color:#374151; font-size:0.85rem; font-weight:600; cursor:pointer; font-family:'Inter',sans-serif; }
.btn-modal-cancel:hover { border-color:#4a1d96; color:#4a1d96; }
.btn-modal-submit { padding:0.55rem 1.4rem; border-radius:8px; border:none; background:#4a1d96; color:#fff; font-size:0.85rem; font-weight:700; cursor:pointer; font-family:'Poppins',sans-serif; }
.btn-modal-submit:hover { background:#6d28d9; }

/* Star Rating */
.star-rating-wrap { margin-bottom:1.1rem; }
.star-rating-label { font-size:0.78rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:0.04em; display:block; margin-bottom:0.5rem; }
.star-rating { display:flex; flex-direction:row-reverse; justify-content:flex-end; gap:0.2rem; }
.star-rating input { display:none; }
.star-rating label {
    font-size:2rem; color:#d1d5db; cursor:pointer;
    transition:color 0.15s, transform 0.1s;
    line-height:1;
}
.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label { color:#f59e0b; }
.star-rating label:hover { transform:scale(1.15); }
.star-hint { font-size:0.75rem; color:#9ca3af; margin-top:0.35rem; min-height:1em; }
</style>

<div class="page-outer">

    <h1 class="page-title">Sit-in History</h1>
    <p class="page-desc">Review your laboratory session logs and submit feedback.</p>

    <div class="page-wrapper">

        <div>
            <div class="table-controls">
                <div class="entries-control">
                    <select id="entriesSelect" onchange="changeEntries(this.value)">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    entries per page
                </div>
                <div class="search-control">
                    Search: <input type="text" id="tableSearch" oninput="filterTable()" placeholder="">
                </div>
            </div>

            <div class="sl-table-wrap">
                <table id="historyTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Lab / Station</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php if (empty($sessions)): ?>
                            <tr><td colspan="8" class="no-data">No sit-in records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($sessions as $i => $session):
                                $time_in  = strtotime($session['time_in']);
                                $time_out = $session['time_out'] ? strtotime($session['time_out']) : null;
                                $duration = '—';
                                if ($time_out) {
                                    $diff = $time_out - $time_in;
                                    $h = floor($diff / 3600);
                                    $m = floor(($diff % 3600) / 60);
                                    $duration = ($h > 0 ? $h . 'h ' : '') . $m . 'm';
                                } elseif ($session['status'] === 'active') {
                                    $duration = 'In Progress';
                                }
                            ?>
                            <tr data-index="<?= $i ?>">
                                <td class="row-num"><?= $i + 1 ?></td>
                                <td><?= $session['status'] === 'active' ? '<strong>Today</strong>' : date('M d, Y', $time_in) ?></td>
                                <td>
                                    <div class="lab-name"><?= htmlspecialchars($session['lab_name']) ?></div>
                                    <div class="station-sub">Station <?= htmlspecialchars($session['station_number']) ?></div>
                                </td>
                                <td><?= date('h:i A', $time_in) ?></td>
                                <td><?= $time_out ? date('h:i A', $time_out) : '—' ?></td>
                                <td><?= $duration ?></td>
                                <td>
                                    <?php if ($session['status'] === 'active'): ?>
                                        <span class="badge-active">Active</span>
                                    <?php else: ?>
                                        <span class="badge-completed">Completed</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($session['status'] === 'completed'): ?>
                                        <button class="btn-feedback"
                                            onclick="openFeedbackModal(<?= $session['id'] ?>, '<?= htmlspecialchars(addslashes($session['lab_name'])) ?>')">
                                            💬 Feedback
                                        </button>
                                    <?php else: ?>
                                        <span style="color:#9ca3af; font-size:0.82rem;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="sl-pagination">
                <span id="tableInfo"></span>
                <div class="sl-page-btns" id="pagination"></div>
            </div>
        </div>

        <div class="history-sidebar">
            <div class="sidebar-card">
                <div class="sidebar-card-title">
                    My Feedbacks
                    <span class="hours-badge"><?= $total_hours ?>h Total</span>
                </div>
                <?php if (empty($user_feedbacks)): ?>
                    <div class="no-fb">No feedback submitted yet.</div>
                <?php else: ?>
                    <?php foreach ($user_feedbacks as $fb):
                        $stars = '';
                        if (!empty($fb['rating'])) {
                            $stars = str_repeat('★', $fb['rating']) . str_repeat('☆', 5 - $fb['rating']);
                        }
                    ?>
                    <div class="fb-item">
                        <div class="fb-meta">
                            <span><?= htmlspecialchars($fb['lab_name']) ?></span>
                            <span><?= date('M d', strtotime($fb['submitted_at'])) ?></span>
                        </div>
                        <?php if ($stars): ?>
                            <div class="fb-stars" style="color:#f59e0b;"><?= $stars ?></div>
                        <?php endif; ?>
                        <div class="fb-text">"<?= htmlspecialchars($fb['comments']) ?>"</div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="tip-card">
                <div class="tip-title">Quick Tips</div>
                <div class="tip-item"><span class="tip-check">✔</span> Submit feedback after each session.</div>
                <div class="tip-item"><span class="tip-check">✔</span> Sessions auto-complete on logout.</div>
                <div class="tip-item"><span class="tip-check">✔</span> Hours contribute to your record.</div>
            </div>
        </div>

    </div>
</div>

<!-- Feedback Modal -->
<div id="feedbackModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <span class="modal-title" id="modalTitle">Submit Feedback</span>
            <button class="modal-close" onclick="closeFeedbackModal()">×</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="session_id" id="modalSessionId">

                <!-- Star Rating -->
                <div class="star-rating-wrap">
                    <span class="star-rating-label">Rate Your Experience</span>
                    <div class="star-rating" id="starRating">
                        <input type="radio" name="rating" id="star5" value="5">
                        <label for="star5" title="Excellent">★</label>
                        <input type="radio" name="rating" id="star4" value="4">
                        <label for="star4" title="Good">★</label>
                        <input type="radio" name="rating" id="star3" value="3">
                        <label for="star3" title="Average">★</label>
                        <input type="radio" name="rating" id="star2" value="2">
                        <label for="star2" title="Poor">★</label>
                        <input type="radio" name="rating" id="star1" value="1">
                        <label for="star1" title="Terrible">★</label>
                    </div>
                    <div class="star-hint" id="starHint">Click a star to rate</div>
                </div>

                <label class="modal-label">Your Comments</label>
                <textarea name="comment" required class="modal-textarea" placeholder="How was your laboratory experience?"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal-cancel" onclick="closeFeedbackModal()">Cancel</button>
                <button type="submit" name="submit_feedback" class="btn-modal-submit">Submit Feedback</button>
            </div>
        </form>
    </div>
</div>

<script>
const starLabels = ['', 'Terrible', 'Poor', 'Average', 'Good', 'Excellent'];

document.querySelectorAll('.star-rating input').forEach(input => {
    input.addEventListener('change', function() {
        document.getElementById('starHint').textContent = starLabels[this.value] + ' (' + this.value + '/5)';
    });
});

let currentPage = 1, entriesPerPage = 10, masterRows = [];

function init() {
    masterRows = Array.from(document.getElementById('tableBody').querySelectorAll('tr')).filter(r => !r.querySelector('.no-data'));
    render();
}
function filterTable() { currentPage = 1; render(); }
function changeEntries(val) { entriesPerPage = parseInt(val); currentPage = 1; render(); }

function render() {
    const search = document.getElementById('tableSearch').value.toLowerCase().trim();
    let filtered = masterRows.filter(r => r.innerText.toLowerCase().includes(search));
    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / entriesPerPage));
    if (currentPage > totalPages) currentPage = totalPages;
    const start = (currentPage - 1) * entriesPerPage;
    const end = start + entriesPerPage;
    filtered.forEach((r, i) => { const cell = r.querySelector('.row-num'); if (cell) cell.textContent = i + 1; });
    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';
    if (total === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="no-data">No matching records found.</td></tr>';
    } else {
        filtered.slice(start, end).forEach(r => tbody.appendChild(r));
    }
    const showing = total === 0 ? 0 : start + 1;
    document.getElementById('tableInfo').textContent =
        `Showing ${showing} to ${Math.min(end, total)} of ${total} entr${total === 1 ? 'y' : 'ies'}`;
    const pg = document.getElementById('pagination');
    pg.innerHTML = '';
    const mkBtn = (label, page, disabled = false, active = false) => {
        const b = document.createElement('button');
        b.textContent = label; b.disabled = disabled;
        if (active) b.classList.add('active');
        if (!disabled) b.onclick = () => { currentPage = page; render(); };
        return b;
    };
    pg.appendChild(mkBtn('«', 1, currentPage === 1));
    pg.appendChild(mkBtn('‹', currentPage - 1, currentPage === 1));
    let startP = Math.max(1, currentPage - 2), endP = Math.min(totalPages, currentPage + 2);
    for (let i = startP; i <= endP; i++) pg.appendChild(mkBtn(i, i, false, i === currentPage));
    pg.appendChild(mkBtn('›', currentPage + 1, currentPage === totalPages));
    pg.appendChild(mkBtn('»', totalPages, currentPage === totalPages));
}

function openFeedbackModal(sessionId, labName) {
    document.getElementById('modalSessionId').value = sessionId;
    document.getElementById('modalTitle').textContent = 'Feedback — ' + labName;
    // Reset stars and hint
    document.querySelectorAll('.star-rating input').forEach(i => i.checked = false);
    document.getElementById('starHint').textContent = 'Click a star to rate';
    document.getElementById('feedbackModal').classList.add('open');
}
function closeFeedbackModal() {
    document.getElementById('feedbackModal').classList.remove('open');
}
document.getElementById('feedbackModal').addEventListener('click', function(e) {
    if (e.target === this) closeFeedbackModal();
});

document.addEventListener('DOMContentLoaded', init);
</script>

<?php require_once '../../includes/footer.php'; ?>