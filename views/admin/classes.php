<?php
$pageTitle = ucfirst(str_replace(['_', '-'], ' ', basename(__FILE__, '.php')));
$pageKey   = basename(__FILE__, '.php');
require_once __DIR__ . '/../../views/layouts/main.php';
echo renderFlash();
echo '<div class="card p-5 text-center"><i class="bi bi-tools text-muted" style="font-size:3rem"></i><h4 class="mt-3 text-muted">Module en développement</h4><p class="text-muted">Cette page sera disponible prochainement.</p></div>';
require_once __DIR__ . '/../../views/layouts/footer.php';
