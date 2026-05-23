<?php
$pageTitle = 'Feedback Reports';
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

$conn = getConnection();

$result = $conn->query("
    SELECT
        f.id,
        f.student_id,
        u.first_name,
        u.middle_name,
        u.last_name,
        s.lab_name,
        s.station_number,
        f.rating,
        f.comments,
        f.submitted_at
    FROM feedback f
    JOIN users u ON f.student_id = u.id_number
    JOIN sit_in_sessions s ON f.session_id = s.id
    ORDER BY f.submitted_at DESC
");

$feedbacks = [];
while ($row = $result->fetch_assoc()) {
    $feedbacks[] = $row;
}

// Summary stats
$total = count($feedbacks);
$rated = array_filter($feedbacks, fn($f) => !empty($f['rating']));
$avg_rating = count($rated) > 0 ? round(array_sum(array_column(array_values($rated), 'rating')) / count($rated), 1) : null;
$dist = [1=>0, 2=>0, 3=>0, 4=>0, 5=>0];
foreach ($rated as $f) $dist[$f['rating']]++;

require_once '../../includes/header.php';
require_once '../../includes/admin_navbar.php';
?>

<style>
.page-wrapper { padding: 2rem; font-family: 'Inter', sans-serif; }
.page-title { font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#1e1b4b; margin:0 0 1.5rem; }

/* Summary cards */
.summary-row { display:flex; gap:1rem; margin-bottom:1.5rem; flex-wrap:wrap; }
.sum-card { background:#fff; border-radius:12px; box-shadow:0 2px 10px rgba(74,29,150,0.08); padding:1.1rem 1.4rem; flex:1; min-width:160px; }
.sum-label { font-size:0.72rem; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:0.4rem; }
.sum-value { font-family:'Poppins',sans-serif; font-size:1.7rem; font-weight:800; color:#1e1b4b; line-height:1; }
.sum-stars { font-size:1.1rem; color:#f59e0b; margin-top:0.3rem; }

/* Rating distribution */
.dist-card { background:#fff; border-radius:12px; box-shadow:0 2px 10px rgba(74,29,150,0.08); padding:1.1rem 1.4rem; margin-bottom:1.5rem; }
.dist-title { font-family:'Poppins',sans-serif; font-size:0.9rem; font-weight:700; color:#1e1b4b; margin-bottom:0.85rem; }
.dist-row { display:flex; align-items:center; gap:0.6rem; margin-bottom:0.4rem; font-size:0.82rem; }
.dist-star { color:#f59e0b; width:1.5rem; text-align:right; font-weight:700; flex-shrink:0; }
.dist-bar-wrap { flex:1; background:#f3f4f6; border-radius:999px; height:8px; overflow:hidden; }
.dist-bar { height:100%; background:linear-gradient(90deg,#7c3aed,#a78bfa); border-radius:999px; transition:width 0.4s ease; }
.dist-count { color:#6b7280; width:2rem; text-align:right; flex-shrink:0; }

/* Table controls */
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

.student-name { font-weight:700; color:#1e1b4b; font-size:0.87rem; }
.student-id   { font-size:0.75rem; color:#9ca3af; }

.stars-display { color:#f59e0b; font-size:0.95rem; letter-spacing:0.05em; white-space:nowrap; }
.stars-none { color:#d1d5db; font-size:0.78rem; }

.comment-cell { max-width:280px; font-size:0.83rem; color:#374151; font-style:italic; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

.sl-pagination { display:flex; align-items:center; justify-content:space-between; margin-top:1rem; font-size:0.83rem; color:#6b7280; flex-wrap:wrap; gap:0.5rem; }
.sl-page-btns { display:flex; gap:0.3rem; flex-wrap:wrap; }
.sl-page-btns button { padding:0.3rem 0.7rem; border:1.5px solid #e5e7eb; border-radius:6px; background:#fff; color:#374151; font-size:0.8rem; cursor:pointer; font-family:'Inter',sans-serif; }
.sl-page-btns button.active { background:#4a1d96; color:#fff; border-color:#4a1d96; font-weight:700; }
.sl-page-btns button:hover:not(.active) { border-color:#4a1d96; color:#4a1d96; }
.sl-page-btns button:disabled { opacity:0.4; cursor:default; }

/* View modal */
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:9999; align-items:center; justify-content:center; font-family:'Inter',sans-serif; }
.modal-overlay.open { display:flex; }
.modal-box { background:#fff; border-radius:16px; width:100%; max-width:480px; box-shadow:0 12px 40px rgba(74,29,150,0.18); overflow:hidden; }
.modal-header { display:flex; align-items:center; justify-content:space-between; padding:1.1rem 1.4rem; border-bottom:1px solid #e5e7eb; }
.modal-title { font-family:'Poppins',sans-serif; font-weight:700; font-size:1rem; color:#1e1b4b; }
.modal-close { background:none; border:1.5px solid #e5e7eb; border-radius:6px; width:28px; height:28px; cursor:pointer; font-size:1rem; color:#6b7280; display:flex; align-items:center; justify-content:center; }
.modal-close:hover { border-color:#4a1d96; color:#4a1d96; }
.modal-body { padding:1.4rem; }
.detail-row { display:flex; gap:0.5rem; margin-bottom:0.7rem; font-size:0.87rem; }
.detail-key { font-weight:700; color:#6b7280; min-width:90px; flex-shrink:0; }
.detail-val { color:#1e1b4b; }
.detail-comment { margin-top:0.75rem; background:#faf8ff; border-left:3px solid #7c3aed; border-radius:0 8px 8px 0; padding:0.75rem 1rem; font-style:italic; font-size:0.88rem; color:#374151; line-height:1.6; }
.modal-footer { padding:1rem 1.4rem; border-top:1px solid #e5e7eb; background:#faf8ff; display:flex; justify-content:flex-end; }
.btn-close-modal { padding:0.55rem 1.4rem; border-radius:8px; border:1.5px solid #e5e7eb; background:#fff; color:#374151; font-size:0.85rem; font-weight:600; cursor:pointer; font-family:'Inter',sans-serif; }
.btn-close-modal:hover { border-color:#4a1d96; color:#4a1d96; }

.btn-view { background:#4a1d96; color:#fff; border:none; border-radius:7px; padding:0.32rem 0.85rem; font-size:0.78rem; font-weight:700; font-family:'Inter',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-view:hover { background:#6d28d9; }
</style>

<div class="page-wrapper">
    <h1 class="page-title">Feedback Reports</h1>

    <!-- Summary Cards -->
    <div class="summary-row">
        <div class="sum-card">
            <div class="sum-label">Total Feedback</div>
            <div class="sum-value"><?= $total ?></div>
        </div>
        <div class="sum-card">
            <div class="sum-label">With Ratings</div>
            <div class="sum-value"><?= count($rated) ?></div>
        </div>
        <div class="sum-card">
            <div class="sum-label">Average Rating</div>
            <div class="sum-value"><?= $avg_rating !== null ? $avg_rating : '—' ?></div>
            <?php if ($avg_rating !== null): ?>
                <div class="sum-stars">
                    <?php
                        $full  = floor($avg_rating);
                        $empty = 5 - $full;
                        echo str_repeat('★', $full) . str_repeat('☆', $empty);
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Rating Distribution -->
    <?php if (count($rated) > 0): ?>
    <div class="dist-card">
        <div class="dist-title">Rating Distribution</div>
        <?php for ($s = 5; $s >= 1; $s--): ?>
        <div class="dist-row">
            <span class="dist-star"><?= $s ?>★</span>
            <div class="dist-bar-wrap">
                <div class="dist-bar" style="width:<?= count($rated) > 0 ? round(($dist[$s] / count($rated)) * 100) : 0 ?>%"></div>
            </div>
            <span class="dist-count"><?= $dist[$s] ?></span>
        </div>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <!-- Table -->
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
        <table id="feedbackTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student</th>
                    <th>Lab / Station</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php if (empty($feedbacks)): ?>
                    <tr><td colspan="7" class="no-data">No feedback submitted yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($feedbacks as $i => $f):
                        $name = trim($f['first_name'] . ' ' . $f['middle_name'] . ' ' . $f['last_name']);
                        $stars_full  = !empty($f['rating']) ? str_repeat('★', $f['rating']) . str_repeat('☆', 5 - $f['rating']) : '';
                    ?>
                    <tr data-index="<?= $i ?>">
                        <td class="row-num"><?= $i + 1 ?></td>
                        <td>
                            <div class="student-name"><?= htmlspecialchars($name) ?></div>
                            <div class="student-id"><?= htmlspecialchars($f['student_id']) ?></div>
                        </td>
                        <td><?= htmlspecialchars($f['lab_name']) ?> / <?= htmlspecialchars($f['station_number']) ?></td>
                        <td>
                            <?php if ($stars_full): ?>
                                <span class="stars-display"><?= $stars_full ?></span>
                            <?php else: ?>
                                <span class="stars-none">No rating</span>
                            <?php endif; ?>
                        </td>
                        <td class="comment-cell" title="<?= htmlspecialchars($f['comments']) ?>">
                            <?= htmlspecialchars($f['comments']) ?>
                        </td>
                        <td><?= date('M d, Y g:i A', strtotime($f['submitted_at'])) ?></td>
                        <td>
                            <button class="btn-view" onclick="viewFeedback(
                                '<?= htmlspecialchars(addslashes($name)) ?>',
                                '<?= htmlspecialchars(addslashes($f['student_id'])) ?>',
                                '<?= htmlspecialchars(addslashes($f['lab_name'])) ?>',
                                '<?= htmlspecialchars(addslashes($f['station_number'])) ?>',
                                <?= $f['rating'] ?? 'null' ?>,
                                '<?= htmlspecialchars(addslashes($f['comments'])) ?>',
                                '<?= date('M d, Y g:i A', strtotime($f['submitted_at'])) ?>'
                            )">View</button>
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

<!-- View Feedback Modal -->
<div class="modal-overlay" id="viewModal">
    <div class="modal-box">
        <div class="modal-header">
            <span class="modal-title">Feedback Detail</span>
            <button class="modal-close" onclick="closeViewModal()">×</button>
        </div>
        <div class="modal-body">
            <div class="detail-row"><span class="detail-key">Student</span><span class="detail-val" id="vName"></span></div>
            <div class="detail-row"><span class="detail-key">ID Number</span><span class="detail-val" id="vId"></span></div>
            <div class="detail-row"><span class="detail-key">Lab</span><span class="detail-val" id="vLab"></span></div>
            <div class="detail-row"><span class="detail-key">Station</span><span class="detail-val" id="vStation"></span></div>
            <div class="detail-row"><span class="detail-key">Rating</span><span class="detail-val" id="vRating"></span></div>
            <div class="detail-row"><span class="detail-key">Submitted</span><span class="detail-val" id="vDate"></span></div>
            <div class="detail-comment" id="vComment"></div>
        </div>
        <div class="modal-footer">
            <button class="btn-close-modal" onclick="closeViewModal()">Close</button>
        </div>
    </div>
</div>

<script>
const starLabels = ['', 'Terrible', 'Poor', 'Average', 'Good', 'Excellent'];

function viewFeedback(name, id, lab, station, rating, comment, date) {
    document.getElementById('vName').textContent    = name;
    document.getElementById('vId').textContent      = id;
    document.getElementById('vLab').textContent     = lab;
    document.getElementById('vStation').textContent = 'Station ' + station;
    document.getElementById('vDate').textContent    = date;
    document.getElementById('vComment').textContent = comment;

    const ratingEl = document.getElementById('vRating');
    if (rating) {
        const filled = '★'.repeat(rating) + '☆'.repeat(5 - rating);
        ratingEl.innerHTML = `<span style="color:#f59e0b;font-size:1.05rem;">${filled}</span> <span style="color:#6b7280;font-size:0.83rem;">${starLabels[rating]} (${rating}/5)</span>`;
    } else {
        ratingEl.innerHTML = '<span style="color:#9ca3af;">No rating given</span>';
    }

    document.getElementById('viewModal').classList.add('open');
}
function closeViewModal() {
    document.getElementById('viewModal').classList.remove('open');
}
document.getElementById('viewModal').addEventListener('click', function(e) {
    if (e.target === this) closeViewModal();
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
    filtered.forEach((r, i) => { const c = r.querySelector('.row-num'); if (c) c.textContent = i + 1; });
    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';
    if (total === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="no-data">No matching feedback found.</td></tr>';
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