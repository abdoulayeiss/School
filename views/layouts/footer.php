
    <!-- Fin main-content -->
    <div class="mt-5 text-center" style="color:#94a3b8;font-size:0.78rem;padding-bottom:1rem">
        Copyright © <?= APP_NAME ?> — Développé par <strong>Jeune Kilifeu</strong> <?= date('Y') ?>
        <?php
            $serverIP = $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname());
        ?>
        &nbsp;|&nbsp; Accès réseau :
        <strong style="color:#64748b">http://<?= htmlspecialchars($serverIP) ?>/school_app/auth/login.php</strong>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    sidebar.classList.toggle('show');
    overlay.style.display = sidebar.classList.contains('show') ? 'block' : 'none';
}

// Auto-hide flash messages (uniquement les alertes de session, pas les alertes UI permanentes)
document.querySelectorAll('.alert[data-autohide]').forEach(el => {
    setTimeout(() => {
        const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
        if (bsAlert) bsAlert.close();
    }, 4000);
});
</script>
<?php if (isset($extraJS)) echo $extraJS; ?>
<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/school_app/sw.js');
}
</script>
</body>
</html>
