<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
http_response_code(403);
?><!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Accès refusé</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="d-flex align-items-center justify-content-center" style="min-height:100vh;background:#f1f5f9">
<div class="text-center"><div style="font-size:5rem">🚫</div><h2 class="mt-3 fw-700">Accès refusé</h2>
<p class="text-muted">Vous n'avez pas les permissions requises.</p>
<a href="<?= BASE_URL ?>index.php" class="btn btn-primary rounded-pill px-4">Retour</a></div>
</body></html>
