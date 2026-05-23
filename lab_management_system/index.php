<?php
$pageTitle = 'Home';
require_once 'config/session.php';
require_once 'config/constants.php';

if (isset($_SESSION['user_id'])) {
    $url = $_SESSION['role'] === 'admin' ? '/admin/dashboard.php' : '/student/dashboard.php';
    header('Location: ' . APP_URL . $url);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CCS Sit-in Monitoring System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --purple:      #4a1d96;
            --purple-mid:  #6d28d9;
            --purple-light:#ede9fe;
            --gold:        #d97706;
            --gold-light:  #fef3c7;
            --white:       #ffffff;
            --text:        #1e1b4b;
            --text-muted:  #6b7280;
            --bg:          #fafaf7;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ── NAVBAR ── */
        nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 60px;
            background: var(--white);
            border-bottom: 1px solid #e5e7eb;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .nav-brand img {
            width: 36px;
            height: 36px;
            object-fit: contain;
        }

        .nav-brand-name {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            color: var(--purple);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 32px;
            list-style: none;
        }

        .nav-links a {
            text-decoration: none;
            font-size: .9rem;
            color: var(--text-muted);
            font-weight: 500;
            transition: color .2s;
        }

        .nav-links a:hover,
        .nav-links a.active { color: var(--purple); }

        .nav-links a.active {
            border-bottom: 2px solid var(--purple);
            padding-bottom: 2px;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-login {
            padding: 8px 20px;
            border-radius: 8px;
            font-size: .875rem;
            font-weight: 600;
            color: var(--purple);
            background: transparent;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: background .2s;
        }

        .btn-login:hover { background: var(--purple-light); }

        .btn-register {
            padding: 8px 20px;
            border-radius: 8px;
            font-size: .875rem;
            font-weight: 600;
            color: var(--white);
            background: var(--purple);
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: background .2s;
        }

        .btn-register:hover { background: var(--purple-mid); }

        /* ── HERO ── */
        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 70px 60px 60px;
            min-height: calc(100vh - 73px);
            gap: 40px;
            background: linear-gradient(160deg, #fffdf5 0%, #f5f0ff 100%);
            position: relative;
            overflow: hidden;
        }

        /* subtle dot grid background */
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(circle, #d8b4fe 1px, transparent 1px);
            background-size: 28px 28px;
            opacity: .18;
            pointer-events: none;
        }

        .hero-left {
            flex: 1;
            max-width: 500px;
            position: relative;
            z-index: 1;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--purple-light);
            color: var(--purple);
            font-size: .78rem;
            font-weight: 600;
            padding: 5px 14px;
            border-radius: 999px;
            margin-bottom: 22px;
            border: 1px solid #c4b5fd;
        }

        .hero-badge::before { content: '⊕'; font-size: .85rem; }

        .hero-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2.8rem;
            font-weight: 800;
            line-height: 1.15;
            margin-bottom: 18px;
            color: var(--text);
        }

        .hero-title span { color: var(--purple); }

        .hero-desc {
            font-size: .95rem;
            color: var(--text-muted);
            line-height: 1.7;
            margin-bottom: 36px;
            max-width: 420px;
        }

        .hero-buttons {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .btn-hero-primary {
            padding: 13px 28px;
            background: var(--purple);
            color: #fff;
            border-radius: 10px;
            font-weight: 700;
            font-size: .95rem;
            text-decoration: none;
            transition: background .2s, transform .15s;
        }

        .btn-hero-primary:hover { background: var(--purple-mid); transform: translateY(-1px); }

        .btn-hero-secondary {
            padding: 13px 28px;
            background: var(--gold);
            color: #fff;
            border-radius: 10px;
            font-weight: 700;
            font-size: .95rem;
            text-decoration: none;
            transition: background .2s, transform .15s;
        }

        .btn-hero-secondary:hover { background: #b45309; transform: translateY(-1px); }

        /* ── HERO IMAGE BLOCK ── */
        .hero-right {
            flex: 1;
            max-width: 420px;
            position: relative;
            z-index: 1;
        }

        /* gold accent square behind the image */
        .hero-right::before {
            content: '';
            position: absolute;
            width: 120px;
            height: 120px;
            background: var(--gold);
            border-radius: 16px;
            top: -18px;
            right: -18px;
            z-index: 0;
            opacity: .85;
        }

        .hero-img-wrap {
            position: relative;
            z-index: 1;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(74,29,150,.22);
            border: 4px solid var(--white);
        }

        .hero-img-wrap img {
            width: 100%;
            height: 340px;
            object-fit: contain;
            background: #f3f0fa;
            display: block;
        }

        /* floating badge */
        .hero-float-badge {
            position: absolute;
            top: 18px;
            right: 18px;
            background: rgba(255,255,255,.92);
            backdrop-filter: blur(8px);
            border-radius: 10px;
            padding: 8px 14px;
            font-size: .78rem;
            font-weight: 700;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 14px rgba(0,0,0,.12);
            z-index: 2;
        }

        .hero-float-badge::before {
            content: '';
            width: 8px; height: 8px;
            border-radius: 50%;
            background: #22c55e;
            display: inline-block;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            nav { padding: 16px 24px; }
            .hero { flex-direction: column; padding: 40px 24px; text-align: center; }
            .hero-left { max-width: 100%; }
            .hero-buttons { justify-content: center; }
            .hero-right { max-width: 340px; width: 100%; }
            .hero-title { font-size: 2rem; }
        }

        @media (max-width: 560px) {
            .nav-links { display: none; }
            .hero-title { font-size: 1.7rem; }
        }

        
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav>
    <a class="nav-brand" href="#">
    <img src="assets/img/CCS_LOGO.jpg" alt="CCS Logo">
    <span class="nav-brand-name">CCS Sit-In Monitoring System</span>
</a>

    <ul class="nav-links">
        <li><a href="#" class="active">Home</a></li>
        <li><a href="#features">Features</a></li>
        <li><a href="#about">About</a></li>
    </ul>

    <div class="nav-actions">
        <a href="<?= APP_URL ?>/login.php" class="btn-login">Login</a>
        <a href="<?= APP_URL ?>/register.php" class="btn-register">Register</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">

    <div class="hero-left">
        <div class="hero-badge">University Of Cebu - CCS</div>

        <h1 class="hero-title">
            <span>CCS Sit-in</span><br>
            Monitoring System
        </h1>

        <p class="hero-desc">
            Efficiently track, manage, and monitor student computer lab usage
            in real-time. Designed for academic excellence and resource optimization.
        </p>

        <div class="hero-buttons">
            <a href="<?= APP_URL ?>/login.php"    class="btn-hero-primary">Login</a>
            <a href="<?= APP_URL ?>/register.php" class="btn-hero-secondary">Register</a>
        </div>
    </div>


    <div class="hero-right">
        <div class="hero-img-wrap">
            <img src="assets/img/CCS_LOGO.jpg" alt="CCS College of Computer Studies">
            
        </div>
    </div>

</section>

<!-- LEADERBOARD SECTION -->
<?php
require_once 'config/database.php';

$lb_result = getConnection()->query("
    SELECT
        u.id_number,
        u.first_name,
        u.last_name,
        u.course,
        u.course_level,
        u.total_points,
        COALESCE(SUM(
            CASE WHEN s.status = 'completed' AND s.time_out IS NOT NULL
            THEN TIMESTAMPDIFF(SECOND, s.time_in, s.time_out) / 3600
            ELSE 0 END
        ), 0) AS total_hours,
        COALESCE(COUNT(DISTINCT CASE WHEN r.status = 'completed' THEN r.id END), 0) AS tasks_completed
    FROM users u
    LEFT JOIN sit_in_sessions s ON u.id_number = s.student_id
    LEFT JOIN reservations r ON u.id_number = r.student_id
    WHERE u.role = 'student'
    GROUP BY u.id_number
    HAVING (total_points > 0 OR total_hours > 0 OR tasks_completed > 0)
    ORDER BY u.id_number
");

$lb_students = [];
while ($row = $lb_result->fetch_assoc()) { $lb_students[] = $row; }

$lb_max_pts   = max(1, max(array_column($lb_students, 'total_points')    ?: [1]));
$lb_max_hrs   = max(1, max(array_column($lb_students, 'total_hours')     ?: [1]));
$lb_max_tasks = max(1, max(array_column($lb_students, 'tasks_completed') ?: [1]));

foreach ($lb_students as &$ls) {
    $ls['score'] = round(
        (($ls['total_points']    / $lb_max_pts)   * 60) +
        (($ls['total_hours']     / $lb_max_hrs)   * 20) +
        (($ls['tasks_completed'] / $lb_max_tasks) * 20),
        2
    );
}
unset($ls);
usort($lb_students, fn($a, $b) => $b['score'] <=> $a['score']);
$top5 = array_slice($lb_students, 0, 5);
?>

<section id="leaderboard" style="padding: 80px 60px; background: var(--white);">
    <style>
        .lb-section-label {
            display: inline-flex; align-items: center; gap: 0.5rem;
            font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.08em; color: var(--purple);
            background: var(--purple-light); padding: 0.35rem 0.9rem;
            border-radius: 999px; margin-bottom: 1rem;
        }
        .lb-section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2rem; font-weight: 800;
            color: var(--text); margin-bottom: 0.5rem;
        }
        .lb-section-sub {
            font-size: 0.92rem; color: var(--text-muted);
            margin-bottom: 3rem; max-width: 480px;
        }

        /* Top 3 Podium */
        .lb-podium {
            display: flex; align-items: flex-end; justify-content: center;
            gap: 1.25rem; margin-bottom: 2rem; flex-wrap: wrap;
        }
        .lb-podium-card {
            display: flex; flex-direction: column; align-items: center;
            border-radius: 20px; padding: 1.75rem 1.25rem 1.25rem;
            position: relative; min-width: 160px;
            transition: transform 0.2s;
            border: 2px solid transparent;
        }
        .lb-podium-card:hover { transform: translateY(-5px); }
        .lb-podium-card.p1 {
            background: linear-gradient(160deg, #1e0b4a 0%, #3b1e78 100%);
            border-color: #f59e0b;
            padding-top: 2.25rem;
            box-shadow: 0 8px 32px rgba(245,158,11,0.25);
        }
        .lb-podium-card.p2 {
            background: linear-gradient(160deg, #1e1b4b 0%, #312e81 100%);
            border-color: #9ca3af;
            box-shadow: 0 4px 20px rgba(74,29,150,0.18);
        }
        .lb-podium-card.p3 {
            background: linear-gradient(160deg, #1e1b4b 0%, #312e81 100%);
            border-color: #b45309;
            box-shadow: 0 4px 20px rgba(74,29,150,0.18);
        }

        .lb-podium-crown { font-size: 1.6rem; margin-bottom: 0.5rem; }
        .lb-podium-avatar {
            width: 64px; height: 64px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Poppins', sans-serif; font-size: 1.5rem;
            font-weight: 800; color: #fff; margin-bottom: 0.75rem;
        }
        .p1 .lb-podium-avatar { background: linear-gradient(135deg,#f59e0b,#d97706); box-shadow: 0 0 0 6px rgba(245,158,11,0.2); }
        .p2 .lb-podium-avatar { background: linear-gradient(135deg,#6b7280,#9ca3af); }
        .p3 .lb-podium-avatar { background: linear-gradient(135deg,#b45309,#92400e); }

        .lb-podium-rank {
            position: absolute; top: -13px; left: 50%; transform: translateX(-50%);
            width: 26px; height: 26px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Poppins', sans-serif; font-size: 0.75rem; font-weight: 800; color: #fff;
        }
        .p1 .lb-podium-rank { background: #f59e0b; }
        .p2 .lb-podium-rank { background: #6b7280; }
        .p3 .lb-podium-rank { background: #b45309; }

        .lb-podium-name { font-family:'Poppins',sans-serif; font-size:0.88rem; font-weight:700; color:#fff; text-align:center; margin-bottom:0.15rem; }
        .lb-podium-course { font-size:0.68rem; color:rgba(255,255,255,0.45); margin-bottom:0.75rem; }
        .lb-podium-score { font-family:'Poppins',sans-serif; font-size:1.25rem; font-weight:800; }
        .p1 .lb-podium-score { color:#f59e0b; }
        .p2 .lb-podium-score { color:#9ca3af; }
        .p3 .lb-podium-score { color:#d97706; }
        .lb-podium-score-label { font-size:0.62rem; color:rgba(255,255,255,0.35); text-transform:uppercase; letter-spacing:0.05em; margin-top:0.1rem; }

        /* Ranks 4 & 5 */
        .lb-list { display:flex; flex-direction:column; gap:0.75rem; max-width:680px; margin:0 auto 2.5rem; }
        .lb-list-item {
            display: flex; align-items: center; gap: 1rem;
            background: #faf8ff;
            border: 1.5px solid #ede9fe;
            border-radius: 12px;
            padding: 0.9rem 1.25rem;
            transition: box-shadow 0.15s, transform 0.15s;
        }
        .lb-list-item:hover { box-shadow: 0 4px 16px rgba(74,29,150,0.1); transform: translateX(4px); }
        .lb-list-rank {
            font-family:'Poppins',sans-serif; font-size:1rem; font-weight:800;
            color:#9ca3af; width:28px; text-align:center; flex-shrink:0;
        }
        .lb-list-avatar {
            width:40px; height:40px; border-radius:50%;
            background: linear-gradient(135deg,#4a1d96,#6d28d9);
            display:flex; align-items:center; justify-content:center;
            font-family:'Poppins',sans-serif; font-size:0.95rem; font-weight:800; color:#fff;
            flex-shrink: 0;
        }
        .lb-list-info { flex:1; min-width:0; }
        .lb-list-name { font-weight:700; color:#1e1b4b; font-size:0.88rem; }
        .lb-list-course { font-size:0.72rem; color:#9ca3af; }
        .lb-list-score {
            font-family:'Poppins',sans-serif; font-size:0.95rem; font-weight:800; color:#4a1d96;
            flex-shrink:0;
        }
        .lb-list-bar-wrap { width:80px; flex-shrink:0; }
        .lb-list-bar-bg { height:5px; background:#ede9fe; border-radius:999px; overflow:hidden; }
        .lb-list-bar-fill { height:100%; background:linear-gradient(90deg,#4a1d96,#7c3aed); border-radius:999px; }

        .lb-empty {
            text-align:center; color:var(--text-muted);
            font-size:0.95rem; padding:3rem; background:#faf8ff;
            border-radius:16px; border:1.5px dashed #ede9fe;
            max-width:500px; margin:0 auto;
        }
        .lb-cta { text-align:center; margin-top:2.5rem; }
        .lb-cta a {
            display:inline-flex; align-items:center; gap:0.5rem;
            padding:0.7rem 1.8rem;
            background:var(--purple); color:#fff;
            text-decoration:none; border-radius:10px;
            font-size:0.88rem; font-weight:700;
            font-family:'Poppins',sans-serif;
            transition:background 0.15s, transform 0.15s;
        }
        .lb-cta a:hover { background:var(--purple-mid); transform:translateY(-2px); }

        @media (max-width:700px) {
            #leaderboard { padding:60px 24px; }
            .lb-section-title { font-size:1.5rem; }
            .lb-podium { gap:0.75rem; }
            .lb-podium-card { min-width:120px; padding:1.25rem 0.75rem 1rem; }
            .lb-podium-avatar { width:48px; height:48px; font-size:1.1rem; }
            .lb-list-bar-wrap { display:none; }
        }
    </style>

    <div class="lb-section-label">🏆 Hall of Fame</div>
    <h2 class="lb-section-title">Top 5 Students</h2>
    <p class="lb-section-sub">Recognizing the top performers ranked by points (60%), lab hours (20%), and completed tasks (20%).</p>

    <?php if (empty($top5)): ?>
        <div class="lb-empty">No leaderboard data yet. Be the first to earn points!</div>
    <?php else: ?>

        <!-- Top 3 Podium -->
        <?php if (count($top5) >= 1): ?>
        <div class="lb-podium">
            <?php
            $medals   = ['🥇','🥈','🥉'];
            $pClasses = ['p1','p2','p3'];
            // Display order: 2nd, 1st, 3rd
            $podiumOrder = count($top5) >= 3 ? [1,0,2] : range(0, min(2, count($top5)-1));
            for ($pi = 0; $pi < min(3, count($top5)); $pi++):
                $idx  = (count($top5) >= 3) ? $podiumOrder[$pi] : $pi;
                $s    = $top5[$idx];
                $init = strtoupper(substr($s['first_name'], 0, 1));
            ?>
            <div class="lb-podium-card <?= $pClasses[$idx] ?>">
                <div class="lb-podium-rank"><?= $idx + 1 ?></div>
                <div class="lb-podium-crown"><?= $medals[$idx] ?></div>
                <div class="lb-podium-avatar"><?= $init ?></div>
                <div class="lb-podium-name"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></div>
                <div class="lb-podium-course"><?= htmlspecialchars(($s['course'] ?? '') . ' Y' . ($s['course_level'] ?? '')) ?></div>
                <div class="lb-podium-score"><?= number_format($s['score'], 1) ?></div>
                <div class="lb-podium-score-label">Score</div>
            </div>
            <?php endfor; ?>
        </div>
        <?php endif; ?>

        <!-- Ranks 4 & 5 -->
        <?php if (count($top5) > 3): ?>
        <div class="lb-list">
            <?php foreach (array_slice($top5, 3) as $ri => $s):
                $rank = $ri + 4;
                $init = strtoupper(substr($s['first_name'], 0, 1));
            ?>
            <div class="lb-list-item">
                <div class="lb-list-rank"><?= $rank ?></div>
                <div class="lb-list-avatar"><?= $init ?></div>
                <div class="lb-list-info">
                    <div class="lb-list-name"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></div>
                    <div class="lb-list-course"><?= htmlspecialchars(($s['course'] ?? '') . ' Y' . ($s['course_level'] ?? '')) ?></div>
                </div>
                <div class="lb-list-bar-wrap">
                    <div class="lb-list-bar-bg">
                        <div class="lb-list-bar-fill" style="width:<?= min(100,$s['score']) ?>%"></div>
                    </div>
                </div>
                <div class="lb-list-score"><?= number_format($s['score'], 1) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    <?php endif; ?>

    <div class="lb-cta">
        <a href="<?= APP_URL ?>/login.php">View Full Leaderboard →</a>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>