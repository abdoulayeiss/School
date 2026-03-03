<?php
// ── Config + Auth ────────────────────────────────────────────────
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('admin', 'comptabilite');

$db = Database::getInstance()->getConnection();

// ── Migrations silencieuses ──────────────────────────────────────
$migrations = [
    "ALTER TABLE enrollments ADD COLUMN type_bourse    ENUM('BE','NB') NOT NULL DEFAULT 'NB'",
    "ALTER TABLE enrollments ADD COLUMN frais_inscription DECIMAL(10,2) NOT NULL DEFAULT 0",
    "ALTER TABLE enrollments ADD COLUMN mensualite     DECIMAL(10,2) NOT NULL DEFAULT 0",
    "ALTER TABLE enrollments ADD COLUMN nb_mois        TINYINT NOT NULL DEFAULT 9",
];
foreach ($migrations as $sql) { try { $db->exec($sql); } catch(Exception $e) {} }

// ── Calcul tarifaire ─────────────────────────────────────────────
// BTS / CAP / Master → NB mensualité = 30 000
// Licence / FA       → NB mensualité = 35 000
// BE toujours        → mensualité = 25 000 (inscription = 85 000)
// NB toujours        → inscription = 95 000
function getTarif(string $niveau, string $typeBourse): array {
    $isLicFA = in_array($niveau, ['Licence', 'FA']);
    return [
        'inscription' => $typeBourse === 'BE' ? 85000 : 95000,
        'mensualite'  => $typeBourse === 'BE' ? 25000 : ($isLicFA ? 35000 : 30000),
    ];
}

// ── POST handler (doit rester avant require main.php) ────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── Nouvelle inscription / mise à jour
    if ($action === 'new_enrollment') {
        $studentId  = (int)$_POST['student_id'];
        $classeId   = (int)$_POST['classe_id'];
        $typeBourse = in_array($_POST['type_bourse'] ?? '', ['BE','NB'])
                      ? $_POST['type_bourse'] : 'NB';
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
                . "Dû total : <strong>" . number_format($montantDu, 0, ',', '&nbsp;') . " FCFA</strong>");

        } catch (PDOException $e) {
            setFlash('danger', 'Erreur : ' . $e->getMessage());
        }

    // ── Modification type bourse
    } elseif ($action === 'update_bourse') {
        $enrollId   = (int)$_POST['enrollment_id'];
        $typeBourse = in_array($_POST['type_bourse'] ?? '', ['BE','NB'])
                      ? $_POST['type_bourse'] : 'NB';
        $fraisI     = (float)($_POST['frais_inscription'] ?? 0);
        $mensualite = (float)($_POST['mensualite'] ?? 0);

        $nb = $db->prepare("SELECT nb_mois FROM enrollments WHERE id=?");
        $nb->execute([$enrollId]);
        $nbMois    = (int)($nb->fetchColumn() ?: 9);
        $montantDu = $fraisI + ($mensualite * $nbMois);

        $db->prepare("
            UPDATE enrollments
            SET type_bourse=?, frais_inscription=?, mensualite=?, montant_du=?
            WHERE id=?
        ")->execute([$typeBourse, $fraisI, $mensualite, $montantDu, $enrollId]);

        setFlash('success', "Type de bourse mis à jour → <strong>$typeBourse</strong>");
    }

    header('Location: ' . $_SERVER['PHP_SELF']); exit;
}

// ── Chargement données ───────────────────────────────────────────

// Statistiques
try {
    $stats = $db->query("
        SELECT
            COUNT(*)                                                        AS total,
            COALESCE(SUM(type_bourse='BE'), 0)                              AS nb_be,
            COALESCE(SUM(type_bourse='NB'), 0)                              AS nb_nb,
            COALESCE(SUM(solde), 0)                                         AS total_impaye,
            COALESCE(SUM(montant_du), 0)                                    AS total_du,
            COALESCE(SUM(montant_paye), 0)                                  AS total_paye
        FROM enrollments
        WHERE annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    ")->fetch();
} catch(Exception $e) {
    $stats = ['total'=>0,'nb_be'=>0,'nb_nb'=>0,'total_impaye'=>0,'total_du'=>0,'total_paye'=>0];
}

// Filtres
$search    = sanitize($_GET['search'] ?? '');
$filBourse = sanitize($_GET['bourse'] ?? '');
$filNiveau = sanitize($_GET['niveau'] ?? '');
$filClasse = (int)($_GET['classe'] ?? 0);
$perPage   = 20;
$page      = max(1, (int)($_GET['page'] ?? 1));

$where  = "WHERE e.annee_scolaire = ?";
$params = [ANNEE_SCOLAIRE_ACTIVE];

if ($search) {
    $where   .= " AND (s.nom LIKE ? OR s.prenom LIKE ? OR s.matricule LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($filBourse) { $where .= " AND e.type_bourse = ?";  $params[] = $filBourse; }
if ($filNiveau) { $where .= " AND f.niveau = ?";       $params[] = $filNiveau; }
if ($filClasse) { $where .= " AND e.classe_id = ?";    $params[] = $filClasse; }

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
    SELECT e.id AS enrollment_id, e.student_id, e.type_bourse,
           e.frais_inscription, e.mensualite, e.nb_mois,
           e.montant_du, e.montant_paye, e.solde,
           e.date_inscription, e.statut,
           CONCAT(s.prenom,' ',s.nom) AS nom_complet,
           s.matricule,
           c.id AS classe_id, c.nom AS classe_nom, c.code AS classe_code,
           f.nom AS filiere_nom, f.niveau AS filiere_niveau
    FROM enrollments e
    JOIN students s ON s.id=e.student_id
    JOIN classes  c ON c.id=e.classe_id
    JOIN filieres f ON f.id=c.filiere_id
    $where
    ORDER BY s.nom, s.prenom
    LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$perPage, $pag['offset']]));
$inscrits = $stmt->fetchAll();

// Étudiants non encore inscrits cette année (pour le modal)
$nonInscrits = $db->prepare("
    SELECT s.id, s.matricule, CONCAT(s.prenom,' ',s.nom) AS nom_complet
    FROM students s
    WHERE s.is_active = 1
      AND s.id NOT IN (
          SELECT student_id FROM enrollments WHERE annee_scolaire = ?
      )
    ORDER BY s.nom");
$nonInscrits->execute([ANNEE_SCOLAIRE_ACTIVE]);
$nonInscrits = $nonInscrits->fetchAll();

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
    WHERE c.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    ORDER BY c.nom
")->fetchAll();

// ── Vue ──────────────────────────────────────────────────────────
$pageTitle = 'Inscriptions & Scolarités';
$pageKey   = 'students';
require_once __DIR__ . '/../../views/layouts/main.php';

// Couleurs niveaux
$nvColors = [
    'BTS'     => '#f59e0b',
    'Licence' => '#2563eb',
    'Master'  => '#7c3aed',
    'CAP'     => '#14b8a6',
    'FA'      => '#16a34a',
];
?>

<?= renderFlash() ?>

<!-- ── Statistiques ─────────────────────────────────────────── -->
<div class="row g-4 mb-4">

    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#2563eb,#1d4ed8)">
            <div class="icon-wrap"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= number_format((int)$stats['total']) ?></div>
            <div class="stat-label">Inscrits <?= ANNEE_SCOLAIRE_ACTIVE ?></div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#059669,#047857)">
            <div class="icon-wrap"><i class="bi bi-award-fill"></i></div>
            <div class="stat-value"><?= number_format((int)$stats['nb_be']) ?></div>
            <div class="stat-label">Boursiers (BE)</div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#d97706,#b45309)">
            <div class="icon-wrap"><i class="bi bi-person-fill"></i></div>
            <div class="stat-value"><?= number_format((int)$stats['nb_nb']) ?></div>
            <div class="stat-label">Non Boursiers (NB)</div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="stat-card" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
            <div class="icon-wrap"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="stat-value"><?= number_format((int)$stats['total_impaye']/1000, 0) ?>K</div>
            <div class="stat-label">Impayés (FCFA)</div>
        </div>
    </div>
</div>

<!-- Barre récap financière -->
<?php if ($stats['total'] > 0): ?>
<div class="card mb-4" style="border-left:4px solid #2563eb">
    <div class="card-body py-3">
        <div class="row text-center g-2">
            <div class="col-4">
                <div class="text-muted small">Total attendu</div>
                <div class="fw-700 text-primary"><?= number_format((float)$stats['total_du'], 0, ',', '&nbsp;') ?> FCFA</div>
            </div>
            <div class="col-4">
                <div class="text-muted small">Total encaissé</div>
                <div class="fw-700 text-success"><?= number_format((float)$stats['total_paye'], 0, ',', '&nbsp;') ?> FCFA</div>
            </div>
            <div class="col-4">
                <div class="text-muted small">Reste à encaisser</div>
                <div class="fw-700 text-danger"><?= number_format((float)$stats['total_impaye'], 0, ',', '&nbsp;') ?> FCFA</div>
            </div>
        </div>
        <?php
            $pct = $stats['total_du'] > 0 ? round($stats['total_paye'] / $stats['total_du'] * 100) : 0;
        ?>
        <div class="progress mt-3" style="height:6px;border-radius:4px">
            <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
        </div>
        <div class="text-center mt-1" style="font-size:.78rem;color:#64748b"><?= $pct ?>% encaissé</div>
    </div>
</div>
<?php endif; ?>

<!-- ── Filtres ───────────────────────────────────────────────── -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-600">Rechercher</label>
                <input type="text" name="search" class="form-control" placeholder="Nom, matricule…"
                       value="<?= htmlspecialchars($search) ?>">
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
                    <option value="FA"      <?= $filNiveau==='FA'?'selected':'' ?>>Formation Accélérée</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-600">Classe</label>
                <select name="classe" class="form-select">
                    <option value="">Toutes</option>
                    <?php foreach ($classesFiltre as $cf): ?>
                    <option value="<?= $cf['id'] ?>" <?= $filClasse==$cf['id']?'selected':'' ?>>
                        <?= htmlspecialchars($cf['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100">OK</button>
            </div>
            <div class="col-md-2">
                <a href="?" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-x-circle me-1"></i>Effacer
                </a>
            </div>
        </form>
    </div>
</div>

<!-- ── Tableau des inscrits ─────────────────────────────────── -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span class="card-title">
            Inscrits <?= ANNEE_SCOLAIRE_ACTIVE ?>
            <span class="badge bg-primary-subtle text-primary ms-2"><?= $totalCount ?></span>
        </span>
        <div class="d-flex gap-2">
            <?php if (!empty($nonInscrits)): ?>
            <button class="btn btn-sm btn-success rounded-pill"
                    data-bs-toggle="modal" data-bs-target="#modalInscription">
                <i class="bi bi-plus-lg me-1"></i>Nouvelle inscription
            </button>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>controllers/export.php?type=enrollments"
               class="btn btn-sm btn-outline-success rounded-pill">
                <i class="bi bi-file-earmark-excel me-1"></i>Excel
            </a>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:.855rem">
                <thead>
                    <tr>
                        <th style="width:200px">Étudiant</th>
                        <th>Classe / Filière</th>
                        <th class="text-center">Bourse</th>
                        <th class="text-end">Inscription</th>
                        <th class="text-end">Mensualité</th>
                        <th class="text-end">Total dû</th>
                        <th class="text-end">Payé</th>
                        <th class="text-center">Solde</th>
                        <th class="text-center" style="width:90px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($inscrits)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox" style="font-size:2.5rem"></i>
                            <div class="mt-2">Aucun étudiant inscrit trouvé</div>
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach ($inscrits as $i): ?>
                <?php
                    $solde     = (float)$i['solde'];
                    $nvColor   = $nvColors[$i['filiere_niveau']] ?? '#6b7280';
                    $nvLabel   = $i['filiere_niveau'] === 'FA' ? 'FA' : $i['filiere_niveau'];
                    $isBE      = $i['type_bourse'] === 'BE';
                ?>
                <tr>
                    <!-- Étudiant -->
                    <td>
                        <div class="fw-600"><?= htmlspecialchars($i['nom_complet']) ?></div>
                        <small class="text-muted font-monospace"><?= htmlspecialchars($i['matricule']) ?></small>
                    </td>

                    <!-- Classe -->
                    <td>
                        <div style="font-size:.82rem"><?= htmlspecialchars($i['classe_nom']) ?></div>
                        <span class="badge rounded-pill" style="background:<?= $nvColor ?>20;color:<?= $nvColor ?>;font-size:.72rem">
                            <?= htmlspecialchars($nvLabel) ?>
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
                        <span class="text-secondary"><?= number_format((float)$i['frais_inscription'], 0, ',', '&nbsp;') ?></span>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Mensualité -->
                    <td class="text-end">
                        <?php if ($i['mensualite'] > 0): ?>
                        <span class="text-secondary">
                            <?= number_format((float)$i['mensualite'], 0, ',', '&nbsp;') ?>
                            <small class="text-muted">×<?= $i['nb_mois'] ?>m</small>
                        </span>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Total dû -->
                    <td class="text-end fw-700">
                        <?= number_format((float)$i['montant_du'], 0, ',', '&nbsp;') ?>
                    </td>

                    <!-- Payé -->
                    <td class="text-end text-success fw-600">
                        <?= number_format((float)$i['montant_paye'], 0, ',', '&nbsp;') ?>
                    </td>

                    <!-- Solde -->
                    <td class="text-center">
                        <?php if ($solde <= 0): ?>
                        <span class="badge bg-success-subtle text-success rounded-pill">
                            <i class="bi bi-check-circle-fill me-1"></i>Soldé
                        </span>
                        <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger rounded-pill" style="font-size:.78rem">
                            <?= number_format($solde, 0, ',', '&nbsp;') ?> FCFA
                        </span>
                        <?php endif; ?>
                    </td>

                    <!-- Actions -->
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-secondary rounded-pill"
                                title="Modifier type de bourse"
                                onclick="ouvrirEditBourse(
                                    <?= $i['enrollment_id'] ?>,
                                    '<?= $i['type_bourse'] ?>',
                                    '<?= addslashes($i['filiere_niveau']) ?>',
                                    <?= (int)$i['nb_mois'] ?>
                                )">
                            <i class="bi bi-pencil-fill"></i>
                        </button>
                        <a href="<?= BASE_URL ?>views/comptabilite/payments.php?student=<?= $i['student_id'] ?>"
                           class="btn btn-sm btn-outline-primary rounded-pill ms-1" title="Voir paiements">
                            <i class="bi bi-cash-coin"></i>
                        </a>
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
                    <a class="page-link" href="?page=<?= $pag['current_page']-1 ?>&search=<?= urlencode($search) ?>&bourse=<?= $filBourse ?>&niveau=<?= $filNiveau ?>&classe=<?= $filClasse ?>">‹</a>
                </li>
                <?php endif; ?>
                <?php for ($pi = max(1,$pag['current_page']-2); $pi <= min($pag['total_pages'],$pag['current_page']+2); $pi++): ?>
                <li class="page-item <?= $pi===$pag['current_page']?'active':'' ?>">
                    <a class="page-link" href="?page=<?= $pi ?>&search=<?= urlencode($search) ?>&bourse=<?= $filBourse ?>&niveau=<?= $filNiveau ?>&classe=<?= $filClasse ?>"><?= $pi ?></a>
                </li>
                <?php endfor; ?>
                <?php if ($pag['has_next']): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $pag['current_page']+1 ?>&search=<?= urlencode($search) ?>&bourse=<?= $filBourse ?>&niveau=<?= $filNiveau ?>&classe=<?= $filClasse ?>">›</a>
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
                    <i class="bi bi-person-plus-fill text-success me-2"></i>Nouvelle Inscription
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="new_enrollment">
                <div class="modal-body">

                    <!-- Étudiant -->
                    <div class="mb-3">
                        <label class="form-label small fw-600">Étudiant <span class="text-danger">*</span></label>
                        <?php if (empty($nonInscrits)): ?>
                        <div class="alert alert-info py-2">
                            <i class="bi bi-info-circle me-1"></i>
                            Tous les étudiants actifs sont déjà inscrits pour <?= ANNEE_SCOLAIRE_ACTIVE ?>.
                        </div>
                        <?php else: ?>
                        <select name="student_id" class="form-select" required>
                            <option value="">Sélectionner un étudiant…</option>
                            <?php foreach ($nonInscrits as $ni): ?>
                            <option value="<?= $ni['id'] ?>">
                                <?= htmlspecialchars($ni['nom_complet']) ?>
                                (<?= htmlspecialchars($ni['matricule']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php endif; ?>
                    </div>

                    <!-- Classe -->
                    <div class="mb-3">
                        <label class="form-label small fw-600">Classe <span class="text-danger">*</span></label>
                        <select name="classe_id" id="new_classe_id" class="form-select" required
                                onchange="onClasseChange()">
                            <option value="">Sélectionner une classe…</option>
                            <?php
                            $lastNiveau = '';
                            foreach ($classes as $cl):
                                if ($cl['filiere_niveau'] !== $lastNiveau) {
                                    if ($lastNiveau) echo '</optgroup>';
                                    echo '<optgroup label="' . htmlspecialchars($cl['filiere_niveau']) . '">';
                                    $lastNiveau = $cl['filiere_niveau'];
                                }
                            ?>
                            <option value="<?= $cl['id'] ?>"
                                    data-niveau="<?= htmlspecialchars($cl['filiere_niveau']) ?>">
                                <?= htmlspecialchars($cl['nom']) ?>
                            </option>
                            <?php endforeach; if ($lastNiveau) echo '</optgroup>'; ?>
                        </select>
                    </div>

                    <!-- Type bourse — grand choix visuel -->
                    <div class="mb-3">
                        <label class="form-label small fw-600">Type de bourse <span class="text-danger">*</span></label>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="bourse-card" id="cardBE" onclick="setNewBourse('BE')">
                                    <input type="radio" name="type_bourse" value="BE" class="d-none" id="radio_BE">
                                    <div class="bourse-icon" style="background:#d1fae5;color:#059669">
                                        <i class="bi bi-award-fill"></i>
                                    </div>
                                    <div class="bourse-label text-success fw-700">Boursier (BE)</div>
                                    <div class="bourse-desc text-muted small" id="desc_BE">
                                        Inscription : 85 000 FCFA<br>Mensualité : 25 000 FCFA
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="bourse-card" id="cardNB" onclick="setNewBourse('NB')">
                                    <input type="radio" name="type_bourse" value="NB" class="d-none" id="radio_NB">
                                    <div class="bourse-icon" style="background:#fef3c7;color:#d97706">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                    <div class="bourse-label text-warning fw-700">Non Boursier (NB)</div>
                                    <div class="bourse-desc text-muted small" id="desc_NB">
                                        Inscription : 95 000 FCFA<br>Mensualité : 30 000 FCFA
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Nb mois + date -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-600">Nombre de mois</label>
                            <input type="number" name="nb_mois" id="new_nb_mois" class="form-control"
                                   value="9" min="1" max="12" onchange="recalcNew()">
                            <div class="form-text">Mois de scolarité (défaut : 9)</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-600">Date d'inscription</label>
                            <input type="date" name="date_inscription" class="form-control"
                                   value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>

                    <!-- Champs cachés -->
                    <input type="hidden" name="frais_inscription" id="new_frais_inscription" value="0">
                    <input type="hidden" name="mensualite"        id="new_mensualite"        value="0">

                    <!-- Récapitulatif calculé -->
                    <div id="recap_new" class="alert alert-primary d-none" style="font-size:.88rem">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="text-muted small">Frais inscription</div>
                                <div class="fw-700" id="r_inscription">—</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">Mensualité × mois</div>
                                <div class="fw-700" id="r_mensualite">—</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">Total annuel dû</div>
                                <div class="fw-700 text-primary fs-6" id="r_total">—</div>
                            </div>
                        </div>
                    </div>

                </div><!-- /modal-body -->
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4" id="btnSubmitNew" disabled>
                        <i class="bi bi-check-lg me-1"></i>Enregistrer l'inscription
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- ════════════════════════════════════════════════════════════
     MODAL — Modifier type de bourse
════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalEditBourse" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-700">
                    <i class="bi bi-pencil-square text-primary me-2"></i>Modifier le type de bourse
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST">
                <input type="hidden" name="action"        value="update_bourse">
                <input type="hidden" name="enrollment_id" id="edit_enrollment_id">
                <input type="hidden" name="frais_inscription" id="edit_frais_inscription">
                <input type="hidden" name="mensualite"        id="edit_mensualite">
                <input id="edit_niveau"  type="hidden" value="">
                <input id="edit_nb_mois" type="hidden" value="9">

                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="bourse-card" id="editCardBE" onclick="setEditBourse('BE')">
                                <input type="radio" name="type_bourse" value="BE" class="d-none" id="edit_radio_BE">
                                <div class="bourse-icon" style="background:#d1fae5;color:#059669">
                                    <i class="bi bi-award-fill"></i>
                                </div>
                                <div class="bourse-label text-success fw-700">Boursier (BE)</div>
                                <div class="bourse-desc text-muted small" id="edit_desc_BE">
                                    Inscription : 85 000 FCFA<br>Mensualité : 25 000 FCFA
                                </div>
                            </label>
                        </div>
                        <div class="col-6">
                            <label class="bourse-card" id="editCardNB" onclick="setEditBourse('NB')">
                                <input type="radio" name="type_bourse" value="NB" class="d-none" id="edit_radio_NB">
                                <div class="bourse-icon" style="background:#fef3c7;color:#d97706">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                                <div class="bourse-label text-warning fw-700">Non Boursier (NB)</div>
                                <div class="bourse-desc text-muted small" id="edit_desc_NB">
                                    Inscription : 95 000 FCFA<br>Mensualité : 30 000 FCFA
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Récap edit -->
                    <div id="recap_edit" class="alert alert-warning d-none" style="font-size:.88rem">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="text-muted small">Inscription</div>
                                <div class="fw-700" id="er_inscription">—</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">Mensualité × mois</div>
                                <div class="fw-700" id="er_mensualite">—</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">Nouveau total dû</div>
                                <div class="fw-700 text-warning-emphasis fs-6" id="er_total">—</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" id="btnSubmitEdit" disabled>
                        <i class="bi bi-check-lg me-1"></i>Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<style>
/* ── Cartes type bourse ─────────────────────────── */
.bourse-card {
    display:block; cursor:pointer;
    border:2px solid #e2e8f0; border-radius:14px;
    padding:1.2rem 1rem; text-align:center;
    transition:all .2s;
    user-select:none;
}
.bourse-card:hover { border-color:#94a3b8; background:#f8fafc; }
.bourse-card.selected-be {
    border-color:#059669; background:#f0fdf4;
    box-shadow:0 4px 16px rgba(5,150,105,.15);
}
.bourse-card.selected-nb {
    border-color:#d97706; background:#fffbeb;
    box-shadow:0 4px 16px rgba(217,119,6,.15);
}
.bourse-icon {
    width:52px; height:52px; border-radius:14px;
    display:flex; align-items:center; justify-content:center;
    font-size:1.5rem; margin:0 auto .7rem;
}
.bourse-label { font-size:.95rem; margin-bottom:.3rem; }
.bourse-desc  { line-height:1.6; }
</style>


<?php
$extraJS = <<<'JS'
<script>
// ── Tarifs ───────────────────────────────────────────────────────
function calcTarif(niveau, typeBourse, nbMois) {
    var isLicFA = (niveau === 'Licence' || niveau === 'FA');
    var inscr   = typeBourse === 'BE' ? 85000 : 95000;
    var mens    = typeBourse === 'BE' ? 25000 : (isLicFA ? 35000 : 30000);
    return {
        inscription: inscr,
        mensualite:  mens,
        total:       inscr + mens * nbMois,
        nbMois:      nbMois
    };
}
function fmt(n) { return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA'; }

// ══════════════════════════════════════════════════════════
// MODAL NOUVELLE INSCRIPTION
// ══════════════════════════════════════════════════════════
var _newBourse = '';
var _newNiveau = '';

function onClasseChange() {
    var sel = document.getElementById('new_classe_id');
    var opt = sel.options[sel.selectedIndex];
    _newNiveau = opt ? (opt.dataset.niveau || '') : '';
    // Update desc NB selon niveau
    updateNBDesc('desc_NB', _newNiveau);
    if (_newBourse) recalcNew();
}

function setNewBourse(type) {
    _newBourse = type;
    document.getElementById('radio_' + type).checked = true;
    ['BE','NB'].forEach(function(t) {
        var card = document.getElementById('card' + t);
        card.classList.remove('selected-be','selected-nb');
    });
    document.getElementById('card' + type).classList.add(
        type === 'BE' ? 'selected-be' : 'selected-nb'
    );
    recalcNew();
}

function recalcNew() {
    var nbMois = parseInt(document.getElementById('new_nb_mois').value) || 9;
    if (!_newBourse || !_newNiveau) {
        document.getElementById('recap_new').classList.add('d-none');
        document.getElementById('btnSubmitNew').disabled = true;
        return;
    }
    var t = calcTarif(_newNiveau, _newBourse, nbMois);
    document.getElementById('r_inscription').textContent = fmt(t.inscription);
    document.getElementById('r_mensualite').textContent  =
        fmt(t.mensualite) + ' × ' + nbMois + 'm';
    document.getElementById('r_total').textContent       = fmt(t.total);

    document.getElementById('new_frais_inscription').value = t.inscription;
    document.getElementById('new_mensualite').value        = t.mensualite;

    document.getElementById('recap_new').classList.remove('d-none');
    document.getElementById('btnSubmitNew').disabled =
        !document.getElementById('new_classe_id').value;
}

// Écouter changement nb_mois dans le modal
(function() {
    var inp = document.getElementById('new_nb_mois');
    if (inp) inp.addEventListener('input', recalcNew);
})();

// ══════════════════════════════════════════════════════════
// MODAL MODIFIER BOURSE
// ══════════════════════════════════════════════════════════
var _editBourse = '';
var _editNiveau = '';
var _editNbMois = 9;

function ouvrirEditBourse(enrollId, typeBourse, niveau, nbMois) {
    _editNiveau = niveau;
    _editNbMois = nbMois || 9;
    document.getElementById('edit_enrollment_id').value = enrollId;
    document.getElementById('edit_niveau').value        = niveau;
    document.getElementById('edit_nb_mois').value       = nbMois;

    // Update desc NB selon niveau
    updateNBDesc('edit_desc_NB', niveau);

    setEditBourse(typeBourse);
    new bootstrap.Modal(document.getElementById('modalEditBourse')).show();
}

function setEditBourse(type) {
    _editBourse = type;
    document.getElementById('edit_radio_' + type).checked = true;
    ['BE','NB'].forEach(function(t) {
        var card = document.getElementById('editCard' + t);
        card.classList.remove('selected-be','selected-nb');
    });
    document.getElementById('editCard' + type).classList.add(
        type === 'BE' ? 'selected-be' : 'selected-nb'
    );
    recalcEdit();
}

function recalcEdit() {
    if (!_editBourse || !_editNiveau) return;
    var t = calcTarif(_editNiveau, _editBourse, _editNbMois);

    document.getElementById('er_inscription').textContent = fmt(t.inscription);
    document.getElementById('er_mensualite').textContent  =
        fmt(t.mensualite) + ' × ' + _editNbMois + 'm';
    document.getElementById('er_total').textContent       = fmt(t.total);

    document.getElementById('edit_frais_inscription').value = t.inscription;
    document.getElementById('edit_mensualite').value        = t.mensualite;

    document.getElementById('recap_edit').classList.remove('d-none');
    document.getElementById('btnSubmitEdit').disabled = false;
}

// ── Mise à jour description NB selon niveau ──────────────
function updateNBDesc(elemId, niveau) {
    var el = document.getElementById(elemId);
    if (!el) return;
    var isLicFA = (niveau === 'Licence' || niveau === 'FA');
    var mens = isLicFA ? '35 000' : '30 000';
    el.innerHTML = 'Inscription : 95 000 FCFA<br>Mensualité : ' + mens + ' FCFA';
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
