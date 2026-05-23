<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'student';

$display_name = "User";
$initial = "U";

if (isset($_SESSION['user_id'])) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT first_name, last_name, profile_picture FROM users WHERE id_number = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("s", $_SESSION['user_id']);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        if ($u) {
            $display_name = $u['first_name'] . ' ' . $u['last_name'];
            $initial = strtoupper(substr($u['first_name'], 0, 1));
            $photo   = $u['profile_picture'];
        }
    }
}

// Fetch notifications for students
$notifications = [];
$unread_count  = 0;
$read_at       = 0;

if (isset($u) && $u) {
    // Get the actual last read time from DB
    $st = $conn->prepare("SELECT notifs_read_at FROM users WHERE id_number = ? LIMIT 1");
    if ($st) {
        $st->bind_param("s", $_SESSION['user_id']);
        $st->execute();
        $res = $st->get_result()->fetch_assoc();
        if ($res && $res['notifs_read_at']) {
            $read_at = strtotime($res['notifs_read_at']);
        }
    }
}

$n_stmt = $conn->prepare("
    SELECT id, title, content, created_at FROM announcements 
    WHERE recipient_id = ? OR recipient_id IS NULL 
    ORDER BY created_at DESC LIMIT 10
");

if ($n_stmt) {
    $n_stmt->bind_param("s", $_SESSION['user_id']);
    $n_stmt->execute();
    $notifications = $n_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($notifications as $n) {
        if (strtotime($n['created_at']) > $read_at) {
            $unread_count++;
        }
    }
}

// Mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read_popup'])) {
    $now = date('Y-m-d H:i:s');
    $upd = $conn->prepare("UPDATE users SET notifs_read_at = ? WHERE id_number = ?");
    if ($upd) {
        $upd->bind_param("ss", $now, $_SESSION['user_id']);
        $upd->execute();
        
        // Also update local variable so UI reflects it immediately if redirect fails
        $read_at = strtotime($now);
        $unread_count = 0;
        
        // Redirect to clear POST data
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

if (!function_exists('notifTimeAgo')) {
    function notifTimeAgo($datetime) {
        $diff = time() - strtotime($datetime);
        if ($diff < 60)    return $diff . ' secs ago';
        if ($diff < 3600)  return floor($diff / 60) . ' mins ago';
        if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
        return floor($diff / 86400) . ' days ago';
    }
}

if (!function_exists('notifIconStyle')) {
    function notifIconStyle($title) {
        $t = strtolower($title);
        if (str_contains($t, 'session') || str_contains($t, 'sit'))
            return ['bg' => '#ede9fe', 'color' => '#6d28d9', 'svg' => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>'];
        if (str_contains($t, 'reserv') || str_contains($t, 'confirm') || str_contains($t, 'book'))
            return ['bg' => '#fef9c3', 'color' => '#b45309', 'svg' => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>'];
        if (str_contains($t, 'mainten') || str_contains($t, 'alert') || str_contains($t, 'update'))
            return ['bg' => '#fee2e2', 'color' => '#dc2626', 'svg' => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'];
        if (str_contains($t, 'reward') || str_contains($t, 'point'))
            return ['bg' => '#dcfce7', 'color' => '#16a34a', 'svg' => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>'];
        return ['bg' => '#ede9fe', 'color' => '#6d28d9', 'svg' => '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>'];
    }
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap');


.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 2rem;
    height: 60px;
    background: #fff;
    border-bottom: 1px solid #e5e7eb;
    position: sticky;
    top: 0;
    z-index: 1000;
    font-family: 'Inter', sans-serif;
}
.topbar-brand {
    font-family: 'Poppins', sans-serif;
    font-weight: 800;
    font-size: 1rem;
    color: #4a1d96;
    white-space: nowrap;
}
.topbar-nav {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    list-style: none;
    margin: 0;
    padding: 0;
}

.topbar-nav a,
.topbar-nav .nav-dropdown-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.45rem 0.85rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: #4b5563;
    text-decoration: none;
    border-radius: 8px;
    
    /* REMOVE: border: none; */
    /* ADD: Transparent border to prevent height shifting */
    border-bottom: 2px solid transparent; 
    
    background: none;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: background 0.15s, color 0.15s, border-color 0.15s;
    white-space: nowrap;
}

.topbar-nav a:hover,
.topbar-nav .nav-dropdown-btn:hover {
    background: #ede9fe;
    color: #4a1d96;
}

.topbar-nav a.active {
    color: #4a1d96;
    font-weight: 700;
    border-bottom: 2px solid #4a1d96;
    border-radius: 0;
}
.nav-dropdown { position: relative; }
.nav-dropdown-btn svg { transition: transform 0.2s; }
.nav-dropdown.open .nav-dropdown-btn svg { transform: rotate(180deg); }
.nav-dropdown-menu {
    display: none;
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(74,29,150,0.13);
    min-width: 180px;
    overflow: hidden;
    z-index: 9999;
    animation: dropFadeIn 0.15s ease;
}
.nav-dropdown.open .nav-dropdown-menu { display: block; }
@keyframes dropFadeIn {
    from { opacity: 0; transform: translateY(-4px); }
    to   { opacity: 1; transform: translateY(0); }
}
.nav-dropdown-menu a {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.7rem 1rem;
    font-size: 0.83rem;
    font-weight: 500;
    color: #374151;
    text-decoration: none;
    border-radius: 0;
    transition: background 0.12s, color 0.12s;
}
.nav-dropdown-menu a:hover { background: #f5f3ff; color: #4a1d96; }
.nav-dropdown-menu a.active {
    background: #ede9fe;
    color: #4a1d96;
    font-weight: 700;
    border-bottom: none;
}
.topbar-right { display: flex; align-items: center; gap: 0.75rem; }
.topbar-greeting { font-size: 0.82rem; color: #6b7280; white-space: nowrap; }
.topbar-greeting strong { color: #1e1b4b; }
.topbar-avatar {
    width: 34px; height: 34px;
    border-radius: 50%;
    background: #4a1d96;
    color: #fff;
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    font-size: 0.9rem;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.btn-logout {
    padding: 6px 16px;
    border-radius: 8px;
    border: 1.5px solid #e5e7eb;
    background: #fff;
    color: #374151;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: border-color 0.15s, color 0.15s;
}
.btn-logout:hover { border-color: #4a1d96; color: #4a1d96; }

/* ── Notification bell ── */
.notif-bell-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
}
.notif-bell-btn {
    background: none;
    border: none;
    cursor: pointer;
    padding: 6px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #4a1d96;
    transition: background 0.15s;
    position: relative;
}
.notif-bell-btn:hover { background: #ede9fe; }
.notif-bell-dot {
    position: absolute;
    top: 4px; right: 4px;
    width: 9px; height: 9px;
    background: #dc2626;
    border-radius: 50%;
    border: 2px solid #fff;
}
.notif-popup {
    display: none;
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    width: 340px;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 8px 32px rgba(74,29,150,0.18);
    z-index: 9999;
    overflow: hidden;
}
.notif-popup.open { display: block; animation: notifFadeIn 0.18s ease; }
@keyframes notifFadeIn {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
}
.notif-popup-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.2rem 0.75rem;
    border-bottom: 1px solid #f0eefa;
}
.notif-popup-title {
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    font-size: 0.95rem;
    color: #1e1b4b;
}
.notif-popup-close {
    background: none;
    border: none;
    cursor: pointer;
    color: #9ca3af;
    font-size: 1.1rem;
    line-height: 1;
    padding: 2px 6px;
    border-radius: 6px;
    transition: background 0.15s, color 0.15s;
}
.notif-popup-close:hover { background: #f3f4f6; color: #1e1b4b; }
.notif-popup-list { max-height: 320px; overflow-y: auto; }
.notif-popup-item {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.85rem 1.2rem;
    border-bottom: 1px solid #f9f7ff;
    position: relative;
    transition: background 0.12s;
}
.notif-popup-item:last-child { border-bottom: none; }
.notif-popup-item:hover { background: #faf8ff; }
.notif-popup-item.unread { background: #faf8ff; }
.notif-popup-item.unread::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 3px;
    background: #6d28d9;
}
.notif-popup-icon {
    flex-shrink: 0;
    width: 36px; height: 36px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
}
.notif-popup-body { flex: 1; min-width: 0; }
.notif-popup-name { font-size: 0.83rem; font-weight: 700; color: #1e1b4b; margin-bottom: 0.15rem; line-height: 1.3; }
.notif-popup-desc { font-size: 0.78rem; color: #6b7280; line-height: 1.45; margin-bottom: 0.2rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.notif-popup-time { font-size: 0.68rem; color: #a78bfa; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
.notif-popup-empty { text-align: center; padding: 2.5rem 1rem; color: #9ca3af; font-size: 0.83rem; }
.notif-popup-footer { padding: 0.8rem 1.2rem; border-top: 1px solid #f0eefa; background: #faf8ff; }
.notif-popup-markread {
    width: 100%;
    padding: 0.6rem;
    background: #4a1d96;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-family: 'Poppins', sans-serif;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
}
.notif-popup-markread:hover { background: #6d28d9; }
.notif-popup-markread:disabled { background: #c4b5fd; cursor: not-allowed; }
</style>

<div class="topbar">
    <span class="topbar-brand">CCS Sit-In Monitoring System</span>

    <nav>
        <ul class="topbar-nav">
            <li>
                <a href="<?= APP_URL ?>/student/dashboard.php"
                   class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                    Home
                </a>
            </li>
            <li>
                <a href="<?= APP_URL ?>/student/pages/sitin_history.php"
                   class="<?= $current_page === 'sitin_history.php' ? 'active' : '' ?>">
                    Sit-in History
                </a>
            </li>
            <li>
                <a href="<?= APP_URL ?>/student/pages/reservation.php"
                   class="<?= $current_page === 'reservation.php' ? 'active' : '' ?>">
                    Reservation
                </a>
            </li>
            <li>
                <a href="<?= APP_URL ?>/student/pages/leaderboard.php"
                   class="<?= $current_page === 'leaderboard.php' ? 'active' : '' ?>">
                    Leaderboard
                </a>
            </li>
        </ul>
    </nav>

    <div class="topbar-right">
        <div class="topbar-greeting">Welcome, <strong><?= htmlspecialchars($display_name) ?></strong></div>

        <!-- Notification Bell -->
        <div class="notif-bell-wrap">
            <button class="notif-bell-btn" id="notifBellBtn" type="button" title="Notifications">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <?php if ($unread_count > 0): ?>
                    <span class="notif-bell-dot"></span>
                <?php endif; ?>
            </button>

            <div class="notif-popup" id="notifPopup">
                <div class="notif-popup-header">
                    <span class="notif-popup-title">Notifications</span>
                    <button class="notif-popup-close" id="notifCloseBtn" type="button">✕</button>
                </div>
                <div class="notif-popup-list">
                    <?php if (empty($notifications)): ?>
                        <div class="notif-popup-empty">No notifications yet.</div>
                    <?php else: ?>
                        <?php foreach ($notifications as $n):
                            $is_unread = strtotime($n['created_at']) > $read_at;
                            $style     = notifIconStyle($n['title']);
                        ?>
                        <div class="notif-popup-item <?= $is_unread ? 'unread' : '' ?>">
                            <div class="notif-popup-icon" style="background:<?= $style['bg'] ?>;color:<?= $style['color'] ?>;">
                                <?= $style['svg'] ?>
                            </div>
                            <div class="notif-popup-body">
                                <div class="notif-popup-name"><?= htmlspecialchars($n['title']) ?></div>
                                <div class="notif-popup-desc" title="<?= htmlspecialchars($n['content']) ?>"><?= htmlspecialchars($n['content']) ?></div>
                                <div class="notif-popup-time"><?= notifTimeAgo($n['created_at']) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php if (!empty($notifications)): ?>
                <div class="notif-popup-footer">
                    <form method="POST" style="margin:0;">
                        <button type="submit" name="mark_all_read_popup" class="notif-popup-markread"
                            <?= $unread_count === 0 ? 'disabled' : '' ?>>
                            <?= $unread_count === 0 ? 'All caught up ✓' : 'Mark all as read' ?>
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="topbar-avatar" style="<?= (isset($photo) && $photo) ? "background-image:url('".APP_URL."/$photo'); background-size:cover; background-position:center; color:transparent;" : "" ?>">
            <?= (isset($photo) && $photo) ? "" : $initial ?>
        </div>

        <form action="<?= APP_URL ?>/logout.php" method="POST" style="margin:0">
            <button type="submit" class="btn-logout" name="logout">Logout</button>
        </form>
    </div>
</div>

<script>
// Dropdown toggle (same as admin)
function toggleAdminDropdown(e, id) {
    e.stopPropagation();
    document.getElementById(id).classList.toggle('open');
}
document.addEventListener('click', function () {
    document.querySelectorAll('.nav-dropdown.open').forEach(el => el.classList.remove('open'));
});

// Notification bell
(function () {
    const bell  = document.getElementById('notifBellBtn');
    const popup = document.getElementById('notifPopup');
    const close = document.getElementById('notifCloseBtn');
    if (!bell || !popup) return;
    bell.addEventListener('click', function (e) {
        e.stopPropagation();
        popup.classList.toggle('open');
    });
    if (close) {
        close.addEventListener('click', function (e) {
            e.stopPropagation();
            popup.classList.remove('open');
        });
    }
    document.addEventListener('click', function (e) {
        if (!popup.contains(e.target) && e.target !== bell) {
            popup.classList.remove('open');
        }
    });
})();
</script>