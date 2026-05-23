<?php
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    redirect(APP_URL . '/login.php');
}

$studentId = $_SESSION['user_id'];
$conn = getConnection();

$student_stmt = $conn->prepare("SELECT * FROM users WHERE id_number = ? LIMIT 1");
$student_stmt->bind_param("s", $studentId);
$student_stmt->execute();
$student = $student_stmt->get_result()->fetch_assoc();

$student_name    = trim($student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] . ' ' : '') . $student['last_name']);
$student_initial = strtoupper(substr($student_name, 0, 1));

// Handle reservation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserve_submit'])) {
    $purpose = trim($_POST['purpose'] ?? '');
    $lab     = trim($_POST['lab'] ?? '');
    $pc      = intval($_POST['selected_station'] ?? 0); // fixed: use selected_station
    $date    = trim($_POST['date'] ?? '');
    $time    = trim($_POST['time'] ?? '');

    if ($purpose && $lab && $pc && $date && $time) {
        $ins = $conn->prepare("INSERT INTO reservations (student_id, lab_name, pc_number, purpose, reservation_date, reservation_time, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        $ins->bind_param("ssisss", $studentId, $lab, $pc, $purpose, $date, $time);
        $ins->execute();
        header("Location: reservation.php?success=1");
        exit;
    }
}

// Fetch student's reservations
$my_res = $conn->prepare("SELECT * FROM reservations WHERE student_id = ? ORDER BY created_at DESC LIMIT 20");
$my_res->bind_param("s", $studentId);
$my_res->execute();
$my_reservations = $my_res->get_result()->fetch_all(MYSQLI_ASSOC);
$active_count = count(array_filter($my_reservations, fn($r) => $r['status'] === 'pending' || $r['status'] === 'approved'));

$labs = ['524', '526', '528', '530', '542', '544'];

// Fetch PC statuses for all labs
$pc_statuses = [];
$pc_res = $conn->query("SELECT lab_name, pc_number, status FROM lab_pcs");
while ($row = $pc_res->fetch_assoc()) {
    $pc_statuses[$row['lab_name']][$row['pc_number']] = $row['status'];
}

$pageTitle = 'Make a Reservation';
$bodyClass = 'labmonitor-theme';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<style>
.res-container {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 1.5rem;
    padding: 2rem 1.5rem;
    max-width: 1300px;
    margin: 0 auto;
}

/* ── Main Form ── */
.res-main { display: flex; flex-direction: column; gap: 1.25rem; }

.res-page-title {
    font-family: 'Poppins', sans-serif;
    font-size: 1.4rem;
    font-weight: 800;
    color: #1e1b4b;
    margin-bottom: 0.1rem;
}
.res-page-sub { font-size: 0.85rem; color: #9894a6; }

.res-card {
    background: #fff;
    border: 1px solid #eef0f6;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(59,30,120,0.04);
}

.res-section-label {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #3b1e78;
    margin-bottom: 0.85rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
}

.purpose-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0.65rem;
}

.purpose-option input { display: none; }
.purpose-option label {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0.6rem 0.5rem;
    border: 1.5px solid #eef0f6;
    border-radius: 8px;
    font-size: 0.82rem;
    font-weight: 600;
    color: #646173;
    cursor: pointer;
    transition: all 0.15s;
    text-align: center;
    background: #faf9fc;
}
.purpose-option label:hover { border-color: #3b1e78; color: #3b1e78; background: #f3effa; }
.purpose-option input:checked + label {
    border-color: #3b1e78;
    background: #3b1e78;
    color: #fff;
}

/* Lab selection */
.lab-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 0.65rem;
}
.lab-option input { display: none; }
.lab-option label {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0.65rem 0.5rem;
    border: 1.5px solid #eef0f6;
    border-radius: 8px;
    font-size: 0.83rem;
    font-weight: 700;
    color: #646173;
    cursor: pointer;
    transition: all 0.15s;
    background: #faf9fc;
}
.lab-option label:hover { border-color: #3b1e78; color: #3b1e78; background: #f3effa; }
.lab-option input:checked + label {
    border-color: #3b1e78;
    background: #3b1e78;
    color: #fff;
}

/* PC Grid */
.pc-picker {
    display: none;
    margin-top: 1rem;
}
.pc-picker.visible { display: block; }
.pc-picker-title {
    font-size: 0.78rem;
    font-weight: 700;
    color: #3b1e78;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.75rem;
}
.pc-grid-res {
    display: grid;
    grid-template-columns: repeat(10, 1fr);
    gap: 0.5rem;
}
.pc-cell { text-align: center; }
.pc-cell input { display: none; }
.pc-cell label {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.2rem;
    padding: 0.4rem 0.2rem;
    border: 2px solid #22c55e;
    border-radius: 8px;
    background: #f0fdf4;
    cursor: pointer;
    transition: all 0.15s;
    font-size: 0.6rem;
    font-weight: 700;
    color: #15803d;
}
.pc-cell label:hover { background: #dcfce7; }
.pc-cell input:checked + label {
    background: #3b1e78;
    border-color: #3b1e78;
    color: #fff;
}
.pc-cell.unavailable label {
    border-color: #ef4444;
    background: #fff1f2;
    color: #ef4444;
    cursor: not-allowed;
    opacity: 0.6;
}
.pc-cell.unavailable input { pointer-events: none; }
.pc-icon-sm { font-size: 1.1rem; line-height: 1; }

/* Date & Time */
.date-time-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}
.res-input-group { display: flex; flex-direction: column; gap: 0.4rem; }
.res-input-label { font-size: 0.78rem; font-weight: 700; color: #646173; text-transform: uppercase; letter-spacing: 0.04em; }
.res-input {
    padding: 0.65rem 0.9rem;
    border: 1.5px solid #eef0f6;
    border-radius: 8px;
    font-size: 0.88rem;
    font-family: 'Inter', sans-serif;
    color: #1e1b29;
    outline: none;
    transition: border-color 0.15s;
    background: #faf9fc;
    width: 100%;
    box-sizing: border-box;
}
.res-input:focus { border-color: #3b1e78; }

/* Reserve button */
.btn-reserve {
    width: 100%;
    padding: 0.85rem;
    background: #3b1e78;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-family: 'Poppins', sans-serif;
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s;
    letter-spacing: 0.02em;
}
.btn-reserve:hover { background: #2c1459; }

/* ── Sidebar ── */
.res-sidebar { display: flex; flex-direction: column; gap: 1.25rem; }

.sidebar-card {
    background: #fff;
    border: 1px solid #eef0f6;
    border-radius: 12px;
    padding: 1.25rem;
    box-shadow: 0 2px 8px rgba(59,30,120,0.04);
}
.sidebar-card-title {
    font-family: 'Poppins', sans-serif;
    font-size: 0.95rem;
    font-weight: 700;
    color: #1e1b4b;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid #eef0f6;
}
.active-badge {
    font-size: 0.72rem;
    font-weight: 700;
    background: #ede9fe;
    color: #3b1e78;
    padding: 0.2rem 0.6rem;
    border-radius: 999px;
}

.res-item {
    padding: 0.85rem 0;
    border-bottom: 1px solid #f3f0f9;
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
}
.res-item:last-child { border-bottom: none; padding-bottom: 0; }
.res-item-lab { font-size: 0.88rem; font-weight: 700; color: #1e1b4b; }
.res-item-detail { font-size: 0.78rem; color: #9894a6; }
.res-item-status {
    display: inline-block;
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0.15rem 0.55rem;
    border-radius: 999px;
    margin-top: 0.2rem;
    width: fit-content;
}
.status-pending   { background: #fef9c3; color: #b45309; }
.status-approved  { background: #dcfce7; color: #15803d; }
.status-cancelled { background: #fee2e2; color: #dc2626; }
.status-completed { background: #e0e7ff; color: #3730a3; }

.no-res {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem 1rem;
    gap: 0.75rem;
    text-align: center;
}
.no-res-icon { font-size: 2.5rem; opacity: 0.3; }
.no-res-text { font-size: 0.85rem; color: #9894a6; font-weight: 600; }
.no-res-sub  { font-size: 0.78rem; color: #c4c1ce; line-height: 1.5; }

.tips-card {
    background: linear-gradient(135deg, #1e0b4a 0%, #3b1e78 100%);
    border-radius: 12px;
    padding: 1.25rem;
    color: #fff;
}
.tips-title { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: rgba(255,255,255,0.6); margin-bottom: 0.75rem; }
.tip-item { display: flex; align-items: flex-start; gap: 0.5rem; font-size: 0.82rem; color: rgba(255,255,255,0.85); margin-bottom: 0.5rem; }
.tip-check { color: #a78bfa; flex-shrink: 0; margin-top: 1px; }

.flash-success {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #86efac;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    font-size: 0.85rem;
    font-weight: 600;
}
</style>

<div class="res-container">

    <!-- Main Form -->
    <div class="res-main">

        <div>
            <h1 class="res-page-title">Make a Reservation</h1>
            <p class="res-page-sub">Book your lab session in advance.</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="flash-success">✔ Reservation submitted successfully! Waiting for admin approval.</div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="reserve_submit" value="1">
            <!-- Single hidden field that carries the chosen station number -->
            <input type="hidden" name="selected_station" id="selectedStation" value="">

            <!-- Purpose -->
            <div class="res-card">
                <div class="res-section-label">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Purpose
                </div>
                <div class="purpose-grid">
                    <?php foreach (['C#', 'Java', 'Networking', 'Database', 'Web Development', 'Python', 'C'] as $p): ?>
                    <div class="purpose-option">
                        <input type="radio" name="purpose" id="p_<?= md5($p) ?>" value="<?= htmlspecialchars($p) ?>" required>
                        <label for="p_<?= md5($p) ?>"><?= htmlspecialchars($p) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Lab Selection -->
            <div class="res-card">
                <div class="res-section-label">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                    Select a Laboratory & Station
                </div>
                <div class="lab-grid">
                    <?php foreach ($labs as $lab): ?>
                    <div class="lab-option">
                        <input type="radio" name="lab" id="lab_<?= $lab ?>" value="<?= $lab ?>" onchange="showPcs('<?= $lab ?>')">
                        <label for="lab_<?= $lab ?>">Lab <?= $lab ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Station Grids per lab -->
                <?php foreach ($labs as $lab): ?>
                <div class="pc-picker" id="pc_picker_<?= $lab ?>">
                    <div class="pc-picker-title">Select a Station — Lab <?= $lab ?></div>
                    <div class="pc-grid-res">
                        <?php for ($i = 1; $i <= 50; $i++):
                            $pcStat = $pc_statuses[$lab][$i] ?? 'available';
                            $isUnavail = $pcStat === 'unavailable';
                        ?>
                        <div class="pc-cell <?= $isUnavail ? 'unavailable' : '' ?>">
                            <input type="radio"
                                name="station_<?= $lab ?>"
                                id="station_<?= $lab ?>_<?= $i ?>"
                                value="<?= $i ?>"
                                <?= $isUnavail ? 'disabled' : '' ?>
                                onchange="selectStation(<?= $i ?>)">
                            <label for="station_<?= $lab ?>_<?= $i ?>">
                                <span class="pc-icon-sm">🖥️</span>
                                <?= $i ?>
                            </label>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Date & Time -->
            <div class="res-card">
                <div class="res-section-label">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    Date & Time
                </div>
                <div class="date-time-grid">
                    <div class="res-input-group">
                        <label class="res-input-label">Select Date</label>
                        <input type="date" name="date" class="res-input"
                            min="<?= date('Y-m-d') ?>"
                            required>
                    </div>
                    <div class="res-input-group">
                        <label class="res-input-label">Choose Time Slot</label>
                        <select name="time" class="res-input" required>
                            <option value="" disabled selected>Select a time slot</option>
                            <?php
                            $slots = ['07:00', '08:00', '09:00', '10:00', '11:00', '12:00',
                                      '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'];
                            foreach ($slots as $slot):
                                $display = date('h:i A', strtotime($slot)) . ' – ' . date('h:i A', strtotime($slot . ' +1 hour'));
                            ?>
                            <option value="<?= $slot ?>"><?= $display ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Submit -->
            <button type="submit" class="btn-reserve">Reserve Slot</button>
        </form>
    </div>

    <!-- Sidebar -->
    <div class="res-sidebar">

        <div class="sidebar-card">
            <div class="sidebar-card-title">
                My Reservations
                <span class="active-badge"><?= $active_count ?> Active</span>
            </div>

            <?php if (empty($my_reservations)): ?>
            <div class="no-res">
                <div class="no-res-icon">📅</div>
                <div class="no-res-text">No reservations found.</div>
                <div class="no-res-sub">You haven't scheduled any lab sessions yet. Use the form to book your first slot.</div>
            </div>
            <?php else: ?>
                <?php foreach ($my_reservations as $r): ?>
                <div class="res-item">
                    <div class="res-item-lab">Lab <?= htmlspecialchars($r['lab_name']) ?> — Station <?= htmlspecialchars($r['pc_number'] ?? '—') ?></div>
                    <div class="res-item-detail">
                        <?= htmlspecialchars($r['purpose']) ?> &middot;
                        <?= date('M d, Y', strtotime($r['reservation_date'])) ?> &middot;
                        <?= date('h:i A', strtotime($r['reservation_time'])) ?>
                    </div>
                    <span class="res-item-status status-<?= $r['status'] ?>">
                        <?= ucfirst($r['status']) ?>
                    </span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="tips-card">
            <div class="tips-title">Reservation Tips</div>
            <div class="tip-item"><span class="tip-check">✔</span> Book 24h in advance.</div>
            <div class="tip-item"><span class="tip-check">✔</span> Cancel if you can't attend.</div>
            <div class="tip-item"><span class="tip-check">✔</span> One active reservation at a time.</div>
        </div>

    </div>
</div>

<script>
function showPcs(lab) {
    document.querySelectorAll('.pc-picker').forEach(el => el.classList.remove('visible'));
    document.getElementById('selectedStation').value = '';
    const picker = document.getElementById('pc_picker_' + lab);
    if (picker) picker.classList.add('visible');
}

function selectStation(num) {
    document.getElementById('selectedStation').value = num;
}
</script>

<?php require_once '../../includes/footer.php'; ?>