<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('comptabilite', 'admin');

$db = Database::getInstance()->getConnection();

// ── Migrations silencieuses ───────────────────────────────────────────────────
foreach ([
    "ALTER TABLE payments MODIFY COLUMN type_paiement ENUM('inscription','scolarite','mensualite','rattrapage','autre') DEFAULT 'scolarite'",
    "ALTER TABLE payments ADD COLUMN mois_concerne VARCHAR(7) NULL COMMENT 'YYYY-MM — mois couvert par la mensualite'",
] as $sql) {
    try { $db->exec($sql); } catch (Exception $e) {}
}

// ── Helper : mois de l'année scolaire (Sep → Jun) ────────────────────────────
function acadMonths(string $annee): array {
    [$y1, $y2] = explode('-', $annee);
    $labels = ['','Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aoû','Sep','Oct','Nov','Déc'];
    $months = [];
    for ($m = 9; $m <= 12; $m++) {
        $months[] = ['key' => sprintf('%s-%02d', $y1, $m), 'label' => $labels[$m], 'y' => (int)$y1, 'm' => $m];
    }
    for ($m = 1; $m <= 6; $m++) {
        $months[] = ['key' => sprintf('%s-%02d', $y2, $m), 'label' => $labels[$m], 'y' => (int)$y2, 'm' => $m];
    }
    return $months;
}

// ── POST : Enregistrer une mensualité ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay_mensualite') {
    $eid      = (int)($_POST['enrollment_id'] ?? 0);
    $montant  = abs((float)str_replace([' ', "\xc2\xa0"], '', $_POST['montant'] ?? '0'));
    $datePay  = $_POST['date_paiement'] ?? date('Y-m-d');
    $moisConc = trim($_POST['mois_concerne'] ?? '');
    $modePay  = in_array($_POST['mode_paiement'] ?? '', ['especes','virement','cheque','mobile_money'])
                ? $_POST['mode_paiement'] : 'especes';
    $remarque = sanitize($_POST['remarque'] ?? '');
    $recu     = 'M-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

    if ($eid > 0 && $montant > 0 && preg_match('/^\d{4}-\d{2}$/', $moisConc)) {
        try {
            $db->beginTransaction();

            $db->prepare(
                "INSERT INTO payments
                    (enrollment_id, montant, date_paiement, type_paiement,
                     mois_concerne, mode_paiement, numero_recu, remarque, created_by, created_at)
                 VALUES (?, ?, ?, 'mensualite', ?, ?, ?, ?, ?, NOW())"
            )->execute([$eid, $montant, $datePay, $moisConc, $modePay, $recu, $remarque,
                        $_SESSION['user_id'] ?? null]);

            // solde est généré automatiquement (GENERATED ALWAYS AS montant_du - montant_paye)
            $db->prepare("UPDATE enrollments SET montant_paye = montant_paye + ? WHERE id = ?")
               ->execute([$montant, $eid]);

            $db->commit();
            logActivity('pay_mensualite', 'payments', $eid, "Mensualité $moisConc — $recu");
            setFlash('success', "Mensualité <strong>$moisConc</strong> enregistrée — Reçu : <strong>$recu</strong>");
        } catch (Exception $ex) {
            $db->rollBack();
            setFlash('danger', 'Erreur : ' . htmlspecialchars($ex->getMessage()));
        }
    } else {
        setFlash('warning', 'Veuillez remplir correctement tous les champs requis.');
    }
    header('Location: unpaid.php');
    exit;
}

// ── Données ───────────────────────────────────────────────────────────────────
$annee   = ANNEE_SCOLAIRE_ACTIVE;
$months  = acadMonths($annee);
$today   = date('Y-m-d');
$todayYm = substr($today, 0, 7);

// Filtres GET
$fSearch = trim($_GET['q']       ?? '');
$fBourse = $_GET['bourse']       ?? '';
$fNiveau = $_GET['niveau']       ?? '';
$fRetard = ($_GET['retard'] ?? '') === '1';

$whereExtra = '';
$params     = [$annee];

if ($fSearch) {
    $whereExtra .= " AND (s.nom LIKE ? OR s.prenom LIKE ? OR s.matricule LIKE ?)";
    $like = "%$fSearch%";
    array_push($params, $like, $like, $like);
}
if ($fBourse) {
    $whereExtra .= " AND e.type_bourse = ?";
    $params[] = $fBourse;
}
if ($fNiveau) {
    if ($fNiveau === 'FA') {
        $whereExtra .= " AND e.formation_id IS NOT NULL";
    } else {
        $whereExtra .= " AND f.niveau = ?";
        $params[] = $fNiveau;
    }
}

$stmt = $db->prepare("
    SELECT
        e.id                          AS enrollment_id,
        CONCAT(s.prenom,' ',s.nom)    AS etudiant,
        s.matricule,
        s.type_cours,
        e.type_bourse,
        e.mensualite,
        e.nb_mois,
        e.montant_du,
        e.montant_paye,
        e.date_inscription,
        COALESCE(c.nom, fa.intitule)  AS classe_nom,
        COALESCE(f.niveau, 'FA')      AS niveau,
        fa.code                        AS fa_code
    FROM enrollments e
    JOIN students s   ON s.id = e.student_id
    LEFT JOIN classes c ON c.id = e.classe_id
    LEFT JOIN filieres f ON f.id = c.filiere_id
    LEFT JOIN formations_accelerees fa ON fa.id = e.formation_id
    WHERE e.annee_scolaire = ? AND e.statut = 'inscrit'
    $whereExtra
    ORDER BY classe_nom, s.nom, s.prenom
");
$stmt->execute($params);
$allEnrollments = $stmt->fetchAll();

// Paiements mensualités indexés : $paid[enrollment_id][mois] = montant
$paiRows = $db->query("
    SELECT p.enrollment_id,
           COALESCE(p.mois_concerne, DATE_FORMAT(p.date_paiement,'%Y-%m')) AS mc,
           SUM(p.montant) AS montant
    FROM payments p
    JOIN enrollments e ON e.id = p.enrollment_id
    WHERE e.annee_scolaire = '$annee' AND p.type_paiement = 'mensualite'
    GROUP BY p.enrollment_id, mc
")->fetchAll();

$paid = [];
foreach ($paiRows as $p) {
    $paid[(int)$p['enrollment_id']][$p['mc']] = (float)$p['montant'];
}

// ── Calcul stats + construction des lignes ────────────────────────────────────
$statsTotal   = count($allEnrollments);
$statsRetard  = 0;
$statsMontant = 0.0;
$statsDuMois  = 0;
$statsPaiMois = 0;
$rows = [];

foreach ($allEnrollments as $e) {
    $eid        = (int)$e['enrollment_id'];
    $mensualite = max(0.0, (float)($e['mensualite'] ?? 0));
    $nbMois     = max(0, (int)($e['nb_mois'] ?? 0));
    $inscMois   = $e['date_inscription'] ? substr($e['date_inscription'], 0, 7) : $months[0]['key'];
    $epaid      = $paid[$eid] ?? [];

    // Déterminer les mois où une mensualité est attendue
    $applicable = [];
    $cnt = 0;
    foreach ($months as $mm) {
        if ($mm['key'] >= $inscMois && $cnt < $nbMois) {
            $applicable[$mm['key']] = true;
            $cnt++;
        }
    }

    // Calculer le statut de chaque mois académique
    $pillData     = [];
    $overdueAmt   = 0.0;
    $hasOverdue   = false;
    $dueThisMois  = false;
    $paiCeMois    = false;
    $unpaidMonths = [];

    foreach ($months as $mm) {
        $key     = $mm['key'];
        $dueDate = sprintf('%04d-%02d-06', $mm['y'], $mm['m']);
        $isAppl  = isset($applicable[$key]);
        $isPaid  = isset($epaid[$key]);

        if (!$isAppl) {
            $status = 'na';
        } elseif ($isPaid) {
            $status = 'paid';
        } elseif ($today >= $dueDate) {
            $status   = 'overdue';
            $overdueAmt += $mensualite;
            $hasOverdue  = true;
        } elseif ($key === $todayYm) {
            $status = 'pending';   // mois courant, pas encore dû (avant le 6)
        } else {
            $status = 'future';
        }

        // Stat mois en cours
        if ($key === $todayYm && $isAppl) {
            $dueThisMois = true;
            if ($isPaid) $paiCeMois = true;
        }

        // Mois impayés disponibles pour le modal
        if ($isAppl && !$isPaid) {
            $unpaidMonths[] = ['key' => $key, 'label' => $mm['label'] . ' ' . $mm['y']];
        }

        $pillData[] = [
            'key'    => $key,
            'label'  => $mm['label'],
            'year'   => $mm['y'],
            'status' => $status,
            'amount' => $isPaid ? $epaid[$key] : $mensualite,
        ];
    }

    // Agréger stats (tous étudiants, avant filtre retard)
    if ($hasOverdue)  { $statsRetard++; $statsMontant += $overdueAmt; }
    if ($dueThisMois) { $statsDuMois++; if ($paiCeMois) $statsPaiMois++; }

    // Filtre "retardataires seulement"
    if ($fRetard && !$hasOverdue) continue;

    $rows[] = [
        'e'            => $e,
        'pills'        => $pillData,
        'overdueAmt'   => $overdueAmt,
        'hasOverdue'   => $hasOverdue,
        'unpaidMonths' => $unpaidMonths,
    ];
}

$pageTitle = 'Suivi des Mensualités';
$pageKey   = 'unpaid';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<style>
.month-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 22px;
    border-radius: 5px;
    font-size: 0.65rem;
    font-weight: 700;
    cursor: default;
    transition: transform .1s;
}
.month-pill:hover { transform: scale(1.18); }
.month-pill.paid    { background: #d1fae5; color: #065f46; }
.month-pill.overdue { background: #fee2e2; color: #991b1b; }
.month-pill.pending { background: #fef3c7; color: #92400e; }
.month-pill.future  { background: #f1f5f9; color: #94a3b8; }
.month-pill.na      { background: #f8fafc; color: #e2e8f0; }
tr.row-overdue td   { background-color: #fff8f8 !important; }
</style>

<?= renderFlash() ?>

<!-- ── KPIs ─────────────────────────────────────────────────────────────────── -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#2563eb,#1d4ed8)">
            <div class="icon-wrap"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= $statsTotal ?></div>
            <div class="stat-label">Étudiants actifs</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
            <div class="icon-wrap"><i class="bi bi-exclamation-circle-fill"></i></div>
            <div class="stat-value"><?= $statsRetard ?></div>
            <div class="stat-label">Étudiants en retard</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#b91c1c,#991b1b)">
            <div class="icon-wrap"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-value"><?= number_format($statsMontant / 1000, 0) ?>K</div>
            <div class="stat-label">Retards en FCFA</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#059669,#047857)">
            <div class="icon-wrap"><i class="bi bi-calendar-check-fill"></i></div>
            <div class="stat-value"><?= $statsPaiMois ?><span style="font-size:1.1rem"> / <?= $statsDuMois ?></span></div>
            <div class="stat-label">Payés ce mois</div>
        </div>
    </div>
</div>

<!-- ── Filtres ───────────────────────────────────────────────────────────────── -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="<?= htmlspecialchars($fSearch) ?>"
                           class="form-control" placeholder="Nom, prénom ou matricule…">
                </div>
            </div>
            <div class="col-md-2">
                <select name="niveau" class="form-select">
                    <option value="">Tous niveaux</option>
                    <?php foreach (['BTS','CAP','Licence','Master','FA'] as $niv): ?>
                    <option value="<?= $niv ?>" <?= $fNiveau === $niv ? 'selected' : '' ?>><?= $niv ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="bourse" class="form-select">
                    <option value="">Bourse : Tous</option>
                    <option value="BE" <?= $fBourse === 'BE' ? 'selected' : '' ?>>Boursier (BE)</option>
                    <option value="NB" <?= $fBourse === 'NB' ? 'selected' : '' ?>>Non Boursier (NB)</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="retard" class="form-select">
                    <option value="">Tous les étudiants</option>
                    <option value="1" <?= $fRetard ? 'selected' : '' ?>>Retardataires ⚠️</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Filtrer
                </button>
                <a href="unpaid.php" class="btn btn-outline-secondary" title="Réinitialiser">✕</a>
            </div>
        </form>
    </div>
</div>

<!-- ── Légende ───────────────────────────────────────────────────────────────── -->
<div class="d-flex gap-4 align-items-center mb-3 flex-wrap" style="font-size:0.78rem">
    <span class="text-muted fw-600">Légende :</span>
    <span><span class="month-pill paid me-1">Sep</span> Payé</span>
    <span><span class="month-pill overdue me-1">Oct</span> En retard (après le 6)</span>
    <span><span class="month-pill pending me-1">Nov</span> Ce mois (avant le 6)</span>
    <span><span class="month-pill future me-1">Déc</span> À venir</span>
    <span><span class="month-pill na me-1">Jan</span> Non applicable</span>
</div>

<!-- ── Tableau mensualités ───────────────────────────────────────────────────── -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="card-title">📅 Suivi mensuel — <?= $annee ?></span>
        <div class="d-flex align-items-center gap-2">
            <small class="text-muted">Échéance : le <strong>6</strong> de chaque mois</small>
            <span class="badge bg-secondary"><?= count($rows) ?> étudiant(s)</span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0" style="min-width:980px">
            <thead class="table-light">
                <tr>
                    <th style="min-width:155px">Étudiant</th>
                    <th style="min-width:105px">Classe / Formation</th>
                    <th style="width:50px">Bourse</th>
                    <th style="width:80px">Mensualité</th>
                    <?php foreach ($months as $mm): ?>
                    <th class="text-center px-1" style="width:36px;font-size:0.72rem">
                        <?= $mm['label'] ?><br>
                        <span style="font-size:0.6rem;color:#94a3b8"><?= substr($mm['y'], 2) ?></span>
                    </th>
                    <?php endforeach; ?>
                    <th style="min-width:110px">Retard</th>
                    <th style="width:45px"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="<?= 6 + count($months) ?>" class="text-center py-5">
                        <i class="bi bi-emoji-smile text-success" style="font-size:3rem"></i>
                        <div class="mt-2 text-muted fw-600">
                            <?= $fRetard ? 'Aucun retard de mensualité 🎉' : 'Aucun étudiant trouvé.' ?>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($rows as $row): ?>
                <?php
                    $e   = $row['e'];
                    $eid = (int)$e['enrollment_id'];
                    $modalData = json_encode([
                        'eid'       => $eid,
                        'nom'       => $e['etudiant'],
                        'matricule' => $e['matricule'],
                        'montant'   => (float)($e['mensualite'] ?? 0),
                        'months'    => $row['unpaidMonths'],
                    ], JSON_HEX_APOS | JSON_HEX_QUOT);
                ?>
                <tr class="<?= $row['hasOverdue'] ? 'row-overdue' : '' ?>">
                    <!-- Étudiant -->
                    <td>
                        <div class="fw-600" style="font-size:0.83rem"><?= htmlspecialchars($e['etudiant']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($e['matricule']) ?>
                            <?php if (($e['type_cours'] ?? '') === 'soir'): ?>
                            <span class="badge bg-dark ms-1" style="font-size:0.58rem">Soir</span>
                            <?php endif; ?>
                        </small>
                    </td>
                    <!-- Classe -->
                    <td style="font-size:0.78rem">
                        <span title="<?= htmlspecialchars($e['classe_nom']) ?>">
                            <?= htmlspecialchars(mb_strimwidth($e['classe_nom'] ?? '—', 0, 24, '…')) ?>
                        </span>
                        <br><small class="text-muted"><?= htmlspecialchars($e['niveau']) ?></small>
                    </td>
                    <!-- Bourse -->
                    <td>
                        <?php if ($e['fa_code']): ?>
                        <span class="badge bg-warning text-dark" style="font-size:0.65rem">FA</span>
                        <?php elseif ($e['type_bourse']): ?>
                        <span class="badge bg-<?= $e['type_bourse'] === 'BE' ? 'success' : 'primary' ?>"
                              style="font-size:0.65rem"><?= $e['type_bourse'] ?></span>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <!-- Mensualité -->
                    <td class="fw-600 text-nowrap" style="font-size:0.8rem">
                        <?= number_format((float)($e['mensualite'] ?? 0), 0, ',', ' ') ?>&nbsp;F
                    </td>
                    <!-- Pills mensuelles -->
                    <?php foreach ($row['pills'] as $pill): ?>
                    <?php
                        $tipMap = [
                            'paid'    => 'Payé : ' . number_format($pill['amount'], 0, ',', ' ') . ' FCFA',
                            'overdue' => 'EN RETARD — ' . number_format($pill['amount'], 0, ',', ' ') . ' FCFA',
                            'pending' => 'Échéance le 6 — ' . number_format($pill['amount'], 0, ',', ' ') . ' FCFA',
                            'future'  => 'À venir',
                            'na'      => 'Non applicable',
                        ];
                        $tip = $pill['label'] . ' ' . $pill['year'] . ' — ' . ($tipMap[$pill['status']] ?? '');
                    ?>
                    <td class="text-center px-1">
                        <span class="month-pill <?= $pill['status'] ?>"
                              data-bs-toggle="tooltip"
                              data-bs-placement="top"
                              title="<?= htmlspecialchars($tip) ?>">
                            <?= $pill['label'] ?>
                        </span>
                    </td>
                    <?php endforeach; ?>
                    <!-- Retard -->
                    <td>
                        <?php if ($row['overdueAmt'] > 0): ?>
                        <span class="badge bg-danger" style="font-size:0.72rem">
                            <?= number_format($row['overdueAmt'], 0, ',', ' ') ?>&nbsp;F
                        </span>
                        <?php else: ?>
                        <span class="text-success" title="À jour"><i class="bi bi-check-circle-fill"></i></span>
                        <?php endif; ?>
                    </td>
                    <!-- Action -->
                    <td>
                        <?php if (!empty($row['unpaidMonths'])): ?>
                        <button type="button"
                                class="btn btn-sm btn-outline-primary rounded-pill"
                                onclick="openPayModal(<?= htmlspecialchars($modalData) ?>)"
                                title="Enregistrer un paiement">
                            <i class="bi bi-cash-coin"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── Modal : Payer une mensualité ─────────────────────────────────────────── -->
<div class="modal fade" id="modalPay" tabindex="-1" aria-labelledby="modalPayLabel">
    <div class="modal-dialog">
        <form method="POST" class="modal-content" id="formPay">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPayLabel">
                    <i class="bi bi-cash-coin me-2 text-primary"></i>Enregistrer une mensualité
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="pay_mensualite">
                <input type="hidden" name="enrollment_id" id="payEid">

                <!-- Info étudiant -->
                <div class="alert alert-light border py-2 mb-3">
                    <div class="fw-700" id="payNom">—</div>
                    <small class="text-muted" id="payMatricule">—</small>
                </div>

                <!-- Mois à régler -->
                <div class="mb-3">
                    <label class="form-label fw-600">Mois à régler <span class="text-danger">*</span></label>
                    <select name="mois_concerne" id="payMois" class="form-select" required>
                        <option value="">— Sélectionner le mois —</option>
                    </select>
                    <div class="form-text">
                        <i class="bi bi-calendar-event me-1"></i>Échéance : le <strong>6 de chaque mois</strong>
                    </div>
                </div>

                <!-- Montant + Mode -->
                <div class="row g-3 mb-3">
                    <div class="col-7">
                        <label class="form-label fw-600">Montant (FCFA) <span class="text-danger">*</span></label>
                        <input type="number" name="montant" id="payMontant"
                               class="form-control" min="1" step="1000" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label fw-600">Mode de paiement</label>
                        <select name="mode_paiement" class="form-select">
                            <option value="especes">💵 Espèces</option>
                            <option value="mobile_money">📱 Mobile Money</option>
                            <option value="virement">🏦 Virement</option>
                            <option value="cheque">📄 Chèque</option>
                        </select>
                    </div>
                </div>

                <!-- Date -->
                <div class="mb-3">
                    <label class="form-label fw-600">Date de paiement <span class="text-danger">*</span></label>
                    <input type="date" name="date_paiement" class="form-control"
                           value="<?= date('Y-m-d') ?>" required>
                </div>

                <!-- Remarque -->
                <div class="mb-0">
                    <label class="form-label fw-600">Remarque <span class="text-muted fw-400">(optionnel)</span></label>
                    <input type="text" name="remarque" class="form-control"
                           placeholder="Ex : paiement partiel, arrangement…" maxlength="200">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$extraJS = <<<'JS'
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Initialiser les tooltips Bootstrap
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el, { trigger: 'hover', html: false });
    });
});

function openPayModal(data) {
    document.getElementById('payEid').value           = data.eid;
    document.getElementById('payNom').textContent     = data.nom;
    document.getElementById('payMatricule').textContent = data.matricule;
    document.getElementById('payMontant').value       = data.montant;

    var sel = document.getElementById('payMois');
    sel.innerHTML = '<option value="">— Sélectionner le mois —</option>';
    data.months.forEach(function (m) {
        var opt       = document.createElement('option');
        opt.value     = m.key;
        opt.textContent = m.label;
        sel.appendChild(opt);
    });
    // Pré-sélectionner si un seul mois disponible
    if (data.months.length === 1) {
        sel.value = data.months[0].key;
    }

    var modal = new bootstrap.Modal(document.getElementById('modalPay'));
    modal.show();
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
