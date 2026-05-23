<?php
$current_page = basename($_SERVER['PHP_SELF']);

$display_name = "Admin";
$initial = "A";

if (isset($_SESSION['user_id'])) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id_number = ? LIMIT 1");
    $stmt->bind_param("s", $_SESSION['user_id']);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    // Always display "Admin" regardless of the name stored in the database
}
?>

<style>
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
    border: none;
    background: none;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: background 0.15s, color 0.15s;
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

/* Shared modal styles */
.admin-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    font-family: 'Inter', sans-serif;
}
.admin-modal-overlay.open { display: flex; }
.admin-modal-box {
    background: #fff;
    border-radius: 16px;
    width: 100%;
    max-width: 480px;
    box-shadow: 0 12px 40px rgba(74,29,150,0.18);
    overflow: hidden;
}
.admin-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.1rem 1.4rem;
    border-bottom: 1px solid #e5e7eb;
}
.admin-modal-title {
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    font-size: 1rem;
    color: #1e1b4b;
}
.admin-modal-close {
    background: none;
    border: 1.5px solid #e5e7eb;
    border-radius: 6px;
    width: 28px; height: 28px;
    cursor: pointer;
    font-size: 1rem;
    color: #6b7280;
    display: flex; align-items: center; justify-content: center;
}
.admin-modal-close:hover { border-color: #4a1d96; color: #4a1d96; }
.admin-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
    padding: 1rem 1.4rem;
    border-top: 1px solid #e5e7eb;
    background: #faf8ff;
}
.btn-modal-cancel {
    padding: 0.55rem 1.25rem;
    border-radius: 8px;
    border: 1.5px solid #e5e7eb;
    background: #fff;
    color: #374151;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
}
.btn-modal-cancel:hover { border-color: #4a1d96; color: #4a1d96; }
.btn-modal-primary {
    padding: 0.55rem 1.4rem;
    border-radius: 8px;
    border: none;
    background: #4a1d96;
    color: #fff;
    font-size: 0.85rem;
    font-weight: 700;
    cursor: pointer;
    font-family: 'Poppins', sans-serif;
}
.btn-modal-primary:hover { background: #6d28d9; }
.modal-input {
    width: 100%;
    padding: 0.55rem 0.85rem;
    border: 1.5px solid #e5e7eb;
    border-radius: 8px;
    font-size: 0.88rem;
    font-family: 'Inter', sans-serif;
    color: #1e1b4b;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.15s;
}
.modal-input:focus { border-color: #6d28d9; }
.modal-input[readonly] { background: #f9fafb; color: #6b7280; cursor: default; }
.modal-row {
    display: grid;
    grid-template-columns: 140px 1fr;
    align-items: center;
    gap: 0.75rem;
}
.modal-label {
    font-size: 0.85rem;
    font-weight: 600;
    color: #374151;
    text-align: right;
}
</style>

<div class="topbar">
  <span class="topbar-brand">CCS Sit-In Monitoring System</span>

  <nav>
    <ul class="topbar-nav">

      <li>
        <a href="<?= APP_URL ?>/admin/dashboard.php"
           class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
          Home
        </a>
      </li>

      <li>
        <a href="#" onclick="document.getElementById('searchModal').classList.add('open'); document.getElementById('searchInput').focus(); return false;"
           class="<?= $current_page === 'search_students.php' ? 'active' : '' ?>">
          Search
        </a>
      </li>

      <li>
        <a href="<?= APP_URL ?>/admin/pages/student_list.php"
           class="<?= $current_page === 'student_list.php' ? 'active' : '' ?>">
          Students List
        </a>
      </li>

      <li class="nav-dropdown" id="sitin-dropdown">
        <button class="nav-dropdown-btn" onclick="toggleAdminDropdown(event, 'sitin-dropdown')">
          Sit-in
          <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div class="nav-dropdown-menu">
          <a href="#" onclick="openSitinModal(); return false;">
            📋 Sit-in Form
          </a>
          <a href="<?= APP_URL ?>/admin/pages/sitin_records.php"
             class="<?= $current_page === 'sitin_records.php' ? 'active' : '' ?>">
            📋 Sit-in Records
          </a>
          <a href="<?= APP_URL ?>/admin/pages/sitin_reports.php"
             class="<?= $current_page === 'sitin_reports.php' ? 'active' : '' ?>">
            📄 Sit-in Reports
          </a>
        </div>
      </li>

      <li class="nav-dropdown" id="reports-dropdown">
        <button class="nav-dropdown-btn" onclick="toggleAdminDropdown(event, 'reports-dropdown')">
          Reports
          <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div class="nav-dropdown-menu">
          <a href="<?= APP_URL ?>/admin/pages/view_feedback.php"
             class="<?= $current_page === 'view_feedback.php' ? 'active' : '' ?>">
            💬 Feedback Reports
          </a>
          <a href="<?= APP_URL ?>/admin/pages/generate_reports.php"
             class="<?= $current_page === 'generate_reports.php' ? 'active' : '' ?>">
            📊 Generate Reports
          </a>
        </div>
      </li>

      <li class="nav-dropdown" id="reservation-dropdown">
    <button class="nav-dropdown-btn" onclick="toggleAdminDropdown(event, 'reservation-dropdown')">
        Reservation
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path d="M19 9l-7 7-7-7"/>
        </svg>
    </button>
    <div class="nav-dropdown-menu">
    <a href="<?= APP_URL ?>/admin/pages/reservation_request.php"
       class="<?= $current_page === 'reservation_request.php' ? 'active' : '' ?>">
        📋 Reservation Request
    </a>
        <a href="<?= APP_URL ?>/admin/pages/reservation_logs.php"
           class="<?= $current_page === 'reservation_logs.php' ? 'active' : '' ?>">
            📋 Reservation Logs
        </a>
        <a href="<?= APP_URL ?>/admin/pages/lab_management.php"
           class="<?= $current_page === 'lab_management.php' ? 'active' : '' ?>">
            🖥️ Lab Management
        </a>
    </div>
</li>

    </ul>
  </nav>

  <div class="topbar-right">
    <div class="topbar-greeting">Welcome, <strong><?= htmlspecialchars($display_name) ?></strong></div>
    <div class="topbar-avatar"><?= $initial ?></div>
    <form action="<?= APP_URL ?>/logout.php" method="POST" style="margin:0">
      <button type="submit" class="btn-logout" name="logout">Logout</button>
    </form>
  </div>
</div>


<!-- Search Modal -->
<div class="admin-modal-overlay" id="searchModal">
  <div class="admin-modal-box" style="max-width:520px; width:100%;">
    <div class="admin-modal-header">
      <span class="admin-modal-title">Search Student</span>
      <button class="admin-modal-close" onclick="closeSearchModal()">×</button>
    </div>

    <div style="display:flex; gap:0.75rem; padding:1.4rem 1.4rem 1rem;">
      <input type="text" id="searchInput" class="modal-input"
        placeholder="Search by name, ID, or email..."
        oninput="liveSearch(this.value)"
        onkeydown="if(event.key==='Enter'){event.preventDefault(); doSearch();}"
        autocomplete="off">
      <button type="button" class="btn-modal-primary" style="white-space:nowrap;" onclick="doSearch()">Search</button>
    </div>

    <!-- Results area -->
    <div id="searchResults" style="padding:0 1.4rem 1.4rem; display:none;">
      <div id="searchResultsInner"></div>
    </div>
  </div>
</div>

<style>
#searchResultsInner .result-card {
    background: #faf8ff;
    border: 1.5px solid #ede9fe;
    border-radius: 12px;
    padding: 1rem 1.15rem;
    margin-bottom: 0.6rem;
    cursor: pointer;
    transition: border-color 0.15s, box-shadow 0.15s;
}
#searchResultsInner .result-card:hover {
    border-color: #7c3aed;
    box-shadow: 0 2px 10px rgba(109,40,217,0.1);
}
#searchResultsInner .result-card:last-child { margin-bottom: 0; }
.rc-name { font-family:'Poppins',sans-serif; font-weight:700; font-size:0.92rem; color:#1e1b4b; margin-bottom:0.25rem; }
.rc-id   { font-size:0.78rem; color:#7c3aed; font-weight:600; margin-bottom:0.5rem; }
.rc-row  { display:flex; justify-content:space-between; font-size:0.8rem; color:#6b7280; margin-bottom:0.15rem; }
.rc-row span:last-child { color:#374151; font-weight:600; }
.rc-sessions { display:inline-block; margin-top:0.45rem; padding:0.18rem 0.65rem; border-radius:999px; font-size:0.75rem; font-weight:700; }
.rc-sessions.ok  { background:#d1fae5; color:#065f46; }
.rc-sessions.low { background:#fef3c7; color:#92400e; }
.rc-sessions.out { background:#fee2e2; color:#991b1b; }
.search-empty { text-align:center; color:#9ca3af; font-size:0.86rem; padding:1.25rem 0; }
.search-loading { text-align:center; color:#a78bfa; font-size:0.86rem; padding:1.25rem 0; }
#searchResults { max-height:420px; overflow-y:auto; }
</style>

<script>
let searchTimer = null;

function liveSearch(val) {
    clearTimeout(searchTimer);
    if (val.trim().length < 1) {
        document.getElementById('searchResults').style.display = 'none';
        return;
    }
    searchTimer = setTimeout(() => doSearch(), 400);
}

function doSearch() {
    const q = document.getElementById('searchInput').value.trim();
    if (!q) return;

    const resultsWrap = document.getElementById('searchResults');
    const inner = document.getElementById('searchResultsInner');
    resultsWrap.style.display = 'block';
    inner.innerHTML = '<div class="search-loading">Searching...</div>';

    fetch(`<?= APP_URL ?>/admin/pages/search_students.php?q=${encodeURIComponent(q)}&ajax=1`)
        .then(r => r.json())
        .then(data => {
            if (!data.length) {
                inner.innerHTML = '<div class="search-empty">No students found for "<strong>' + escHtml(q) + '</strong>".</div>';
                return;
            }
            inner.innerHTML = data.map(s => {
                const sessions = parseInt(s.remaining_hours);
                const sessClass = sessions > 10 ? 'ok' : sessions > 0 ? 'low' : 'out';
                const name = escHtml(s.last_name + ', ' + s.first_name + (s.middle_name ? ' ' + s.middle_name : ''));
                return `
                <div class="result-card">
                    <div class="rc-name">${name}</div>
                    <div class="rc-id">${escHtml(s.id_number)}</div>
                    <div class="rc-row"><span>Course</span><span>${escHtml(s.course || '—')}</span></div>
                    <div class="rc-row"><span>Year Level</span><span>${escHtml(String(s.course_level || '—'))}</span></div>
                    <div class="rc-row"><span>Email</span><span>${escHtml(s.email)}</span></div>
                    <span class="rc-sessions ${sessClass}">${sessions} / 30 sessions remaining</span>
                </div>`;
            }).join('');
        })
        .catch(() => {
            inner.innerHTML = '<div class="search-empty">Error fetching results. Please try again.</div>';
        });
}

function closeSearchModal() {
    document.getElementById('searchModal').classList.remove('open');
    document.getElementById('searchInput').value = '';
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('searchResultsInner').innerHTML = '';
}

function escHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Close on backdrop click
document.getElementById('searchModal').addEventListener('click', function(e) {
    if (e.target === this) closeSearchModal();
});
</script>

<!-- Sit-in Form Modal -->
<div class="admin-modal-overlay" id="sitinModal">
  <div class="admin-modal-box">
    <div class="admin-modal-header">
      <span class="admin-modal-title">Sit In Form</span>
      <button class="admin-modal-close" onclick="closeSitinModal()">×</button>
    </div>
    <form method="POST" action="<?= APP_URL ?>/admin/pages/sitin_form.php">
      <div style="padding:1.4rem; display:flex; flex-direction:column; gap:1rem;">
        <div class="modal-row">
          <label class="modal-label">ID Number:</label>
          <input type="text" name="student_id" id="sitinStudentId" class="modal-input"
            placeholder="Enter student ID" oninput="sitinFetchStudent(this.value)" required>
        </div>
        <div class="modal-row">
          <label class="modal-label">Student Name:</label>
          <input type="text" id="sitinStudentName" class="modal-input" readonly placeholder="Auto-filled">
        </div>
        <div class="modal-row">
          <label class="modal-label">Purpose:</label>
          <input type="text" name="purpose" class="modal-input" placeholder="e.g. C Programming" required>
        </div>
        <div class="modal-row">
          <label class="modal-label">Lab:</label>
          <input type="text" name="lab" class="modal-input" placeholder="e.g. 524" required>
        </div>
        <div class="modal-row">
          <label class="modal-label">Remaining Session:</label>
          <input type="text" id="sitinRemaining" class="modal-input" readonly placeholder="Auto-filled">
        </div>
        <input type="hidden" name="station" value="1">
        <input type="hidden" name="sitin_submit" value="1">
      </div>
      <div class="admin-modal-footer">
        <button type="button" class="btn-modal-cancel" onclick="closeSitinModal()">Close</button>
        <button type="submit" class="btn-modal-primary">Sit In</button>
      </div>
    </form>
  </div>
</div>

<script>
// Dropdown
function toggleAdminDropdown(e, id) {
    e.stopPropagation();
    document.getElementById(id).classList.toggle('open');
}
document.addEventListener('click', function() {
    document.querySelectorAll('.nav-dropdown.open').forEach(el => el.classList.remove('open'));
});

// Search modal click-outside
document.getElementById('searchModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('open');
});

// Sit-in modal
function openSitinModal() {
    document.getElementById('sitinModal').classList.add('open');
    document.getElementById('sitinStudentId').focus();
}
function closeSitinModal() {
    document.getElementById('sitinModal').classList.remove('open');
    document.getElementById('sitinStudentId').value = '';
    document.getElementById('sitinStudentName').value = '';
    document.getElementById('sitinRemaining').value = '';
}
document.getElementById('sitinModal').addEventListener('click', function(e) {
    if (e.target === this) closeSitinModal();
});

// Auto-fill student on ID input
let sitinTimer = null;
function sitinFetchStudent(val) {
    clearTimeout(sitinTimer);
    const nameInput = document.getElementById('sitinStudentName');
    const remInput  = document.getElementById('sitinRemaining');
    const btn       = document.querySelector('#sitinModal .btn-modal-primary');

    if (val.length < 3) {
        nameInput.value = '';
        remInput.value = '';
        btn.disabled = false;
        remInput.style.color = '';
        return;
    }

    sitinTimer = setTimeout(() => {
        fetch('<?= APP_URL ?>/admin/pages/sitin_form.php?fetch_student=1&id=' + encodeURIComponent(val))
            .then(r => r.json())
            .then(data => {
                if (data.found) {
                    nameInput.value = data.name;
                    remInput.value  = data.remaining;
                    const rem = parseInt(data.remaining);
                    if (rem <= 0) {
                        remInput.style.color = '#ef4444';
                        remInput.value += ' (No sessions left!)';
                        btn.disabled = true;
                        btn.style.opacity = '0.5';
                        btn.style.cursor = 'not-allowed';
                    } else {
                        remInput.style.color = rem <= 5 ? '#f59e0b' : '#10b981';
                        btn.disabled = false;
                        btn.style.opacity = '1';
                        btn.style.cursor = 'pointer';
                    }
                } else {
                    nameInput.value = 'Student not found';
                    remInput.value  = '';
                    btn.disabled = true;
                    btn.style.opacity = '0.5';
                    btn.style.cursor = 'not-allowed';
                }
            });
    }, 400);
}
</script>