<?php
$pageTitle = 'Reservation Logs';
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

$conn = getConnection();

// Filters
$search     = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$labFilter    = trim($_GET['lab'] ?? '');
$dateFilter   = trim($_GET['date'] ?? '');

$where  = ['1=1'];
$params = [];
$types  = '';

if ($search !== '') {
    $where[]  = "(u.first_name LIKE ? OR u.last_name LIKE ? OR r.student_id LIKE ?)";
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s]);
    $types .= 'sss';
}
if ($statusFilter !== '') {
    $where[]  = "r.status = ?";
    $params[] = $statusFilter;
    $types   .= 's';
}
if ($labFilter !== '') {
    $where[]  = "r.lab_name = ?";
    $params[] = $labFilter;
    $types   .= 's';
}
if ($dateFilter !== '') {
    $where[]  = "r.reservation_date = ?";
    $params[] = $dateFilter;
    $types   .= 's';
}

$sql = "
    SELECT
        r.id,
        r.student_id,
        u.first_name,
        u.middle_name,
        u.last_name,
        u.course,
        u.course_level,
        r.lab_name,
        r.pc_number,
        r.purpose,
        r.reservation_date,
        r.reservation_time,
        r.status,
        r.created_at
    FROM reservations r
    JOIN users u ON r.student_id = u.id_number
    WHERE " . implode(' AND ', $where) . "
    ORDER BY r.created_at DESC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}

$labs = ['524', '526', '528', '530', '542', '544'];

require_once '../../includes/header.php';
require_once '../../includes/admin_navbar.php';
?>

<style>
.page-wrapper { padding: 2rem; font-family: 'Inter', sans-serif; }
.page-title { font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#1e1b4b; margin:0 0 1.25rem; }

/* Filter bar */
.filter-bar {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
    background: #fff;
    border-radius: 12px;
    padding: 1rem 1.25rem;
    box-shadow: 0 2px 12px rgba(74,29,150,0.07);
}
.filter-input, .filter-select, .filter-date {
    padding: 0.45rem 0.85rem;
    border: 1.5px solid #e5e7eb;
    border-radius: 8px;
    font-size: 0.84rem;
    font-family: 'Inter', sans-serif;
    color: #374151;
    outline: none;
    background: #faf9fc;
    transition: border-color 0.15s;
}
.filter-input { min-width: 180px; }
.filter-select { min-width: 130px; }
.filter-date { min-width: 150px; }
.filter-input:focus, .filter-select:focus, .filter-date:focus { border-color: #6d28d9; }
.btn-search {
    padding: 0.48rem 1.1rem;
    background: #4a1d96;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 0.84rem;
    font-weight: 700;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: background 0.15s;
}
.btn-search:hover { background: #3b1679; }
.btn-clear {
    padding: 0.48rem 1rem;
    background: #fff;
    color: #6b7280;
    border: 1.5px solid #e5e7eb;
    border-radius: 8px;
    font-size: 0.84rem;
    font-weight: 600;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    text-decoration: none;
    transition: border-color 0.15s, color 0.15s;
}
.btn-clear:hover { border-color: #4a1d96; color: #4a1d96; }

/* Table controls */
.table-controls { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem; }
.entries-control { display:flex; align-items:center; gap:0.4rem; font-size:0.83rem; color:#374151; }
.entries-control select { padding:0.3rem 0.5rem; border:1.5px solid #e5e7eb; border-radius:6px; font-size:0.83rem; font-family:'Inter',sans-serif; outline:none; }
.search-control { display:flex; align-items:center; gap:0.5rem; font-size:0.85rem; color:#374151; }
.search-control input { padding:0.4rem 0.75rem; border:1.5px solid #e5e7eb; border-radius:8px; font-size:0.85rem; font-family:'Inter',sans-serif; outline:none; color:#1e1b4b; }
.search-control input:focus { border-color:#6d28d9; }

/* Table */
.sl-table-wrap { background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(74,29,150,0.08); overflow:hidden; }
table { width:100%; border-collapse:collapse; font-size:0.85rem; }
thead tr { background:#1e1b4b; }
th { padding:0.85rem 1rem; text-align:left; color:#fff; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.04em; cursor:default; white-space:nowrap; }
td { padding:0.75rem 1rem; color:#374151; border-top:1px solid #f3f4f6; vertical-align:middle; }
tr:nth-child(even) td { background:#faf8ff; }
tr:hover td { background:#f5f3ff; }
.no-data { text-align:center; color:#9ca3af; padding:2rem; }

/* Student cell */
.student-name { font-weight:700; color:#1e1b4b; font-size:0.87rem; }
.student-course { font-size:0.75rem; color:#9ca3af; margin-top:0.1rem; }

/* Badges */
.badge { display:inline-block; padding:0.25rem 0.75rem; border-radius:999px; font-size:0.75rem; font-weight:700; }
.badge-pending   { background:#fef3c7; color:#92400e; }
.badge-approved  { background:#d1fae5; color:#065f46; }
.badge-cancelled { background:#fee2e2; color:#991b1b; }
.badge-completed { background:#e0e7ff; color:#3730a3; }

/* Pagination */
.sl-pagination { display:flex; align-items:center; justify-content:space-between; margin-top:1rem; font-size:0.83rem; color:#6b7280; flex-wrap:wrap; gap:0.5rem; }
.sl-page-btns { display:flex; gap:0.3rem; flex-wrap:wrap; }
.sl-page-btns button { padding:0.3rem 0.7rem; border:1.5px solid #e5e7eb; border-radius:6px; background:#fff; color:#374151; font-size:0.8rem; cursor:pointer; font-family:'Inter',sans-serif; }
.sl-page-btns button.active { background:#4a1d96; color:#fff; border-color:#4a1d96; font-weight:700; }
.sl-page-btns button:hover:not(.active) { border-color:#4a1d96; color:#4a1d96; }
.sl-page-btns button:disabled { opacity:0.4; cursor:default; }
</style>

<div class="page-wrapper">
    <h1 class="page-title">Reservation Logs</h1>

    <!-- Filter Bar -->
    <form method="GET" action="">
        <div class="filter-bar">
            <input
                type="text"
                name="search"
                class="filter-input"
                placeholder="Search student or ID..."
                value="<?= htmlspecialchars($search) ?>">

            <select name="status" class="filter-select">
                <option value="">All Status</option>
                <?php foreach (['pending', 'approved', 'cancelled', 'completed'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>>
                    <?= ucfirst($s) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <select name="lab" class="filter-select">
                <option value="">All Labs</option>
                <?php foreach ($labs as $lab): ?>
                <option value="<?= $lab ?>" <?= $labFilter === $lab ? 'selected' : '' ?>>
                    Lab <?= $lab ?>
                </option>
                <?php endforeach; ?>
            </select>

            <input
                type="date"
                name="date"
                class="filter-date"
                value="<?= htmlspecialchars($dateFilter) ?>">

            <button type="submit" class="btn-search">Search</button>
            <a href="reservation_logs.php" class="btn-clear">Clear</a>
        </div>
    </form>

    <!-- Table Controls -->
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
        <table id="logsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student</th>
                    <th>ID No.</th>
                    <th>Lab</th>
                    <th>Station</th>
                    <th>Purpose</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php if (empty($logs)): ?>
                    <tr><td colspan="10" class="no-data">No reservation logs found.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $i => $l):
                        $name = trim($l['first_name'] . ' ' . ($l['middle_name'] ? $l['middle_name'] . ' ' : '') . $l['last_name']);
                        $course = trim(($l['course'] ?? '') . ' Y' . ($l['course_level'] ?? ''));
                    ?>
                    <tr data-index="<?= $i ?>">
                        <td class="row-num"><?= $i + 1 ?></td>
                        <td>
                            <div class="student-name"><?= htmlspecialchars($name) ?></div>
                            <div class="student-course"><?= htmlspecialchars($course) ?></div>
                        </td>
                        <td><?= htmlspecialchars($l['student_id']) ?></td>
                        <td>Lab <?= htmlspecialchars($l['lab_name']) ?></td>
                        <td><?= htmlspecialchars($l['pc_number'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($l['purpose']) ?></td>
                        <td><?= date('M d, Y', strtotime($l['reservation_date'])) ?></td>
                        <td><?= date('h:i A', strtotime($l['reservation_time'])) ?></td>
                        <td>
                            <span class="badge badge-<?= $l['status'] ?>">
                                <?= ucfirst($l['status']) ?>
                            </span>
                        </td>
                        <td><?= date('M d, Y h:i A', strtotime($l['created_at'])) ?></td>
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
    const end = start + entriesPerPage;

    // Renumber visible rows
    filtered.forEach((r, i) => {
        const cell = r.querySelector('.row-num');
        if (cell) cell.textContent = i + 1;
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