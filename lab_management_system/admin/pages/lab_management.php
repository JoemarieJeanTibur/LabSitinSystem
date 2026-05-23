<?php
$pageTitle = 'Lab Management';
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

$conn = getConnection();

$labs = ['524', '526', '528', '530', '542', '544'];
$totalPCs = 50;

// Handle mark available/unavailable
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['lab'], $_POST['pc'])) {
    $lab  = $_POST['lab'];
    $pc   = intval($_POST['pc']);
    $status = $_POST['action'] === 'available' ? 'available' : 'unavailable';

    // Check if record exists
    $chk = $conn->prepare("SELECT id FROM lab_pcs WHERE lab_name = ? AND pc_number = ?");
    $chk->bind_param("si", $lab, $pc);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        $upd = $conn->prepare("UPDATE lab_pcs SET status = ? WHERE lab_name = ? AND pc_number = ?");
        $upd->bind_param("ssi", $status, $lab, $pc);
        $upd->execute();
    } else {
        $ins = $conn->prepare("INSERT INTO lab_pcs (lab_name, pc_number, status) VALUES (?, ?, ?)");
        $ins->bind_param("sis", $lab, $pc, $status);
        $ins->execute();
    }
    header("Location: lab_management.php?lab=" . urlencode($lab));
    exit;
}

// Handle mark all
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'], $_POST['lab'])) {
    $lab    = $_POST['lab'];
    $status = $_POST['mark_all'] === 'available' ? 'available' : 'unavailable';
    for ($i = 1; $i <= $totalPCs; $i++) {
        $chk = $conn->prepare("SELECT id FROM lab_pcs WHERE lab_name = ? AND pc_number = ?");
        $chk->bind_param("si", $lab, $i);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $upd = $conn->prepare("UPDATE lab_pcs SET status = ? WHERE lab_name = ? AND pc_number = ?");
            $upd->bind_param("ssi", $status, $lab, $i);
            $upd->execute();
        } else {
            $ins = $conn->prepare("INSERT INTO lab_pcs (lab_name, pc_number, status) VALUES (?, ?, ?)");
            $ins->bind_param("sis", $lab, $i, $status);
            $ins->execute();
        }
    }
    header("Location: lab_management.php?lab=" . urlencode($lab));
    exit;
}

$selectedLab = $_GET['lab'] ?? $labs[0];

// Fetch PC statuses for selected lab
$pcStatus = [];
$res = $conn->query("SELECT pc_number, status FROM lab_pcs WHERE lab_name = '$selectedLab'");
while ($row = $res->fetch_assoc()) {
    $pcStatus[$row['pc_number']] = $row['status'];
}

$availableCount   = 0;
$unavailableCount = 0;
for ($i = 1; $i <= $totalPCs; $i++) {
    $s = $pcStatus[$i] ?? 'available';
    if ($s === 'available') $availableCount++;
    else $unavailableCount++;
}
?>
<?php require_once '../../includes/header.php'; ?>
<?php require_once '../../includes/admin_navbar.php'; ?>

<style>
.lm-wrap {
    padding: 2rem;
    font-family: 'Inter', sans-serif;
    flex: 1;
}

.lm-header { margin-bottom: 1.5rem; }
.lm-title {
    font-family: 'Poppins', sans-serif;
    font-size: 1.6rem;
    font-weight: 800;
    color: #1e1b4b;
    margin-bottom: 0.25rem;
}
.lm-desc { font-size: 0.85rem; color: #6b7280; }

.lm-actions {
    display: flex;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}

.btn-mark-available {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.55rem 1.2rem;
    background: #4a1d96;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
    transition: background 0.15s;
}
.btn-mark-available:hover { background: #6d28d9; }

.btn-mark-unavailable {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.55rem 1.2rem;
    background: #fff;
    color: #374151;
    border: 1.5px solid #e5e7eb;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
    transition: all 0.15s;
}
.btn-mark-unavailable:hover { border-color: #4a1d96; color: #4a1d96; }

/* Lab tabs */
.lab-tabs {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-bottom: 1.5rem;
}
.lab-tab {
    padding: 0.45rem 1.1rem;
    border-radius: 999px;
    border: 1.5px solid #e5e7eb;
    background: #fff;
    font-size: 0.83rem;
    font-weight: 600;
    color: #374151;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s;
    font-family: 'Inter', sans-serif;
}
.lab-tab:hover { border-color: #4a1d96; color: #4a1d96; }
.lab-tab.active { background: #4a1d96; color: #fff; border-color: #4a1d96; }

/* Stat cards */
.lm-stats {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}
.stat-box {
    background: #fff;
    border: 1.5px solid #e5e7eb;
    border-radius: 12px;
    padding: 1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    min-width: 160px;
}
.stat-icon-box {
    width: 44px; height: 44px;
    border-radius: 10px;
    background: #f3f0ff;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem;
    flex-shrink: 0;
}
.stat-icon-box.green { background: #f0fdf4; }
.stat-icon-box.red   { background: #fff1f2; }
.stat-num {
    font-family: 'Poppins', sans-serif;
    font-size: 1.5rem;
    font-weight: 800;
    color: #1e1b4b;
    line-height: 1;
}
.stat-lbl { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #9ca3af; margin-top: 2px; }

/* PC Grid */
.pc-section {
    background: #fff;
    border: 1.5px solid #e5e7eb;
    border-radius: 14px;
    padding: 1.5rem;
}
.pc-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.25rem;
    flex-wrap: wrap;
    gap: 0.5rem;
}
.pc-section-title {
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    font-size: 1rem;
    color: #1e1b4b;
}
.pc-legend {
    display: flex;
    align-items: center;
    gap: 1rem;
    font-size: 0.78rem;
    color: #6b7280;
}
.legend-dot {
    width: 10px; height: 10px;
    border-radius: 50%;
    display: inline-block;
    margin-right: 4px;
}
.legend-dot.green { background: #22c55e; }
.legend-dot.red   { background: #ef4444; }
.pc-badge { display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.75rem; padding: 0.2rem 0.6rem; border-radius: 999px; font-weight: 600; }
.pc-badge.live { background: #dcfce7; color: #15803d; }

.pc-grid {
    display: grid;
    grid-template-columns: repeat(10, 1fr);
    gap: 0.75rem;
}

.pc-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.3rem;
    cursor: pointer;
    padding: 0.5rem 0.25rem;
    border-radius: 8px;
    border: 2px solid #22c55e;
    transition: background 0.12s, border-color 0.12s;
    background: #f0fdf4;
}
.pc-item:hover { background: #dcfce7; }

.pc-item.unavailable {
    border-color: #ef4444;
    background: #fff1f2;
}
.pc-item.unavailable:hover { background: #fee2e2; }

.pc-icon {
    font-size: 1.6rem;
    line-height: 1;
}
.pc-icon.available { filter: none; opacity: 1; }
.pc-icon.unavailable { opacity: 0.4; }

.pc-num {
    font-size: 0.65rem;
    font-weight: 700;
    color: #4a1d96;
    font-family: 'Inter', sans-serif;
}
.pc-status-lbl {
    font-size: 0.55rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #22c55e;
}
.pc-status-lbl.unavailable { color: #ef4444; }

/* Toggle modal */
.pc-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.4);
    z-index: 9999;
    align-items: center;
    justify-content: center;
}
.pc-modal-overlay.open { display: flex; }
.pc-modal-box {
    background: #fff;
    border-radius: 16px;
    padding: 2rem;
    width: 100%;
    max-width: 380px;
    box-shadow: 0 12px 40px rgba(74,29,150,0.18);
    text-align: center;
}
.pc-modal-title {
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    font-size: 1.1rem;
    color: #1e1b4b;
    margin-bottom: 0.5rem;
}
.pc-modal-sub {
    font-size: 0.85rem;
    color: #6b7280;
    margin-bottom: 1.75rem;
}
.pc-modal-btns {
    display: flex;
    gap: 0.75rem;
    justify-content: center;
    align-items: center;
}
.btn-pc-available {
    padding: 0.65rem 1.4rem;
    border-radius: 10px;
    border: none;
    background: #4a1d96;
    color: #fff;
    font-size: 0.88rem;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
    transition: background 0.15s;
    min-width: 110px;
}
.btn-pc-available:hover { background: #6d28d9; }
.btn-pc-unavailable {
    padding: 0.65rem 1.4rem;
    border-radius: 10px;
    border: 1.5px solid #e5e7eb;
    background: #fff;
    color: #374151;
    font-size: 0.88rem;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
    transition: all 0.15s;
    min-width: 110px;
}
.btn-pc-unavailable:hover { border-color: #ef4444; color: #ef4444; }
.btn-pc-cancel {
    padding: 0.65rem 1.4rem;
    border-radius: 10px;
    border: 1.5px solid #e5e7eb;
    background: #f9fafb;
    color: #9ca3af;
    font-size: 0.88rem;
    font-weight: 600;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: all 0.15s;
    min-width: 90px;
}
.btn-pc-cancel:hover { background: #f3f4f6; color: #6b7280; }
</style>

<div class="lm-wrap">

    <div class="lm-header">
        <h1 class="lm-title">Lab Management</h1>
        <p class="lm-desc">Monitor and manage real-time PC availability across all computer laboratories.</p>
    </div>

    <!-- Mark All buttons -->
    <div class="lm-actions">
        <form method="POST" style="margin:0;">
            <input type="hidden" name="lab" value="<?= htmlspecialchars($selectedLab) ?>">
            <input type="hidden" name="mark_all" value="available">
            <button type="submit" class="btn-mark-available">✔ Mark Lab Available</button>
        </form>
        <form method="POST" style="margin:0;">
            <input type="hidden" name="lab" value="<?= htmlspecialchars($selectedLab) ?>">
            <input type="hidden" name="mark_all" value="unavailable">
            <button type="submit" class="btn-mark-unavailable">⊘ Mark Lab Unavailable</button>
        </form>
    </div>

    <!-- Lab Tabs -->
    <div class="lab-tabs">
        <?php foreach ($labs as $lab): ?>
            <a href="?lab=<?= urlencode($lab) ?>"
               class="lab-tab <?= $selectedLab === $lab ? 'active' : '' ?>">
                Lab <?= htmlspecialchars($lab) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Stats -->
    <div class="lm-stats">
        <div class="stat-box">
            <div class="stat-icon-box">🖥️</div>
            <div>
                <div class="stat-num"><?= $totalPCs ?></div>
                <div class="stat-lbl">Total PCs</div>
            </div>
        </div>
        <div class="stat-box">
            <div class="stat-icon-box green">✔️</div>
            <div>
                <div class="stat-num" style="color:#16a34a;"><?= $availableCount ?></div>
                <div class="stat-lbl">Available</div>
            </div>
        </div>
        <div class="stat-box">
            <div class="stat-icon-box red">✖️</div>
            <div>
                <div class="stat-num" style="color:#ef4444;"><?= $unavailableCount ?></div>
                <div class="stat-lbl">Unavailable</div>
            </div>
        </div>
    </div>

    <!-- PC Grid -->
    <div class="pc-section">
        <div class="pc-section-header">
            <div style="display:flex; align-items:center; gap:0.75rem;">
                <span class="pc-section-title">Lab <?= htmlspecialchars($selectedLab) ?> PC Availability</span>
                <span class="pc-badge live">● Real-Time</span>
            </div>
            <div class="pc-legend">
                <span><span class="legend-dot green"></span> Available</span>
                <span><span class="legend-dot red"></span> Occupied/Broken</span>
            </div>
        </div>

        <div class="pc-grid">
            <?php for ($i = 1; $i <= $totalPCs; $i++):
                $s = $pcStatus[$i] ?? 'available';
                $isAvailable = $s === 'available';
            ?>
            <div class="pc-item <?= $isAvailable ? '' : 'unavailable' ?>" onclick="openPcModal(<?= $i ?>, '<?= $s ?>')">
                <div class="pc-icon <?= $isAvailable ? 'available' : 'unavailable' ?>">🖥️</div>
                <div class="pc-num">PC <?= $i ?></div>
                <div class="pc-status-lbl <?= $isAvailable ? '' : 'unavailable' ?>">
                    <?= $isAvailable ? 'Available' : 'Unavailable' ?>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</div>

<!-- PC Toggle Modal -->
<div class="pc-modal-overlay" id="pcModal">
    <div class="pc-modal-box">
        <div class="pc-modal-title" id="pcModalTitle">PC 1</div>
        <div class="pc-modal-sub">Set the status of this PC:</div>
        <div class="pc-modal-btns">
            <form method="POST" style="margin:0;" id="pcAvailableForm">
                <input type="hidden" name="lab" value="<?= htmlspecialchars($selectedLab) ?>">
                <input type="hidden" name="pc" id="pcAvailableNum" value="">
                <input type="hidden" name="action" value="available">
                <button type="submit" class="btn-pc-available">✔ Available</button>
            </form>
            <form method="POST" style="margin:0;" id="pcUnavailableForm">
                <input type="hidden" name="lab" value="<?= htmlspecialchars($selectedLab) ?>">
                <input type="hidden" name="pc" id="pcUnavailableNum" value="">
                <input type="hidden" name="action" value="unavailable">
                <button type="submit" class="btn-pc-unavailable">✖ Unavailable</button>
            </form>
            <button class="btn-pc-cancel" onclick="closePcModal()">Cancel</button>
        </div>
    </div>
</div>

<script>
function openPcModal(num, status) {
    document.getElementById('pcModalTitle').textContent = 'PC ' + num + ' — Currently ' + (status === 'available' ? 'Available' : 'Unavailable');
    document.getElementById('pcAvailableNum').value = num;
    document.getElementById('pcUnavailableNum').value = num;
    document.getElementById('pcModal').classList.add('open');
}
function closePcModal() {
    document.getElementById('pcModal').classList.remove('open');
}
document.getElementById('pcModal').addEventListener('click', function(e) {
    if (e.target === this) closePcModal();
});
</script>

<?php require_once '../../includes/footer.php'; ?>