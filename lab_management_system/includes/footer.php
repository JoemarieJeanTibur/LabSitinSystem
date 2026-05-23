<script src="<?= APP_URL ?>/assets/js/main.js"></script>
    <?= isset($extraScripts) ? $extraScripts : '' ?>

<?php require_once __DIR__ . '/../config/constants.php'; ?>

<footer style="
    background: #fff;
    border-top: 1px solid #e5e7eb;
    padding: 1.5rem 2rem;
    font-family: 'Inter', sans-serif;
    margin-top: auto;
">
    <div style="max-width: 1600px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem;">
        <div>
            <div style="font-family:'Poppins',sans-serif; font-weight:700; font-size:.95rem; color:#4a1d96;">
                CCS Sit-in Monitoring
            </div>
            <div style="font-size:.75rem; color:#6b7280; margin-top:2px;">
                © <?= date('Y') ?> College of Computer Studies. University of Cebu Monitoring System.
            </div>
        </div>

        <div style="display:flex; align-items:center; gap:28px; flex-wrap: wrap;">
            <a href="#" style="font-size:.8rem; color:#6b7280; text-decoration:none;"
               onmouseover="this.style.color='#4a1d96'" onmouseout="this.style.color='#6b7280'">Privacy Policy</a>
            <a href="#" style="font-size:.8rem; color:#6b7280; text-decoration:none;"
               onmouseover="this.style.color='#4a1d96'" onmouseout="this.style.color='#6b7280'">Terms of Service</a>
            <a href="#" style="font-size:.8rem; color:#6b7280; text-decoration:none;"
               onmouseover="this.style.color='#4a1d96'" onmouseout="this.style.color='#6b7280'">University Portal</a>
            <a href="#" style="font-size:.8rem; color:#6b7280; text-decoration:none;"
               onmouseover="this.style.color='#4a1d96'" onmouseout="this.style.color='#6b7280'">Help Desk</a>
        </div>
    </div>
</footer>

</body>
</html>