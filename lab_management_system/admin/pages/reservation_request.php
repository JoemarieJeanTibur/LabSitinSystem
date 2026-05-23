<?php
$pageTitle = 'Reservation Request';
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

$conn = getConnection();

// Handle approve
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'], $_POST['reservation_id'])) {
    $rid = intval($_POST['reservation_id']);

    $r_stmt = $conn->prepare("SELECT student_id, lab_name, reservation_date, reservation_time FROM reservations WHERE id = ?");
    $r_stmt->bind_param("i", $rid);
    $r_stmt->execute();
    $res = $r_stmt->get_result()->fetch_assoc();

    $stmt = $conn->prepare("UPDATE reservations SET status = 'approved' WHERE id = ?");
    $stmt->bind_param("i", $rid);
    $stmt->execute();

    if ($res) {
        $date_fmt = date("F j, Y", strtotime($res['reservation_date']));
        $time_fmt = date("g:i A", strtotime($res['reservation_time']));
        $notif_title   = "✅ Reservation Approved";
        $notif_content = "Your reservation for {$res['lab_name']} on {$date_fmt} at {$time_fmt} has been approved. Please arrive on time.";
        $admin_id      = $_SESSION['user_id'];
        $n_stmt = $conn->prepare("INSERT INTO announcements (title, content, created_by) VALUES (?, ?, ?)");
        $n_stmt->bind_param("sss", $notif_title, $notif_content, $admin_id);
        $n_stmt->execute();
    }

    header("Location: reservation_request.php?approved=1");
    exit;
}

// Handle reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject'], $_POST['reservation_id'])) {
    $rid = intval($_POST['reservation_id']);
    $stmt = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
    $stmt->bind_param("i", $rid);
    $stmt->execute();
    header("Location: reservation_request.php");
    exit;
}

$result = $conn->query("
    SELECT
        r.id,
        r.student_id,
        u.first_name,
        u.middle_name,
        u.last_name,
        r.lab_name,
        r.pc_number,
        r.purpose,
        r.reservation_date,
        r.reservation_time,
        r.status,
        r.created_at
    FROM reservations r
    JOIN users u ON r.student_id = u.id_number
    ORDER BY r.created_at DESC
");

$reservations = [];
while ($row = $result->fetch_assoc()) {
    $reservations[] = $row;
}

require_once '../../includes/header.php';
require_once '../../includes/admin_navbar.php';
?>

<style>
.page-wrapper { padding: 2rem; font-family: 'Inter', sans-serif; }
.page-title { font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#1e1b4b; margin:0 0 1.25rem; }

.filter-bar { display:flex; align-items:center; gap:0.5rem; margin-bottom:1.25rem; flex-wrap:wrap; }
.filter-btn { padding:0.4rem 1.1rem; border-radius:8px; border:1.5px solid #e5e7eb; background:#fff; color:#374151; font-size:0.83rem; font-weight:600; font-family:'Inter',sans-serif; cursor:pointer; transition:all 0.15s; }
.filter-btn:hover { border-color:#4a1d96; color:#4a1d96; }
.filter-btn.f-all.active      { background:#4a1d96; color:#fff; border-color:#4a1d96; }
.filter-btn.f-pending.active  { background:#d97706; color:#fff; border-color:#d97706; }
.filter-btn.f-approved.active { background:#059669; color:#fff; border-color:#059669; }
.filter-btn.f-cancelled.active{ background:#dc2626; color:#fff; border-color:#dc2626; }
.filter-btn.f-completed.active{ background:#3730a3; color:#fff; border-color:#3730a3; }

.table-controls { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem; }
.entries-control { display:flex; align-items:center; gap:0.4rem; font-size:0.83rem; color:#374151; }
.entries-control select { padding:0.3rem 0.5rem; border:1.5px solid #e5e7eb; border-radius:6px; font-size:0.83rem; font-family:'Inter',sans-serif; outline:none; }
.search-control { display:flex; align-items:center; gap:0.5rem; font-size:0.85rem; color:#374151; }
.search-control input { padding:0.4rem 0.75rem; border:1.5px solid #e5e7eb; border-radius:8px; font-size:0.85rem; font-family:'Inter',sans-serif; outline:none; color:#1e1b4b; }
.search-control input:focus { border-color:#6d28d9; }

.sl-table-wrap { background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(74,29,150,0.08); overflow:hidden; }
table { width:100%; border-collapse:collapse; font-size:0.85rem; }
thead tr { background:#1e1b4b; }
th { padding:0.85rem 1rem; text-align:left; color:#fff; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.04em; cursor:default; white-space:nowrap; }
td { padding:0.75rem 1rem; color:#374151; border-top:1px solid #f3f4f6; }
tr:nth-child(even) td { background:#faf8ff; }
tr:hover td { background:#f5f3ff; }
.no-data { text-align:center; color:#9ca3af; padding:2rem; }

.badge { display:inline-block; padding:0.25rem 0.7rem; border-radius:999px; font-size:0.78rem; font-weight:600; }
.badge-pending   { background:#fef3c7; color:#92400e; }
.badge-approved  { background:#d1fae5; color:#065f46; }
.badge-cancelled { background:#fee2e2; color:#991b1b; }
.badge-completed { background:#e0e7ff; color:#3730a3; }

.btn-approve { background:#059669; color:#fff; border:none; border-radius:7px; padding:0.32rem 0.85rem; font-size:0.78rem; font-weight:700; font-family:'Inter',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-approve:hover { background:#047857; }
.btn-reject { background:#dc2626; color:#fff; border:none; border-radius:7px; padding:0.32rem 0.85rem; font-size:0.78rem; font-weight:700; font-family:'Inter',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-reject:hover { background:#b91c1c; }

.sl-pagination { display:flex; align-items:center; justify-content:space-between; margin-top:1rem; font-size:0.83rem; color:#6b7280; flex-wrap:wrap; gap:0.5rem; }
.sl-page-btns { display:flex; gap:0.3rem; flex-wrap:wrap; }
.sl-page-btns button { padding:0.3rem 0.7rem; border:1.5px solid #e5e7eb; border-radius:6px; background:#fff; color:#374151; font-size:0.8rem; cursor:pointer; font-family:'Inter',sans-serif; }
.sl-page-btns button.active { background:#4a1d96; color:#fff; border-color:#4a1d96; font-weight:700; }
.sl-page-btns button:hover:not(.active) { border-color:#4a1d96; color:#4a1d96; }
.sl-page-btns button:disabled { opacity:0.4; cursor:default; }

/* Toast */
@keyframes toastSlideIn {
    from { opacity:0; transform:translateY(20px); }
    to   { opacity:1; transform:translateY(0); }
}
</style>

<div class="page-wrapper">
    <h1 class="page-title">Reservation Request</h1>

    <div class="filter-bar">
        <button class="filter-btn f-all active" onclick="setFilter('all', this)">All</button>
        <button class="filter-btn f-pending" onclick="setFilter('pending', this)">Pending</button>
        <button class="filter-btn f-approved" onclick="setFilter('approved', this)">Approved</button>
        <button class="filter-btn f-cancelled" onclick="setFilter('cancelled', this)">Cancelled</button>
        <button class="filter-btn f-completed" onclick="setFilter('completed', this)">Completed</button>
    </div>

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
        <table id="resTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Lab</th>
                    <th>Station</th>
                    <th>Purpose</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php if (empty($reservations)): ?>
                    <tr><td colspan="10" class="no-data">No reservations found.</td></tr>
                <?php else: ?>
                    <?php foreach ($reservations as $i => $r):
                        $name = trim($r['first_name'] . ' ' . $r['middle_name'] . ' ' . $r['last_name']);
                    ?>
                    <tr data-status="<?= $r['status'] ?>" data-index="<?= $i ?>">
                        <td class="row-num"><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($r['student_id']) ?></td>
                        <td><?= htmlspecialchars($name) ?></td>
                        <td><?= htmlspecialchars($r['lab_name']) ?></td>
                        <td><?= htmlspecialchars($r['pc_number'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($r['purpose']) ?></td>
                        <td><?= htmlspecialchars($r['reservation_date']) ?></td>
                        <td><?= htmlspecialchars($r['reservation_time']) ?></td>
                        <td>
                            <span class="badge badge-<?= $r['status'] ?>">
                                <?= ucfirst($r['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($r['status'] === 'pending'): ?>
                                <div style="display:flex; gap:0.4rem;">
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="reservation_id" value="<?= $r['id'] ?>">
                                        <input type="hidden" name="approve" value="1">
                                        <button type="submit" class="btn-approve">Approve</button>
                                    </form>
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="reservation_id" value="<?= $r['id'] ?>">
                                        <input type="hidden" name="reject" value="1">
                                        <button type="submit" class="btn-reject" onclick="return confirm('Reject this reservation?')">Reject</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span style="font-size:0.78rem; color:#9ca3af;">—</span>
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

<!-- Reservation Approved Toast (fixed to viewport, outside all containers) -->
<?php if (isset($_GET['approved'])): ?>
<div id="approvedToast" style="
    position:fixed; bottom:2rem; right:2rem; z-index:99999;
    background:#065f46; color:#fff;
    padding:1rem 1.5rem;
    border-radius:12px;
    box-shadow:0 8px 32px rgba(6,95,70,0.25);
    display:flex; align-items:center; gap:0.75rem;
    font-family:'Inter',sans-serif; font-size:0.92rem; font-weight:600;
    animation: toastSlideIn 0.3s ease;
    max-width:340px;
">
    <span style="font-size:1.3rem;">✅</span>
    <span>Reservation approved! Student has been notified.</span>
    <button onclick="document.getElementById('approvedToast').remove()" style="
        margin-left:auto; background:rgba(255,255,255,0.2);
        border:none; border-radius:6px; color:#fff;
        width:24px; height:24px; cursor:pointer; font-size:1rem;
        display:flex; align-items:center; justify-content:center;
    ">×</button>
</div>
<script>
    setTimeout(() => { const t = document.getElementById('approvedToast'); if (t) t.remove(); }, 4000);
</script>
<?php endif; ?>

<script>
let currentPage = 1, entriesPerPage = 10, masterRows = [], currentFilter = 'all';

function init() {
    masterRows = Array.from(document.getElementById('tableBody').querySelectorAll('tr')).filter(r => !r.querySelector('.no-data'));
    render();
}

function setFilter(filter, btn) {
    currentFilter = filter;
    currentPage = 1;
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    render();
}

function filterTable() { currentPage = 1; render(); }
function changeEntries(val) { entriesPerPage = parseInt(val); currentPage = 1; render(); }

function render() {
    const search = document.getElementById('tableSearch').value.toLowerCase().trim();
    let filtered = masterRows.filter(r => {
        const matchStatus = currentFilter === 'all' || r.dataset.status === currentFilter;
        const matchSearch = r.innerText.toLowerCase().includes(search);
        return matchStatus && matchSearch;
    });

    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / entriesPerPage));
    if (currentPage > totalPages) currentPage = totalPages;
    const start = (currentPage - 1) * entriesPerPage;
    const end = start + entriesPerPage;

    filtered.forEach((r, i) => {
        const numCell = r.querySelector('.row-num');
        if (numCell) numCell.textContent = i + 1;
    });

    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';
    if (total === 0) {
        tbody.innerHTML = '<tr><td colspan="10" class="no-data">No matching records found.</td></tr>';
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