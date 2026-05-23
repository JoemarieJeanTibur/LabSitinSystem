<?php
$pageTitle = 'Admin Dashboard';
require_once '../config/session.php';
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';
requireAdmin();

$conn = getConnection();

// Stat counts
$total_students    = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetch_row()[0];
$current_sitins    = $conn->query("SELECT COUNT(*) FROM sit_in_sessions WHERE status = 'active'")->fetch_row()[0];
$total_reservations= $conn->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetch_row()[0];
$sessions_today    = $conn->query("SELECT COUNT(*) FROM sit_in_sessions WHERE DATE(time_in) = CURDATE()")->fetch_row()[0];
$total_sitins      = $conn->query("SELECT COUNT(*) FROM sit_in_sessions")->fetch_row()[0];

// Sit-ins by purpose (for pie chart)
$purpose_result = $conn->query("SELECT purpose, COUNT(*) as cnt FROM sit_in_sessions GROUP BY purpose ORDER BY cnt DESC LIMIT 6");
$purposes = [];
while ($row = $purpose_result->fetch_assoc()) $purposes[] = $row;

// Handle announcement submission
$announce_success = '';
$announce_error   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['announcement_content'])) {
    $title   = trim($_POST['announcement_title'] ?? 'New Announcement');
    $content = trim($_POST['announcement_content'] ?? '');
    if ($content !== '') {
        $admin_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("INSERT INTO announcements (title, content, created_by) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $content, $admin_id);
        $stmt->execute();
        $announce_success = 'Announcement posted!';
    } else {
        $announce_error = 'Content cannot be empty.';
    }
}

// Fetch posted announcements — store as array BEFORE navbar overwrites $conn
$ann_result = $conn->query("
    SELECT a.title, a.content, a.created_at, u.first_name, u.last_name
    FROM announcements a
    LEFT JOIN users u ON u.id_number = a.created_by
    WHERE a.recipient_id IS NULL 
    AND a.title NOT LIKE '%Points Awarded%'
    ORDER BY a.created_at DESC LIMIT 10
");

$announcements = [];
while ($row = $ann_result->fetch_assoc()) $announcements[] = $row;
?>
<?php require_once '../includes/header.php'; ?>
<?php require_once '../includes/admin_navbar.php'; ?>

<?php if (isset($_GET['sitin_success'])): ?>
<div id="sitinSuccessModal" style="position:fixed;inset:0;background:rgba(30,27,75,.45);z-index:9998;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(3px);">
    <div style="background:#fff;border-radius:18px;padding:2.2rem 2.5rem;text-align:center;box-shadow:0 8px 40px rgba(74,29,150,.22);max-width:360px;width:90%;animation:popIn .25s cubic-bezier(.34,1.56,.64,1);">
        <div style="width:60px;height:60px;background:#d1fae5;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <h3 style="font-family:Poppins,sans-serif;font-size:1.15rem;font-weight:800;color:#1e1b4b;margin:0 0 .4rem;">Sit-in Started!</h3>
        <p style="font-size:.87rem;color:#6b7280;margin:0 0 1.5rem;">Student has been successfully logged in to the lab.</p>
        <button onclick="document.getElementById('sitinSuccessModal').remove(); history.replaceState(null,'',window.location.pathname);"
            style="background:#4a1d96;color:#fff;border:none;border-radius:9px;padding:.65rem 2rem;font-family:Inter,sans-serif;font-size:.9rem;font-weight:700;cursor:pointer;width:100%;"
            onmouseover="this.style.background='#6d28d9'" onmouseout="this.style.background='#4a1d96'">
            OK
        </button>
    </div>
</div>
<style>@keyframes popIn{from{transform:scale(.7);opacity:0}to{transform:scale(1);opacity:1}}</style>
<?php endif; ?>

<?php if (isset($_GET['sitin_error'])): ?>
<div id="sitinErrorModal" style="position:fixed;inset:0;background:rgba(30,27,75,.45);z-index:9998;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(3px);">
    <div style="background:#fff;border-radius:18px;padding:2.2rem 2.5rem;text-align:center;box-shadow:0 8px 40px rgba(150,29,29,.22);max-width:360px;width:90%;animation:popIn .25s cubic-bezier(.34,1.56,.64,1);">
        <div style="width:60px;height:60px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </div>
        <h3 style="font-family:Poppins,sans-serif;font-size:1.15rem;font-weight:800;color:#1e1b4b;margin:0 0 .4rem;">Sit-in Failed</h3>
        <p style="font-size:.87rem;color:#6b7280;margin:0 0 1.5rem;"><?= htmlspecialchars($_GET['sitin_error']) ?></p>
        <button onclick="document.getElementById('sitinErrorModal').remove(); history.replaceState(null,'',window.location.pathname);"
            style="background:#ef4444;color:#fff;border:none;border-radius:9px;padding:.65rem 2rem;font-family:Inter,sans-serif;font-size:.9rem;font-weight:700;cursor:pointer;width:100%;">
            OK
        </button>
    </div>
</div>
<?php endif; ?>

<div style="padding: 2rem; font-family: 'Inter', sans-serif;">

  <div style="margin-bottom: 1.5rem;">
    <h1 style="font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#1e1b4b; margin:0;">Admin Dashboard</h1>
    <p style="color:#6b7280; font-size:0.85rem; margin-top:4px;">Welcome back. Here's what's happening today.</p>
  </div>

  <!-- Stat Cards -->
  <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:2rem;">
    <div style="background:#fff; border-radius:14px; padding:1.25rem 1.5rem; box-shadow:0 2px 12px rgba(74,29,150,0.08); display:flex; align-items:center; gap:1rem;">
      <div style="width:44px;height:44px;border-radius:12px;background:#ede9fe;display:flex;align-items:center;justify-content:center;font-size:1.3rem;">👥</div>
      <div><div style="font-size:0.75rem;color:#6b7280;font-weight:600;text-transform:uppercase;">Total Students</div><div style="font-size:1.6rem;font-weight:800;color:#1e1b4b;font-family:'Poppins',sans-serif;"><?= $total_students ?></div></div>
    </div>
    <div style="background:#fff; border-radius:14px; padding:1.25rem 1.5rem; box-shadow:0 2px 12px rgba(74,29,150,0.08); display:flex; align-items:center; gap:1rem;">
      <div style="width:44px;height:44px;border-radius:12px;background:#dcfce7;display:flex;align-items:center;justify-content:center;font-size:1.3rem;">✅</div>
      <div><div style="font-size:0.75rem;color:#6b7280;font-weight:600;text-transform:uppercase;">Current Sit-ins</div><div style="font-size:1.6rem;font-weight:800;color:#1e1b4b;font-family:'Poppins',sans-serif;"><?= $current_sitins ?></div></div>
    </div>
    <div style="background:#fff; border-radius:14px; padding:1.25rem 1.5rem; box-shadow:0 2px 12px rgba(74,29,150,0.08); display:flex; align-items:center; gap:1rem;">
      <div style="width:44px;height:44px;border-radius:12px;background:#fef9c3;display:flex;align-items:center;justify-content:center;font-size:1.3rem;">📅</div>
      <div><div style="font-size:0.75rem;color:#6b7280;font-weight:600;text-transform:uppercase;">Pending Reservations</div><div style="font-size:1.6rem;font-weight:800;color:#1e1b4b;font-family:'Poppins',sans-serif;"><?= $total_reservations ?></div></div>
    </div>
    <div style="background:#fff; border-radius:14px; padding:1.25rem 1.5rem; box-shadow:0 2px 12px rgba(74,29,150,0.08); display:flex; align-items:center; gap:1rem;">
      <div style="width:44px;height:44px;border-radius:12px;background:#e0f2fe;display:flex;align-items:center;justify-content:center;font-size:1.3rem;">📊</div>
      <div><div style="font-size:0.75rem;color:#6b7280;font-weight:600;text-transform:uppercase;">Sessions Today</div><div style="font-size:1.6rem;font-weight:800;color:#1e1b4b;font-family:'Poppins',sans-serif;"><?= $sessions_today ?></div></div>
    </div>
  </div>

  <!-- Quick Links -->
  <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:1rem;">
    <a href="pages/sitin_records.php" style="background:#fff;border-radius:14px;padding:1.25rem 1.5rem;box-shadow:0 2px 12px rgba(74,29,150,0.08);text-decoration:none;display:flex;align-items:center;gap:0.75rem;color:#1e1b4b;font-weight:600;font-size:0.9rem;transition:box-shadow 0.15s;" onmouseover="this.style.boxShadow='0 4px 20px rgba(74,29,150,0.16)'" onmouseout="this.style.boxShadow='0 2px 12px rgba(74,29,150,0.08)'">
      <span style="font-size:1.4rem;">📋</span> Sit-in Records
    </a>
    <a href="pages/generate_reports.php" style="background:#fff;border-radius:14px;padding:1.25rem 1.5rem;box-shadow:0 2px 12px rgba(74,29,150,0.08);text-decoration:none;display:flex;align-items:center;gap:0.75rem;color:#1e1b4b;font-weight:600;font-size:0.9rem;transition:box-shadow 0.15s;" onmouseover="this.style.boxShadow='0 4px 20px rgba(74,29,150,0.16)'" onmouseout="this.style.boxShadow='0 2px 12px rgba(74,29,150,0.08)'">
      <span style="font-size:1.4rem;">📄</span> Generate Reports
    </a>
    <a href="pages/leaderboard.php" style="background:#fff;border-radius:14px;padding:1.25rem 1.5rem;box-shadow:0 2px 12px rgba(74,29,150,0.08);text-decoration:none;display:flex;align-items:center;gap:0.75rem;color:#1e1b4b;font-weight:600;font-size:0.9rem;transition:box-shadow 0.15s;" onmouseover="this.style.boxShadow='0 4px 20px rgba(74,29,150,0.16)'" onmouseout="this.style.boxShadow='0 2px 12px rgba(74,29,150,0.08)'">
      <span style="font-size:1.4rem;">🏆</span> Leaderboard
    </a>
  </div>

  <!-- Statistics + Announcement Row -->
  <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; margin-top:1.5rem;">

    <!-- Statistics Panel -->
    <div style="background:#fff; border-radius:14px; padding:1.5rem; box-shadow:0 2px 12px rgba(74,29,150,0.08);">
      <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:1rem; padding-bottom:0.75rem; border-bottom:1px solid #f3f4f6;">
        <span style="font-size:1rem;">📊</span>
        <span style="font-family:'Poppins',sans-serif; font-weight:700; color:#1e1b4b; font-size:0.95rem;">Statistics</span>
      </div>
      <div style="font-size:0.83rem; color:#374151; display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1.25rem;">
        <div>Students Registered: <strong><?= $total_students ?></strong></div>
        <div>Currently Sit-in: <strong><?= $current_sitins ?></strong></div>
        <div>Total Sit-in: <strong><?= $total_sitins ?></strong></div>
      </div>
      <canvas id="purposePieChart" height="200"></canvas>
      <div id="pie-legend" style="display:flex; flex-wrap:wrap; gap:0.5rem 1rem; margin-top:1rem; font-size:0.75rem; color:#374151;"></div>
    </div>

    <!-- Announcement Panel -->
    <div style="background:#fff; border-radius:14px; padding:1.5rem; box-shadow:0 2px 12px rgba(74,29,150,0.08); display:flex; flex-direction:column; gap:1rem;">
      <div style="display:flex; align-items:center; gap:0.5rem; padding-bottom:0.75rem; border-bottom:1px solid #f3f4f6;">
        <span style="font-size:1rem;">📢</span>
        <span style="font-family:'Poppins',sans-serif; font-weight:700; color:#1e1b4b; font-size:0.95rem;">Announcement</span>
      </div>

      <?php if ($announce_success): ?>
        <div style="background:#dcfce7; color:#166534; border-radius:8px; padding:0.5rem 0.75rem; font-size:0.82rem;"><?= $announce_success ?></div>
      <?php elseif ($announce_error): ?>
        <div style="background:#fee2e2; color:#991b1b; border-radius:8px; padding:0.5rem 0.75rem; font-size:0.82rem;"><?= $announce_error ?></div>
      <?php endif; ?>

      <form method="POST" style="display:flex; flex-direction:column; gap:0.6rem;">
        <div style="font-size:0.78rem; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:0.04em;">New Announcement</div>
        <textarea name="announcement_content" rows="3" placeholder="Type announcement here..."
          style="width:100%; padding:0.6rem 0.8rem; border:1.5px solid #e5e7eb; border-radius:8px; font-size:0.83rem; font-family:'Inter',sans-serif; resize:vertical; outline:none; color:#1e1b4b; box-sizing:border-box;"
          onfocus="this.style.borderColor='#6d28d9'" onblur="this.style.borderColor='#e5e7eb'"></textarea>
        <button type="submit"
          style="align-self:flex-start; background:#d97706; color:#fff; border:none; border-radius:8px; padding:0.5rem 1.25rem; font-size:0.83rem; font-weight:700; font-family:'Poppins',sans-serif; cursor:pointer;"
          onmouseover="this.style.background='#b45309'" onmouseout="this.style.background='#d97706'">Submit</button>
      </form>

      <div style="font-size:0.78rem; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:0.04em; margin-top:0.25rem;">Posted Announcement</div>
      <div style="display:flex; flex-direction:column; gap:0.85rem; overflow-y:auto; max-height:260px;">
        <?php if (empty($announcements)): ?>
          <p style="font-size:0.82rem; color:#9ca3af;">No announcements yet.</p>
        <?php else: foreach ($announcements as $ann): ?>
          <div>
            <div style="font-size:0.78rem; font-weight:700; color:#4a1d96; margin-bottom:0.2rem;">
              <?= htmlspecialchars($ann['first_name'] . ' ' . $ann['last_name']) ?> | <?= date('Y-M-d', strtotime($ann['created_at'])) ?>
            </div>
            <div style="font-size:0.82rem; color:#374151;"><strong><?= htmlspecialchars($ann['title']) ?></strong> <?= htmlspecialchars($ann['content']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const purposes = <?= json_encode($purposes) ?>;
const colors = ['#4a1d96','#f87171','#60a5fa','#34d399','#fbbf24','#a78bfa'];
const labels = purposes.map(p => p.purpose || 'Other');
const data   = purposes.map(p => parseInt(p.cnt));

const ctx = document.getElementById('purposePieChart').getContext('2d');
new Chart(ctx, {
  type: 'pie',
  data: {
    labels,
    datasets: [{ data, backgroundColor: colors.slice(0, data.length), borderWidth: 2, borderColor: '#fff' }]
  },
  options: {
    plugins: { legend: { display: false } },
    responsive: true,
    maintainAspectRatio: true
  }
});

const legend = document.getElementById('pie-legend');
labels.forEach((lbl, i) => {
  legend.innerHTML += `<span style="display:flex;align-items:center;gap:4px;">
    <span style="width:12px;height:12px;border-radius:3px;background:${colors[i]};display:inline-block;"></span>${lbl}
  </span>`;
});
</script>

<?php require_once '../includes/footer.php'; ?>