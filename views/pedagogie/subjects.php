<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('pedagogie', 'admin');

$db = Database::getInstance()->getConnection();

// ══ TRAITEMENT POST ═══════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ── UE : Ajouter / Modifier ────────────────────────────────────────────────
    if ($action === 'add_ue' || $action === 'edit_ue') {
        $code      = strtoupper(sanitize($_POST['code']      ?? ''));
        $libelle   = sanitize($_POST['libelle']   ?? '');
        $filiereId = (int)($_POST['filiere_id']   ?? 0);
        $semestre  = in_array((int)($_POST['semestre'] ?? 1), [1, 2]) ? (int)$_POST['semestre'] : 1;
        $credits   = max(1, min(12, (int)($_POST['credits'] ?? 3)));

        if (empty($code) || empty($libelle) || !$filiereId) {
            setFlash('danger', 'Code, libellé et filière sont requis.');
        } else {
            try {
                if ($action === 'add_ue') {
                    $db->prepare("INSERT INTO unites_enseignement (code,libelle,filiere_id,semestre,credits) VALUES (?,?,?,?,?)")
                       ->execute([$code, $libelle, $filiereId, $semestre, $credits]);
                    logActivity('ADD_UE', 'unites_enseignement', (int)$db->lastInsertId());
                    setFlash('success', "UE « {$libelle} » créée avec succès.");
                } else {
                    $id = (int)$_POST['id'];
                    $db->prepare("UPDATE unites_enseignement SET code=?,libelle=?,filiere_id=?,semestre=?,credits=? WHERE id=?")
                       ->execute([$code, $libelle, $filiereId, $semestre, $credits, $id]);
                    logActivity('EDIT_UE', 'unites_enseignement', $id);
                    setFlash('success', "UE « {$libelle} » modifiée.");
                }
            } catch (PDOException $e) {
                setFlash('danger', 'Erreur : ' . ($e->getCode() == 23000 ? 'Ce code UE existe déjà.' : $e->getMessage()));
            }
        }

    // ── UE : Supprimer ─────────────────────────────────────────────────────────
    } elseif ($action === 'delete_ue') {
        $id = (int)$_POST['id'];
        try {
            $db->prepare("DELETE FROM unites_enseignement WHERE id=?")->execute([$id]);
            logActivity('DELETE_UE', 'unites_enseignement', $id);
            setFlash('success', 'UE supprimée.');
        } catch (PDOException $e) {
            setFlash('danger', 'Impossible de supprimer : des matières sont rattachées à cette UE.');
        }

    // ── Matière : Ajouter / Modifier ───────────────────────────────────────────
    } elseif ($action === 'add_matiere' || $action === 'edit_matiere') {
        $code  = strtoupper(sanitize($_POST['code']    ?? ''));
        $lib   = sanitize($_POST['libelle']             ?? '');
        $ueId  = ((int)($_POST['ue_id'] ?? 0) > 0) ? (int)$_POST['ue_id'] : null;
        $coeff = max(0.5, min(10, (float)str_replace(',', '.', $_POST['coefficient'] ?? '1')));
        $vh    = max(0, (int)($_POST['volume_horaire'] ?? 30));

        if (empty($code) || empty($lib)) {
            setFlash('danger', 'Code et libellé sont requis.');
        } else {
            try {
                if ($action === 'add_matiere') {
                    $db->prepare("INSERT INTO matieres (code,libelle,ue_id,coefficient,volume_horaire) VALUES (?,?,?,?,?)")
                       ->execute([$code, $lib, $ueId, $coeff, $vh]);
                    logActivity('ADD_MATIERE', 'matieres', (int)$db->lastInsertId());
                    setFlash('success', "Matière « {$lib} » créée.");
                } else {
                    $id = (int)$_POST['id'];
                    $db->prepare("UPDATE matieres SET code=?,libelle=?,ue_id=?,coefficient=?,volume_horaire=? WHERE id=?")
                       ->execute([$code, $lib, $ueId, $coeff, $vh, $id]);
                    logActivity('EDIT_MATIERE', 'matieres', $id);
                    setFlash('success', "Matière « {$lib} » modifiée.");
                }
            } catch (PDOException $e) {
                setFlash('danger', 'Erreur : ' . ($e->getCode() == 23000 ? 'Ce code matière existe déjà.' : $e->getMessage()));
            }
        }

    // ── Matière : Supprimer ────────────────────────────────────────────────────
    } elseif ($action === 'delete_matiere') {
        $id = (int)$_POST['id'];
        try {
            $db->prepare("DELETE FROM matieres WHERE id=?")->execute([$id]);
            logActivity('DELETE_MATIERE', 'matieres', $id);
            setFlash('success', 'Matière supprimée.');
        } catch (PDOException $e) {
            setFlash('danger', 'Impossible de supprimer : des notes y sont rattachées.');
        }
    }

    $tab = $_POST['tab'] ?? 'ues';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?tab=' . $tab);
    exit;
}

// ══ CHARGEMENT DES DONNÉES ════════════════════════════════════════════════════
$activeTab = sanitize($_GET['tab']     ?? 'ues');
$fFiliere  = (int)($_GET['filiere']    ?? 0);
$fSemestre = (int)($_GET['semestre']   ?? 0);
$fUeId     = (int)($_GET['ue']         ?? 0);

// Filières (pour les selects)
$filieres = $db->query("
    SELECT f.*, d.nom AS dept_nom, d.code AS dept_code
    FROM filieres f
    JOIN departements d ON d.id = f.departement_id
    WHERE d.code != 'FA'
    ORDER BY f.niveau, f.nom
")->fetchAll();

// UEs filtrées
$ueWhere  = ['1=1'];
$ueParams = [];
if ($fFiliere)  { $ueWhere[] = 'u.filiere_id = ?'; $ueParams[] = $fFiliere; }
if ($fSemestre) { $ueWhere[] = 'u.semestre = ?';   $ueParams[] = $fSemestre; }

$uesStmt = $db->prepare("
    SELECT u.*, f.nom AS filiere_nom, f.code AS filiere_code, f.niveau AS niveau,
           d.code AS dept_code, COUNT(m.id) AS nb_matieres
    FROM unites_enseignement u
    JOIN filieres f     ON f.id = u.filiere_id
    JOIN departements d ON d.id = f.departement_id
    LEFT JOIN matieres m ON m.ue_id = u.id
    WHERE " . implode(' AND ', $ueWhere) . "
    GROUP BY u.id
    ORDER BY f.niveau, f.nom, u.semestre, u.code
");
$uesStmt->execute($ueParams);
$ues = $uesStmt->fetchAll();

// Toutes les UEs non filtrées (pour le select du modal Matière)
$allUes = $db->query("
    SELECT u.id, u.code, u.libelle, u.semestre, f.id AS filiere_id, f.nom AS filiere_nom, f.niveau
    FROM unites_enseignement u
    JOIN filieres f ON f.id = u.filiere_id
    ORDER BY f.nom, u.semestre, u.code
")->fetchAll();

// Matières filtrées
$matWhere  = ['1=1'];
$matParams = [];
if ($fUeId)    { $matWhere[] = 'm.ue_id = ?';      $matParams[] = $fUeId; }
if ($fFiliere) { $matWhere[] = 'u.filiere_id = ?';  $matParams[] = $fFiliere; }

$matiStmt = $db->prepare("
    SELECT m.*, u.id AS ue_id_val, u.code AS ue_code, u.libelle AS ue_libelle, u.semestre,
           f.nom AS filiere_nom, f.code AS filiere_code, f.niveau AS niveau
    FROM matieres m
    LEFT JOIN unites_enseignement u ON u.id = m.ue_id
    LEFT JOIN filieres f            ON f.id = u.filiere_id
    WHERE " . implode(' AND ', $matWhere) . "
    ORDER BY f.nom, u.semestre, m.code
");
$matiStmt->execute($matParams);
$matieres = $matiStmt->fetchAll();

$nbUes      = count($ues);
$nbMatieres = count($matieres);

// Couleurs par niveau
$niveauColors = [
    'BTS'     => ['bg' => '#fef3c7', 'color' => '#92400e', 'border' => '#f59e0b'],
    'CAP'     => ['bg' => '#f0fdfa', 'color' => '#0f766e', 'border' => '#14b8a6'],
    'Licence' => ['bg' => '#dbeafe', 'color' => '#1e40af', 'border' => '#2563eb'],
    'Master'  => ['bg' => '#ede9fe', 'color' => '#5b21b6', 'border' => '#7c3aed'],
];
function nCol($niveau, $nc) {
    foreach ($nc as $k => $c) {
        if (stripos($niveau ?? '', $k) !== false) return $c;
    }
    return ['bg' => '#f1f5f9', 'color' => '#475569', 'border' => '#94a3b8'];
}

$pageTitle = 'Matières & Unités d\'Enseignement';
$pageKey   = 'subjects';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- ══ BANNIÈRE ══════════════════════════════════════════════════════════════ -->
<div class="card mb-4" style="background:linear-gradient(135deg,#1e1b4b 0%,#4f46e5 55%,#7c3aed 100%);border:none;border-radius:16px;overflow:hidden">
    <div class="card-body py-4 px-4">
        <div class="row align-items-center g-3">
            <div class="col">
                <div class="d-flex align-items-center gap-3">
                    <div style="background:rgba(255,255,255,0.15);border-radius:14px;width:54px;height:54px;display:flex;align-items:center;justify-content:center">
                        <i class="bi bi-journal-bookmark-fill" style="font-size:1.6rem;color:#fff"></i>
                    </div>
                    <div>
                        <h4 class="text-white fw-bold mb-0">Matières &amp; Unités d'Enseignement</h4>
                        <span style="color:rgba(255,255,255,0.7);font-size:0.82rem">ISDB — Gestion du programme académique</span>
                    </div>
                </div>
            </div>
            <div class="col-auto d-flex gap-3 flex-wrap">
                <?php foreach ([
                    [count($filieres), 'Filières', '#fbbf24'],
                    [$nbUes,           'UEs',      '#86efac'],
                    [$nbMatieres,      'Matières', '#c4b5fd'],
                ] as [$val, $lab, $col]): ?>
                <div class="text-center" style="background:rgba(255,255,255,0.12);border-radius:12px;padding:10px 18px;min-width:70px">
                    <div style="color:<?= $col ?>;font-weight:700;font-size:1.5rem"><?= $val ?></div>
                    <div style="color:rgba(255,255,255,0.7);font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em"><?= $lab ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ══ ONGLETS ════════════════════════════════════════════════════════════════ -->
<ul class="nav nav-pills mb-4 gap-2">
    <?php foreach ([
        ['ues',      'bi-bookmark-fill',         'Unités d\'Enseignement', $nbUes],
        ['matieres', 'bi-journal-text',           'Matières',              $nbMatieres],
    ] as [$key, $icon, $label, $cnt]):
        $isActive = $activeTab === $key;
    ?>
    <li class="nav-item">
        <a href="?tab=<?= $key ?>" class="nav-link d-flex align-items-center gap-2 rounded-pill px-4"
           style="<?= $isActive ? 'background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff' : 'background:#f1f5f9;color:#475569' ?>">
            <i class="bi <?= $icon ?>"></i><?= $label ?>
            <span class="badge rounded-pill ms-1" style="<?= $isActive ? 'background:rgba(255,255,255,0.25)' : 'background:#e2e8f0;color:#475569' ?>"><?= $cnt ?></span>
        </a>
    </li>
    <?php endforeach; ?>
</ul>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- TAB 1 — UNITÉS D'ENSEIGNEMENT                                             -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<?php if ($activeTab === 'ues'): ?>

<!-- Filtres UEs -->
<form method="GET" class="card mb-4">
    <input type="hidden" name="tab" value="ues">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-600 mb-1">Filière</label>
                <select name="filiere" class="form-select form-select-sm">
                    <option value="">Toutes les filières</option>
                    <?php foreach ($filieres as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= $fFiliere === (int)$f['id'] ? 'selected' : '' ?>>
                        [<?= $f['filiere_code'] ?? $f['code'] ?>] <?= htmlspecialchars($f['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-600 mb-1">Semestre</label>
                <select name="semestre" class="form-select form-select-sm">
                    <option value="">Tous les semestres</option>
                    <option value="1" <?= $fSemestre === 1 ? 'selected' : '' ?>>Semestre 1</option>
                    <option value="2" <?= $fSemestre === 2 ? 'selected' : '' ?>>Semestre 2</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2 align-items-end">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Filtrer
                </button>
                <a href="?tab=ues" class="btn btn-sm btn-outline-secondary" title="Réinitialiser">✕</a>
            </div>
        </div>
    </div>
</form>

<!-- Table UEs -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="card-title">📚 Unités d'Enseignement</span>
        <button class="btn btn-sm text-white fw-semibold rounded-pill px-3"
                style="background:linear-gradient(135deg,#4f46e5,#7c3aed)"
                data-bs-toggle="modal" data-bs-target="#modalUE"
                onclick="resetUEModal()">
            <i class="bi bi-plus-lg me-1"></i>Nouvelle UE
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th>Libellé</th>
                    <th>Filière</th>
                    <th class="text-center">Semestre</th>
                    <th class="text-center">Crédits</th>
                    <th class="text-center">Matières</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ues)): ?>
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-bookmark" style="font-size:2.5rem"></i>
                        <div class="mt-2">Aucune unité d'enseignement trouvée.</div>
                        <button class="btn btn-primary mt-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#modalUE" onclick="resetUEModal()">
                            <i class="bi bi-plus-lg me-1"></i>Créer la première UE
                        </button>
                    </td>
                </tr>
                <?php else: ?>
                <?php
                $lastFiliere = null;
                foreach ($ues as $u):
                    $col = nCol($u['niveau'] ?? '', $niveauColors);
                    if ($u['filiere_nom'] !== $lastFiliere):
                        $lastFiliere = $u['filiere_nom'];
                ?>
                <tr style="background:#f8fafc">
                    <td colspan="7" class="py-1 px-3">
                        <span class="fw-700 small" style="color:#475569">
                            <i class="bi bi-diagram-3 me-1"></i>
                            <?= htmlspecialchars($u['filiere_nom']) ?>
                            <span class="badge ms-1" style="background:<?= $col['bg'] ?>;color:<?= $col['color'] ?>;font-size:0.65rem">
                                <?= htmlspecialchars($u['niveau'] ?? '') ?>
                            </span>
                        </span>
                    </td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td>
                        <span class="badge text-white fw-600" style="background:#4f46e5;font-size:0.78rem">
                            <?= htmlspecialchars($u['code']) ?>
                        </span>
                    </td>
                    <td class="fw-600"><?= htmlspecialchars($u['libelle']) ?></td>
                    <td>
                        <small class="text-muted"><?= htmlspecialchars($u['filiere_code'] ?? '') ?></small>
                    </td>
                    <td class="text-center">
                        <span class="badge" style="background:<?= $u['semestre'] == 1 ? '#dbeafe' : '#ede9fe' ?>;color:<?= $u['semestre'] == 1 ? '#1e40af' : '#5b21b6' ?>">
                            S<?= $u['semestre'] ?>
                        </span>
                    </td>
                    <td class="text-center fw-700" style="color:#4f46e5"><?= $u['credits'] ?></td>
                    <td class="text-center">
                        <a href="?tab=matieres&ue=<?= $u['id'] ?>"
                           class="badge text-decoration-none"
                           style="background:<?= $u['nb_matieres'] > 0 ? '#d1fae5' : '#f1f5f9' ?>;color:<?= $u['nb_matieres'] > 0 ? '#065f46' : '#94a3b8' ?>">
                            <?= $u['nb_matieres'] ?> matière<?= $u['nb_matieres'] > 1 ? 's' : '' ?>
                        </a>
                    </td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary me-1"
                                onclick="editUE(<?= htmlspecialchars(json_encode($u, JSON_HEX_APOS|JSON_HEX_QUOT)) ?>)"
                                title="Modifier">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger"
                                onclick="delUE(<?= $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['code'])) ?>')"
                                title="Supprimer" <?= $u['nb_matieres'] > 0 ? 'disabled' : '' ?>>
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; /* tab ues */ ?>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- TAB 2 — MATIÈRES                                                           -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<?php if ($activeTab === 'matieres'): ?>

<!-- Filtres Matières -->
<form method="GET" class="card mb-4">
    <input type="hidden" name="tab" value="matieres">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-600 mb-1">Filière</label>
                <select name="filiere" class="form-select form-select-sm">
                    <option value="">Toutes les filières</option>
                    <?php foreach ($filieres as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= $fFiliere === (int)$f['id'] ? 'selected' : '' ?>>
                        [<?= $f['code'] ?>] <?= htmlspecialchars($f['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600 mb-1">Unité d'Enseignement</label>
                <select name="ue" class="form-select form-select-sm">
                    <option value="">Toutes les UEs</option>
                    <?php foreach ($allUes as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $fUeId === (int)$u['id'] ? 'selected' : '' ?>>
                        [<?= $u['code'] ?>] <?= htmlspecialchars($u['libelle']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2 align-items-end">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Filtrer
                </button>
                <a href="?tab=matieres" class="btn btn-sm btn-outline-secondary" title="Réinitialiser">✕</a>
            </div>
        </div>
    </div>
</form>

<!-- Table Matières -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="card-title">📖 Matières</span>
        <button class="btn btn-sm text-white fw-semibold rounded-pill px-3"
                style="background:linear-gradient(135deg,#4f46e5,#7c3aed)"
                data-bs-toggle="modal" data-bs-target="#modalMatiere"
                onclick="resetMatiereModal()">
            <i class="bi bi-plus-lg me-1"></i>Nouvelle matière
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th>Libellé</th>
                    <th>UE (Unité d'Enseignement)</th>
                    <th>Filière</th>
                    <th class="text-center">Sem.</th>
                    <th class="text-center">Coeff.</th>
                    <th class="text-center">Vol. H.</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($matieres)): ?>
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-journal-text" style="font-size:2.5rem"></i>
                        <div class="mt-2">Aucune matière trouvée.</div>
                        <button class="btn btn-primary mt-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#modalMatiere" onclick="resetMatiereModal()">
                            <i class="bi bi-plus-lg me-1"></i>Créer la première matière
                        </button>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($matieres as $m):
                    $col = nCol($m['niveau'] ?? '', $niveauColors);
                ?>
                <tr>
                    <td>
                        <span class="badge fw-600" style="background:#e0e7ff;color:#4338ca;font-size:0.78rem">
                            <?= htmlspecialchars($m['code']) ?>
                        </span>
                    </td>
                    <td class="fw-600"><?= htmlspecialchars($m['libelle']) ?></td>
                    <td>
                        <?php if ($m['ue_code']): ?>
                        <span class="badge me-1" style="background:#4f46e5;color:#fff;font-size:0.7rem"><?= htmlspecialchars($m['ue_code']) ?></span>
                        <small><?= htmlspecialchars($m['ue_libelle']) ?></small>
                        <?php else: ?>
                        <span class="text-muted small">— Sans UE —</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($m['filiere_code']): ?>
                        <span class="badge" style="background:<?= $col['bg'] ?>;color:<?= $col['color'] ?>;border:1px solid <?= $col['border'] ?>;font-size:0.68rem">
                            <?= htmlspecialchars($m['filiere_code']) ?>
                        </span>
                        <?php else: ?>
                        <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php if ($m['semestre']): ?>
                        <span class="badge" style="background:<?= $m['semestre'] == 1 ? '#dbeafe' : '#ede9fe' ?>;color:<?= $m['semestre'] == 1 ? '#1e40af' : '#5b21b6' ?>">
                            S<?= $m['semestre'] ?>
                        </span>
                        <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                    </td>
                    <td class="text-center fw-700" style="color:#059669"><?= number_format((float)$m['coefficient'], 1) ?></td>
                    <td class="text-center text-muted"><?= $m['volume_horaire'] ?>h</td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary me-1"
                                onclick="editMatiere(<?= htmlspecialchars(json_encode($m, JSON_HEX_APOS|JSON_HEX_QUOT)) ?>)"
                                title="Modifier">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger"
                                onclick="delMatiere(<?= $m['id'] ?>, '<?= htmlspecialchars(addslashes($m['code'])) ?>')"
                                title="Supprimer">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; /* tab matieres */ ?>


<!-- ══ MODAL : UE ════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalUE" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" id="formUE" class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff">
                <h5 class="modal-title" id="ueModalTitle">
                    <i class="bi bi-bookmark-plus me-2"></i>Nouvelle Unité d'Enseignement
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" id="ueAction" value="add_ue">
                <input type="hidden" name="tab"    value="ues">
                <input type="hidden" name="id"     id="ueId">

                <div class="row g-3">
                    <!-- Code -->
                    <div class="col-md-4">
                        <label class="form-label fw-600">Code UE <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="ueCode" class="form-control text-uppercase"
                               maxlength="20" required placeholder="ex : UE-ALGO1">
                        <div class="form-text">Identifiant unique, ex : UE-BTS-INFO-S1</div>
                    </div>
                    <!-- Filière -->
                    <div class="col-md-8">
                        <label class="form-label fw-600">Filière <span class="text-danger">*</span></label>
                        <select name="filiere_id" id="ueFiliereId" class="form-select" required>
                            <option value="">— Sélectionner une filière —</option>
                            <?php
                            $lastNiveau = null;
                            foreach ($filieres as $f):
                                if ($f['niveau'] !== $lastNiveau):
                                    if ($lastNiveau !== null) echo '</optgroup>';
                                    $lastNiveau = $f['niveau'];
                                    echo '<optgroup label="' . htmlspecialchars($f['niveau']) . '">';
                                endif;
                            ?>
                            <option value="<?= $f['id'] ?>" data-niveau="<?= htmlspecialchars($f['niveau']) ?>">
                                [<?= $f['code'] ?>] <?= htmlspecialchars($f['nom']) ?>
                            </option>
                            <?php endforeach; ?>
                            <?php if ($lastNiveau) echo '</optgroup>'; ?>
                        </select>
                    </div>
                    <!-- Libellé -->
                    <div class="col-12">
                        <label class="form-label fw-600">Libellé <span class="text-danger">*</span></label>
                        <input type="text" name="libelle" id="ueLibelle" class="form-control"
                               maxlength="200" required placeholder="ex : Algorithmique et Programmation">
                    </div>
                    <!-- Semestre + Crédits -->
                    <div class="col-md-6">
                        <label class="form-label fw-600">Semestre <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3 mt-1">
                            <?php foreach ([1 => 'Semestre 1', 2 => 'Semestre 2'] as $s => $slabel): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="semestre"
                                       id="sem<?= $s ?>" value="<?= $s ?>" <?= $s === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="sem<?= $s ?>"><?= $slabel ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">Crédits (ECTS)</label>
                        <div class="input-group">
                            <input type="number" name="credits" id="ueCredits" class="form-control"
                                   min="1" max="12" value="3">
                            <span class="input-group-text">crédits</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn text-white" style="background:linear-gradient(135deg,#4f46e5,#7c3aed)">
                    <i class="bi bi-check-lg me-1"></i><span id="ueBtnLabel">Créer l'UE</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ══ MODAL : Matière ════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalMatiere" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" id="formMatiere" class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1e3a5f,#2563eb);color:#fff">
                <h5 class="modal-title" id="matModalTitle">
                    <i class="bi bi-journal-plus me-2"></i>Nouvelle Matière
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" id="matAction" value="add_matiere">
                <input type="hidden" name="tab"    value="matieres">
                <input type="hidden" name="id"     id="matId">

                <div class="row g-3">
                    <!-- Code -->
                    <div class="col-md-4">
                        <label class="form-label fw-600">Code matière <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="matCode" class="form-control text-uppercase"
                               maxlength="20" required placeholder="ex : ALGO1">
                    </div>
                    <!-- UE -->
                    <div class="col-md-8">
                        <label class="form-label fw-600">Unité d'Enseignement (UE)</label>
                        <select name="ue_id" id="matUeId" class="form-select">
                            <option value="">— Sans UE (matière transversale) —</option>
                            <?php
                            $lastFil = null;
                            foreach ($allUes as $u):
                                $grpLabel = $u['filiere_nom'] . ' — S' . $u['semestre'];
                                if ($grpLabel !== $lastFil):
                                    if ($lastFil !== null) echo '</optgroup>';
                                    $lastFil = $grpLabel;
                                    echo '<optgroup label="' . htmlspecialchars($grpLabel) . '">';
                                endif;
                            ?>
                            <option value="<?= $u['id'] ?>" data-filiere="<?= $u['filiere_id'] ?>">
                                [<?= $u['code'] ?>] <?= htmlspecialchars($u['libelle']) ?>
                            </option>
                            <?php endforeach; ?>
                            <?php if ($lastFil) echo '</optgroup>'; ?>
                        </select>
                    </div>
                    <!-- Libellé -->
                    <div class="col-12">
                        <label class="form-label fw-600">Libellé <span class="text-danger">*</span></label>
                        <input type="text" name="libelle" id="matLibelle" class="form-control"
                               maxlength="200" required placeholder="ex : Algorithmique et structures de données">
                    </div>
                    <!-- Coefficient + Volume horaire -->
                    <div class="col-md-6">
                        <label class="form-label fw-600">Coefficient</label>
                        <input type="number" name="coefficient" id="matCoeff" class="form-control"
                               min="0.5" max="10" step="0.5" value="1">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">Volume horaire</label>
                        <div class="input-group">
                            <input type="number" name="volume_horaire" id="matVH" class="form-control"
                                   min="0" max="200" step="5" value="30">
                            <span class="input-group-text">heures</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i><span id="matBtnLabel">Créer la matière</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Formulaires de suppression (cachés) -->
<form id="formDelUE" method="POST" style="display:none">
    <input type="hidden" name="action" value="delete_ue">
    <input type="hidden" name="tab"    value="ues">
    <input type="hidden" name="id"     id="delUeId">
</form>
<form id="formDelMat" method="POST" style="display:none">
    <input type="hidden" name="action" value="delete_matiere">
    <input type="hidden" name="tab"    value="matieres">
    <input type="hidden" name="id"     id="delMatId">
</form>

<?php
$extraJS = <<<'JS'
<script>
// ── UE modal ──────────────────────────────────────────────────────────────────
function resetUEModal() {
    document.getElementById('ueAction').value    = 'add_ue';
    document.getElementById('ueModalTitle').innerHTML = '<i class="bi bi-bookmark-plus me-2"></i>Nouvelle Unité d\'Enseignement';
    document.getElementById('ueBtnLabel').textContent = 'Créer l\'UE';
    document.getElementById('ueId').value      = '';
    document.getElementById('ueCode').value    = '';
    document.getElementById('ueLibelle').value = '';
    document.getElementById('ueFiliereId').value = '';
    document.getElementById('ueCredits').value = 3;
    document.getElementById('sem1').checked = true;
    document.getElementById('ueCode').removeAttribute('readonly');
}

function editUE(u) {
    document.getElementById('ueAction').value    = 'edit_ue';
    document.getElementById('ueModalTitle').innerHTML = '<i class="bi bi-pencil me-2"></i>Modifier l\'UE';
    document.getElementById('ueBtnLabel').textContent = 'Enregistrer';
    document.getElementById('ueId').value        = u.id;
    document.getElementById('ueCode').value      = u.code;
    document.getElementById('ueLibelle').value   = u.libelle;
    document.getElementById('ueFiliereId').value = u.filiere_id;
    document.getElementById('ueCredits').value   = u.credits;
    document.getElementById('sem' + u.semestre).checked = true;
    document.getElementById('ueCode').setAttribute('readonly', true);
    new bootstrap.Modal(document.getElementById('modalUE')).show();
}

function delUE(id, code) {
    if (!confirm('Supprimer l\'UE « ' + code + ' » ?\nToutes les matières associées seront détachées.')) return;
    document.getElementById('delUeId').value = id;
    document.getElementById('formDelUE').submit();
}

// ── Matière modal ─────────────────────────────────────────────────────────────
function resetMatiereModal() {
    document.getElementById('matAction').value    = 'add_matiere';
    document.getElementById('matModalTitle').innerHTML = '<i class="bi bi-journal-plus me-2"></i>Nouvelle Matière';
    document.getElementById('matBtnLabel').textContent = 'Créer la matière';
    document.getElementById('matId').value      = '';
    document.getElementById('matCode').value    = '';
    document.getElementById('matLibelle').value = '';
    document.getElementById('matUeId').value    = '';
    document.getElementById('matCoeff').value   = 1;
    document.getElementById('matVH').value      = 30;
    document.getElementById('matCode').removeAttribute('readonly');
}

function editMatiere(m) {
    document.getElementById('matAction').value    = 'edit_matiere';
    document.getElementById('matModalTitle').innerHTML = '<i class="bi bi-pencil me-2"></i>Modifier la matière';
    document.getElementById('matBtnLabel').textContent = 'Enregistrer';
    document.getElementById('matId').value        = m.id;
    document.getElementById('matCode').value      = m.code;
    document.getElementById('matLibelle').value   = m.libelle;
    document.getElementById('matUeId').value      = m.ue_id_val || '';
    document.getElementById('matCoeff').value     = m.coefficient;
    document.getElementById('matVH').value        = m.volume_horaire;
    document.getElementById('matCode').setAttribute('readonly', true);
    new bootstrap.Modal(document.getElementById('modalMatiere')).show();
}

function delMatiere(id, code) {
    if (!confirm('Supprimer la matière « ' + code + ' » ?')) return;
    document.getElementById('delMatId').value = id;
    document.getElementById('formDelMat').submit();
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
