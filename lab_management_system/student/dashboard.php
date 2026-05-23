<?php
require_once '../config/session.php';
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    redirect(APP_URL . '/login.php');
}

$studentId = $_SESSION['user_id'];
$conn = getConnection();

// Fetch announcements for right panel
$announcements = [];
$ann_result = $conn->query("
    SELECT a.title, a.content, a.created_at, u.first_name, u.last_name
    FROM announcements a
    LEFT JOIN users u ON u.id_number = a.created_by
    WHERE a.recipient_id IS NULL
    AND a.title NOT LIKE '%Points Awarded%'
    ORDER BY a.created_at DESC LIMIT 10
");

if ($ann_result) {
    while ($row = $ann_result->fetch_assoc()) $announcements[] = $row;
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id_number = ? LIMIT 1");
$stmt->bind_param("s", $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    session_destroy();
    redirect(APP_URL . '/login.php');
}

$student_name = trim($student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] . ' ' : '') . $student['last_name']);
$student_initial = strtoupper(substr($student['first_name'], 0, 1));
$student_course  = $student['course'] ?? 'Not Specified';
$student_year    = $student['course_level'] ?? 'N/A';
$student_sessions_remaining = $student['remaining_hours'] ?? 0;
$student_photo   = $student['profile_picture'] ?? '';

// Handle save profile
$upload_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $email   = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $year    = (int)($_POST['year_level'] ?? $student_year);
    $photo_path = $student_photo;

    // Handle File Upload
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['name'] !== '') {
        if ($_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/profiles/';
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0777, true)) {
                    $upload_error = "Failed to create upload directory.";
                }
            }
            
            if (!$upload_error) {
                $file_ext = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
                
                if (in_array($file_ext, $allowed_exts)) {
                    $new_filename = $studentId . '_' . time() . '.' . $file_ext;
                    $dest_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $dest_path)) {
                        // Delete old photo if exists
                        if ($student_photo && file_exists('../' . $student_photo)) {
                            unlink('../' . $student_photo);
                        }
                        $photo_path = 'uploads/profiles/' . $new_filename;
                    } else {
                        $upload_error = "Server failed to move the uploaded file. Check folder permissions.";
                    }
                } else {
                    $upload_error = "Invalid file type. Only JPG, PNG, and WebP are allowed.";
                }
            }
        } else {
            $upload_error = "Upload error code: " . $_FILES['profile_photo']['error'];
            // 1 = exceeds upload_max_filesize, 2 = exceeds max_file_size in form, 
            // 3 = partial upload, 4 = no file, 6 = missing tmp folder, 7 = failed write to disk
        }
    }

    if (!$upload_error) {
        $upd = $conn->prepare("UPDATE users SET email=?, address=?, course_level=?, profile_picture=? WHERE id_number=?");
        if ($upd) {
            $upd->bind_param("ssiss", $email, $address, $year, $photo_path, $studentId);
            $upd->execute();
            header('Location: ' . $_SERVER['PHP_SELF'] . '?success=1');
            exit;
        }
    }
}

$pageTitle = 'Student Dashboard';
$bodyClass = 'labmonitor-theme';
require_once '../includes/header.php';
?>
<?php require_once '../includes/navbar.php'; ?>

<div class="page-container">

  <aside class="sidebar">
    <div class="sidebar-heading">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Student Information
    </div>
    <div class="profile-avatar" style="<?= $student_photo ? "background-image:url('../$student_photo'); background-size:cover; background-position:center; border:none;" : "" ?>">
      <?php if (!$student_photo): ?>
        <svg width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path d="M12 14l9-5-9-5-9 5 9 5z"/><path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
      <?php endif; ?>
    </div>

    <button type="button" class="btn-edit-profile" onclick="toggleProfileModal(true)">
      <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" style="color:#ef4444;"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
      Edit Profile
    </button>

    <div class="info-list">
      <div class="info-item">
        <span class="info-icon"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M14 9l2 2m0 0l-2 2m2-2H8m13 1a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>
        <div><span class="info-label">Full Name</span><br><span class="info-value"><?= htmlspecialchars($student_name) ?></span></div>
      </div>
      <div class="info-item">
        <span class="info-icon"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="16" rx="2" stroke-width="2.5"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
        <div><span class="info-label">ID Number</span><br><span class="info-value"><?= htmlspecialchars($student['id_number'] ?? $studentId) ?></span></div>
      </div>
      <div class="info-item">
        <span class="info-icon"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M12 14l9-5-9-5-9 5 9 5z"/><path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg></span>
        <div><span class="info-label">Course</span><br><span class="info-value"><?= htmlspecialchars($student_course) ?></span></div>
      </div>
      <div class="info-item">
        <span class="info-icon"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
        <div><span class="info-label">Year Level</span><br><span class="info-value"><?= htmlspecialchars($student_year) ?></span></div>
      </div>
      <div class="info-item">
        <span class="info-icon"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></span>
        <div><span class="info-label">Email</span><br><span class="info-value" style="font-size:0.82rem;font-weight:500;"><?= htmlspecialchars($student['email'] ?? '') ?></span></div>
      </div>
      <div class="info-item">
        <span class="info-icon"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg></span>
        <div><span class="info-label">Address</span><br><span class="info-value"><?= htmlspecialchars($student['address'] ?? '') ?></span></div>
      </div>
    </div>

    <div class="sessions-pill">
      <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      Sessions Remaining: <?= (int)$student_sessions_remaining ?>
    </div>
  </aside>

  <div class="main-content">
    <div class="action-grid">
      <a href="#" class="action-card purple">
        <div class="ac-icon-box"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2M5 21H3m12-7v3m0-3V9m0 4H9M9 9h.01M13 9h.01"/></svg></div>
        <div class="ac-text-group"><div class="ac-title">Reserve Lab</div><div class="ac-desc">Book your preferred PC station.</div></div>
      </a>
      <a href="pages/sitin_history.php" class="action-card grey">
        <div class="ac-icon-box"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/></svg></div>
        <div class="ac-text-group"><div class="ac-title">View History</div><div class="ac-desc">Check your previous lab logs.</div></div>
      </a>
      <a href="pages/leaderboard.php" class="action-card grey">
        <div class="ac-icon-box"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0h6m2 0v-8a2 2 0 012-2h2a2 2 0 012 2v8a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg></div>
        <div class="ac-text-group"><div class="ac-title">Leaderboard</div><div class="ac-desc">See top active lab users.</div></div>
      </a>
    </div>

    <div class="inner-workspace"></div>

        <div class="rules-container" style="margin-top: 1.25rem;">
      <div class="rules-header">
        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        Lab Rules & Regulations
      </div>
      <ul class="rules-list">
        <li class="rule-item"><span class="rule-bullet">1</span><div class="rule-content">Maintain silence, proper decorum, and discipline inside the laboratory.</div></li>
        <li class="rule-item"><span class="rule-bullet">2</span><div class="rule-content">Games are not allowed inside the lab.</div></li>
        <li class="rule-item"><span class="rule-bullet">3</span><div class="rule-content">Surfing the Internet is allowed only with the permission of the instructor.</div></li>
        <li class="rule-item"><span class="rule-bullet">4</span><div class="rule-content">Getting access to other websites not related to the course is strictly prohibited.</div></li>
        <li class="rule-item"><span class="rule-bullet">5</span><div class="rule-content">Deleting computer files and changing the set-up of the computer is a major offense.</div></li>
        <li class="rule-item"><span class="rule-bullet">6</span><div class="rule-content">Observe computer time usage carefully. A fifteen-minute allowance is given for each use.</div></li>
        <li class="rule-item"><span class="rule-bullet">7</span><div class="rule-content">Observe proper decorum while inside the laboratory.
          <ul>
            <li>Do not get inside the lab unless the instructor is present.</li>
            <li>All bags and knapsacks must be deposited at the counter.</li>
            <li>Follow the seating arrangement of your instructor.</li>
            <li>At the end of class, all software programs must be closed.</li>
            <li>Return all chairs to their proper places after using.</li>
          </ul>
        </div></li>
        <li class="rule-item"><span class="rule-bullet">8</span><div class="rule-content">Chewing gum, eating, drinking, smoking, and vandalism are prohibited inside the lab.</div></li>
        <li class="rule-item"><span class="rule-bullet">9</span><div class="rule-content">Anyone causing a continual disturbance will be asked to leave the lab.</div></li>
        <li class="rule-item"><span class="rule-bullet">10</span><div class="rule-content">Persons exhibiting hostile or threatening behavior will be asked to leave the lab.</div></li>
      </ul>
    </div>
  </div>

  <div class="right-panel">
    <div class="panel-header">
      <div class="panel-title">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M11 5.882A3.5 3.5 0 0114.5 9.382v3.236a3.5 3.5 0 01-3.5 3.5m0-10.236A3.486 3.486 0 008.5 4H7.5a3.5 3.5 0 00-3.5 3.5v2m14 3.5h.01M17 16.5H16.5"/></svg>
        Announcements
      </div>
    </div>

    <div style="display:flex; flex-direction:column; gap:0.85rem; overflow-y:auto;">
      <?php if (empty($announcements)): ?>
        <p style="font-size:0.82rem; color:#9ca3af; padding:0.5rem 0;">No announcements yet.</p>
      <?php else: foreach ($announcements as $ann): ?>
        <div style="border-bottom:1px solid #ede9fe; padding-bottom:0.75rem;">
          <div style="font-size:0.72rem; font-weight:700; color:#4a1d96; margin-bottom:0.2rem;">
            <?= htmlspecialchars($ann['first_name'] . ' ' . $ann['last_name']) ?>
            &nbsp;|&nbsp;
            <?= date('M d, Y', strtotime($ann['created_at'])) ?>
          </div>
          <div style="font-size:0.83rem; font-weight:600; color:#1e1b4b; margin-bottom:0.15rem;">
            <?= htmlspecialchars($ann['title']) ?>
          </div>
          <div style="font-size:0.79rem; color:#6b7280; line-height:1.5;">
            <?= htmlspecialchars($ann['content']) ?>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<!-- Edit Profile Modal -->
<style>
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 9999;
    align-items: center;
    justify-content: center;
}
.modal-overlay.open { display: flex; }
.modal-box {
    background: #fff;
    border-radius: 16px;
    width: 100%;
    max-width: 560px;
    box-shadow: 0 12px 40px rgba(74,29,150,0.18);
    overflow: hidden;
    font-family: 'Inter', sans-serif;
}
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.4rem;
    border-bottom: 1px solid #e5e7eb;
}
.modal-title {
    font-family: 'Poppins', sans-serif;
    font-weight: 700;
    font-size: 1rem;
    color: #1e1b4b;
}
.modal-close {
    background: none;
    border: none;
    cursor: pointer;
    color: #9ca3af;
    padding: 4px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    transition: color 0.15s;
}
.modal-close:hover { color: #1e1b4b; }
.modal-body { padding: 1.25rem 1.4rem; }
.ep-layout {
    display: flex;
    gap: 1.25rem;
    align-items: flex-start;
}
.ep-photo {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
    flex-shrink: 0;
}
.ep-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: #ede9fe;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    color: #6d28d9;
}
.ep-cam {
    position: absolute;
    bottom: 2px; right: 2px;
    width: 22px; height: 22px;
    background: #4a1d96;
    border-radius: 50%;
    border: 2px solid #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    cursor: pointer;
}
.ep-upload-lbl {
    font-size: 0.72rem;
    font-weight: 700;
    color: #4a1d96;
    cursor: pointer;
    text-align: center;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
.ep-fields {
    flex: 1;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}
.ep-group { display: flex; flex-direction: column; gap: 0.25rem; }
.ep-group.full { grid-column: 1 / -1; }
.ep-group label {
    font-size: 0.68rem;
    font-weight: 700;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.ep-group input,
.ep-group select,
.ep-group textarea {
    padding: 0.5rem 0.75rem;
    border: 1.5px solid #e5e7eb;
    border-radius: 8px;
    font-size: 0.83rem;
    color: #1e1b4b;
    font-family: 'Inter', sans-serif;
    background: #fff;
    outline: none;
    transition: border-color 0.15s;
    width: 100%;
    box-sizing: border-box;
}
.ep-group input:focus,
.ep-group select:focus,
.ep-group textarea:focus { border-color: #6d28d9; }
.ep-group input:disabled { background: #f9fafb; color: #6b7280; cursor: not-allowed; }
.ep-group textarea { resize: vertical; min-height: 60px; }
.modal-footer {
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
    font-size: 0.83rem;
    font-weight: 600;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: border-color 0.15s;
}
.btn-modal-cancel:hover { border-color: #4a1d96; color: #4a1d96; }
.btn-modal-save {
    padding: 0.55rem 1.4rem;
    border-radius: 8px;
    border: none;
    background: #4a1d96;
    color: #fff;
    font-size: 0.83rem;
    font-weight: 700;
    cursor: pointer;
    font-family: 'Poppins', sans-serif;
    transition: background 0.15s;
}
.btn-modal-save:hover { background: #6d28d9; }
</style>

<div class="modal-overlay" id="profileModal">
    <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title">Edit Profile</span>
      <button type="button" class="modal-close" onclick="toggleProfileModal(false)">
        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path d="M6 18L18 6M6 6l12 12"/>
        </svg>
      </button>
    </div>

    <form method="POST" action="" enctype="multipart/form-data" style="margin:0;">
      <div class="modal-body">
        <?php if ($upload_error): ?>
          <div style="background:#fee2e2; color:#991b1b; padding:0.75rem; border-radius:8px; margin-bottom:1rem; font-size:0.82rem; font-weight:600;">
            ⚠️ <?= $upload_error ?>
          </div>
        <?php endif; ?>
        <?php if (isset($_GET['success'])): ?>
          <div style="background:#dcfce7; color:#166534; padding:0.75rem; border-radius:8px; margin-bottom:1rem; font-size:0.82rem; font-weight:600;">
            ✅ Profile updated successfully!
          </div>
        <?php endif; ?>

        <div class="ep-layout">

          <div class="ep-photo">
            <div class="ep-avatar" id="avatarPreview" style="<?= $student_photo ? "background-image:url('../$student_photo'); background-size:cover; background-position:center;" : "" ?>">
              <?php if (!$student_photo): ?>
                <svg width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                  <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                  <circle cx="12" cy="7" r="4"/>
                </svg>
              <?php endif; ?>
              <label class="ep-cam">
                <input type="file" name="profile_photo" id="profilePhotoInput" hidden accept="image/*" onchange="previewImage(this)">
                <svg width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                  <circle cx="12" cy="13" r="3"/>
                </svg>
              </label>
            </div>
            <span class="ep-upload-lbl">Upload New Image</span>
          </div>

          <div class="ep-fields">
            <div class="ep-group">
              <label>Full Name</label>
              <input type="text" value="<?= htmlspecialchars($student_name) ?>" disabled />
            </div>
            <div class="ep-group">
              <label>ID Number</label>
              <input type="text" value="<?= htmlspecialchars($student['id_number'] ?? $studentId) ?>" disabled />
            </div>
            <div class="ep-group">
              <label>Course</label>
              <input type="text" value="<?= htmlspecialchars($student_course) ?>" disabled />
            </div>
            <div class="ep-group">
              <label>Year Level</label>
              <select name="year_level">
                <?php foreach ([1=>'Year 1',2=>'Year 2',3=>'Year 3',4=>'Year 4'] as $val => $label): ?>
                  <option value="<?= $val ?>" <?= (int)$student_year === $val ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="ep-group full">
              <label>Email</label>
              <input type="email" name="email" value="<?= htmlspecialchars($student['email'] ?? '') ?>" required />
            </div>
            <div class="ep-group full">
              <label>Address</label>
              <textarea name="address" required><?= htmlspecialchars($student['address'] ?? '') ?></textarea>
            </div>
          </div>

        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-modal-cancel" onclick="toggleProfileModal(false)">Cancel</button>
        <button type="submit" name="save_profile" class="btn-modal-save">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleProfileModal(show) {
  const modal = document.getElementById('profileModal');
  if (show) {
    modal.classList.add('open');
  } else {
    modal.classList.remove('open');
  }
}

// Keep modal open if error or success exists
<?php if ($upload_error || isset($_GET['success'])): ?>
document.addEventListener('DOMContentLoaded', () => toggleProfileModal(true));
<?php endif; ?>

document.getElementById('profileModal').addEventListener('click', function(e) {
  if (e.target === this) toggleProfileModal(false);
});

function previewImage(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const preview = document.getElementById('avatarPreview');
      preview.style.backgroundImage = `url('${e.target.result}')`;
      preview.style.backgroundSize = 'cover';
      preview.style.backgroundPosition = 'center';
      
      // Remove the default user SVG icon if it exists
      const userIcon = preview.querySelector('svg:not(.ep-cam svg)');
      if (userIcon) userIcon.style.display = 'none';
    }
    reader.readAsDataURL(input.files[0]);
  }
}
</script>

<?php require_once '../includes/footer.php'; ?>