<?php
$pageTitle = 'Tableau de Bord — Comptabilité';
$pageKey   = 'dashboard';
require_once __DIR__ . '/../../views/layouts/main.php';

$db = Database::getInstance()->getConnection();

// KPIs financiers
$fin = $db->query("
    SELECT
        COALESCE(SUM(e.montant_du), 0)          AS total_du,
        COALESCE(SUM(e.montant_paye), 0)         AS total_paye,
        COALESCE(SUM(e.solde), 0)                AS total_solde,
        COUNT(CASE WHEN e.solde > 0 THEN 1 END)  AS nb_debiteurs,
        COUNT(CASE WHEN e.solde = 0 THEN 1 END)  AS nb_soldes,
        COUNT(*)                                  AS total_inscrits
    FROM enrollments e WHERE e.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
")->fetch();

$mois = $db->query("
    SELECT
        COALESCE(SUM(CASE WHEN MONTH(date_paiement)=MONTH(NOW()) THEN montant ELSE 0 END), 0) AS ce_mois,
        COALESCE(SUM(CASE WHEN MONTH(date_paiement)=MONTH(NOW())-1 THEN montant ELSE 0 END), 0) AS mois_precedent,
        COALESCE(SUM(CASE WHEN YEAR(date_paiement)=YEAR(NOW()) THEN montant ELSE 0 END), 0) AS cette_annee
    FROM payments WHERE YEAR(date_paiement) = YEAR(NOW())
")->fetch();

// Paiements par mois pour graphique
$paiementsMois = $db->query("
    SELECT DATE_FORMAT(date_paiement, '%Y-%m') AS mois,
           DATE_FORMAT(date_paiement, '%b %Y') AS mois_label,
           SUM(montant) AS total
    FROM payments
    WHERE YEAR(date_paiement) = YEAR(NOW())
    GROUP BY mois, mois_label
    ORDER BY mois
")->fetchAll();

// Top débiteurs
$debiteurs = $db->query("
    SELECT s.matricule, CONCAT(s.prenom,' ',s.nom) AS etudiant,
           c.nom AS classe, e.montant_du, e.montant_paye, e.solde,
           ROUND(e.montant_paye / e.montant_du * 100, 0) AS taux_paiement
    FROM enrollments e
    JOIN students s ON s.id = e.student_id
    JOIN classes c ON c.id = e.classe_id
    WHERE e.solde > 0 AND e.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    ORDER BY e.solde DESC LIMIT 10
")->fetchAll();

// Paiements récents
$recents = $db->query("
    SELECT p.*, CONCAT(s.prenom,' ',s.nom) AS etudiant, s.matricule
    FROM payments p
    JOIN enrollments e ON e.id = p.enrollment_id
    JOIN students s ON s.id = e.student_id
    ORDER BY p.created_at DESC LIMIT 8
")->fetchAll();

// Taux de recouvrement
$tauxRecouvrement = $fin['total_du'] > 0 ? round($fin['total_paye'] / $fin['total_du'] * 100, 1) : 0;
?>

<?= renderFlash() ?>

<!-- KPI Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#059669,#047857)">
            <div class="icon-wrap"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-value"><?= number_format($fin['total_paye']/1000, 0) ?>K</div>
            <div class="stat-label">Total Encaissé (FCFA)</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
            <div class="icon-wrap"><i class="bi bi-exclamation-circle"></i></div>
            <div class="stat-value"><?= number_format($fin['total_solde']/1000, 0) ?>K</div>
            <div class="stat-label">Impayés (FCFA) — <?= $fin['nb_debiteurs'] ?> étudiants</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#2563eb,#1d4ed8)">
            <div class="icon-wrap"><i class="bi bi-calendar2-check"></i></div>
            <div class="stat-value"><?= number_format($mois['ce_mois']/1000, 0) ?>K</div>
            <div class="stat-label">Ce mois (FCFA)</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9)">
            <div class="icon-wrap"><i class="bi bi-percent"></i></div>
            <div class="stat-value"><?= $tauxRecouvrement ?>%</div>
            <div class="stat-label">Taux de Recouvrement</div>
        </div>
    </div>
</div>

<!-- Barre de progression globale -->
<div class="card mb-4 p-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-600">Recouvrement Global <?= ANNEE_SCOLAIRE_ACTIVE ?></span>
        <span class="fw-700 text-primary"><?= $tauxRecouvrement ?>%</span>
    </div>
    <div class="progress" style="height:12px;border-radius:10px">
        <div class="progress-bar bg-success" style="width:<?= $tauxRecouvrement ?>%;border-radius:10px;transition:width 1s ease"></div>
    </div>
    <div class="row mt-3 text-center" style="font-size:0.82rem">
        <div class="col-4 text-success"><strong><?= formatMontant($fin['total_paye']) ?></strong><br><span class="text-muted">Encaissé</span></div>
        <div class="col-4 text-danger"><strong><?= formatMontant($fin['total_solde']) ?></strong><br><span class="text-muted">Reste</span></div>
        <div class="col-4 text-primary"><strong><?= formatMontant($fin['total_du']) ?></strong><br><span class="text-muted">Total attendu</span></div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Graphique paiements -->
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header">
                <span class="card-title">📊 Paiements par Mois — <?= date('Y') ?></span>
            </div>
            <div class="card-body">
                <canvas id="chartPaiements" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Actions rapides -->
    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header"><span class="card-title">⚡ Actions Rapides</span></div>
            <div class="card-body d-flex flex-column gap-3">
                <a href="<?= BASE_URL ?>views/comptabilite/payments.php" class="btn btn-success rounded-3 text-start">
                    <i class="bi bi-plus-circle me-2"></i>Enregistrer un paiement
                </a>
                <a href="<?= BASE_URL ?>views/comptabilite/enrollment_form.php" class="btn btn-primary rounded-3 text-start">
                    <i class="bi bi-person-plus me-2"></i>Inscrire un étudiant
                </a>
                <a href="<?= BASE_URL ?>views/comptabilite/unpaid.php" class="btn btn-danger rounded-3 text-start">
                    <i class="bi bi-exclamation-triangle me-2"></i>Voir les impayés (<?= $fin['nb_debiteurs'] ?>)
                </a>
                <a href="<?= BASE_URL ?>views/comptabilite/reports.php" class="btn btn-outline-secondary rounded-3 text-start">
                    <i class="bi bi-file-earmark-bar-graph me-2"></i>Rapports financiers
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Top débiteurs + Paiements récents -->
<div class="row g-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <span class="card-title">⚠️ Top Impayés</span>
                <a href="<?= BASE_URL ?>views/comptabilite/unpaid.php" class="btn btn-sm btn-outline-danger rounded-pill">Voir tout</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($debiteurs)): ?>
                <div class="text-center py-4 text-success">
                    <i class="bi bi-check-circle-fill" style="font-size:2rem"></i>
                    <p class="mt-2 mb-0">Aucun impayé ! 🎉</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Étudiant</th>
                                <th>Solde dû</th>
                                <th>% Payé</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($debiteurs as $d): ?>
                            <tr>
                                <td>
                                    <div class="fw-600" style="font-size:0.82rem"><?= htmlspecialchars($d['etudiant']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($d['classe']) ?></small>
                                </td>
                                <td class="text-danger fw-700 text-nowrap" style="font-size:0.83rem"><?= formatMontant($d['solde']) ?></td>
                                <td>
                                    <div class="progress" style="height:6px;width:60px">
                                        <div class="progress-bar bg-<?= $d['taux_paiement'] >= 50 ? 'warning' : 'danger' ?>"
                                             style="width:<?= $d['taux_paiement'] ?>%"></div>
                                    </div>
                                    <small><?= $d['taux_paiement'] ?>%</small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <span class="card-title">💳 Paiements Récents</span>
                <a href="<?= BASE_URL ?>views/comptabilite/payments.php" class="btn btn-sm btn-outline-success rounded-pill">Voir tout</a>
            </div>
            <div class="card-body p-0">
                <?php foreach ($recents as $p): ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div style="width:38px;height:38px;background:#f0fdf4;color:#059669;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0">
                        💵
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-600" style="font-size:0.85rem"><?= htmlspecialchars($p['etudiant']) ?></div>
                        <small class="text-muted"><?= formatDate($p['date_paiement']) ?> · <?= htmlspecialchars($p['numero_recu']) ?></small>
                    </div>
                    <div class="fw-700 text-success text-nowrap"><?= formatMontant($p['montant']) ?></div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($recents)): ?>
                <div class="text-center py-4 text-muted">Aucun paiement récent</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$chartLabels = json_encode(array_column($paiementsMois, 'mois_label'));
$chartData   = json_encode(array_map(fn($r) => round($r['total'] / 1000, 0), $paiementsMois));
$extraJS = <<<JS
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('chartPaiements').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: $chartLabels,
        datasets: [{
            label: 'Encaissements (milliers FCFA)',
            data: $chartData,
            backgroundColor: 'rgba(5, 150, 105, 0.15)',
            borderColor: '#059669',
            borderWidth: 2,
            borderRadius: 8,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 11 } } },
            x: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
