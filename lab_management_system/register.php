<?php
$pageTitle = 'Register';
require_once 'config/session.php';
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    redirect(APP_URL . '/login.php');
}

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'idno'       => sanitize($_POST['idno']       ?? ''),
        'lastname'   => sanitize($_POST['lastname']   ?? ''),
        'firstname'  => sanitize($_POST['firstname']  ?? ''),
        'middlename' => sanitize($_POST['middlename'] ?? ''),
        'course'     => sanitize($_POST['course']     ?? ''),
        'year_level' => sanitize($_POST['year_level'] ?? ''),
        'email'      => sanitize($_POST['email']      ?? ''),
        'address'    => sanitize($_POST['address']    ?? ''),
    ];
    $password        = $_POST['password']        ?? '';
    $repeat_password = $_POST['repeat_password'] ?? '';

    if (empty($old['idno']))       $errors[] = 'ID Number is required.';
    if (empty($old['lastname']))   $errors[] = 'Last name is required.';
    if (empty($old['firstname']))  $errors[] = 'First name is required.';
    if (empty($old['course']))     $errors[] = 'Course is required.';
    if (empty($old['year_level'])) $errors[] = 'Year level is required.';
    if (empty($old['email']) || !filter_var($old['email'], FILTER_VALIDATE_EMAIL))
                                   $errors[] = 'A valid email is required.';
    if (empty($old['address']))    $errors[] = 'Address is required.';
    if (strlen($password) < 8)     $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $repeat_password) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT id_number FROM users WHERE id_number = ? OR email = ? LIMIT 1");
        $stmt->bind_param("ss", $old['idno'], $old['email']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'ID Number or Email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("
                INSERT INTO users
                    (id_number, last_name, first_name, middle_name, course, course_level, email, address, password, remaining_hours, role)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 30, 'student')
            ");
            $stmt->bind_param("sssssssss",
                $old['idno'], $old['lastname'], $old['firstname'],
                $old['middlename'], $old['course'], $old['year_level'],
                $old['email'], $old['address'], $hashed
            );
            if ($stmt->execute()) {
                flashMessage('success', 'Registration successful! You can now log in.');
                redirect(APP_URL . '/login.php');
            } else {
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — CCS Sit-in</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --purple:      #4a1d96;
            --purple-mid:  #6d28d9;
            --purple-light:#ede9fe;
            --gold:        #d97706;
            --white:       #ffffff;
            --text:        #1e1b4b;
            --text-muted:  #6b7280;
            --bg:          #f3f4f6;
            --border:      #e5e7eb;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* NAV */
        nav {
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 16px 60px;
            background: var(--white);
            border-bottom: 1px solid var(--border);
        }
        .nav-brand img {
            width: 36px;
            height: 36px;
            object-fit: contain;
        }
        .nav-brand {
            display: flex; align-items: center; gap: 8px;
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
            font-weight: 700; font-size: 1rem;
            color: var(--purple);
        }
        .nav-links { display: flex; gap: 32px; list-style: none; }
        .nav-links a {
            text-decoration: none; font-size: .875rem;
            color: var(--text-muted); font-weight: 500;
            transition: color .2s;
        }
        .nav-links a:hover { color: var(--purple); }
        .nav-actions { display: flex; gap: 12px; }
        .btn-nav-login {
            padding: 8px 20px; border-radius: 8px;
            font-size: .875rem; font-weight: 600;
            color: var(--purple); background: transparent;
            border: none; cursor: pointer; text-decoration: none;
        }
        .btn-nav-login:hover { background: var(--purple-light); }
        .btn-nav-register {
            padding: 8px 20px; border-radius: 8px;
            font-size: .875rem; font-weight: 600;
            color: var(--white); background: var(--purple);
            border: none; cursor: pointer; text-decoration: none;
        }
        .btn-nav-register:hover { background: var(--purple-mid); }


        /* MAIN */
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 24px;
        }

        /* CARD */
        .reg-card {
            background: var(--white);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(74,29,150,.10);
            width: 100%; max-width: 560px;
            padding: 36px 40px;
            border-top: 5px solid var(--purple);
        }

        .reg-card h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem; font-weight: 800;
            color: var(--purple); margin-bottom: 4px;
        }
        .reg-card .subtitle {
            font-size: .85rem; color: var(--text-muted);
            margin-bottom: 28px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
        }
        .form-group { margin-bottom: 16px; }
        .form-group.full { grid-column: 1 / -1; }

        label {
            display: block; font-size: .78rem;
            font-weight: 600; color: var(--text);
            margin-bottom: 5px;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        select,
        textarea {
            width: 100%; padding: 9px 12px;
            border: 1.5px solid var(--border);
            border-radius: 7px; outline: none;
            font-family: 'Inter', sans-serif;
            font-size: .875rem; color: var(--text);
            background: var(--white);
            transition: border-color .2s, box-shadow .2s;
        }
        input:focus, select:focus, textarea:focus {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(74,29,150,.08);
        }
        input::placeholder, textarea::placeholder { color: #9ca3af; }
        select { cursor: pointer; }
        textarea { resize: vertical; min-height: 72px; }

        .btn-register {
            width: 100%; padding: 13px;
            background: var(--gold); color: var(--white);
            border: none; border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: .95rem; font-weight: 700;
            letter-spacing: 1px; text-transform: uppercase;
            cursor: pointer; margin-top: 8px;
            transition: background .2s, transform .15s;
        }
        .btn-register:hover { background: #b45309; transform: translateY(-1px); }

        .login-link {
            text-align: center; font-size: .85rem;
            color: var(--text-muted); margin-top: 16px;
        }
        .login-link a {
            color: var(--purple); font-weight: 600;
            text-decoration: none;
        }
        .login-link a:hover { text-decoration: underline; }

        .alert-error {
            background: #fef2f2; border: 1px solid #fca5a5;
            color: #991b1b; border-radius: 8px;
            padding: 10px 14px; font-size: .85rem;
            margin-bottom: 20px;
        }

        .req { color: var(--gold); }

        @media (max-width: 600px) {
            nav { padding: 14px 20px; }
            .nav-links { display: none; }
            .reg-card { padding: 28px 20px; }
            .form-row, .form-row-3 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<nav>
    <a class="nav-brand" href="<?= APP_URL ?>">
        <img src="assets/img/CCS_LOGO.jpg" alt="CCS Logo">
        <span class="nav-brand-name">CCS Sit-in Monitoring System</span>
    </a>
    
    <ul class="nav-links">
        <li><a href="<?= APP_URL ?>">Home</a></li>
        <li><a href="<?= APP_URL ?>#about">About</a></li>
        <li><a href="<?= APP_URL ?>#labs">Labs</a></li>
        <li><a href="<?= APP_URL ?>#contact">Contact</a></li>
    </ul>
    <div class="nav-actions">
        <a href="<?= APP_URL ?>/login.php"    class="btn-nav-login">Login</a>
        <a href="<?= APP_URL ?>/register.php" class="btn-nav-register">Register</a>
    </div>
</nav>


<main>
    <div class="reg-card">
        <a href="<?= APP_URL ?>" style="
        display:inline-flex; align-items:center; gap:6px;
        font-size:0.83rem; font-weight:600; color:#4a1d96;
        text-decoration:none; margin-bottom:16px;
        opacity:0.8; transition:opacity .15s;
    " onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='.8'">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
        </svg>
        Back
    </a>
        <h2>Student Registration</h2>
        <p class="subtitle">Put your details below to continue.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert-error">
                <?php foreach ($errors as $e): ?>
                    <div>• <?= $e ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>

            <!-- ID Number + Email -->
            <div class="form-row">
                <div class="form-group">
                    <label>ID Number <span class="req">*</span></label>
                    <input type="text" name="idno" placeholder="e.g. 21-0001"
                           value="<?= htmlspecialchars($old['idno'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Email Address <span class="req">*</span></label>
                    <input type="email" name="email" placeholder="name@gmail.com"
                           value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                </div>
            </div>

            <!-- Last, First, Middle -->
            <div class="form-row-3">
                <div class="form-group">
                    <label>Last Name <span class="req">*</span></label>
                    <input type="text" name="lastname" placeholder="Dela Cruz"
                           value="<?= htmlspecialchars($old['lastname'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>First Name <span class="req">*</span></label>
                    <input type="text" name="firstname" placeholder="Juan"
                           value="<?= htmlspecialchars($old['firstname'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Middle Name</label>
                    <input type="text" name="middlename" placeholder="Reyes"
                           value="<?= htmlspecialchars($old['middlename'] ?? '') ?>">
                </div>
            </div>

            <!-- Year Level + Course -->
            <div class="form-row">
                <div class="form-group">
                    <label>Course Level <span class="req">*</span></label>
                    <select name="year_level" required>
                        <option value="" disabled <?= empty($old['year_level']) ? 'selected' : '' ?>>Select Year Level</option>
                        <?php foreach (['1st Year'=>1,'2nd Year'=>2,'3rd Year'=>3,'4th Year'=>4] as $label => $val):
                            $sel = (($old['year_level'] ?? '') == $val) ? 'selected' : ''; ?>
                            <option value="<?= $val ?>" <?= $sel ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Course <span class="req">*</span></label>
                    <select name="course" required>
                        <option value="" disabled <?= empty($old['course']) ? 'selected' : '' ?>>Select your course</option>
                        <?php foreach ([
                            'BS Information Technology',
                            'BS Computer Science',
                        ] as $c):
                            $sel = (($old['course'] ?? '') === $c) ? 'selected' : ''; ?>
                            <option value="<?= $c ?>" <?= $sel ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Address -->
            <div class="form-group">
                <label>Permanent Address <span class="req">*</span></label>
                <textarea name="address"
                          placeholder="Street, Barangay, City, Province"><?= htmlspecialchars($old['address'] ?? '') ?></textarea>
            </div>

            <!-- Password + Repeat -->
            <div class="form-row">
                <div class="form-group">
                    <label>Password <span class="req">*</span></label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label>Repeat Password <span class="req">*</span></label>
                    <input type="password" name="repeat_password" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn-register">Register</button>
        </form>

        <p class="login-link">
            Already have an account? <a href="<?= APP_URL ?>/login.php">Login here</a>
        </p>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>