<?php
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

// Handle "End Sit-in" action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['end_sitin'], $_POST['session_id'])) {
    $conn = getConnection();
    $session_id = intval($_POST['session_id']);
    $stmt = $conn->prepare("UPDATE sit_in_sessions SET status = 'completed', time_out = NOW() WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $session_id);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        $deduct = $conn->prepare("UPDATE users SET remaining_hours = remaining_hours - 1 WHERE id_number = (SELECT student_id FROM sit_in_sessions WHERE id = ?) AND remaining_hours > 0");
        $deduct->bind_param("i", $session_id);
        $deduct->execute();
    }
    header("Location: sitin_records.php");
    exit;
}

// Handle "Add Points" action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_points'], $_POST['session_id'])) {
    $conn = getConnection();
    $session_id = intval($_POST['session_id']);

    $id_stmt = $conn->prepare("SELECT student_id FROM sit_in_sessions WHERE id = ?");
    $id_stmt->bind_param("i", $session_id);
    $id_stmt->execute();
    $id_result = $id_stmt->get_result()->fetch_assoc();
    $student_id = $id_result['student_id'] ?? null;

    if ($student_id) {
        $stmt = $conn->prepare("UPDATE users SET total_points = total_points + 1 WHERE id_number = ?");
        $stmt->bind_param("s", $student_id);
        $stmt->execute();

        $notif_title   = "🌟 Points Awarded";
        $notif_content = "You have been awarded +1 point by the administrator. Keep up the great work!";
        $admin_id      = $_SESSION['user_id'];
        $n_stmt = $conn->prepare("INSERT INTO announcements (title, content, created_by, recipient_id) VALUES (?, ?, ?, ?)");
        $n_stmt->bind_param("ssss", $notif_title, $notif_content, $admin_id, $student_id);
        $n_stmt->execute();

        header("Location: sitin_records.php?points_success=1");
        exit;
    }

    header("Location: sitin_records.php");
    exit;
}

$conn = getConnection();

$result = $conn->query("
    SELECT
        s.id,
        s.student_id,
        u.first_name,
        u.middle_name,
        u.last_name,
        s.purpose,
        s.lab_name,
        u.remaining_hours,
        u.total_points,
        s.status,
        s.time_in
    FROM sit_in_sessions s
    JOIN users u ON s.student_id = u.id_number
    WHERE s.status IN ('active', 'completed')
    ORDER BY s.id DESC
");

$sessions = [];
while ($row = $result->fetch_assoc()) {
    $sessions[] = $row;
}

$pageTitle = "Current Sit-in";
require_once '../../includes/header.php';
require_once '../../includes/admin_navbar.php';
?>

<style>
.page-wrapper { padding: 2rem; font-family: 'Inter', sans-serif; }
.page-title { font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#1e1b4b; margin:0 0 1.25rem; }
.table-controls { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem; }
.entries-control { display:flex; align-items:center; gap:0.4rem; font-size:0.83rem; color:#374151; }
.entries-control select { padding:0.3rem 0.5rem; border:1.5px solid #e5e7eb; border-radius:6px; font-size:0.83rem; font-family:'Inter',sans-serif; outline:none; }
.search-control { display:flex; align-items:center; gap:0.5rem; font-size:0.85rem; color:#374151; }
.search-control input { padding:0.4rem 0.75rem; border:1.5px solid #e5e7eb; border-radius:8px; font-size:0.85rem; font-family:'Inter',sans-serif; outline:none; color:#1e1b4b; }
.search-control input:focus { border-color:#6d28d9; }
.sl-table-wrap { background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(74,29,150,0.08); overflow:hidden; }
table { width:100%; border-collapse:collapse; font-size:0.85rem; }
thead tr { background:#f5f3ff; }
th { padding:0.85rem 1rem; text-align:left; color:#4a1d96; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.04em; cursor:default; white-space:nowrap; }
td { padding:0.75rem 1rem; color:#374151; border-top:1px solid #f3f4f6; }
tr:nth-child(even) td { background:#faf8ff; }
tr:hover td { background:#f5f3ff; }
.no-data { text-align:center; color:#9ca3af; padding:2rem; }
.badge-active { display:inline-block; padding:0.25rem 0.7rem; border-radius:999px; background:#d1fae5; color:#065f46; font-size:0.78rem; font-weight:600; }
.badge-completed { display:inline-block; padding:0.25rem 0.7rem; border-radius:999px; background:#e0e7ff; color:#3730a3; font-size:0.78rem; font-weight:600; }
.btn-end { background:#4a1d96; color:#fff; border:none; border-radius:8px; padding:0.35rem 0.85rem; font-size:0.78rem; font-weight:700; font-family:'Inter',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-end:hover { background:#6d28d9; }
.btn-points { background:#d97706; color:#fff; border:none; border-radius:8px; padding:0.35rem 0.85rem; font-size:0.78rem; font-weight:700; font-family:'Inter',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-points:hover { background:#b45309; }
.sl-pagination { display:flex; align-items:center; justify-content:space-between; margin-top:1rem; font-size:0.83rem; color:#6b7280; flex-wrap:wrap; gap:0.5rem; }
.sl-page-btns { display:flex; gap:0.3rem; flex-wrap:wrap; }
.sl-page-btns button { padding:0.3rem 0.7rem; border:1.5px solid #e5e7eb; border-radius:6px; background:#fff; color:#374151; font-size:0.8rem; cursor:pointer; font-family:'Inter',sans-serif; }
.sl-page-btns button.active { background:#4a1d96; color:#fff; border-color:#4a1d96; font-weight:700; }
.sl-page-btns button:hover:not(.active) { border-color:#4a1d96; color:#4a1d96; }
.sl-page-btns button:disabled { opacity:0.4; cursor:default; }

/* Points Modal */
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:9999; align-items:center; justify-content:center; font-family:'Inter',sans-serif; }
.modal-overlay.open { display:flex; }
.modal-box { background:#fff; border-radius:16px; width:100%; max-width:420px; box-shadow:0 12px 40px rgba(74,29,150,0.18); overflow:hidden; }
.modal-header { display:flex; align-items:center; justify-content:space-between; padding:1.1rem 1.4rem; border-bottom:1px solid #e5e7eb; }
.modal-title { font-family:'Poppins',sans-serif; font-weight:700; font-size:1rem; color:#1e1b4b; }
.modal-close { background:none; border:1.5px solid #e5e7eb; border-radius:6px; width:28px; height:28px; cursor:pointer; font-size:1rem; color:#6b7280; display:flex; align-items:center; justify-content:center; }
.modal-close:hover { border-color:#4a1d96; color:#4a1d96; }
.modal-body { padding:1.4rem; }
.modal-body p { font-size:0.9rem; color:#374151; line-height:1.6; margin-bottom:0.5rem; }
.modal-body .student-name { font-weight:700; color:#4a1d96; }
.modal-body .point-badge { display:inline-block; background:#fef3c7; color:#92400e; border-radius:6px; padding:0.2rem 0.6rem; font-size:0.85rem; font-weight:700; margin-left:4px; }
.modal-footer { display:flex; justify-content:flex-end; gap:0.75rem; padding:1rem 1.4rem; border-top:1px solid #e5e7eb; background:#faf8ff; }
.btn-cancel { padding:0.55rem 1.25rem; border-radius:8px; border:1.5px solid #e5e7eb; background:#fff; color:#374151; font-size:0.85rem; font-weight:600; cursor:pointer; font-family:'Inter',sans-serif; }
.btn-cancel:hover { border-color:#4a1d96; color:#4a1d96; }
.btn-confirm { padding:0.55rem 1.4rem; border-radius:8px; border:none; background:#d97706; color:#fff; font-size:0.85rem; font-weight:700; cursor:pointer; font-family:'Poppins',sans-serif; }
.btn-confirm:hover { background:#b45309; }

/* Toast */
@keyframes toastSlideIn {
    from { opacity:0; transform:translateY(20px); }
    to   { opacity:1; transform:translateY(0); }
}
</style>

<div class="page-wrapper">
    <h1 class="page-title">Current Sit-in</h1>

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
        <table class="sitin-table" id="sitinTable">
            <thead>
                <tr>
                    <th>ID Number</th>
                    <th>Name</th>
                    <th>Purpose</th>
                    <th>Lab</th>
                    <th>Session</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php if (empty($sessions)): ?>
                    <tr><td colspan="7" class="no-data">No data available</td></tr>
                <?php else: ?>
                    <?php foreach ($sessions as $s):
                        $name = trim($s['first_name'] . ' ' . $s['middle_name'] . ' ' . $s['last_name']);
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($s['student_id']) ?></td>
                        <td><?= htmlspecialchars($name) ?></td>
                        <td><?= htmlspecialchars($s['purpose'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($s['lab_name']) ?></td>
                        <td><?= htmlspecialchars($s['remaining_hours']) ?></td>
                        <td>
                            <?php if ($s['status'] === 'active'): ?>
                                <span class="badge-active">Active</span>
                            <?php else: ?>
                                <span class="badge-completed">Completed</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($s['status'] === 'active'): ?>
                                <form method="POST" onsubmit="return confirm('End this sit-in session?');" style="margin:0;">
                                    <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
                                    <input type="hidden" name="end_sitin" value="1">
                                    <button type="submit" class="btn-end">End</button>
                                </form>
                            <?php else: ?>
                                <button class="btn-points"
                                    onclick="openPointsModal(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($name)) ?>')">
                                    Add Points
                                </button>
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

<!-- Add Points Modal -->
<div class="modal-overlay" id="pointsModal">
    <div class="modal-box">
        <div class="modal-header">
            <span class="modal-title">Award Points</span>
            <button class="modal-close" onclick="closePointsModal()">×</button>
        </div>
        <div class="modal-body">
            <p>You are about to award <span class="point-badge">+1 point</span> to:</p>
            <p class="student-name" id="modalStudentName"></p>
            <p style="margin-top:0.75rem; color:#6b7280; font-size:0.83rem;">This rewards the student for completing their sit-in session. Points contribute to the leaderboard ranking.</p>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closePointsModal()">Cancel</button>
            <form method="POST" style="margin:0;" id="pointsForm">
                <input type="hidden" name="session_id" id="modalSessionId">
                <input type="hidden" name="add_points" value="1">
                <button type="submit" class="btn-confirm">Award Point</button>
            </form>
        </div>
    </div>
</div>

<!-- Points Success Toast (outside modal, fixed to viewport) -->
<?php if (isset($_GET['points_success'])): ?>
<div id="pointsToast" style="
    position:fixed; bottom:2rem; right:2rem; z-index:99999;
    background:#065f46; color:#fff;
    padding:1rem 1.5rem;
    border-radius:12px;
    box-shadow:0 8px 32px rgba(6,95,70,0.25);
    display:flex; align-items:center; gap:0.75rem;
    font-family:'Inter',sans-serif; font-size:0.92rem; font-weight:600;
    animation: toastSlideIn 0.3s ease;
    max-width:320px;
">
    <span style="font-size:1.3rem;">✅</span>
    <span>Points awarded successfully!</span>
    <button onclick="document.getElementById('pointsToast').remove()" style="
        margin-left:auto; background:rgba(255,255,255,0.2);
        border:none; border-radius:6px; color:#fff;
        width:24px; height:24px; cursor:pointer; font-size:1rem;
        display:flex; align-items:center; justify-content:center;
    ">×</button>
</div>
<script>
    setTimeout(() => { const t = document.getElementById('pointsToast'); if (t) t.remove(); }, 4000);
</script>
<?php endif; ?>

<script>
function openPointsModal(sessionId, studentName) {
    document.getElementById('modalSessionId').value = sessionId;
    document.getElementById('modalStudentName').textContent = studentName;
    document.getElementById('pointsModal').classList.add('open');
}
function closePointsModal() {
    document.getElementById('pointsModal').classList.remove('open');
}
document.getElementById('pointsModal').addEventListener('click', function(e) {
    if (e.target === this) closePointsModal();
});

let currentPage = 1, entriesPerPage = 10, masterRows = [];

function init() {
    const tbody = document.getElementById('tableBody');
    masterRows = Array.from(tbody.querySelectorAll('tr')).filter(r => !r.querySelector('.no-data'));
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
    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';
    if (total === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="no-data">No matching records found</td></tr>';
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
document.addEventListener('DOMContentLoaded', init);
</script>

<?php require_once '../../includes/footer.php'; ?>