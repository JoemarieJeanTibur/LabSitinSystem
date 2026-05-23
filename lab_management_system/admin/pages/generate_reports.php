<?php
$pageTitle = 'Generate Reports';
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

$conn = getConnection();

$labs = ['524', '526', '528', '530', '542', '544'];

// Fetch all distinct labs that actually have records too (merge with static list)
$dbLabs = [];
$labRes = $conn->query("SELECT DISTINCT lab_name FROM sit_in_sessions ORDER BY lab_name");
while ($row = $labRes->fetch_assoc()) {
    $dbLabs[] = $row['lab_name'];
}
$allLabs = array_unique(array_merge($labs, $dbLabs));
sort($allLabs);

// ── EXPORT HANDLERS ──────────────────────────────────────────────────────────

$exportLab    = $_GET['lab']    ?? null;
$exportFormat = $_GET['format'] ?? null;

if ($exportLab && $exportFormat) {
    // Fetch records for the selected lab
    $stmt = $conn->prepare("
        SELECT
            s.id            AS sit_id,
            s.student_id,
            u.last_name,
            u.first_name,
            u.middle_name,
            u.course,
            u.course_level  AS year_level,
            s.lab_name,
            s.station_number,
            s.purpose,
            s.time_in,
            s.time_out,
            s.status
        FROM sit_in_sessions s
        JOIN users u ON s.student_id = u.id_number
        WHERE s.lab_name = ?
        ORDER BY s.time_in DESC
    ");
    $stmt->bind_param("s", $exportLab);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $safeLabName = 'Lab_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $exportLab);
    $dateStr     = date('Y-m-d');
    $filename    = "sitin_report_{$safeLabName}_{$dateStr}";

    // ── CSV ──────────────────────────────────────────────────────────────────
    if ($exportFormat === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}.csv\"");
        $out = fopen('php://output', 'w');
        // BOM for Excel UTF-8
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Sit ID','Student ID','Last Name','First Name','Middle Name','Course','Year Level','Lab','Station','Purpose','Time In','Time Out','Status']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['sit_id'], $r['student_id'], $r['last_name'], $r['first_name'],
                $r['middle_name'] ?? '', $r['course'] ?? '', $r['year_level'] ?? '',
                $r['lab_name'], $r['station_number'], $r['purpose'] ?? '',
                $r['time_in'] ?? '', $r['time_out'] ?? '', $r['status'],
            ]);
        }
        fclose($out);
        exit;
    }

    // ── PDF (pure HTML→print, no lib required) ────────────────────────────────
    if ($exportFormat === 'pdf') {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8">';
        echo '<title>Sit-in Report — Lab ' . htmlspecialchars($exportLab) . '</title>';
        echo '<style>
            body { font-family: Arial, sans-serif; font-size: 11px; color: #1e1b4b; margin: 24px; }
            h2 { font-size: 15px; margin-bottom: 2px; }
            p.sub { color: #6b7280; font-size: 10px; margin: 0 0 12px; }
            table { width: 100%; border-collapse: collapse; font-size: 10px; }
            thead tr { background: #1e1b4b; color: #fff; }
            th { padding: 6px 8px; text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: .04em; }
            td { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; }
            tr:nth-child(even) td { background: #faf8ff; }
            .badge { padding: 2px 7px; border-radius: 999px; font-size: 9px; font-weight: 700; }
            .badge-active { background: #d1fae5; color: #065f46; }
            .badge-completed { background: #e0e7ff; color: #3730a3; }
            @media print { body { margin: 0; } }
        </style></head><body>';
        echo '<h2>Sit-in Report — Lab ' . htmlspecialchars($exportLab) . '</h2>';
        echo '<p class="sub">Generated: ' . date('F j, Y, g:i a') . ' &nbsp;|&nbsp; Total records: ' . count($rows) . '</p>';
        echo '<table><thead><tr>
            <th>Sit ID</th><th>Student ID</th><th>Name</th><th>Course</th>
            <th>Lab</th><th>Station</th><th>Purpose</th>
            <th>Time In</th><th>Time Out</th><th>Status</th>
        </tr></thead><tbody>';
        foreach ($rows as $r) {
            $name  = htmlspecialchars(trim($r['last_name'] . ', ' . $r['first_name'] . ' ' . ($r['middle_name'] ?? '')));
            $badge = $r['status'] === 'active'
                ? '<span class="badge badge-active">Active</span>'
                : '<span class="badge badge-completed">Completed</span>';
            echo "<tr>
                <td>{$r['sit_id']}</td>
                <td>" . htmlspecialchars($r['student_id']) . "</td>
                <td>{$name}</td>
                <td>" . htmlspecialchars($r['course'] ?? '—') . " " . htmlspecialchars($r['year_level'] ?? '') . "</td>
                <td>" . htmlspecialchars($r['lab_name']) . "</td>
                <td>" . htmlspecialchars($r['station_number']) . "</td>
                <td>" . htmlspecialchars($r['purpose'] ?? '—') . "</td>
                <td>" . htmlspecialchars($r['time_in'] ?? '—') . "</td>
                <td>" . htmlspecialchars($r['time_out'] ?? '—') . "</td>
                <td>{$badge}</td>
            </tr>";
        }
        echo '</tbody></table>';
        echo '<script>window.onload = function(){ window.print(); }</script>';
        echo '</body></html>';
        exit;
    }

    // ── DOC (HTML→.doc, opens in Word) ───────────────────────────────────────
    if ($exportFormat === 'doc') {
        header('Content-Type: application/msword; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}.doc\"");
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office"
               xmlns:w="urn:schemas-microsoft-com:office:word"
               xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; font-size: 11pt; color: #1e1b4b; }
            h2 { font-size: 14pt; margin-bottom: 2pt; }
            p.sub { color: #6b7280; font-size: 9pt; margin: 0 0 10pt; }
            table { width: 100%; border-collapse: collapse; font-size: 9pt; }
            thead tr { background: #1e1b4b; color: #ffffff; }
            th { padding: 5pt 7pt; text-align: left; font-size: 8pt; text-transform: uppercase; }
            td { padding: 4pt 7pt; border-bottom: 1pt solid #e5e7eb; }
            tr:nth-child(even) td { background: #faf8ff; }
        </style></head><body>';
        echo '<h2>Sit-in Report — Lab ' . htmlspecialchars($exportLab) . '</h2>';
        echo '<p class="sub">Generated: ' . date('F j, Y, g:i a') . ' &nbsp;|&nbsp; Total records: ' . count($rows) . '</p>';
        echo '<table><thead><tr>
            <th>Sit ID</th><th>Student ID</th><th>Name</th><th>Course</th>
            <th>Lab</th><th>Station</th><th>Purpose</th>
            <th>Time In</th><th>Time Out</th><th>Status</th>
        </tr></thead><tbody>';
        foreach ($rows as $r) {
            $name = htmlspecialchars(trim($r['last_name'] . ', ' . $r['first_name'] . ' ' . ($r['middle_name'] ?? '')));
            echo "<tr>
                <td>{$r['sit_id']}</td>
                <td>" . htmlspecialchars($r['student_id']) . "</td>
                <td>{$name}</td>
                <td>" . htmlspecialchars($r['course'] ?? '—') . " " . htmlspecialchars($r['year_level'] ?? '') . "</td>
                <td>" . htmlspecialchars($r['lab_name']) . "</td>
                <td>" . htmlspecialchars($r['station_number']) . "</td>
                <td>" . htmlspecialchars($r['purpose'] ?? '—') . "</td>
                <td>" . htmlspecialchars($r['time_in'] ?? '—') . "</td>
                <td>" . htmlspecialchars($r['time_out'] ?? '—') . "</td>
                <td>" . ucfirst($r['status']) . "</td>
            </tr>";
        }
        echo '</tbody></table></body></html>';
        exit;
    }
}

// ── PAGE DATA ─────────────────────────────────────────────────────────────────

// Per-lab summary counts
$labStats = [];
foreach ($allLabs as $lab) {
    $s = $conn->prepare("SELECT COUNT(*) AS total, SUM(status='active') AS active, SUM(status='completed') AS completed FROM sit_in_sessions WHERE lab_name = ?");
    $s->bind_param("s", $lab);
    $s->execute();
    $labStats[$lab] = $s->get_result()->fetch_assoc();
}

require_once '../../includes/header.php';
require_once '../../includes/admin_navbar.php';
?>

<style>
.page-wrapper   { padding: 2rem; font-family: 'Inter', sans-serif; }
.page-title     { font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#1e1b4b; margin:0 0 .35rem; }
.page-sub       { color:#6b7280; font-size:.85rem; margin:0 0 1.75rem; }

/* Lab cards grid */
.lab-grid       { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:1.25rem; margin-bottom:2.5rem; }

.lab-card {
    background:#fff;
    border-radius:14px;
    box-shadow:0 2px 12px rgba(74,29,150,.08);
    border:1.5px solid #ede9fe;
    overflow:hidden;
    transition:box-shadow .2s, border-color .2s;
}
.lab-card:hover { box-shadow:0 4px 20px rgba(74,29,150,.16); border-color:#c4b5fd; }

.lab-card-header {
    background:#1e1b4b;
    padding:1rem 1.25rem .9rem;
    display:flex;
    align-items:center;
    justify-content:space-between;
}
.lab-card-header h3 {
    font-family:'Poppins',sans-serif;
    font-size:1rem;
    font-weight:800;
    color:#fff;
    margin:0;
}
.lab-card-header .lab-icon {
    width:34px; height:34px;
    background:rgba(255,255,255,.18);
    border-radius:8px;
    display:flex; align-items:center; justify-content:center;
    font-size:1.1rem;
}

.lab-card-body { padding:1rem 1.25rem; }

.lab-stats {
    display:flex; gap:.75rem; margin-bottom:1rem;
}
.stat-pill {
    flex:1;
    background:#f5f3ff;
    border-radius:8px;
    padding:.5rem .75rem;
    text-align:center;
}
.stat-pill .stat-num {
    font-family:'Poppins',sans-serif;
    font-size:1.3rem;
    font-weight:800;
    color:#4a1d96;
    line-height:1;
}
.stat-pill .stat-lbl {
    font-size:.68rem;
    color:#6b7280;
    margin-top:2px;
    text-transform:uppercase;
    letter-spacing:.04em;
}
.stat-pill.green  .stat-num { color:#059669; }
.stat-pill.green  { background:#ecfdf5; }
.stat-pill.indigo .stat-num { color:#3730a3; }
.stat-pill.indigo { background:#eef2ff; }

/* Download buttons */
.dl-row {
    display:flex; gap:.5rem; flex-wrap:wrap;
}
.btn-dl {
    flex:1;
    display:inline-flex; align-items:center; justify-content:center; gap:.35rem;
    padding:.52rem .6rem;
    border:none; border-radius:8px;
    font-family:'Inter',sans-serif; font-size:.78rem; font-weight:600;
    cursor:pointer; text-decoration:none;
    transition:opacity .15s, transform .12s;
    white-space:nowrap;
}
.btn-dl:hover { opacity:.88; transform:translateY(-1px); }
.btn-dl:active { transform:translateY(0); }

.btn-csv  { background:#059669; color:#fff; }
.btn-doc  { background:#2563eb; color:#fff; }
.btn-pdf  { background:#dc2626; color:#fff; }

/* No records state */
.no-records {
    font-size:.8rem; color:#9ca3af;
    text-align:center; padding:.6rem 0 .2rem;
    font-style:italic;
}

/* Preview table section */
.section-title {
    font-family:'Poppins',sans-serif;
    font-size:1rem; font-weight:700; color:#1e1b4b;
    margin:0 0 .75rem;
}
.sl-table-wrap  { background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(74,29,150,.08); overflow:hidden; }
table           { width:100%; border-collapse:collapse; font-size:.83rem; }
thead tr        { background:#1e1b4b; }
th              { padding:.75rem 1rem; text-align:left; color:#fff; font-weight:700; font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; white-space:nowrap; }
td              { padding:.7rem 1rem; color:#374151; border-top:1px solid #f3f4f6; }
tr:nth-child(even) td { background:#faf8ff; }
tr:hover td     { background:#f5f3ff; }
.badge-active    { display:inline-block; padding:.22rem .65rem; border-radius:999px; background:#d1fae5; color:#065f46; font-size:.75rem; font-weight:600; }
.badge-completed { display:inline-block; padding:.22rem .65rem; border-radius:999px; background:#e0e7ff; color:#3730a3; font-size:.75rem; font-weight:600; }
.no-data        { text-align:center; color:#9ca3af; padding:1.5rem; font-size:.85rem; }

/* Filter bar above preview */
.filter-bar {
    display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; margin-bottom:1rem;
}
.filter-bar label { font-size:.83rem; color:#374151; font-weight:500; }
.filter-bar select {
    padding:.38rem .65rem; border:1.5px solid #e5e7eb; border-radius:8px;
    font-size:.83rem; font-family:'Inter',sans-serif; color:#1e1b4b; outline:none;
    cursor:pointer;
}
.filter-bar select:focus { border-color:#6d28d9; }
</style>

<div class="page-wrapper">

    <h1 class="page-title">Generate Reports</h1>
    <p class="page-sub">Download sit-in logs per laboratory in CSV, Word, or PDF format.</p>

    <!-- ── LAB CARDS ── -->
    <div class="lab-grid">
        <?php foreach ($allLabs as $lab):
            $stats   = $labStats[$lab];
            $total   = (int)($stats['total']     ?? 0);
            $active  = (int)($stats['active']    ?? 0);
            $done    = (int)($stats['completed'] ?? 0);
        ?>
        <div class="lab-card">
            <div class="lab-card-header">
                <h3>Laboratory <?= htmlspecialchars($lab) ?></h3>
                <div class="lab-icon">🖥️</div>
            </div>
            <div class="lab-card-body">
                <div class="lab-stats">
                    <div class="stat-pill">
                        <div class="stat-num"><?= $total ?></div>
                        <div class="stat-lbl">Total</div>
                    </div>
                    <div class="stat-pill green">
                        <div class="stat-num"><?= $active ?></div>
                        <div class="stat-lbl">Active</div>
                    </div>
                    <div class="stat-pill indigo">
                        <div class="stat-num"><?= $done ?></div>
                        <div class="stat-lbl">Done</div>
                    </div>
                </div>

                <?php if ($total === 0): ?>
                    <p class="no-records">No sit-in records yet.</p>
                <?php else: ?>
                    <div class="dl-row">
                        <a href="?lab=<?= urlencode($lab) ?>&format=csv"
                           class="btn-dl btn-csv">
                            <!-- CSV icon -->
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
                            CSV
                        </a>
                        <a href="?lab=<?= urlencode($lab) ?>&format=doc"
                           class="btn-dl btn-doc">
                            <!-- DOC icon -->
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/></svg>
                            Word
                        </a>
                        <a href="?lab=<?= urlencode($lab) ?>&format=pdf"
                           target="_blank"
                           class="btn-dl btn-pdf">
                            <!-- PDF icon -->
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 15h1.5a1.5 1.5 0 0 0 0-3H9v6"/></svg>
                            PDF
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
// Inline all PHP data so JS can filter without extra requests
const allData = <?php
    $allRows = [];
    $res = $conn->query("
        SELECT s.id AS sit_id, s.student_id,
               u.last_name, u.first_name, u.middle_name,
               u.course, u.course_level AS year_level,
               s.lab_name, s.station_number, s.purpose,
               s.time_in, s.time_out, s.status
        FROM sit_in_sessions s
        JOIN users u ON s.student_id = u.id_number
        ORDER BY s.time_in DESC
    ");
    while ($r = $res->fetch_assoc()) $allRows[] = $r;
    echo json_encode($allRows);
?>;

function loadPreview(lab) {
    const tbody = document.getElementById('previewBody');
    if (!lab) {
        tbody.innerHTML = '<tr><td colspan="10" class="no-data">Select a laboratory above to preview its records.</td></tr>';
        return;
    }
    const rows = allData.filter(r => r.lab_name === lab);
    if (rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" class="no-data">No sit-in records for Lab ' + escHtml(lab) + '.</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map(r => {
        const name = [r.last_name, ', ', r.first_name, r.middle_name ? ' ' + r.middle_name : ''].join('').trim();
        const course = [r.course ?? '', r.year_level ?? ''].filter(Boolean).join(' ');
        const badge  = r.status === 'active'
            ? '<span class="badge-active">Active</span>'
            : '<span class="badge-completed">Completed</span>';
        return `<tr>
            <td>${escHtml(String(r.sit_id))}</td>
            <td>${escHtml(r.student_id)}</td>
            <td>${escHtml(name)}</td>
            <td>${escHtml(course)}</td>
            <td>${escHtml(r.lab_name)}</td>
            <td>${escHtml(r.station_number)}</td>
            <td>${escHtml(r.purpose ?? '—')}</td>
            <td>${escHtml(r.time_in ?? '—')}</td>
            <td>${escHtml(r.time_out ?? '—')}</td>
            <td>${badge}</td>
        </tr>`;
    }).join('');
}

function escHtml(str) {
    return String(str)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>

<?php require_once '../../includes/footer.php'; ?>