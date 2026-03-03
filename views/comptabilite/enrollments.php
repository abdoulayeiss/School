<?php
// ── Config + Auth ────────────────────────────────────────────────
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('admin', 'comptabilite');

$db = Database::getInstance()->getConnection();

// ── Migrations silencieuses ──────────────────────────────────────
foreach ([
    "ALTER TABLE enrollments ADD COLUMN type_bourse       ENUM('BE','NB') NOT NULL DEFAULT 'NB'",
    "ALTER TABLE enrollments ADD COLUMN frais_inscription  DECIMAL(10,2)   NOT NULL DEFAULT 0",
    "ALTER TABLE enrollments ADD COLUMN mensualite         DECIMAL(10,2)   NOT NULL DEFAULT 0",
    "ALTER TABLE enrollments ADD COLUMN nb_mois            TINYINT         NOT NULL DEFAULT 9",
] as $sql) { try { $db->exec($sql); } catch(Exception $e) {} }

// ── Tarifs ───────────────────────────────────────────────────────
function enrTarif(string $niveau, string $typeBourse): array {
    $isLicFA = in_array($niveau, ['Licence', 'FA']);
    return [
        'inscription' => $typeBourse === 'BE' ? 85000 : 95000,
        'mensualite'  => $typeBourse === 'BE' ? 25000 : ($isLicFA ? 35000 : 30000),
    ];
}

// ── POST handler ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── Nouvelle inscription / mise à jour
    if ($action === 'new_enrollment') {
        $studentId  = (int)$_POST['student_id'];
        $classeId   = (int)$_POST['classe_id'];
        $typeBourse = in_array($_POST['type_bourse'] ?? '', ['BE','NB']) ? $_POST['type_bourse'] : 'NB';
        $nbMois     = max(1, min(12, (int)($_POST['nb_mois'] ?? 9)));
        $fraisI     = (float)($_POST['frais_inscription'] ?? 0);
        $mensualite = (float)($_POST['mensualite'] ?? 0);
        $montantDu  = $fraisI + ($mensualite * $nbMois);
        $dateI      = $_POST['date_inscription'] ?: date('Y-m-d');

        try {
            $db->prepare("
                INSERT INTO enrollments
                    (student_id, classe_id, annee_scolaire, date_inscription,
                     type_bourse, frais_inscription, mensualite, nb_mois, montant_du)
                VALUES (?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE
                    classe_id=VALUES(classe_id),
                    type_bourse=VALUES(type_bourse),
                    frais_inscription=VALUES(frais_inscription),
                    mensualite=VALUES(mensualite),
                    nb_mois=VALUES(nb_mois),
                    montant_du=VALUES(montant_du),
                    date_inscription=VALUES(date_inscription)
            ")->execute([
                $studentId, $classeId, ANNEE_SCOLAIRE_ACTIVE, $dateI,
                $typeBourse, $fraisI, $mensualite, $nbMois, $montantDu,
            ]);

            $db->prepare("UPDATE students SET classe_id=?, annee_scolaire=? WHERE id=?")
               ->execute([$classeId, ANNEE_SCOLAIRE_ACTIVE, $studentId]);

            logActivity('ENROLLMENT', 'enrollments', $studentId,
                "Inscription $typeBourse — " . ANNEE_SCOLAIRE_ACTIVE);
            setFlash('success',
                "Inscription enregistrée — <strong>$typeBourse</strong> | "
                . "Total dû : <strong>" . number_format($montantDu, 0, ',', '&nbsp;') . " FCFA</strong>");

        } catch (PDOException $e) {
            setFlash('danger', 'Erreur : ' . $e->getMessage());
        }

    // ── Payer frais d'inscription
    } elseif ($action === 'pay_inscription') {
        $enrollId = (int)$_POST['enrollment_id'];
        $montant  = (float)$_POST['montant'];
        $mode     = sanitize($_POST['mode_paiement'] ?? 'especes');
        $date     = $_POST['date_paiement'] ?? date('Y-m-d');

        try {
            $db->prepare("
                INSERT INTO payments
                    (enrollment_id, montant, type_paiement, mode_paiement, date_paiement, created_by)
                VALUES (?,?,'inscription',?,?,?)
            ")->execute([$enrollId, $montant, $mode, $date, $_SESSION['user_id']]);
            logActivity('PAYMENT', 'payments', $enrollId, "Paiement inscription $montant FCFA");
            setFlash('success', 'Paiement des frais d\'inscription enregistré.');
        } catch (PDOException $e) {
            setFlash('danger', 'Erreur : ' . $e->getMessage());
        }

    // ── Modifier statut
    } elseif ($action === 'update_statut') {
        $enrollId = (int)$_POST['enrollment_id'];
        $statut   = in_array($_POST['statut'] ?? '', ['inscrit','suspendu','abandonne','diplome'])
                    ? $_POST['statut'] : 'inscrit';
        $db->prepare("UPDATE enrollments SET statut=? WHERE id=?")
           ->execute([$statut, $enrollId]);
        setFlash('success', 'Statut mis à jour.');
    }

    header('Location: ' . $_SERVER['PHP_SELF']); exit;
}

// ── Données ──────────────────────────────────────────────────────

// Statistiques
try {
    $stats = $db->query("
        SELECT
            COUNT(*)                                                            AS total,
            COALESCE(SUM(type_bourse='BE'), 0)                                  AS nb_be,
            COALESCE(SUM(type_bourse='NB'), 0)                                  AS nb_nb,
            COALESCE(SUM(frais_inscription), 0)                                 AS total_inscr_du,
            COALESCE(SUM(montant_du), 0)                                        AS total_du,
            COALESCE(SUM(montant_paye), 0)                                      AS total_paye,
            COALESCE(SUM(solde), 0)                                             AS total_impaye,
            SUM(EXISTS(
                SELECT 1 FROM payments p
                WHERE p.enrollment_id=e.id AND p.type_paiement='inscription'
            ))                                                                  AS nb_inscr_payee
        FROM enrollments e
        WHERE e.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    ")->fetch();
} catch(Exception $ex) {
    $stats = ['total'=>0,'nb_be'=>0,'nb_nb'=>0,'total_inscr_du'=>0,'total_du'=>0,
              'total_paye'=>0,'total_impaye'=>0,'nb_inscr_payee'=>0];
}

// Filtres
$search    = sanitize($_GET['search']  ?? '');
$filBourse = sanitize($_GET['bourse']  ?? '');
$filNiveau = sanitize($_GET['niveau']  ?? '');
$filClasse = (int)($_GET['classe']     ?? 0);
$filStatut = sanitize($_GET['statut']  ?? '');
$perPage   = 20;
$page      = max(1, (int)($_GET['page'] ?? 1));

$where  = "WHERE e.annee_scolaire = ?";
$params = [ANNEE_SCOLAIRE_ACTIVE];
if ($search)    { $where .= " AND (s.nom LIKE ? OR s.prenom LIKE ? OR s.matricule LIKE ?)";
                  $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($filBourse) { $where .= " AND e.type_bourse = ?";  $params[] = $filBourse; }
if ($filNiveau) { $where .= " AND f.niveau = ?";       $params[] = $filNiveau; }
if ($filClasse) { $where .= " AND e.classe_id = ?";    $params[] = $filClasse; }
if ($filStatut) { $where .= " AND e.statut = ?";       $params[] = $filStatut; }

$totalQ = $db->prepare("
    SELECT COUNT(*) FROM enrollments e
    JOIN students s ON s.id=e.student_id
    JOIN classes  c ON c.id=e.classe_id
    JOIN filieres f ON f.id=c.filiere_id
    $where");
$totalQ->execute($params);
$totalCount = (int)$totalQ->fetchColumn();
$pag = paginate($totalCount, $perPage, $page);

$stmt = $db->prepare("
    SELECT e.id AS enrollment_id, e.student_id,
           e.type_bourse, e.frais_inscription, e.mensualite, e.nb_mois,
           e.montant_du, e.montant_paye, e.solde,
           e.date_inscription, e.statut,
           CONCAT(s.prenom,' ',s.nom) AS nom_complet,
           s.matricule, s.prenom, s.nom, s.sexe, s.email, s.telephone, s.photo,
           c.id AS classe_id, c.nom AS classe_nom, c.code AS classe_code,
           f.nom AS filiere_nom, f.niveau AS filiere_niveau,
           (SELECT COALESCE(SUM(montant),0) FROM payments p
            WHERE p.enrollment_id=e.id AND p.type_paiement='inscription') AS inscr_collecte
    FROM enrollments e
    JOIN students s ON s.id=e.student_id
    JOIN classes  c ON c.id=e.classe_id
    JOIN filieres f ON f.id=c.filiere_id
    $where
    ORDER BY e.date_inscription DESC, s.nom, s.prenom
    LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$perPage, $pag['offset']]));
$inscrits = $stmt->fetchAll();

// Tous les étudiants actifs (pour le modal)
$allStudents = $db->prepare("
    SELECT s.id, s.matricule, CONCAT(s.prenom,' ',s.nom) AS nom_complet,
           CASE WHEN e.id IS NOT NULL THEN 1 ELSE 0 END AS deja_inscrit
    FROM students s
    LEFT JOIN enrollments e ON e.student_id=s.id AND e.annee_scolaire=?
    WHERE s.is_active=1
    ORDER BY deja_inscrit, s.nom");
$allStudents->execute([ANNEE_SCOLAIRE_ACTIVE]);
$allStudents = $allStudents->fetchAll();

// Classes pour le modal
$classes = $db->query("
    SELECT c.id, c.code, c.nom, c.niveau,
           f.nom AS filiere_nom, f.niveau AS filiere_niveau
    FROM classes c
    JOIN filieres f ON f.id=c.filiere_id
    WHERE c.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    ORDER BY f.niveau, f.nom, c.niveau
")->fetchAll();

// Classes pour le filtre
$classesFiltre = $db->query("
    SELECT c.id, c.nom FROM classes c
    WHERE c.annee_scolaire='" . ANNEE_SCOLAIRE_ACTIVE . "' ORDER BY c.nom
")->fetchAll();

// ── Vue ──────────────────────────────────────────────────────────
$pageTitle = 'Inscriptions ' . ANNEE_SCOLAIRE_ACTIVE;
$pageKey   = 'enrollments';
require_once __DIR__ . '/../../views/layouts/main.php';

$nvColors = ['BTS'=>'#f59e0b','Licence'=>'#2563eb','Master'=>'#7c3aed','CAP'=>'#14b8a6','FA'=>'#16a34a'];
$statutBadge = [
    'inscrit'   => ['bg-success-subtle text-success',  'Inscrit',   'check-circle-fill'],
    'suspendu'  => ['bg-warning-subtle text-warning',  'Suspendu',  'pause-circle-fill'],
    'abandonne' => ['bg-danger-subtle text-danger',    'Abandonné', 'x-circle-fill'],
    'diplome'   => ['bg-primary-subtle text-primary',  'Diplômé',   'award-fill'],
];
?>

<?= renderFlash() ?>

<!-- ── Stats ────────────────────────────────────────────────── -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#2563eb,#1d4ed8)">
            <div class="icon-wrap"><i class="bi bi-person-check-fill"></i></div>
            <div class="stat-value"><?= number_format((int)$stats['total']) ?></div>
            <div class="stat-label">Inscrits <?= ANNEE_SCOLAIRE_ACTIVE ?></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#059669,#047857)">
            <div class="icon-wrap"><i class="bi bi-receipt-cutoff"></i></div>
            <div class="stat-value"><?= number_format((int)$stats['nb_inscr_payee']) ?>/<?= number_format((int)$stats['total']) ?></div>
            <div class="stat-label">Frais inscription payés</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#059669,#047857)">
            <div class="icon-wrap"><i class="bi bi-award-fill"></i></div>
            <div class="stat-value"><?= (int)$stats['nb_be'] ?> BE / <?= (int)$stats['nb_nb'] ?> NB</div>
            <div class="stat-label">Boursiers / Non Boursiers</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
            <div class="icon-wrap"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="stat-value"><?= number_format((float)$stats['total_impaye']/1000, 0) ?>K FCFA</div>
            <div class="stat-label">Impayés en cours</div>
        </div>
    </div>
</div>

<!-- Barre recouvrement globale -->
<?php if ($stats['total'] > 0): ?>
<?php $pct = $stats['total_du'] > 0 ? round($stats['total_paye'] / $stats['total_du'] * 100) : 0; ?>
<div class="card mb-4" style="border-left:4px solid #2563eb">
    <div class="card-body py-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-600" style="font-size:.9rem">Recouvrement global — <?= ANNEE_SCOLAIRE_ACTIVE ?></span>
            <span class="fw-700 text-primary"><?= $pct ?>%</span>
        </div>
        <div class="progress mb-2" style="height:8px;border-radius:4px">
            <div class="progress-bar bg-success" style="width:<?= $pct ?>%;transition:width 1s"></div>
        </div>
        <div class="row text-center" style="font-size:.8rem">
            <div class="col-4 text-success"><strong><?= number_format((float)$stats['total_paye'], 0, ',', '&nbsp;') ?></strong><br><span class="text-muted">Encaissé</span></div>
            <div class="col-4 text-danger"><strong><?= number_format((float)$stats['total_impaye'], 0, ',', '&nbsp;') ?></strong><br><span class="text-muted">Reste</span></div>
            <div class="col-4 text-primary"><strong><?= number_format((float)$stats['total_du'], 0, ',', '&nbsp;') ?></strong><br><span class="text-muted">Total attendu</span></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ── Filtres ────────────────────────────────────────────── -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-600">Rechercher</label>
                <input type="text" name="search" class="form-control"
                       placeholder="Nom, matricule…" value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-600">Bourse</label>
                <select name="bourse" class="form-select">
                    <option value="">Tous</option>
                    <option value="BE" <?= $filBourse==='BE'?'selected':'' ?>>Boursier (BE)</option>
                    <option value="NB" <?= $filBourse==='NB'?'selected':'' ?>>Non Boursier (NB)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-600">Niveau</label>
                <select name="niveau" class="form-select">
                    <option value="">Tous</option>
                    <option value="BTS"     <?= $filNiveau==='BTS'?'selected':'' ?>>BTS</option>
                    <option value="CAP"     <?= $filNiveau==='CAP'?'selected':'' ?>>CAP</option>
                    <option value="Licence" <?= $filNiveau==='Licence'?'selected':'' ?>>Licence</option>
                    <option value="Master"  <?= $filNiveau==='Master'?'selected':'' ?>>Master</option>
                    <option value="FA"      <?= $filNiveau==='FA'?'selected':'' ?>>FA</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-600">Statut</label>
                <select name="statut" class="form-select">
                    <option value="">Tous</option>
                    <option value="inscrit"   <?= $filStatut==='inscrit'?'selected':'' ?>>Inscrit</option>
                    <option value="suspendu"  <?= $filStatut==='suspendu'?'selected':'' ?>>Suspendu</option>
                    <option value="abandonne" <?= $filStatut==='abandonne'?'selected':'' ?>>Abandonné</option>
                    <option value="diplome"   <?= $filStatut==='diplome'?'selected':'' ?>>Diplômé</option>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100">OK</button>
            </div>
            <div class="col-md-2 ms-auto">
                <a href="<?= BASE_URL ?>views/comptabilite/enrollment_form.php"
                   class="btn btn-success w-100 rounded-pill">
                    <i class="bi bi-person-plus-fill me-1"></i>Nouvelle inscription
                </a>
            </div>
        </form>
    </div>
</div>

<!-- ── Tableau ───────────────────────────────────────────── -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span class="card-title">
            Dossiers d'inscription <?= ANNEE_SCOLAIRE_ACTIVE ?>
            <span class="badge bg-primary-subtle text-primary ms-2"><?= $totalCount ?></span>
        </span>
        <a href="<?= BASE_URL ?>controllers/export.php?type=enrollments"
           class="btn btn-sm btn-outline-success rounded-pill">
            <i class="bi bi-file-earmark-excel me-1"></i>Excel
        </a>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:.855rem">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Classe / Filière</th>
                        <th class="text-center">Bourse</th>
                        <th class="text-end">Frais inscr.</th>
                        <th class="text-end">Scolarité</th>
                        <th class="text-end">Total dû</th>
                        <th class="text-center">Statut</th>
                        <th class="text-center" style="min-width:130px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($inscrits)): ?>
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox" style="font-size:2.5rem"></i>
                        <div class="mt-2">Aucune inscription trouvée</div>
                        <a href="<?= BASE_URL ?>views/comptabilite/enrollment_form.php"
                           class="btn btn-sm btn-success mt-3">
                            <i class="bi bi-plus-lg me-1"></i>Inscrire un étudiant
                        </a>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($inscrits as $i): ?>
                <?php
                    $nvColor  = $nvColors[$i['filiere_niveau']] ?? '#6b7280';
                    $isBE     = $i['type_bourse'] === 'BE';
                    $inscrPay = (float)$i['inscr_collecte'] >= (float)$i['frais_inscription']
                                && $i['frais_inscription'] > 0;
                    $sb       = $statutBadge[$i['statut']] ?? $statutBadge['inscrit'];
                    $scolariteDu = (float)$i['mensualite'] * (int)$i['nb_mois'];
                    // Data for JS modals
                    $certData = json_encode([
                        'id'         => $i['enrollment_id'],
                        'nom'        => $i['nom_complet'],
                        'matricule'  => $i['matricule'],
                        'classe'     => $i['classe_nom'],
                        'filiere'    => $i['filiere_nom'],
                        'niveau'     => $i['filiere_niveau'],
                        'bourse'     => $i['type_bourse'],
                        'date'       => $i['date_inscription'],
                        'fraisI'     => (float)$i['frais_inscription'],
                        'mensualite' => (float)$i['mensualite'],
                        'nbMois'     => (int)$i['nb_mois'],
                        'total'      => (float)$i['montant_du'],
                        'annee'      => ANNEE_SCOLAIRE_ACTIVE,
                    ]);
                ?>
                <tr>
                    <!-- Étudiant -->
                    <td>
                        <div class="fw-600"><?= htmlspecialchars($i['nom_complet']) ?></div>
                        <small class="text-muted font-monospace"><?= htmlspecialchars($i['matricule']) ?></small>
                        <div style="font-size:.75rem;color:#94a3b8"><?= formatDate($i['date_inscription']) ?></div>
                    </td>

                    <!-- Classe -->
                    <td>
                        <div style="font-size:.82rem"><?= htmlspecialchars($i['classe_nom']) ?></div>
                        <span class="badge rounded-pill" style="background:<?= $nvColor ?>20;color:<?= $nvColor ?>;font-size:.72rem">
                            <?= htmlspecialchars($i['filiere_niveau']) ?>
                        </span>
                    </td>

                    <!-- Bourse -->
                    <td class="text-center">
                        <?php if ($isBE): ?>
                        <span class="badge rounded-pill bg-success-subtle text-success fw-700">
                            <i class="bi bi-award-fill me-1"></i>BE
                        </span>
                        <?php else: ?>
                        <span class="badge rounded-pill bg-warning-subtle text-warning fw-700">
                            <i class="bi bi-person-fill me-1"></i>NB
                        </span>
                        <?php endif; ?>
                    </td>

                    <!-- Frais inscription -->
                    <td class="text-end">
                        <?php if ($i['frais_inscription'] > 0): ?>
                        <div><?= number_format((float)$i['frais_inscription'], 0, ',', '&nbsp;') ?></div>
                        <?php if ($inscrPay): ?>
                        <span class="badge bg-success-subtle text-success" style="font-size:.7rem">
                            <i class="bi bi-check-circle-fill me-1"></i>Payé
                        </span>
                        <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger" style="font-size:.7rem">
                            <i class="bi bi-clock-fill me-1"></i>En attente
                        </span>
                        <?php endif; ?>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Scolarité -->
                    <td class="text-end">
                        <?php if ($i['mensualite'] > 0): ?>
                        <div><?= number_format((float)$i['mensualite'], 0, ',', '&nbsp;') ?> ×<?= $i['nb_mois'] ?>m</div>
                        <small class="text-muted"><?= number_format($scolariteDu, 0, ',', '&nbsp;') ?> total</small>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Total dû -->
                    <td class="text-end fw-700">
                        <?= number_format((float)$i['montant_du'], 0, ',', '&nbsp;') ?>
                        <?php if ($i['solde'] > 0): ?>
                        <div class="text-danger" style="font-size:.75rem">
                            − <?= number_format((float)$i['solde'], 0, ',', '&nbsp;') ?> restant
                        </div>
                        <?php else: ?>
                        <div class="text-success" style="font-size:.75rem">
                            <i class="bi bi-check-circle-fill me-1"></i>Soldé
                        </div>
                        <?php endif; ?>
                    </td>

                    <!-- Statut -->
                    <td class="text-center">
                        <span class="badge rounded-pill <?= $sb[0] ?>">
                            <i class="bi bi-<?= $sb[2] ?> me-1"></i><?= $sb[1] ?>
                        </span>
                    </td>

                    <!-- Actions -->
                    <td class="text-center">
                        <!-- Imprimer certificat -->
                        <button class="btn btn-sm btn-outline-primary rounded-pill"
                                title="Certificat d'inscription"
                                onclick='ouvrirCertificat(<?= htmlspecialchars($certData, ENT_QUOTES) ?>)'>
                            <i class="bi bi-printer-fill"></i>
                        </button>
                        <!-- Payer inscription -->
                        <?php if (!$inscrPay && $i['frais_inscription'] > 0): ?>
                        <button class="btn btn-sm btn-outline-success rounded-pill ms-1"
                                title="Enregistrer frais d'inscription"
                                onclick="ouvrirPayInscr(<?= $i['enrollment_id'] ?>, <?= (float)$i['frais_inscription'] ?>)">
                            <i class="bi bi-cash-coin"></i>
                        </button>
                        <?php endif; ?>
                        <!-- Changer statut -->
                        <button class="btn btn-sm btn-outline-secondary rounded-pill ms-1"
                                title="Changer statut"
                                onclick="ouvrirStatut(<?= $i['enrollment_id'] ?>, '<?= $i['statut'] ?>')">
                            <i class="bi bi-gear-fill"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($pag['total_pages'] > 1): ?>
    <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <small class="text-muted">Page <?= $pag['current_page'] ?>/<?= $pag['total_pages'] ?></small>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php if ($pag['has_prev']): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $pag['current_page']-1 ?>&search=<?= urlencode($search) ?>&bourse=<?= $filBourse ?>&niveau=<?= $filNiveau ?>&statut=<?= $filStatut ?>">‹</a>
                </li>
                <?php endif; ?>
                <?php for ($pi=max(1,$pag['current_page']-2); $pi<=min($pag['total_pages'],$pag['current_page']+2); $pi++): ?>
                <li class="page-item <?= $pi===$pag['current_page']?'active':'' ?>">
                    <a class="page-link" href="?page=<?= $pi ?>&search=<?= urlencode($search) ?>&bourse=<?= $filBourse ?>&niveau=<?= $filNiveau ?>&statut=<?= $filStatut ?>"><?= $pi ?></a>
                </li>
                <?php endfor; ?>
                <?php if ($pag['has_next']): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $pag['current_page']+1 ?>&search=<?= urlencode($search) ?>&bourse=<?= $filBourse ?>&niveau=<?= $filNiveau ?>&statut=<?= $filStatut ?>">›</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>


<!-- ════════════════════════════════════════════════════════════
     MODAL — Nouvelle Inscription
════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalInscription" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-700">
                    <i class="bi bi-person-plus-fill text-success me-2"></i>
                    Nouvelle Inscription — <?= ANNEE_SCOLAIRE_ACTIVE ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" id="formInscription">
                <input type="hidden" name="action" value="new_enrollment">

                <div class="modal-body">

                    <!-- Étudiant -->
                    <div class="mb-3">
                        <label class="form-label small fw-600">
                            Étudiant <span class="text-danger">*</span>
                        </label>
                        <select name="student_id" id="sel_student" class="form-select" required>
                            <option value="">— Sélectionner un étudiant —</option>
                            <?php
                            $hasNonInscrit = false;
                            foreach ($allStudents as $as):
                                if (!$as['deja_inscrit']) $hasNonInscrit = true;
                            ?>
                            <option value="<?= $as['id'] ?>"
                                    <?= $as['deja_inscrit'] ? 'style="color:#94a3b8"' : '' ?>>
                                <?= htmlspecialchars($as['nom_complet']) ?>
                                (<?= htmlspecialchars($as['matricule']) ?>)
                                <?= $as['deja_inscrit'] ? ' — déjà inscrit (mise à jour)' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!$hasNonInscrit): ?>
                        <div class="form-text text-warning">
                            <i class="bi bi-info-circle me-1"></i>
                            Tous les étudiants sont inscrits. Vous pouvez mettre à jour une inscription existante.
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Classe -->
                    <div class="mb-3">
                        <label class="form-label small fw-600">
                            Classe <span class="text-danger">*</span>
                        </label>
                        <select name="classe_id" id="enr_classe_id" class="form-select" required
                                onchange="enrOnClasseChange()">
                            <option value="">— Sélectionner une classe —</option>
                            <?php
                            $lastNv = '';
                            foreach ($classes as $cl):
                                if ($cl['filiere_niveau'] !== $lastNv) {
                                    if ($lastNv) echo '</optgroup>';
                                    echo '<optgroup label="' . htmlspecialchars($cl['filiere_niveau']) . '">';
                                    $lastNv = $cl['filiere_niveau'];
                                }
                            ?>
                            <option value="<?= $cl['id'] ?>"
                                    data-niveau="<?= htmlspecialchars($cl['filiere_niveau']) ?>">
                                <?= htmlspecialchars($cl['nom']) ?>
                            </option>
                            <?php endforeach; if ($lastNv) echo '</optgroup>'; ?>
                        </select>
                    </div>

                    <!-- Type bourse -->
                    <div class="mb-3">
                        <label class="form-label small fw-600">
                            Type de bourse <span class="text-danger">*</span>
                        </label>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="bourse-card" id="enrCardBE" onclick="enrSetBourse('BE')">
                                    <input type="radio" name="type_bourse" value="BE" class="d-none" id="enr_radio_BE">
                                    <div class="bourse-icon" style="background:#d1fae5;color:#059669">
                                        <i class="bi bi-award-fill"></i>
                                    </div>
                                    <div class="bourse-label text-success fw-700">Boursier (BE)</div>
                                    <div class="bourse-desc text-muted small">
                                        Inscription : 85 000 FCFA<br>Mensualité : 25 000 FCFA
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="bourse-card" id="enrCardNB" onclick="enrSetBourse('NB')">
                                    <input type="radio" name="type_bourse" value="NB" class="d-none" id="enr_radio_NB">
                                    <div class="bourse-icon" style="background:#fef3c7;color:#d97706">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                    <div class="bourse-label text-warning fw-700">Non Boursier (NB)</div>
                                    <div class="bourse-desc text-muted small" id="enr_desc_NB">
                                        Inscription : 95 000 FCFA<br>Mensualité : 30 000 FCFA
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Nb mois + date -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-600">Nb mois scolarité</label>
                            <input type="number" name="nb_mois" id="enr_nb_mois" class="form-control"
                                   value="9" min="1" max="12" oninput="enrRecalc()">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-600">Date d'inscription</label>
                            <input type="date" name="date_inscription" class="form-control"
                                   value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>

                    <!-- Champs cachés -->
                    <input type="hidden" name="frais_inscription" id="enr_frais_inscription" value="0">
                    <input type="hidden" name="mensualite"        id="enr_mensualite"        value="0">

                    <!-- Récapitulatif -->
                    <div id="enr_recap" class="d-none">
                        <div class="card" style="background:#f8fafc;border:2px solid #e2e8f0">
                            <div class="card-body py-3">
                                <div class="row text-center g-2">
                                    <div class="col-4">
                                        <div class="text-muted small">Frais inscription</div>
                                        <div class="fw-700 fs-6" id="enr_r_inscr">—</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-muted small">Scolarité (mois×tarif)</div>
                                        <div class="fw-700 fs-6" id="enr_r_scol">—</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-muted small">TOTAL DÛ</div>
                                        <div class="fw-700 fs-5 text-primary" id="enr_r_total">—</div>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row text-center" style="font-size:.8rem">
                                    <div class="col-4 text-muted">
                                        <div id="enr_plan_inscr"></div>
                                    </div>
                                    <div class="col-8 text-muted">
                                        <div id="enr_plan_scol"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div><!-- /modal-body -->
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4" id="enr_btnSubmit" disabled>
                        <i class="bi bi-check-circle-fill me-1"></i>Enregistrer l'inscription
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- ════════════════════════════════════════════════════════════
     MODAL — Payer frais d'inscription
════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalPayInscr" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-700">
                    <i class="bi bi-cash-coin text-success me-2"></i>Frais d'Inscription
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action"        value="pay_inscription">
                <input type="hidden" name="enrollment_id" id="pi_enrollment_id">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-600">Montant (FCFA)</label>
                            <input type="number" name="montant" id="pi_montant" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-600">Date</label>
                            <input type="date" name="date_paiement" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-600">Mode de paiement</label>
                            <select name="mode_paiement" class="form-select">
                                <option value="especes">Espèces</option>
                                <option value="mobile_money">Mobile Money</option>
                                <option value="virement">Virement</option>
                                <option value="cheque">Chèque</option>
                            </select>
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


<!-- ════════════════════════════════════════════════════════════
     MODAL — Changer statut
════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalStatut" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-700">Changer le statut</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action"        value="update_statut">
                <input type="hidden" name="enrollment_id" id="stat_enrollment_id">
                <div class="modal-body">
                    <label class="form-label small fw-600">Nouveau statut</label>
                    <select name="statut" id="stat_select" class="form-select">
                        <option value="inscrit">Inscrit</option>
                        <option value="suspendu">Suspendu</option>
                        <option value="abandonne">Abandonné</option>
                        <option value="diplome">Diplômé</option>
                    </select>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                        <i class="bi bi-check-lg me-1"></i>Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- ════════════════════════════════════════════════════════════
     MODAL — Certificat d'inscription (imprimable)
════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalCertificat" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header border-0 d-print-none pb-0">
                <h5 class="modal-title fw-700">
                    <i class="bi bi-file-earmark-text text-primary me-2"></i>Certificat d'Inscription
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">

                <!-- Zone imprimable -->
                <div id="certPrintZone" style="padding:40px;background:#fff">

                    <!-- En-tête ISDB -->
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #1e40af;padding-bottom:20px;margin-bottom:24px">
                        <div>
                            <div style="font-size:1.6rem;font-weight:800;color:#1e40af;letter-spacing:2px"><?= APP_NAME ?></div>
                            <div style="font-size:.85rem;color:#475569">Institut Supérieur de Dakar</div>
                            <div style="font-size:.8rem;color:#94a3b8">Tél: +221 XX XXX XX XX | www.isdb.sn</div>
                        </div>
                        <div style="text-align:right">
                            <div style="background:#1e40af;color:#fff;padding:8px 16px;border-radius:8px;font-weight:700;font-size:.85rem">
                                CERTIFICAT D'INSCRIPTION
                            </div>
                            <div style="font-size:.78rem;color:#64748b;margin-top:6px">
                                N° : <strong id="cert_numero">—</strong>
                            </div>
                            <div style="font-size:.78rem;color:#64748b">
                                Émis le : <?= date('d/m/Y') ?>
                            </div>
                        </div>
                    </div>

                    <!-- Corps -->
                    <p style="color:#475569;font-size:.9rem;margin-bottom:20px">
                        Le Directeur Général de l'<?= APP_NAME ?> certifie que l'étudiant(e) dont les informations sont
                        mentionnées ci-dessous est régulièrement inscrit(e) pour l'année académique
                        <strong id="cert_annee">—</strong>.
                    </p>

                    <!-- Infos étudiant -->
                    <div style="background:#f8fafc;border-radius:12px;padding:20px;margin-bottom:20px;border:1px solid #e2e8f0">
                        <div style="font-weight:700;color:#1e293b;margin-bottom:12px;font-size:.9rem">
                            INFORMATIONS DE L'ÉTUDIANT(E)
                        </div>
                        <table style="width:100%;border-collapse:collapse;font-size:.88rem">
                            <tr>
                                <td style="padding:6px 0;color:#64748b;width:40%">Nom & Prénom</td>
                                <td style="font-weight:700;color:#1e293b" id="cert_nom">—</td>
                            </tr>
                            <tr>
                                <td style="padding:6px 0;color:#64748b">Matricule</td>
                                <td style="font-family:monospace;font-weight:600" id="cert_matricule">—</td>
                            </tr>
                            <tr>
                                <td style="padding:6px 0;color:#64748b">Classe</td>
                                <td id="cert_classe">—</td>
                            </tr>
                            <tr>
                                <td style="padding:6px 0;color:#64748b">Filière</td>
                                <td id="cert_filiere">—</td>
                            </tr>
                            <tr>
                                <td style="padding:6px 0;color:#64748b">Type</td>
                                <td id="cert_bourse">—</td>
                            </tr>
                            <tr>
                                <td style="padding:6px 0;color:#64748b">Date d'inscription</td>
                                <td id="cert_date">—</td>
                            </tr>
                        </table>
                    </div>

                    <!-- Plan financier -->
                    <div style="background:#eff6ff;border-radius:12px;padding:20px;margin-bottom:24px;border:1px solid #bfdbfe">
                        <div style="font-weight:700;color:#1e293b;margin-bottom:12px;font-size:.9rem">
                            PLAN FINANCIER ANNUEL
                        </div>
                        <table style="width:100%;border-collapse:collapse;font-size:.88rem">
                            <tr style="border-bottom:1px solid #bfdbfe">
                                <td style="padding:8px 0;color:#3b82f6">Frais d'inscription</td>
                                <td style="text-align:right;font-weight:600" id="cert_frais_i">—</td>
                            </tr>
                            <tr style="border-bottom:1px solid #bfdbfe">
                                <td style="padding:8px 0;color:#3b82f6">Scolarité mensuelle</td>
                                <td style="text-align:right;font-weight:600" id="cert_mensualite">—</td>
                            </tr>
                            <tr style="border-bottom:1px solid #bfdbfe">
                                <td style="padding:8px 0;color:#3b82f6">Nombre de mois</td>
                                <td style="text-align:right;font-weight:600" id="cert_nb_mois">—</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;font-weight:800;font-size:1rem;color:#1e40af">TOTAL ANNUEL</td>
                                <td style="text-align:right;font-weight:800;font-size:1rem;color:#1e40af" id="cert_total">—</td>
                            </tr>
                        </table>
                    </div>

                    <!-- Signatures -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-top:30px">
                        <div style="text-align:center">
                            <div style="border-top:1px solid #94a3b8;margin-top:50px;padding-top:8px;font-size:.82rem;color:#64748b">
                                Signature de l'étudiant(e)
                            </div>
                        </div>
                        <div style="text-align:center">
                            <div style="border-top:1px solid #94a3b8;margin-top:50px;padding-top:8px;font-size:.82rem;color:#64748b">
                                Signature & Cachet Administration
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div style="text-align:center;margin-top:30px;padding-top:16px;border-top:1px dashed #e2e8f0;font-size:.72rem;color:#94a3b8">
                        Ce document est délivré à titre officiel — <?= APP_NAME ?> | <?= date('Y') ?>
                    </div>
                </div><!-- /certPrintZone -->
            </div>
            <div class="modal-footer border-0 d-print-none">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Fermer</button>
                <button class="btn btn-primary rounded-pill px-4" onclick="window.print()">
                    <i class="bi bi-printer-fill me-1"></i>Imprimer
                </button>
            </div>
        </div>
    </div>
</div>


<style>
/* ── Cartes bourse ─────────────────────────────────────── */
.bourse-card {
    display:block; cursor:pointer;
    border:2px solid #e2e8f0; border-radius:14px;
    padding:1.2rem 1rem; text-align:center;
    transition:all .2s; user-select:none;
}
.bourse-card:hover { border-color:#94a3b8; background:#f8fafc; }
.bourse-card.selected-be { border-color:#059669; background:#f0fdf4; box-shadow:0 4px 16px rgba(5,150,105,.15); }
.bourse-card.selected-nb { border-color:#d97706; background:#fffbeb; box-shadow:0 4px 16px rgba(217,119,6,.15); }
.bourse-icon { width:52px;height:52px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin:0 auto .7rem; }
.bourse-label { font-size:.95rem; margin-bottom:.3rem; }
.bourse-desc  { line-height:1.6; }

/* ── Impression ─────────────────────────────────────────── */
@media print {
    body > *:not(.modal) { display: none !important; }
    .modal { display: block !important; position: static !important; }
    .modal-dialog { max-width: 100% !important; margin: 0 !important; }
    .modal-content { box-shadow: none !important; border-radius: 0 !important; border: none !important; }
    .modal-header, .modal-footer { display: none !important; }
    #certPrintZone { padding: 20px !important; }
}
</style>


<?php
$extraJS = <<<'JS'
<script>
// ── Tarifs ───────────────────────────────────────────────────────
function enrCalcTarif(niveau, typeBourse, nbMois) {
    var isLicFA = (niveau === 'Licence' || niveau === 'FA');
    var inscr   = typeBourse === 'BE' ? 85000 : 95000;
    var mens    = typeBourse === 'BE' ? 25000 : (isLicFA ? 35000 : 30000);
    return { inscription: inscr, mensualite: mens, total: inscr + mens * nbMois };
}
function enrFmt(n) { return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA'; }

// ══════════════════════════════════════════════════════════
// MODAL NOUVELLE INSCRIPTION
// ══════════════════════════════════════════════════════════
var _enrBourse = '';
var _enrNiveau = '';

function enrOnClasseChange() {
    var sel = document.getElementById('enr_classe_id');
    var opt = sel.options[sel.selectedIndex];
    _enrNiveau = opt ? (opt.dataset.niveau || '') : '';
    updateNBDescEnr(_enrNiveau);
    enrRecalc();
}

function enrSetBourse(type) {
    _enrBourse = type;
    document.getElementById('enr_radio_' + type).checked = true;
    ['BE','NB'].forEach(function(t) {
        document.getElementById('enrCard' + t).classList.remove('selected-be','selected-nb');
    });
    document.getElementById('enrCard' + type).classList.add(
        type === 'BE' ? 'selected-be' : 'selected-nb'
    );
    enrRecalc();
}

function enrRecalc() {
    var nbMois = parseInt(document.getElementById('enr_nb_mois').value) || 9;
    if (!_enrBourse || !_enrNiveau) {
        document.getElementById('enr_recap').classList.add('d-none');
        document.getElementById('enr_btnSubmit').disabled = true;
        return;
    }
    var t = enrCalcTarif(_enrNiveau, _enrBourse, nbMois);

    document.getElementById('enr_r_inscr').textContent = enrFmt(t.inscription);
    document.getElementById('enr_r_scol').textContent  = enrFmt(t.mensualite * nbMois);
    document.getElementById('enr_r_total').textContent = enrFmt(t.total);
    document.getElementById('enr_plan_inscr').textContent = 'À payer en 1 fois';
    document.getElementById('enr_plan_scol').textContent  =
        enrFmt(t.mensualite) + ' × ' + nbMois + ' mois';

    document.getElementById('enr_frais_inscription').value = t.inscription;
    document.getElementById('enr_mensualite').value        = t.mensualite;

    document.getElementById('enr_recap').classList.remove('d-none');
    document.getElementById('enr_btnSubmit').disabled =
        !document.getElementById('enr_classe_id').value;
}

function updateNBDescEnr(niveau) {
    var el = document.getElementById('enr_desc_NB');
    if (!el) return;
    var isLicFA = (niveau === 'Licence' || niveau === 'FA');
    el.innerHTML = 'Inscription : 95 000 FCFA<br>Mensualité : ' + (isLicFA ? '35 000' : '30 000') + ' FCFA';
}

document.getElementById('enr_nb_mois').addEventListener('input', enrRecalc);

// ══════════════════════════════════════════════════════════
// MODAL PAYER INSCRIPTION
// ══════════════════════════════════════════════════════════
function ouvrirPayInscr(enrollId, montant) {
    document.getElementById('pi_enrollment_id').value = enrollId;
    document.getElementById('pi_montant').value        = montant;
    new bootstrap.Modal(document.getElementById('modalPayInscr')).show();
}

// ══════════════════════════════════════════════════════════
// MODAL CHANGER STATUT
// ══════════════════════════════════════════════════════════
function ouvrirStatut(enrollId, statut) {
    document.getElementById('stat_enrollment_id').value = enrollId;
    document.getElementById('stat_select').value         = statut;
    new bootstrap.Modal(document.getElementById('modalStatut')).show();
}

// ══════════════════════════════════════════════════════════
// MODAL CERTIFICAT
// ══════════════════════════════════════════════════════════
function ouvrirCertificat(d) {
    // Formater date
    var parts = (d.date || '').split('-');
    var dateF = parts.length === 3 ? parts[2]+'/'+parts[1]+'/'+parts[0] : d.date;

    document.getElementById('cert_numero').textContent    = 'INSC-' + d.annee + '-' + String(d.id).padStart(4,'0');
    document.getElementById('cert_annee').textContent     = d.annee;
    document.getElementById('cert_nom').textContent       = d.nom;
    document.getElementById('cert_matricule').textContent = d.matricule;
    document.getElementById('cert_classe').textContent    = d.classe;
    document.getElementById('cert_filiere').textContent   = d.filiere + ' (' + d.niveau + ')';
    document.getElementById('cert_bourse').textContent    =
        d.bourse === 'BE' ? 'Boursier (BE)' : 'Non Boursier (NB)';
    document.getElementById('cert_date').textContent      = dateF;
    document.getElementById('cert_frais_i').textContent   = enrFmt(d.fraisI);
    document.getElementById('cert_mensualite').textContent= enrFmt(d.mensualite);
    document.getElementById('cert_nb_mois').textContent   = d.nbMois + ' mois';
    document.getElementById('cert_total').textContent     = enrFmt(d.total);

    new bootstrap.Modal(document.getElementById('modalCertificat')).show();
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
