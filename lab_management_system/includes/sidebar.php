<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-name">CCS LabMonitor</div>
        <div class="sidebar-brand-sub">Admin Portal</div>
    </div>
    
    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Main Menu</div>
        <a href="<?= APP_URL ?>/admin/dashboard.php" class="sidebar-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
            <span class="icon">🏠</span> Dashboard
        </a>
        <a href="<?= APP_URL ?>/admin/pages/current_sitin.php" class="sidebar-link <?= $current_page === 'current_sitin.php' ? 'active' : '' ?>">
            <span class="icon">🖥</span> Current Sit-ins
        </a>
        <a href="<?= APP_URL ?>/admin/pages/sitin_records.php" class="sidebar-link <?= $current_page === 'sitin_records.php' ? 'active' : '' ?>">
            <span class="icon">📋</span> Sit-in Records
        </a>
        <a href="<?= APP_URL ?>/admin/pages/generate_reports.php" class="sidebar-link <?= $current_page === 'generate_reports.php' ? 'active' : '' ?>">
            <span class="icon">📄</span> Reports
        </a>
        
        <div class="sidebar-section-label">Management</div>
        <a href="<?= APP_URL ?>/admin/pages/student_list.php" class="sidebar-link <?= $current_page === 'student_list.php' ? 'active' : '' ?>">
            <span class="icon">👥</span> Students
        </a>
        <a href="<?= APP_URL ?>/admin/pages/reservation.php" class="sidebar-link <?= $current_page === 'reservation.php' ? 'active' : '' ?>">
            <span class="icon">📅</span> Reservations
        </a>
        <a href="<?= APP_URL ?>/admin/pages/create_announcement.php" class="sidebar-link <?= $current_page === 'create_announcement.php' ? 'active' : '' ?>">
            <span class="icon">📢</span> Announcements
        </a>
        
        <div class="sidebar-section-label">System</div>
        <a href="<?= APP_URL ?>/admin/pages/analytics.php" class="sidebar-link <?= $current_page === 'analytics.php' ? 'active' : '' ?>">
            <span class="icon">📈</span> Analytics
        </a>
        <a href="<?= APP_URL ?>/admin/pages/view_feedback.php" class="sidebar-link <?= $current_page === 'view_feedback.php' ? 'active' : '' ?>">
            <span class="icon">💬</span> Feedback
        </a>
    </nav>
    
    <div class="sidebar-footer">
        <form action="<?= APP_URL ?>/logout.php" method="POST">
            <button type="submit" class="btn btn-danger btn-sm btn-full" name="logout">Logout</button>
        </form>
    </div>
</aside>
