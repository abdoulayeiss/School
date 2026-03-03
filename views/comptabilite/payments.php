<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// Statistiques rapides
$statsPayments = $db->query("
    SELECT
        COALESCE(SUM(montant), 0) AS total_encaisse,
        COALESCE(SUM(CASE WHEN MONTH(date_paiement)=MONTH(NOW()) AND YEAR(date_paiement)=YEAR(NOW()) THEN montant ELSE 0 END), 0) AS ce_mois,
        COUNT(*) AS nb_paiements,
        COALESCE(SUM(CASE WHEN mode_paiement='especes' THEN montant ELSE 0 END), 0) AS especes,
        COALESCE(SUM(CASE WHEN mode_paiement='mobile_money' THEN montant ELSE 0 END), 0) AS mobile_money
    FROM payments WHERE YEAR(date_paiement) = YEAR(NOW())
")->fetch();

// Soldes impayés
$impayes = $db->query("
    SELECT COALESCE(SUM(montant_du - montant_paye), 0) AS total_impaye,
           COUNT(*) AS nb_debiteurs
    FROM enrollments WHERE solde > 0
")->fetch();

// Filtres
$search    = sanitize($_GET['search'] ?? '');
$typeP     = sanitize($_GET['type'] ?? '');
$dateDebut = $_GET['date_debut'] ?? '';
$dateFin   = $_GET['date_fin'] ?? '';
$perPage   = 20;
$page      = max(1, (int)($_GET['page'] ?? 1));

$where  = "WHERE 1=1";
$params = [];
if ($search) {
    $where   .= " AND (s.nom LIKE ? OR s.prenom LIKE ? OR p.numero_recu LIKE ?)";
    $params   = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($typeP) {
    $where  .= " AND p.type_paiement = ?";
    $params[] = $typeP;
}
if ($dateDebut) {
    $where  .= " AND p.date_paiement >= ?";
    $params[] = $dateDebut;
}
if ($dateFin) {
    $where  .= " AND p.date_paiement <= ?";
    $params[] = $dateFin;
}

$total = $db->prepare("SELECT COUNT(*) FROM payments p JOIN enrollments e ON e.id=p.enrollment_id JOIN students s ON s.id=e.student_id $where");
$total->execute($params);
$totalCount = (int)$total->fetchColumn();
$pag = paginate($totalCount, $perPage, $page);

$stmt = $db->prepare("
    SELECT p.*, CONCAT(s.prenom,' ',s.nom) AS etudiant,
           s.matricule, c.nom AS classe
    FROM payments p
    JOIN enrollments e ON e.id = p.enrollment_id
    JOIN students s ON s.id = e.student_id
    JOIN classes c ON c.id = e.classe_id
    $where
    ORDER BY p.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute(array_merge($params, [$perPage, $pag['offset']]));
$paiements = $stmt->fetchAll();

// Liste étudiants pour le formulaire d'ajout
$etudiants = $db->query("
    SELECT s.id, s.matricule, CONCAT(s.prenom,' ',s.nom) AS nom_complet,
           e.id AS enrollment_id, e.montant_du, e.montant_paye, e.solde
    FROM students s
    JOIN enrollments e ON e.student_id = s.id
    WHERE s.is_active = 1 AND e.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    ORDER BY s.nom
")->fetchAll();

// Traitement formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_payment') {
        try {
            $stmt = $db->prepare("
                INSERT INTO payments (enrollment_id, montant, type_paiement, mode_paiement, date_paiement, remarque, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                (int)$_POST['enrollment_id'],
                (float)str_replace(' ', '', $_POST['montant']),
                sanitize($_POST['type_paiement']),
                sanitize($_POST['mode_paiement']),
                $_POST['date_paiement'],
                sanitize($_POST['remarque'] ?? ''),
                $_SESSION['user_id'],
            ]);
            $payId = $db->lastInsertId();
            logActivity('ADD_PAYMENT', 'payments', $payId);
            setFlash('success', 'Paiement enregistré avec succès.');
        } catch (PDOException $e) {
            setFlash('danger', 'Erreur lors de l\'enregistrement: ' . $e->getMessage());
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$pageTitle = 'Gestion des Paiements';
$pageKey   = 'payments';
require_once __DIR__ . '/../../views/layouts/main.php';

$typeBadges = [
    'inscription' => 'bg-primary-subtle text-primary',
    'scolarite'   => 'bg-success-subtle text-success',
    'rattrapage'  => 'bg-warning-subtle text-warning',
    'autre'       => 'bg-secondary-subtle text-secondary',
];
$modeBadges = [
    'especes'      => '💵',
    'virement'     => '🏦',
    'cheque'       => '📄',
    'mobile_money' => '📱',
];
?>

<?= renderFlash() ?>

<!-- KPI Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#059669,#047857)">
            <div class="icon-wrap"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-value"><?= number_format($statsPayments['total_encaisse']/1000, 0) ?>K</div>
            <div class="stat-label">Total encaissé (FCFA) — <?= date('Y') ?></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#2563eb,#1d4ed8)">
            <div class="icon-wrap"><i class="bi bi-calendar-check"></i></div>
            <div class="stat-value"><?= number_format($statsPayments['ce_mois']/1000, 0) ?>K</div>
            <div class="stat-label">Ce mois (FCFA)</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
            <div class="icon-wrap"><i class="bi bi-exclamation-triangle"></i></div>
            <div class="stat-value"><?= number_format($impayes['total_impaye']/1000, 0) ?>K</div>
            <div class="stat-label">Impayés (FCFA) — <?= $impayes['nb_debiteurs'] ?> débiteurs</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9)">
            <div class="icon-wrap"><i class="bi bi-receipt"></i></div>
            <div class="stat-value"><?= number_format($statsPayments['nb_paiements']) ?></div>
            <div class="stat-label">Transactions — <?= date('Y') ?></div>
        </div>
    </div>
</div>

<!-- Filtres -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-600">Rechercher</label>
                <input type="text" name="search" class="form-control" placeholder="Nom, N° reçu..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-600">Type</label>
                <select name="type" class="form-select">
                    <option value="">Tous</option>
                    <option value="inscription" <?= $typeP==='inscription'?'selected':'' ?>>Inscription</option>
                    <option value="scolarite" <?= $typeP==='scolarite'?'selected':'' ?>>Scolarité</option>
                    <option value="rattrapage" <?= $typeP==='rattrapage'?'selected':'' ?>>Rattrapage</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-600">Du</label>
                <input type="date" name="date_debut" class="form-control" value="<?= htmlspecialchars($dateDebut) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-600">Au</label>
                <input type="date" name="date_fin" class="form-control" value="<?= htmlspecialchars($dateFin) ?>">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100">OK</button>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#modalPayment">
                    <i class="bi bi-plus-lg me-1"></i>Paiement
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Table paiements -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span class="card-title">Historique des Paiements (<?= $totalCount ?>)</span>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>controllers/export.php?type=payments" class="btn btn-sm btn-outline-success rounded-pill">
                <i class="bi bi-file-earmark-excel me-1"></i>Excel
            </a>
            <a href="<?= BASE_URL ?>controllers/export.php?type=payments&format=pdf" class="btn btn-sm btn-outline-danger rounded-pill">
                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>N° Reçu</th>
                        <th>Étudiant</th>
                        <th>Classe</th>
                        <th>Montant</th>
                        <th>Type</th>
                        <th>Mode</th>
                        <th>Date</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paiements)): ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox" style="font-size:2rem"></i><br>Aucun paiement trouvé
                    </td></tr>
                    <?php else: ?>
                    <?php foreach ($paiements as $p): ?>
                    <tr>
                        <td><code class="text-success fw-600" style="font-size:0.8rem"><?= htmlspecialchars($p['numero_recu']) ?></code></td>
                        <td>
                            <div class="fw-600" style="font-size:0.88rem"><?= htmlspecialchars($p['etudiant']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($p['matricule']) ?></small>
                        </td>
                        <td style="font-size:0.83rem"><?= htmlspecialchars($p['classe']) ?></td>
                        <td><strong class="text-success"><?= formatMontant($p['montant']) ?></strong></td>
                        <td><span class="badge <?= $typeBadges[$p['type_paiement']] ?? 'bg-secondary' ?> rounded-pill"><?= ucfirst($p['type_paiement']) ?></span></td>
                        <td><?= $modeBadges[$p['mode_paiement']] ?? '' ?> <?= ucfirst(str_replace('_', ' ', $p['mode_paiement'])) ?></td>
                        <td><?= formatDate($p['date_paiement']) ?></td>
                        <td class="text-center">
                            <a href="<?= BASE_URL ?>controllers/receipt.php?id=<?= $p['id'] ?>" target="_blank"
                               class="btn btn-sm btn-outline-primary" title="Imprimer reçu">
                                <i class="bi bi-printer"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($pag['total_pages'] > 1): ?>
    <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <small class="text-muted">Page <?= $pag['current_page'] ?>/<?= $pag['total_pages'] ?></small>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php if ($pag['has_prev']): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $pag['current_page']-1 ?>">‹</a></li>
                <?php endif; ?>
                <?php for ($i = max(1, $pag['current_page']-2); $i <= min($pag['total_pages'], $pag['current_page']+2); $i++): ?>
                <li class="page-item <?= $i===$pag['current_page']?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li>
                <?php endfor; ?>
                <?php if ($pag['has_next']): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $pag['current_page']+1 ?>">›</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Nouveau Paiement -->
<div class="modal fade" id="modalPayment" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-700">💰 Enregistrer un Paiement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_payment">
                    <div class="mb-3">
                        <label class="form-label small fw-600">Étudiant *</label>
                        <select name="enrollment_id" id="sel_enrollment" class="form-select" required onchange="updateSolde(this)">
                            <option value="">Sélectionner un étudiant...</option>
                            <?php foreach ($etudiants as $e): ?>
                            <option value="<?= $e['enrollment_id'] ?>"
                                    data-solde="<?= $e['solde'] ?>"
                                    data-du="<?= $e['montant_du'] ?>"
                                    data-paye="<?= $e['montant_paye'] ?>">
                                <?= htmlspecialchars($e['nom_complet']) ?> (<?= $e['matricule'] ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Info solde -->
                    <div id="soldeInfo" class="alert alert-info py-2 d-none" style="font-size:0.85rem">
                        <i class="bi bi-info-circle me-1"></i>
                        Reste à payer: <strong id="soldeMontant">-</strong>
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label small fw-600">Montant (FCFA) *</label>
                            <input type="number" name="montant" id="inp_montant" class="form-control" required min="0" step="100">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-600">Date *</label>
                            <input type="date" name="date_paiement" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-600">Type *</label>
                            <select name="type_paiement" class="form-select">
                                <option value="scolarite">Scolarité</option>
                                <option value="inscription">Inscription</option>
                                <option value="rattrapage">Rattrapage</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-600">Mode *</label>
                            <select name="mode_paiement" class="form-select">
                                <option value="especes">Espèces</option>
                                <option value="mobile_money">Mobile Money</option>
                                <option value="virement">Virement</option>
                                <option value="cheque">Chèque</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-600">Remarque</label>
                            <input type="text" name="remarque" class="form-control" placeholder="Optionnel...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4">
                        <i class="bi bi-check-lg me-1"></i>Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraJS = <<<JS
<script>
function updateSolde(sel) {
    const opt = sel.options[sel.selectedIndex];
    const solde = parseFloat(opt.dataset.solde || 0);
    const infoDiv = document.getElementById('soldeInfo');
    if (sel.value && solde > 0) {
        infoDiv.classList.remove('d-none');
        document.getElementById('soldeMontant').textContent = new Intl.NumberFormat('fr-FR').format(solde) + ' FCFA';
        document.getElementById('inp_montant').value = solde;
    } else {
        infoDiv.classList.add('d-none');
    }
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
