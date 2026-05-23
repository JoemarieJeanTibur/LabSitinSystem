<?php
require_once 'config/session.php';
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect($_SESSION['role'] === 'admin' 
        ? APP_URL . '/admin/dashboard.php' 
        : APP_URL . '/student/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idno     = sanitize($_POST['idno'] ?? '');
    $password = $_POST['password'] ?? '';

    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id_number = ? LIMIT 1");
    $stmt->bind_param("s", $idno);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id_number'];
        $_SESSION['role']      = $user['role'] ?? 'student';
        $_SESSION['name']      = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['idno']      = $user['id_number'];
        redirect($_SESSION['role'] === 'admin' 
            ? APP_URL . '/admin/dashboard.php' 
            : APP_URL . '/student/dashboard.php');
    } else {
        $error = 'Invalid ID number or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — CCS Sit-in</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --purple:       #4a1d96;
            --purple-mid:   #6d28d9;
            --purple-light: #ede9fe;
            --gold:         #d97706;
            --white:        #ffffff;
            --text:         #1e1b4b;
            --text-muted:   #6b7280;
            --bg:           #f3f4f6;
            --border:       #e5e7eb;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── NAV ── */
        nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 60px;
            background: var(--white);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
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
        .nav-actions { display: flex; gap: 12px; align-items: center; }
        .btn-nav-login {
            padding: 8px 20px; border-radius: 8px;
            font-size: .875rem; font-weight: 600;
            color: var(--purple); background: transparent;
            border: 1.5px solid var(--purple);
            cursor: pointer; text-decoration: none;
            transition: background .2s;
        }
        .btn-nav-login:hover { background: var(--purple-light); }
        .btn-nav-register {
            padding: 8px 20px; border-radius: 8px;
            font-size: .875rem; font-weight: 600;
            color: var(--white); background: var(--purple);
            border: 1.5px solid var(--purple);
            cursor: pointer; text-decoration: none;
            transition: background .2s;
        }
        .btn-nav-register:hover { background: var(--purple-mid); }

        /* ── MAIN ── */
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 24px;
        }

        /* ── CARD ── */
        .login-card {
            background: var(--white);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(74,29,150,.12);
            width: 100%;
            max-width: 460px;
            overflow: hidden;
        }

        .card-header {
            background: var(--purple);
            padding: 32px 24px 28px;
            text-align: center;
        }
        .card-header-icon {
            width: 58px; height: 58px;
            background: rgba(255,255,255,.15);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
            font-size: 1.7rem;
        }
        .card-header h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.4rem; font-weight: 700;
            color: #fff; margin-bottom: 6px;
        }
        .card-header p { font-size: .85rem; color: rgba(255,255,255,.7); }

        .card-body { padding: 32px; }

        /* ── FORM ── */
        .form-group { margin-bottom: 20px; }
        label {
            display: block; font-size: .8rem;
            font-weight: 600; color: var(--text);
            margin-bottom: 6px;
        }
        .input-wrap {
            display: flex; align-items: center;
            border: 1.5px solid var(--border);
            border-radius: 8px; overflow: hidden;
            transition: border-color .2s, box-shadow .2s;
            background: var(--white);
        }
        .input-wrap:focus-within {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(74,29,150,.1);
        }
        .input-icon {
            padding: 0 12px;
            color: var(--text-muted);
            font-size: 1rem;
            user-select: none;
            flex-shrink: 0;
        }
        .input-wrap input {
            flex: 1; border: none; outline: none;
            padding: 11px 12px 11px 0;
            font-family: 'Inter', sans-serif;
            font-size: .875rem; color: var(--text);
            background: transparent;
            min-width: 0;
        }
        .input-wrap input::placeholder { color: #9ca3af; }
        .toggle-pw {
            padding: 0 12px; cursor: pointer;
            color: var(--text-muted); font-size: .95rem;
            user-select: none; flex-shrink: 0;
        }

        .row-options {
            display: flex; align-items: center;
            justify-content: space-between;
            margin-bottom: 24px; font-size: .8rem;
        }
        .remember {
            display: flex; align-items: center; gap: 6px;
            color: var(--text-muted); cursor: pointer;
            font-weight: 500;
        }
        .remember input { accent-color: var(--purple); cursor: pointer; }
        .forgot {
            color: var(--purple); text-decoration: none;
            font-weight: 600; font-size: .8rem;
        }
        .forgot:hover { text-decoration: underline; }

        .btn-login {
            width: 100%; padding: 13px;
            background: var(--gold); color: var(--white);
            border: none; border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem; font-weight: 700;
            cursor: pointer; letter-spacing: .5px;
            transition: background .2s, transform .15s;
            display: flex; align-items: center;
            justify-content: center; gap: 8px;
        }
        .btn-login:hover { background: #d97706; transform: translateY(-1px); }

        .divider {
            display: flex; align-items: center;
            gap: 12px; margin: 22px 0;
            font-size: .75rem; color: #9ca3af;
            text-transform: uppercase; letter-spacing: .5px;
        }
        .divider::before, .divider::after {
            content: ''; flex: 1;
            border-top: 1px solid var(--border);
        }

        .card-footer-text {
            text-align: center; font-size: .85rem;
            color: var(--text-muted); line-height: 1.7;
        }
        .card-footer-text a {
            color: var(--purple); font-weight: 700;
            text-decoration: none;
        }
        .card-footer-text a:hover { text-decoration: underline; }

        .secured-note {
            text-align: center; font-size: .75rem;
            color: #9ca3af; padding: 18px 0 4px;
            display: flex; align-items: center;
            justify-content: center; gap: 5px;
        }

        .alert-error {
            background: #fef2f2; border: 1px solid #fca5a5;
            color: #991b1b; border-radius: 8px;
            padding: 10px 14px; font-size: .85rem;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 8px;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 560px) {
            nav { padding: 14px 20px; }
            .nav-links { display: none; }
            .card-body { padding: 24px 20px; }
        }
    </style>
</head>
<body>

<!-- NAV -->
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

<!-- MAIN -->
<main>
    <div class="login-card">

        <div class="card-header">
            <h2>Welcome Back</h2>
            <p>Please enter your credentials to access the system</p>
        </div>

        <div class="card-body">

            <?php if ($error): ?>
                <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php
            // Show flash message from register redirect
            $flash = getFlashMessage();
            if ($flash): ?>
                <div class="alert-error" style="background:#f0fdf4;border-color:#86efac;color:#166534;">
                    ✅ <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
               <div class="form-group">
                    <label for="idno">ID Number</label>
                    <div class="input-wrap">
                        <input type="text" id="idno" name="idno"
                               placeholder="Enter your student ID" required
                               value="<?= htmlspecialchars($_POST['idno'] ?? '') ?>"
                               autocomplete="username" style="padding:11px 12px;">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <input type="password" id="password" name="password"
                               placeholder="••••••••" required
                               autocomplete="current-password" style="padding:11px 12px;">
                        <span class="toggle-pw" id="togglePw" style="padding:0 12px; cursor:pointer; color:#6b7280; display:flex; align-items:center;">
                            <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                    </div>
                </div>

                <div class="row-options">
                    <label class="remember">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="#" class="forgot">Forgot password?</a>
                </div>

                <button type="submit" class="btn-login">
                    Login <span>→</span>
                </button>
            </form>

            <div class="divider">or</div>

            <p class="card-footer-text">
                Don't have an account?
                <a href="register.php">Register</a>
            </p>

            
        </div>
    </div>
</main>

<script>
    // Password toggle
    document.getElementById('togglePw').addEventListener('click', function () {
        var input = document.getElementById('password');
        if (input.type === 'password') {
            input.type = 'text';
            document.getElementById('eyeIcon').style.opacity = '0.5';
        } else {
            input.type = 'password';
            document.getElementById('eyeIcon').style.opacity = '1';
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>