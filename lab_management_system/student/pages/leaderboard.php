<?php
$pageTitle = 'Leaderboard';
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    redirect(APP_URL . '/login.php');
}

$studentId = $_SESSION['user_id'];
$conn = getConnection();

$result = $conn->query("
    SELECT
        u.id_number,
        u.first_name,
        u.middle_name,
        u.last_name,
        u.course,
        u.course_level,
        u.total_points,
        COALESCE(SUM(
            CASE WHEN s.status = 'completed' AND s.time_out IS NOT NULL
            THEN TIMESTAMPDIFF(SECOND, s.time_in, s.time_out) / 3600
            ELSE 0 END
        ), 0) AS total_hours,
        COALESCE(COUNT(DISTINCT CASE WHEN r.status = 'completed' THEN r.id END), 0) AS tasks_completed
    FROM users u
    LEFT JOIN sit_in_sessions s ON u.id_number = s.student_id
    LEFT JOIN reservations r ON u.id_number = r.student_id
    WHERE u.role = 'student'
    GROUP BY u.id_number
    HAVING (total_points > 0 OR total_hours > 0 OR tasks_completed > 0)
    ORDER BY u.id_number
");

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}

$max_points = max(1, max(array_column($students, 'total_points') ?: [1]));
$max_hours  = max(1, max(array_column($students, 'total_hours')  ?: [1]));
$max_tasks  = max(1, max(array_column($students, 'tasks_completed') ?: [1]));

foreach ($students as &$s) {
    $s['score'] = round(
        (($s['total_points'] / $max_points) * 60) +
        (($s['total_hours']  / $max_hours)  * 20) +
        (($s['tasks_completed'] / $max_tasks) * 20),
        2
    );
}
unset($s);

usort($students, fn($a, $b) => $b['score'] <=> $a['score']);

$myRank = 0;
$myData = null;
foreach ($students as $i => $s) {
    if ($s['id_number'] === $studentId) {
        $myRank = $i + 1;
        $myData = $s;
        break;
    }
}

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<style>
.page-outer { padding: 2rem; font-family: 'Inter', sans-serif; max-width: 1100px; margin: 0 auto; }
.page-title { font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#1e1b4b; margin:0 0 0.25rem; }
.page-desc  { font-size:0.84rem; color:#9ca3af; margin:0 0 1.25rem; }

.my-rank-banner {
    display:flex; align-items:center; justify-content:space-between;
    background:linear-gradient(135deg,#1e0b4a 0%,#3b1e78 100%);
    border-radius:14px; padding:1.1rem 1.5rem; margin-bottom:1.75rem;
    color:#fff; flex-wrap:wrap; gap:0.75rem;
}
.my-rank-left   { display:flex; align-items:center; gap:1rem; }
.my-rank-avatar { width:44px; height:44px; border-radius:50%; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-weight:800; font-size:1.1rem; }
.my-rank-label  { font-size:0.75rem; color:rgba(255,255,255,0.6); text-transform:uppercase; letter-spacing:0.05em; }
.my-rank-name   { font-family:'Poppins',sans-serif; font-weight:700; font-size:0.95rem; }
.my-rank-right  { text-align:right; }
.my-rank-num    { font-family:'Poppins',sans-serif; font-size:2rem; font-weight:800; color:#a78bfa; line-height:1; }
.my-rank-of     { font-size:0.75rem; color:rgba(255,255,255,0.5); }

.legend-wrap { display:flex; gap:1.5rem; flex-wrap:wrap; margin-bottom:1.5rem; }
.legend-item { display:flex; align-items:center; gap:0.45rem; font-size:0.78rem; color:#6b7280; }
.legend-dot  { width:10px; height:10px; border-radius:50%; }

.podium-wrap { display:flex; align-items:flex-end; justify-content:center; gap:1rem; margin-bottom:2rem; }
.podium-card {
    display:flex; flex-direction:column; align-items:center;
    background:#fff; border-radius:16px; padding:1.5rem 1rem 1rem;
    box-shadow:0 4px 20px rgba(74,29,150,0.1);
    width:200px; position:relative; border:2px solid transparent;
    transition:transform 0.2s;
}
.podium-card:hover { transform:translateY(-4px); }
.podium-card.rank-1 { border-color:#f59e0b; order:2; padding-top:2rem; }
.podium-card.rank-2 { border-color:#9ca3af; order:1; }
.podium-card.rank-3 { border-color:#b45309; order:3; }
.podium-card.is-me  { box-shadow:0 0 0 3px #7c3aed, 0 4px 20px rgba(74,29,150,0.2); }

.podium-crown  { font-size:1.8rem; margin-bottom:0.5rem; }
.podium-avatar {
    width:60px; height:60px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#fff;
    margin-bottom:0.75rem;
}
.rank-1 .podium-avatar { background:linear-gradient(135deg,#f59e0b,#d97706); }
.rank-2 .podium-avatar { background:linear-gradient(135deg,#6b7280,#9ca3af); }
.rank-3 .podium-avatar { background:linear-gradient(135deg,#b45309,#d97706); }

.podium-name   { font-family:'Poppins',sans-serif; font-size:0.9rem; font-weight:700; color:#1e1b4b; text-align:center; margin-bottom:0.2rem; }
.podium-course { font-size:0.73rem; color:#9ca3af; margin-bottom:0.75rem; }
.podium-score  { font-family:'Poppins',sans-serif; font-size:1.3rem; font-weight:800; margin-bottom:0.2rem; }
.rank-1 .podium-score { color:#f59e0b; }
.rank-2 .podium-score { color:#6b7280; }
.rank-3 .podium-score { color:#b45309; }
.podium-score-label { font-size:0.7rem; color:#9ca3af; text-transform:uppercase; letter-spacing:0.05em; }

.podium-rank-badge {
    position:absolute; top:-14px; left:50%; transform:translateX(-50%);
    width:28px; height:28px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    font-family:'Poppins',sans-serif; font-size:0.8rem; font-weight:800; color:#fff;
}
.rank-1 .podium-rank-badge { background:#f59e0b; }
.rank-2 .podium-rank-badge { background:#6b7280; }
.rank-3 .podium-rank-badge { background:#b45309; }

.podium-breakdown { display:flex; gap:0.4rem; margin-top:0.75rem; flex-wrap:wrap; justify-content:center; }
.breakdown-pill { font-size:0.65rem; font-weight:600; padding:0.15rem 0.5rem; border-radius:999px; background:#f3f0f9; color:#4a1d96; }
.me-tag { font-size:0.65rem; font-weight:700; background:#7c3aed; color:#fff; padding:0.15rem 0.55rem; border-radius:999px; margin-top:0.4rem; }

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
tr.highlight-me td { background:#faf5ff !important; border-left:3px solid #7c3aed; }
.no-data { text-align:center; color:#9ca3af; padding:2rem; }

.rank-cell   { font-family:'Poppins',sans-serif; font-weight:800; font-size:1rem; text-align:center; }
.rank-gold   { color:#f59e0b; }
.rank-silver { color:#6b7280; }
.rank-bronze { color:#b45309; }
.rank-other  { color:#9ca3af; }

.student-name   { font-weight:700; color:#1e1b4b; }
.student-course { font-size:0.75rem; color:#9ca3af; }

.score-bar-wrap { display:flex; align-items:center; gap:0.6rem; }
.score-bar-bg   { flex:1; height:6px; background:#f3f0f9; border-radius:999px; overflow:hidden; }
.score-bar-fill { height:100%; background:linear-gradient(90deg,#4a1d96,#7c3aed); border-radius:999px; }
.score-val      { font-family:'Poppins',sans-serif; font-size:0.82rem; font-weight:700; color:#4a1d96; min-width:36px; text-align:right; }

.sl-pagination { display:flex; align-items:center; justify-content:space-between; margin-top:1rem; font-size:0.83rem; color:#6b7280; flex-wrap:wrap; gap:0.5rem; }
.sl-page-btns  { display:flex; gap:0.3rem; }
.sl-page-btns button { padding:0.3rem 0.7rem; border:1.5px solid #e5e7eb; border-radius:6px; background:#fff; color:#374151; font-size:0.8rem; cursor:pointer; font-family:'Inter',sans-serif; }
.sl-page-btns button.active { background:#4a1d96; color:#fff; border-color:#4a1d96; font-weight:700; }
.sl-page-btns button:hover:not(.active) { border-color:#4a1d96; color:#4a1d96; }
.sl-page-btns button:disabled { opacity:0.4; cursor:default; }
</style>

<div class="page-outer">
    <h1 class="page-title">Leaderboard</h1>
    <p class="page-desc">Rankings based on points (60%), total hours (20%), and tasks completed (20%).</p>

    <!-- My Rank Banner -->
    <div class="my-rank-banner">
        <div class="my-rank-left">
            <div class="my-rank-avatar"><?= $myData ? strtoupper(substr($myData['first_name'],0,1)) : strtoupper(substr($studentId,0,1)) ?></div>
            <div>
                <div class="my-rank-label">Your Ranking</div>
                <div class="my-rank-name"><?= $myData ? htmlspecialchars($myData['first_name'] . ' ' . $myData['last_name']) : 'You' ?></div>
            </div>
        </div>
        <div class="my-rank-right">
            <div class="my-rank-num"><?= $myRank > 0 ? '#' . $myRank : '—' ?></div>
            <div class="my-rank-of">of <?= count($students) ?> students</div>
        </div>
    </div>

    <div class="legend-wrap">
        <div class="legend-item"><div class="legend-dot" style="background:#7c3aed"></div> Points — 60%</div>
        <div class="legend-item"><div class="legend-dot" style="background:#0ea5e9"></div> Total Hours — 20%</div>
        <div class="legend-item"><div class="legend-dot" style="background:#10b981"></div> Tasks Completed — 20%</div>
    </div>

    <?php if (count($students) >= 1): ?>
    <div class="podium-wrap">
        <?php
        $medals    = ['🥇','🥈','🥉'];
        $rankClass = ['rank-1','rank-2','rank-3'];
        $podiumOrder = count($students) >= 3 ? [1,0,2] : range(0, count($students)-1);
        for ($pi = 0; $pi < min(3, count($students)); $pi++):
            $idx     = (count($students) >= 3) ? $podiumOrder[$pi] : $pi;
            $s       = $students[$idx];
            $initial = strtoupper(substr($s['first_name'], 0, 1));
            $rank    = $idx + 1;
            $isMe    = $s['id_number'] === $studentId;
        ?>
        <div class="podium-card <?= $rankClass[$idx] ?> <?= $isMe ? 'is-me' : '' ?>">
            <div class="podium-rank-badge"><?= $rank ?></div>
            <div class="podium-crown"><?= $medals[$idx] ?></div>
            <div class="podium-avatar"><?= $initial ?></div>
            <div class="podium-name"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></div>
            <div class="podium-course"><?= htmlspecialchars(($s['course'] ?? '') . ' Y' . ($s['course_level'] ?? '')) ?></div>
            <div class="podium-score"><?= number_format($s['score'], 1) ?></div>
            <div class="podium-score-label">Score</div>
            <div class="podium-breakdown">
                <span class="breakdown-pill">⭐ <?= $s['total_points'] ?> pts</span>
                <span class="breakdown-pill">⏱ <?= round($s['total_hours'], 1) ?>h</span>
                <span class="breakdown-pill">✅ <?= $s['tasks_completed'] ?></span>
            </div>
            <?php if ($isMe): ?><span class="me-tag">You</span><?php endif; ?>
        </div>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <div class="table-controls">
        <div class="entries-control">
            <select id="entriesSelect" onchange="changeEntries(this.value)">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
            </select>
            entries per page
        </div>
        <div class="search-control">
            Search: <input type="text" id="tableSearch" oninput="filterTable()" placeholder="">
        </div>
    </div>

    <div class="sl-table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="text-align:center;width:50px">Rank</th>
                    <th>Student</th>
                    <th style="text-align:center">Points</th>
                    <th style="text-align:center">Hours</th>
                    <th style="text-align:center">Tasks</th>
                    <th>Score</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php if (empty($students)): ?>
                    <tr><td colspan="6" class="no-data">No leaderboard data yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $rank => $s):
                        $isMe = $s['id_number'] === $studentId;
                    ?>
                    <tr class="<?= $isMe ? 'highlight-me' : '' ?>">
                        <td class="rank-cell">
                            <?php if ($rank === 0): ?><span class="rank-gold">🥇</span>
                            <?php elseif ($rank === 1): ?><span class="rank-silver">🥈</span>
                            <?php elseif ($rank === 2): ?><span class="rank-bronze">🥉</span>
                            <?php else: ?><span class="rank-other"><?= $rank + 1 ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="student-name">
                                <?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?>
                                <?= $isMe ? '<span style="font-size:0.7rem;font-weight:700;background:#ede9fe;color:#4a1d96;padding:0.1rem 0.5rem;border-radius:999px;margin-left:0.4rem;">You</span>' : '' ?>
                            </div>
                            <div class="student-course"><?= htmlspecialchars(($s['course'] ?? '') . ' Y' . ($s['course_level'] ?? '')) ?></div>
                        </td>
                        <td style="text-align:center;font-weight:700;color:#7c3aed;"><?= $s['total_points'] ?></td>
                        <td style="text-align:center;color:#0ea5e9;font-weight:600;"><?= round($s['total_hours'], 1) ?>h</td>
                        <td style="text-align:center;color:#10b981;font-weight:600;"><?= $s['tasks_completed'] ?></td>
                        <td>
                            <div class="score-bar-wrap">
                                <div class="score-bar-bg">
                                    <div class="score-bar-fill" style="width:<?= min(100, $s['score']) ?>%"></div>
                                </div>
                                <div class="score-val"><?= number_format($s['score'], 1) ?></div>
                            </div>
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
    const total = filtered.length, totalPages = Math.max(1, Math.ceil(total / entriesPerPage));
    if (currentPage > totalPages) currentPage = totalPages;
    const start = (currentPage - 1) * entriesPerPage, end = start + entriesPerPage;
    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';
    if (total === 0) { tbody.innerHTML = '<tr><td colspan="6" class="no-data">No matching records.</td></tr>'; }
    else { filtered.slice(start, end).forEach(r => tbody.appendChild(r)); }
    const showing = total === 0 ? 0 : start + 1;
    document.getElementById('tableInfo').textContent = `Showing ${showing} to ${Math.min(end, total)} of ${total} entr${total === 1 ? 'y' : 'ies'}`;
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