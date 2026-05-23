<?php
$pageTitle = 'Students List';
require_once '../../config/session.php';
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';
requireAdmin();

$conn = getConnection();

// Handle Delete
if (isset($_GET['delete'])) {
    $del_id = trim($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id_number = ? AND role = 'student'");
    $stmt->bind_param("s", $del_id);
    $stmt->execute();
    header('Location: student_list.php?msg=deleted');
    exit;
}

// Handle Reset All Sessions
if (isset($_POST['reset_sessions'])) {
    $conn->query("UPDATE users SET remaining_hours = 30 WHERE role = 'student'");
    header('Location: student_list.php?msg=reset');
    exit;
}

// Handle Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_submit'])) {
    $id     = trim($_POST['edit_id']);
    $fname  = trim($_POST['edit_firstname']);
    $lname  = trim($_POST['edit_lastname']);
    $mname  = trim($_POST['edit_middlename']);
    $course = trim($_POST['edit_course']);
    $year   = (int)$_POST['edit_year'];
    $email  = trim($_POST['edit_email']);
    $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, middle_name=?, course=?, course_level=?, email=? WHERE id_number=? AND role='student'");
    $stmt->bind_param("ssssiis", $fname, $lname, $mname, $course, $year, $email, $id);
    $stmt->execute();
    header('Location: student_list.php?msg=updated');
    exit;
}

// Fetch all students — stored as array before navbar overwrites $conn
$students_result = $conn->query("SELECT id_number, first_name, middle_name, last_name, course, course_level, email, remaining_hours FROM users WHERE role = 'student' ORDER BY last_name ASC");
$students = [];
while ($row = $students_result->fetch_assoc()) $students[] = $row;
?>
<?php require_once '../../includes/header.php'; ?>
<?php require_once '../../includes/admin_navbar.php'; ?>

<style>
.sl-wrap { padding: 2rem; font-family: 'Inter', sans-serif; }
.sl-title { font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:800; color:#1e1b4b; margin:0 0 1.25rem; }
.sl-toolbar { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem; }
.sl-toolbar-left { display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap; }
.sl-toolbar-right { display:flex; align-items:center; gap:0.5rem; }
.btn-purple { background:#4a1d96; color:#fff; border:none; border-radius:8px; padding:0.5rem 1.1rem; font-size:0.83rem; font-weight:700; font-family:'Poppins',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-purple:hover { background:#6d28d9; }
.btn-red { background:#dc2626; color:#fff; border:none; border-radius:8px; padding:0.5rem 1.1rem; font-size:0.83rem; font-weight:700; font-family:'Poppins',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-red:hover { background:#b91c1c; }
.btn-blue { background:#2563eb; color:#fff; border:none; border-radius:8px; padding:0.35rem 0.85rem; font-size:0.78rem; font-weight:700; font-family:'Inter',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-blue:hover { background:#1d4ed8; }
.btn-danger { background:#dc2626; color:#fff; border:none; border-radius:8px; padding:0.35rem 0.85rem; font-size:0.78rem; font-weight:700; font-family:'Inter',sans-serif; cursor:pointer; transition:background 0.15s; }
.btn-danger:hover { background:#b91c1c; }
.sl-search-wrap { display:flex; align-items:center; gap:0.5rem; font-size:0.85rem; color:#374151; }
.sl-search-wrap input { padding:0.4rem 0.75rem; border:1.5px solid #e5e7eb; border-radius:8px; font-size:0.85rem; font-family:'Inter',sans-serif; outline:none; color:#1e1b4b; }
.sl-search-wrap input:focus { border-color:#6d28d9; }
.sl-per-page { display:flex; align-items:center; gap:0.4rem; font-size:0.83rem; color:#374151; }
.sl-per-page select { padding:0.3rem 0.5rem; border:1.5px solid #e5e7eb; border-radius:6px; font-size:0.83rem; font-family:'Inter',sans-serif; outline:none; }
.sl-table-wrap { background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(74,29,150,0.08); overflow:hidden; }
table { width:100%; border-collapse:collapse; font-size:0.85rem; }
thead tr { background:#1e1b4b; }
th { padding:0.85rem 1rem; text-align:left; color:#fff; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.04em; white-space:nowrap; }
th:hover { background:#2d2570; }
th:focus { outline: none; background: #1e1b4b; }
th:active { outline: none; background: #1e1b4b; }
td { padding:0.75rem 1rem; color:#374151; border-top:1px solid #f3f4f6; }
tr:nth-child(even) td { background:#faf8ff; }
tr:hover td { background:#f5f3ff; }
.td-id { color:#4a1d96; font-weight:600; }
.sl-pagination { display:flex; align-items:center; justify-content:space-between; margin-top:1rem; font-size:0.83rem; color:#6b7280; flex-wrap:wrap; gap:0.5rem; }
.sl-page-btns { display:flex; gap:0.3rem; }
.sl-page-btns button { padding:0.3rem 0.7rem; border:1.5px solid #e5e7eb; border-radius:6px; background:#fff; color:#374151; font-size:0.8rem; cursor:pointer; font-family:'Inter',sans-serif; }
.sl-page-btns button.active { background:#4a1d96; color:#fff; border-color:#4a1d96; font-weight:700; }
.sl-page-btns button:hover:not(.active) { border-color:#4a1d96; color:#4a1d96; }
.flash { padding:0.6rem 1rem; border-radius:8px; font-size:0.83rem; margin-bottom:1rem; }
.flash.success { background:#dcfce7; color:#166534; }

/*buttons */
.btn-modal-cancel { padding:0.55rem 1.25rem; border-radius:8px; border:1.5px solid #e5e7eb; background:#fff; color:#374151; font-size:0.85rem; font-weight:600; cursor:pointer; font-family:'Inter',sans-serif; }
.btn-modal-cancel:hover { border-color:#4a1d96; color:#4a1d96; }

/* Edit Modal */
.edit-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:9999; align-items:center; justify-content:center; font-family:'Inter',sans-serif; }
.edit-overlay.open { display:flex; }
.edit-box { background:#fff; border-radius:16px; width:100%; max-width:500px; box-shadow:0 12px 40px rgba(74,29,150,0.18); overflow:hidden; }
.edit-header { display:flex; align-items:center; justify-content:space-between; padding:1.1rem 1.4rem; border-bottom:1px solid #e5e7eb; }
.edit-title { font-family:'Poppins',sans-serif; font-weight:700; font-size:1rem; color:#1e1b4b; }
.edit-close { background:none; border:1.5px solid #e5e7eb; border-radius:6px; width:28px; height:28px; cursor:pointer; font-size:1rem; color:#6b7280; display:flex; align-items:center; justify-content:center; }
.edit-close:hover { border-color:#4a1d96; color:#4a1d96; }
.edit-body { padding:1.25rem 1.4rem; display:flex; flex-direction:column; gap:0.85rem; }
.edit-row { display:grid; grid-template-columns:130px 1fr; align-items:center; gap:0.75rem; }
.edit-label { font-size:0.82rem; font-weight:600; color:#374151; text-align:right; }
.edit-input { padding:0.5rem 0.8rem; border:1.5px solid #e5e7eb; border-radius:8px; font-size:0.85rem; font-family:'Inter',sans-serif; color:#1e1b4b; outline:none; width:100%; box-sizing:border-box; transition:border-color 0.15s; }
.edit-input:focus { border-color:#6d28d9; }
.edit-input:disabled { background:#f9fafb; color:#6b7280; }
.edit-footer { display:flex; justify-content:flex-end; gap:0.75rem; padding:1rem 1.4rem; border-top:1px solid #e5e7eb; background:#faf8ff; }
</style>

<div class="sl-wrap">
  <h1 class="sl-title">Students Information</h1>

  <?php if (isset($_GET['msg'])): ?>
    <div class="flash success">
      <?= $_GET['msg'] === 'deleted' ? 'Student deleted successfully.' : ($_GET['msg'] === 'reset' ? 'All sessions reset to 30.' : 'Student updated successfully.') ?>
    </div>
  <?php endif; ?>

  <div class="sl-toolbar">
    <div class="sl-toolbar-left">
      <form method="POST" onsubmit="return confirm('Reset all student sessions to 30?');">
        <button type="submit" name="reset_sessions" class="btn-red">Reset All Session</button>
      </form>
      <div class="sl-per-page">
        <select id="perPage" onchange="renderTable()">
          <option value="10">10</option>
          <option value="25">25</option>
          <option value="50">50</option>
        </select>
        entries per page
      </div>
    </div>
    <div class="sl-toolbar-right">
      <div class="sl-search-wrap">
        Search: <input type="text" id="searchBox" oninput="renderTable()" placeholder="">
      </div>
    </div>
  </div>

  <div class="sl-table-wrap">
    <table id="studentTable">
      <thead>
        <tr>
          <th onclick="sortTable(0)">ID Number ▲</th>
          <th onclick="sortTable(1)">Name</th>
          <th onclick="sortTable(2)">Year Level</th>
          <th onclick="sortTable(3)">Course</th>
          <th onclick="sortTable(4)">Remaining Session</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="tableBody"></tbody>
    </table>
  </div>

  <div class="sl-pagination">
    <span id="paginationInfo"></span>
    <div class="sl-page-btns" id="pageButtons"></div>
  </div>
</div>

<!-- Edit Modal -->
<div class="edit-overlay" id="editModal">
  <div class="edit-box">
    <div class="edit-header">
      <span class="edit-title">Edit Student</span>
      <button class="edit-close" onclick="closeEdit()">×</button>
    </div>
    <form method="POST">
      <div class="edit-body">
        <input type="hidden" name="edit_submit" value="1">
        <input type="hidden" name="edit_id" id="editId">
        <div class="edit-row">
          <label class="edit-label">ID Number:</label>
          <input type="text" id="editIdDisplay" class="edit-input" disabled>
        </div>
        <div class="edit-row">
          <label class="edit-label">First Name:</label>
          <input type="text" name="edit_firstname" id="editFirstname" class="edit-input" required>
        </div>
        <div class="edit-row">
          <label class="edit-label">Middle Name:</label>
          <input type="text" name="edit_middlename" id="editMiddlename" class="edit-input">
        </div>
        <div class="edit-row">
          <label class="edit-label">Last Name:</label>
          <input type="text" name="edit_lastname" id="editLastname" class="edit-input" required>
        </div>
        <div class="edit-row">
          <label class="edit-label">Course:</label>
          <input type="text" name="edit_course" id="editCourse" class="edit-input">
        </div>
        <div class="edit-row">
          <label class="edit-label">Year Level:</label>
          <select name="edit_year" id="editYear" class="edit-input">
            <option value="1">Year 1</option>
            <option value="2">Year 2</option>
            <option value="3">Year 3</option>
            <option value="4">Year 4</option>
          </select>
        </div>
        <div class="edit-row">
          <label class="edit-label">Email:</label>
          <input type="email" name="edit_email" id="editEmail" class="edit-input" required>
        </div>
      </div>
      <div class="edit-footer">
        <button type="button" class="btn-modal-cancel" onclick="closeEdit()">Cancel</button>
        <button type="submit" class="btn-purple">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
const students = <?= json_encode($students) ?>;
let sortCol = 0, sortDir = 1, currentPage = 1;

function getName(s) {
    return s.last_name + ', ' + s.first_name + (s.middle_name ? ' ' + s.middle_name.charAt(0) + '.' : '');
}

function getVal(s, col) {
    switch(col) {
        case 0: return s.id_number;
        case 1: return getName(s).toLowerCase();
        case 2: return parseInt(s.course_level) || 0;
        case 3: return s.course || '';
        case 4: return parseInt(s.remaining_hours) || 0;
    }
    return '';
}

function sortTable(col) {
    if (sortCol === col) sortDir *= -1;
    else { sortCol = col; sortDir = 1; }
    currentPage = 1;
    renderTable();
}

function renderTable() {
    const q = document.getElementById('searchBox').value.toLowerCase();
    const perPage = parseInt(document.getElementById('perPage').value);

    let filtered = students.filter(s =>
        s.id_number.toLowerCase().includes(q) ||
        getName(s).toLowerCase().includes(q) ||
        (s.course || '').toLowerCase().includes(q) ||
        (s.email || '').toLowerCase().includes(q)
    );

    filtered.sort((a, b) => {
        const av = getVal(a, sortCol), bv = getVal(b, sortCol);
        if (av < bv) return -sortDir;
        if (av > bv) return sortDir;
        return 0;
    });

    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / perPage));
    if (currentPage > totalPages) currentPage = totalPages;
    const start = (currentPage - 1) * perPage;
    const page = filtered.slice(start, start + perPage);

    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = page.length === 0
        ? '<tr><td colspan="6" style="text-align:center;color:#9ca3af;padding:2rem;">No students found.</td></tr>'
        : page.map(s => `
            <tr>
                <td class="td-id">${s.id_number}</td>
                <td>${getName(s)}</td>
                <td>${s.course_level || '—'}</td>
                <td>${s.course || '—'}</td>
                <td>${s.remaining_hours}</td>
                <td style="display:flex;gap:0.4rem;">
                    <button class="btn-blue" onclick="openEdit(${JSON.stringify(s).replace(/"/g, '&quot;')})">Edit</button>
                    <a href="?delete=${encodeURIComponent(s.id_number)}" onclick="return confirm('Delete this student?')" class="btn-danger" style="text-decoration:none;display:inline-flex;align-items:center;">Delete</a>
                </td>
            </tr>`).join('');

    document.getElementById('paginationInfo').textContent =
        `Showing ${total === 0 ? 0 : start + 1} to ${Math.min(start + perPage, total)} of ${total} entries`;

    const pageDiv = document.getElementById('pageButtons');
    pageDiv.innerHTML = '';
    for (let i = 1; i <= totalPages; i++) {
        const btn = document.createElement('button');
        btn.textContent = i;
        if (i === currentPage) btn.classList.add('active');
        btn.onclick = () => { currentPage = i; renderTable(); };
        pageDiv.appendChild(btn);
    }
}

function openEdit(s) {
    document.getElementById('editId').value = s.id_number;
    document.getElementById('editIdDisplay').value = s.id_number;
    document.getElementById('editFirstname').value = s.first_name;
    document.getElementById('editMiddlename').value = s.middle_name || '';
    document.getElementById('editLastname').value = s.last_name;
    document.getElementById('editCourse').value = s.course || '';
    document.getElementById('editYear').value = s.course_level || 1;
    document.getElementById('editEmail').value = s.email || '';
    document.getElementById('editModal').classList.add('open');
}
function closeEdit() {
    document.getElementById('editModal').classList.remove('open');
}
document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) closeEdit();
});

renderTable();
</script>

<?php require_once '../../includes/footer.php'; ?>