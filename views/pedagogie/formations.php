<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('pedagogie', 'admin');

$db = Database::getInstance()->getConnection();

$formations = $db->query("SELECT * FROM formations_accelerees ORDER BY is_active DESC, code")->fetchAll();
$nbActives  = count(array_filter($formations, fn($f) => $f['is_active']));
$nbTotal    = count($formations);

$pageTitle = 'Formations Accélérées';
$pageKey   = 'formations';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- ══ BANNIÈRE ══════════════════════════════════════════════════════════════ -->
<div class="card mb-4" style="background:linear-gradient(135deg,#064e3b 0%,#059669 60%,#10b981 100%);border:none;border-radius:16px;overflow:hidden">
    <div class="card-body py-4 px-4">
        <div class="row align-items-center g-3">
            <div class="col">
                <div class="d-flex align-items-center gap-3">
                    <img src="<?= BASE_URL ?>IMG/ACC.jpg"
                         style="width:54px;height:54px;border-radius:14px;object-fit:cover;border:2px solid rgba(255,255,255,.3);flex-shrink:0">
                    <div>
                        <h4 class="text-white fw-bold mb-0"><i class="bi bi-lightning-charge-fill me-2"></i>Formations Accélérées</h4>
                        <span style="color:rgba(255,255,255,.75);font-size:0.82rem">Diplômes qualifiants professionnels &mdash; ISDB</span>
                    </div>
                </div>
            </div>
            <div class="col-auto d-flex gap-3 flex-wrap">
                <?php foreach ([
                    [$nbTotal,   'Formations', '#fff'],
                    [$nbActives, 'Actives',    '#6ee7b7'],
                ] as [$val, $lab, $col]): ?>
                <div class="text-center" style="background:rgba(255,255,255,.12);border-radius:12px;padding:10px 18px;min-width:70px">
                    <div style="color:<?= $col ?>;font-weight:700;font-size:1.5rem"><?= $val ?></div>
                    <div style="color:rgba(255,255,255,.7);font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em"><?= $lab ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ══ CARTES ════════════════════════════════════════════════════════════════ -->
<?php if (empty($formations)): ?>
<div class="card text-center py-5" style="border:2px dashed #d1fae5;border-radius:16px">
    <i class="bi bi-lightning-charge" style="font-size:3rem;color:#6ee7b7"></i>
    <p class="mt-3 text-muted">Aucune formation accélérée enregistrée.</p>
</div>
<?php else: ?>
<div class="row g-4">
    <?php foreach ($formations as $fa): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm" style="border:1px solid <?= $fa['is_active'] ? '#d1fae5' : '#e2e8f0' ?>;border-radius:16px;overflow:hidden;opacity:<?= $fa['is_active'] ? '1' : '.65' ?>">
            <div style="height:4px;background:<?= $fa['is_active'] ? 'linear-gradient(90deg,#059669,#10b981)' : '#e2e8f0' ?>"></div>
            <div class="card-body p-4">
                <!-- En-tête code + statut -->
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <div style="background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;border-radius:10px;padding:6px 12px;font-size:0.78rem;font-weight:700;font-family:monospace">
                        <?= htmlspecialchars($fa['code']) ?>
                    </div>
                    <?php if ($fa['is_active']): ?>
                    <span class="badge rounded-pill" style="background:#dcfce7;color:#166534;padding:5px 12px;font-size:0.72rem">
                        <i class="bi bi-check-circle-fill me-1"></i>Active
                    </span>
                    <?php else: ?>
                    <span class="badge rounded-pill" style="background:#f1f5f9;color:#64748b;padding:5px 12px;font-size:0.72rem">
                        <i class="bi bi-pause-circle me-1"></i>Inactive
                    </span>
                    <?php endif; ?>
                </div>

                <!-- Intitulé -->
                <h6 class="fw-bold mb-2" style="color:#1e293b;font-size:0.95rem;line-height:1.3"><?= htmlspecialchars($fa['intitule']) ?></h6>

                <!-- Description -->
                <?php if (!empty($fa['description'])): ?>
                <p style="font-size:0.78rem;color:#64748b;line-height:1.6;margin-bottom:12px"><?= htmlspecialchars($fa['description']) ?></p>
                <?php endif; ?>

                <!-- Badges durée + coût -->
                <div class="d-flex gap-2 flex-wrap">
                    <?php if ($fa['duree_jours']): ?>
                    <span style="font-size:0.72rem;background:#f0fdf4;color:#15803d;border-radius:6px;padding:3px 10px;border:1px solid #bbf7d0">
                        <i class="bi bi-clock me-1"></i><?= $fa['duree_jours'] ?> jours
                    </span>
                    <?php endif; ?>
                    <?php if ($fa['cout']): ?>
                    <span style="font-size:0.72rem;background:#fefce8;color:#a16207;border-radius:6px;padding:3px 10px;border:1px solid #fde68a">
                        <i class="bi bi-cash me-1"></i><?= number_format($fa['cout'], 0, ',', ' ') ?> FCFA
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
