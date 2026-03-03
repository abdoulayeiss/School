
    <!-- Fin main-content -->
    <div class="mt-5 text-center" style="color:#94a3b8;font-size:0.78rem;padding-bottom:1rem">
        Copyright © <?= APP_NAME ?> — Développé par <strong>Jeune Kilifeu</strong> <?= date('Y') ?>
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

// Auto-hide flash messages
document.querySelectorAll('.alert').forEach(el => {
    setTimeout(() => {
        const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
        if (bsAlert) bsAlert.close();
    }, 4000);
});
</script>
<?php if (isset($extraJS)) echo $extraJS; ?>
</body>
</html>
