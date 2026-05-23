<?php
$pageTitle = 'Sit-in Reports';
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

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
        s.station_number,
        s.time_in,
        s.time_out,
        s.status
    FROM sit_in_sessions s
    JOIN users u ON s.student_id = u.id_number
    ORDER BY s.id ASC
");

$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}
?>
<?php require_once '../../includes/header.php'; ?>
<?php require_once '../../includes/admin_navbar.php'; ?>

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
thead tr { background:#1e1b4b; }
th { padding:0.85rem 1rem; text-align:left; color:#fff; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.04em; white-space:nowrap; cursor:default; }
td { padding:0.75rem 1rem; color:#374151; border-top:1px solid #f3f4f6; }
tr:nth-child(even) td { background:#faf8ff; }
tr:hover td { background:#f5f3ff; }
.no-data { text-align:center; color:#9ca3af; padding:2rem; }
.badge-active { display:inline-block; padding:0.25rem 0.7rem; border-radius:999px; background:#d1fae5; color:#065f46; font-size:0.78rem; font-weight:600; }
.badge-completed { display:inline-block; padding:0.25rem 0.7rem; border-radius:999px; background:#e0e7ff; color:#3730a3; font-size:0.78rem; font-weight:600; }
.sl-pagination { display:flex; align-items:center; justify-content:space-between; margin-top:1rem; font-size:0.83rem; color:#6b7280; flex-wrap:wrap; gap:0.5rem; }
.sl-page-btns { display:flex; gap:0.3rem; flex-wrap:wrap; }
.sl-page-btns button { padding:0.3rem 0.7rem; border:1.5px solid #e5e7eb; border-radius:6px; background:#fff; color:#374151; font-size:0.8rem; cursor:pointer; font-family:'Inter',sans-serif; }
.sl-page-btns button.active { background:#4a1d96; color:#fff; border-color:#4a1d96; font-weight:700; }
.sl-page-btns button:hover:not(.active) { border-color:#4a1d96; color:#4a1d96; }
.sl-page-btns button:disabled { opacity:0.4; cursor:default; }
</style>

<div class="page-wrapper">
    <h1 class="page-title">Sit-in Reports</h1>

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
        <table id="reportsTable">
            <thead>
                <tr>
                    <th>Sit ID</th>
                    <th>ID Number</th>
                    <th>Name</th>
                    <th>Purpose</th>
                    <th>Lab</th>
                    <th>Station</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php if (empty($logs)): ?>
                    <tr><td colspan="9" class="no-data">No records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= htmlspecialchars($l['id']) ?></td>
                        <td><?= htmlspecialchars($l['student_id']) ?></td>
                        <td><?= htmlspecialchars(trim($l['first_name'] . ' ' . $l['middle_name'] . ' ' . $l['last_name'])) ?></td>
                        <td><?= htmlspecialchars($l['purpose'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($l['lab_name']) ?></td>
                        <td><?= htmlspecialchars($l['station_number']) ?></td>
                        <td><?= htmlspecialchars($l['time_in'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($l['time_out'] ?? '—') ?></td>
                        <td>
                            <?php if ($l['status'] === 'active'): ?>
                                <span class="badge-active">Active</span>
                            <?php else: ?>
                                <span class="badge-completed">Completed</span>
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

<script>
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
    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';
    if (total === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="no-data">No matching records found.</td></tr>';
    } else {
        filtered.slice(start, start + entriesPerPage).forEach(r => tbody.appendChild(r));
    }
    const showing = total === 0 ? 0 : start + 1;
    document.getElementById('tableInfo').textContent =
        `Showing ${showing} to ${Math.min(start + entriesPerPage, total)} of ${total} entr${total === 1 ? 'y' : 'ies'}`;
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