<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// ══ TRAITEMENT POST ══════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ── Départements ──────────────────────────────────────────────────────────
    if ($action === 'add_dept' || $action === 'edit_dept') {
        $code = strtoupper(sanitize($_POST['code'] ?? ''));
        $nom  = sanitize($_POST['nom'] ?? '');
        $desc = sanitize($_POST['description'] ?? '');
        if (empty($nom) || empty($code)) {
            setFlash('danger', 'Code et nom du département requis.');
        } else {
            try {
                if ($action === 'add_dept') {
                    $db->prepare("INSERT INTO departements (code,nom,description) VALUES (?,?,?)")
                       ->execute([$code, $nom, $desc]);
                    logActivity('ADD_DEPT', 'departements', $db->lastInsertId());
                    setFlash('success', "Département « {$nom} » ajouté.");
                } else {
                    $id = (int)$_POST['id'];
                    $db->prepare("UPDATE departements SET code=?,nom=?,description=? WHERE id=?")
                       ->execute([$code, $nom, $desc, $id]);
                    logActivity('EDIT_DEPT', 'departements', $id);
                    setFlash('success', "Département « {$nom} » modifié.");
                }
            } catch (PDOException $e) {
                setFlash('danger', 'Erreur : ' . ($e->getCode() == 23000 ? 'Ce code existe déjà.' : $e->getMessage()));
            }
        }
    } elseif ($action === 'delete_dept') {
        $id = (int)$_POST['id'];
        try {
            $db->prepare("DELETE FROM departements WHERE id=?")->execute([$id]);
            logActivity('DELETE_DEPT', 'departements', $id);
            setFlash('success', 'Département supprimé.');
        } catch (PDOException $e) {
            setFlash('danger', 'Impossible de supprimer : des filières y sont rattachées.');
        }
    }

    // ── Filières ──────────────────────────────────────────────────────────────
    elseif ($action === 'add_filiere' || $action === 'edit_filiere') {
        $code   = strtoupper(sanitize($_POST['code'] ?? ''));
        $nom    = sanitize($_POST['nom'] ?? '');
        $deptId = (int)($_POST['departement_id'] ?? 0);
        $niveau = sanitize($_POST['niveau'] ?? 'Licence');
        $duree  = max(1, (int)($_POST['duree'] ?? 3));
        $desc   = sanitize($_POST['description'] ?? '');
        if (empty($nom) || empty($code) || !$deptId) {
            setFlash('danger', 'Code, nom et département requis.');
        } else {
            try {
                if ($action === 'add_filiere') {
                    $db->prepare("INSERT INTO filieres (code,nom,departement_id,niveau,duree,description) VALUES (?,?,?,?,?,?)")
                       ->execute([$code, $nom, $deptId, $niveau, $duree, $desc]);
                    logActivity('ADD_FILIERE', 'filieres', $db->lastInsertId());
                    setFlash('success', "Filière « {$nom} » ajoutée.");
                } else {
                    $id = (int)$_POST['id'];
                    $db->prepare("UPDATE filieres SET code=?,nom=?,departement_id=?,niveau=?,duree=?,description=? WHERE id=?")
                       ->execute([$code, $nom, $deptId, $niveau, $duree, $desc, $id]);
                    logActivity('EDIT_FILIERE', 'filieres', $id);
                    setFlash('success', "Filière « {$nom} » modifiée.");
                }
            } catch (PDOException $e) {
                setFlash('danger', 'Erreur : ' . ($e->getCode() == 23000 ? 'Ce code de filière existe déjà.' : $e->getMessage()));
            }
        }
    } elseif ($action === 'delete_filiere') {
        $id = (int)$_POST['id'];
        try {
            $db->prepare("DELETE FROM filieres WHERE id=?")->execute([$id]);
            logActivity('DELETE_FILIERE', 'filieres', $id);
            setFlash('success', 'Filière supprimée.');
        } catch (PDOException $e) {
            setFlash('danger', 'Impossible de supprimer : des classes y sont rattachées.');
        }
    }

    // ── Classes ───────────────────────────────────────────────────────────────
    elseif ($action === 'add_classe' || $action === 'edit_classe') {
        $code      = strtoupper(sanitize($_POST['code'] ?? ''));
        $nom       = sanitize($_POST['nom'] ?? '');
        $filiereId = (int)($_POST['filiere_id'] ?? 0);
        $niveauCl  = max(1, (int)($_POST['niveau'] ?? 1));
        $capacite  = max(1, (int)($_POST['capacite'] ?? 30));
        $annee     = ANNEE_SCOLAIRE_ACTIVE;
        if (empty($nom) || empty($code) || !$filiereId) {
            setFlash('danger', 'Code, nom et filière requis.');
        } else {
            try {
                if ($action === 'add_classe') {
                    $db->prepare("INSERT INTO classes (code,nom,filiere_id,annee_scolaire,niveau,capacite) VALUES (?,?,?,?,?,?)")
                       ->execute([$code, $nom, $filiereId, $annee, $niveauCl, $capacite]);
                    logActivity('ADD_CLASSE', 'classes', $db->lastInsertId());
                    setFlash('success', "Classe « {$nom} » ajoutée.");
                } else {
                    $id = (int)$_POST['id'];
                    $db->prepare("UPDATE classes SET code=?,nom=?,filiere_id=?,niveau=?,capacite=? WHERE id=?")
                       ->execute([$code, $nom, $filiereId, $niveauCl, $capacite, $id]);
                    logActivity('EDIT_CLASSE', 'classes', $id);
                    setFlash('success', "Classe « {$nom} » modifiée.");
                }
            } catch (PDOException $e) {
                setFlash('danger', 'Erreur : ' . ($e->getCode() == 23000 ? 'Ce code de classe existe déjà.' : $e->getMessage()));
            }
        }
    } elseif ($action === 'delete_classe') {
        $id = (int)$_POST['id'];
        try {
            $db->prepare("DELETE FROM classes WHERE id=?")->execute([$id]);
            logActivity('DELETE_CLASSE', 'classes', $id);
            setFlash('success', 'Classe supprimée.');
        } catch (PDOException $e) {
            setFlash('danger', 'Impossible de supprimer : des étudiants y sont inscrits.');
        }
    }

    $tab = $_POST['tab'] ?? 'depts';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?tab=' . $tab);
    exit;
}

// ══ CHARGEMENT DES DONNÉES ════════════════════════════════════════════════════
$activeTab = sanitize($_GET['tab'] ?? 'depts');

$departements = $db->query("
    SELECT d.*, COUNT(f.id) AS nb_filieres
    FROM departements d
    LEFT JOIN filieres f ON f.departement_id = d.id
    WHERE d.code != 'FA'
    GROUP BY d.id ORDER BY d.code
")->fetchAll();

$filieres = $db->query("
    SELECT f.*, d.nom AS dept_nom, d.code AS dept_code,
           COUNT(c.id) AS nb_classes,
           (SELECT COUNT(*) FROM students s JOIN classes cl ON cl.id = s.classe_id
            WHERE cl.filiere_id = f.id AND s.is_active = 1) AS nb_etudiants
    FROM filieres f
    JOIN departements d ON d.id = f.departement_id
    LEFT JOIN classes c ON c.filiere_id = f.id AND c.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    WHERE d.code != 'FA'
    GROUP BY f.id ORDER BY d.code, f.niveau, f.nom
")->fetchAll();

$classes = $db->query("
    SELECT c.*, f.nom AS filiere_nom, f.code AS filiere_code, f.niveau AS filiere_niveau,
           d.nom AS dept_nom, d.code AS dept_code,
           (SELECT COUNT(*) FROM students s WHERE s.classe_id = c.id AND s.is_active = 1) AS nb_etudiants
    FROM classes c
    JOIN filieres f ON f.id = c.filiere_id
    JOIN departements d ON d.id = f.departement_id
    WHERE c.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "' AND d.code != 'FA'
    ORDER BY d.code, f.nom, c.niveau, c.nom
")->fetchAll();

// Stats
$nbDepts    = count($departements);
$nbFilieres = count($filieres);
$nbClasses  = count($classes);
$nbEtudiants = array_sum(array_column($classes, 'nb_etudiants'));

// Couleurs par niveau
$niveauColors = [
    'BTS'     => ['bg' => '#fef3c7', 'color' => '#92400e', 'border' => '#f59e0b'],
    'Licence' => ['bg' => '#dbeafe', 'color' => '#1e40af', 'border' => '#2563eb'],
    'Master'  => ['bg' => '#ede9fe', 'color' => '#5b21b6', 'border' => '#7c3aed'],
    'CAP'     => ['bg' => '#f0fdfa', 'color' => '#0f766e', 'border' => '#14b8a6'],
];
function getNiveauColor($niveau, $niveauColors) {
    foreach ($niveauColors as $key => $c) {
        if (stripos($niveau, $key) !== false) return $c;
    }
    return ['bg' => '#f1f5f9', 'color' => '#475569', 'border' => '#94a3b8'];
}

$pageTitle = 'Départements & Filières';
$pageKey   = 'departments';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- ══ BANNIÈRE ══════════════════════════════════════════════════════════════ -->
<div class="card mb-4" style="background:linear-gradient(135deg,#1e3a5f 0%,#2563eb 55%,#dc2626 100%);border:none;border-radius:16px;overflow:hidden">
    <div class="card-body py-4 px-4">
        <div class="row align-items-center g-3">
            <div class="col">
                <div class="d-flex align-items-center gap-3">
                    <div style="background:rgba(255,255,255,0.15);border-radius:14px;width:54px;height:54px;display:flex;align-items:center;justify-content:center">
                        <i class="bi bi-building-fill" style="font-size:1.6rem;color:#fff"></i>
                    </div>
                    <div>
                        <h4 class="text-white fw-bold mb-0">Départements & Filières</h4>
                        <span style="color:rgba(255,255,255,0.7);font-size:0.82rem">ISDB &mdash; Année <?= ANNEE_SCOLAIRE_ACTIVE ?></span>
                    </div>
                </div>
            </div>
            <div class="col-auto d-flex gap-3 flex-wrap">
                <?php foreach ([
                    [$nbDepts,    'Départ.',  '#fff'],
                    [$nbFilieres, 'Filières', '#86efac'],
                    [$nbClasses,  'Classes',  '#fbbf24'],
                    [$nbEtudiants,'Étudiants','#fca5a5'],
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
<ul class="nav nav-pills mb-4 gap-2" id="deptTabs">
    <?php foreach ([
        ['depts',    'bi-building',              'Départements',  count($departements)],
        ['filieres', 'bi-diagram-3-fill',        'Filières',      count($filieres)],
        ['classes',  'bi-mortarboard-fill',      'Classes',       count($classes)],
    ] as [$key, $icon, $label, $cnt]): ?>
    <li class="nav-item">
        <?php $isActive = $activeTab === $key; ?>
        <a href="?tab=<?= $key ?>" class="nav-link <?= $isActive ? 'active' : '' ?> d-flex align-items-center gap-2 rounded-pill px-4"
           style="<?= $isActive ? 'background:linear-gradient(135deg,#1e3a5f,#2563eb);color:#fff' : 'background:#f1f5f9;color:#475569' ?>">
            <i class="bi <?= $icon ?>"></i><?= $label ?>
            <span class="badge rounded-pill ms-1" style="<?= $activeTab === $key ? 'background:rgba(255,255,255,0.25)' : 'background:#e2e8f0;color:#475569' ?>"><?= $cnt ?></span>
        </a>
    </li>
    <?php endforeach; ?>
</ul>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- TAB 1 — DÉPARTEMENTS                                                      -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<?php if ($activeTab === 'depts'): ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="text-muted" style="font-size:0.88rem"><?= $nbDepts ?> département(s) enregistré(s)</span>
    <button class="btn text-white fw-semibold rounded-pill px-4" style="background:linear-gradient(135deg,#1e3a5f,#2563eb)"
            data-bs-toggle="modal" data-bs-target="#modalDept" onclick="resetDeptModal()">
        <i class="bi bi-plus-circle-fill me-2"></i>Nouveau Département
    </button>
</div>

<div class="row g-4">
    <?php foreach ($departements as $d): ?>
    <div class="col-md-6 col-lg-3">
        <div class="card h-100 shadow-sm" style="border:none;border-radius:16px;overflow:hidden">
            <div style="height:5px;background:linear-gradient(90deg,#2563eb,#dc2626)"></div>
            <div class="card-body p-4">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <div style="width:52px;height:52px;border-radius:14px;background:linear-gradient(135deg,#1e3a5f,#2563eb);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:0.85rem;flex-shrink:0;letter-spacing:-.02em">
                        <?= htmlspecialchars($d['code']) ?>
                    </div>
                    <span class="badge rounded-pill" style="background:#eff6ff;color:#2563eb;font-size:0.75rem">
                        <?= $d['nb_filieres'] ?> filière<?= $d['nb_filieres'] != 1 ? 's' : '' ?>
                    </span>
                </div>
                <h6 class="fw-bold mb-1" style="color:#1e293b"><?= htmlspecialchars($d['nom']) ?></h6>
                <?php if (!empty($d['description'])): ?>
                <p class="text-muted mb-3" style="font-size:0.8rem;line-height:1.4"><?= htmlspecialchars(mb_substr($d['description'],0,80)) ?><?= mb_strlen($d['description'])>80?'...':'' ?></p>
                <?php else: ?>
                <p class="text-muted mb-3" style="font-size:0.8rem;font-style:italic">Aucune description</p>
                <?php endif; ?>
                <!-- Filières du département (aperçu) -->
                <?php
                $dFilières = array_filter($filieres, fn($f) => $f['departement_id'] == $d['id']);
                $niveauxDept = [];
                foreach ($dFilières as $f) {
                    $niv = explode(' ', $f['niveau'])[0];
                    $niveauxDept[$niv] = ($niveauxDept[$niv] ?? 0) + 1;
                }
                ?>
                <?php if (!empty($niveauxDept)): ?>
                <div class="d-flex flex-wrap gap-1 mb-3">
                    <?php foreach ($niveauxDept as $niv => $cnt): $nc = getNiveauColor($niv, $niveauColors); ?>
                    <span class="badge rounded-pill" style="background:<?= $nc['bg'] ?>;color:<?= $nc['color'] ?>;border:1px solid <?= $nc['border'] ?>;font-size:0.7rem">
                        <?= $cnt ?> <?= $niv ?>
                    </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-footer border-0 p-3" style="background:#f8fafc">
                <div class="d-flex gap-2">
                    <button class="btn btn-sm flex-grow-1 rounded-pill fw-semibold"
                            style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;font-size:0.82rem"
                            onclick='editDept(<?= json_encode($d) ?>)'>
                        <i class="bi bi-pencil-fill me-1"></i>Modifier
                    </button>
                    <form method="POST" onsubmit="return confirm('Supprimer le département <?= htmlspecialchars(addslashes($d['nom'])) ?> ?\n\nToutes les filières associées seront affectées.')">
                        <input type="hidden" name="action" value="delete_dept">
                        <input type="hidden" name="id" value="<?= $d['id'] ?>">
                        <input type="hidden" name="tab" value="depts">
                        <button class="btn btn-sm rounded-pill" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;font-size:0.82rem">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($departements)): ?>
    <div class="col-12">
        <div class="card text-center py-5" style="border:2px dashed #e2e8f0;border-radius:16px">
            <i class="bi bi-building-x" style="font-size:3rem;color:#cbd5e1"></i>
            <p class="mt-3 text-muted">Aucun département enregistré.</p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- MODAL Département -->
<div class="modal fade" id="modalDept" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border:none;border-radius:20px;overflow:hidden">
            <div id="deptModalHeader" style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:20px 24px">
                <div class="d-flex align-items-center justify-content-between">
                    <h5 id="deptModalTitle" class="text-white fw-bold mb-0"><i class="bi bi-plus-circle me-2"></i>Nouveau Département</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <form method="POST" id="formDept">
                    <input type="hidden" name="action" id="deptAction" value="add_dept">
                    <input type="hidden" name="id"     id="deptId">
                    <input type="hidden" name="tab"    value="depts">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Code *</label>
                            <input type="text" name="code" id="dCode" class="form-control" style="border-radius:10px;font-family:monospace;font-weight:700;text-transform:uppercase" required placeholder="Ex: GEST" maxlength="20">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Nom du Département *</label>
                            <input type="text" name="nom" id="dNom" class="form-control" style="border-radius:10px" required placeholder="Ex: Gestion">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Description</label>
                            <textarea name="description" id="dDesc" class="form-control" style="border-radius:10px" rows="3" placeholder="Description du département..."></textarea>
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-end mt-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" id="deptSubmitBtn" class="btn text-white fw-semibold rounded-pill px-5" style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                            <i class="bi bi-check-circle-fill me-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- TAB 2 — FILIÈRES                                                          -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<?php elseif ($activeTab === 'filieres'): ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="text-muted" style="font-size:0.88rem"><?= $nbFilieres ?> filière(s) — Année <?= ANNEE_SCOLAIRE_ACTIVE ?></span>
    <button class="btn text-white fw-semibold rounded-pill px-4" style="background:linear-gradient(135deg,#1e3a5f,#2563eb)"
            data-bs-toggle="modal" data-bs-target="#modalFiliere" onclick="resetFiliereModal()">
        <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle Filière
    </button>
</div>

<!-- Filtres rapides par niveau -->
<div class="d-flex gap-2 mb-4 flex-wrap">
    <?php
    $filtreNiv = sanitize($_GET['niv'] ?? '');
    $niveauxDispo = array_unique(array_column($filieres, 'niveau'));
    sort($niveauxDispo);
    ?>
    <a href="?tab=filieres" class="btn btn-sm rounded-pill <?= !$filtreNiv ? 'text-white' : '' ?>"
       style="<?= !$filtreNiv ? 'background:#1e3a5f;border-color:#1e3a5f' : 'background:#f1f5f9;color:#475569;border-color:#e2e8f0' ?>">
       Toutes (<?= $nbFilieres ?>)
    </a>
    <?php foreach ($niveauxDispo as $niv): $nc = getNiveauColor($niv, $niveauColors); ?>
    <?php $cnt = count(array_filter($filieres, fn($f) => $f['niveau'] === $niv)); ?>
    <a href="?tab=filieres&niv=<?= urlencode($niv) ?>" class="btn btn-sm rounded-pill"
       style="background:<?= $filtreNiv===$niv ? $nc['color'] : $nc['bg'] ?>;color:<?= $filtreNiv===$niv ? '#fff' : $nc['color'] ?>;border:1px solid <?= $nc['border'] ?>">
       <?= htmlspecialchars($niv) ?> (<?= $cnt ?>)
    </a>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <?php
    $filieresFiltrees = $filtreNiv
        ? array_filter($filieres, fn($f) => $f['niveau'] === $filtreNiv)
        : $filieres;

    // Grouper par département
    $parDept = [];
    foreach ($filieresFiltrees as $f) {
        $parDept[$f['dept_code']][] = $f;
    }
    ?>
    <?php foreach ($parDept as $dCode => $dFilieres): ?>
    <div class="col-12">
        <div class="card shadow-sm" style="border:none;border-radius:16px;overflow:hidden">
            <div style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:14px 20px">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge" style="background:rgba(255,255,255,0.25);font-size:0.8rem;padding:5px 12px"><?= htmlspecialchars($dCode) ?></span>
                    <span class="text-white fw-semibold"><?= htmlspecialchars($dFilieres[0]['dept_nom']) ?></span>
                    <span class="ms-auto badge rounded-pill" style="background:rgba(255,255,255,0.2);color:#fff"><?= count($dFilieres) ?> filière<?= count($dFilieres)>1?'s':'' ?></span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background:#f8fafc">
                            <tr>
                                <th style="font-size:0.78rem;color:#64748b;font-weight:600;padding:12px 16px">CODE</th>
                                <th style="font-size:0.78rem;color:#64748b;font-weight:600">FILIÈRE</th>
                                <th style="font-size:0.78rem;color:#64748b;font-weight:600">NIVEAU</th>
                                <th style="font-size:0.78rem;color:#64748b;font-weight:600">DURÉE</th>
                                <th style="font-size:0.78rem;color:#64748b;font-weight:600">CLASSES</th>
                                <th style="font-size:0.78rem;color:#64748b;font-weight:600">ÉTUDIANTS</th>
                                <th style="font-size:0.78rem;color:#64748b;font-weight:600;width:110px">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dFilieres as $f): $nc = getNiveauColor($f['niveau'], $niveauColors); ?>
                            <tr style="border-bottom:1px solid #f1f5f9">
                                <td style="padding:12px 16px">
                                    <code style="background:#f1f5f9;padding:3px 8px;border-radius:6px;font-weight:700;color:#1e3a5f"><?= htmlspecialchars($f['code']) ?></code>
                                </td>
                                <td>
                                    <div class="fw-semibold" style="font-size:0.9rem;color:#1e293b"><?= htmlspecialchars($f['nom']) ?></div>
                                    <?php if (!empty($f['description'])): ?>
                                    <div style="font-size:0.75rem;color:#94a3b8"><?= htmlspecialchars(mb_substr($f['description'],0,50)) ?><?= mb_strlen($f['description'])>50?'...':'' ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge rounded-pill" style="background:<?= $nc['bg'] ?>;color:<?= $nc['color'] ?>;border:1px solid <?= $nc['border'] ?>;padding:5px 12px;font-size:0.75rem">
                                        <?= htmlspecialchars($f['niveau']) ?>
                                    </span>
                                </td>
                                <td style="font-size:0.85rem;color:#475569"><?= $f['duree'] ?> an<?= $f['duree']>1?'s':'' ?></td>
                                <td>
                                    <span class="fw-semibold" style="color:#2563eb"><?= $f['nb_classes'] ?></span>
                                    <span class="text-muted" style="font-size:0.8rem"> classe<?= $f['nb_classes']>1?'s':'' ?></span>
                                </td>
                                <td>
                                    <span class="fw-semibold" style="color:#dc2626"><?= $f['nb_etudiants'] ?></span>
                                    <span class="text-muted" style="font-size:0.8rem"> étud.</span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm rounded-3" title="Modifier"
                                                style="background:#eff6ff;color:#2563eb;border:none;width:34px;height:34px;display:flex;align-items:center;justify-content:center"
                                                onclick='editFiliere(<?= json_encode($f) ?>)'>
                                            <i class="bi bi-pencil-fill" style="font-size:0.78rem"></i>
                                        </button>
                                        <form method="POST" onsubmit="return confirm('Supprimer la filière <?= htmlspecialchars(addslashes($f['nom'])) ?> ?')">
                                            <input type="hidden" name="action" value="delete_filiere">
                                            <input type="hidden" name="id"     value="<?= $f['id'] ?>">
                                            <input type="hidden" name="tab"    value="filieres">
                                            <button class="btn btn-sm rounded-3" style="background:#fef2f2;color:#dc2626;border:none;width:34px;height:34px;display:flex;align-items:center;justify-content:center">
                                                <i class="bi bi-trash-fill" style="font-size:0.78rem"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($filieresFiltrees)): ?>
    <div class="col-12 text-center py-5 text-muted">
        <i class="bi bi-diagram-3" style="font-size:3rem;color:#cbd5e1"></i>
        <p class="mt-3">Aucune filière trouvée.</p>
    </div>
    <?php endif; ?>
</div>

<!-- MODAL Filière -->
<div class="modal fade" id="modalFiliere" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border:none;border-radius:20px;overflow:hidden">
            <div id="filiereModalHeader" style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:20px 24px">
                <div class="d-flex align-items-center justify-content-between">
                    <h5 id="filiereModalTitle" class="text-white fw-bold mb-0"><i class="bi bi-plus-circle me-2"></i>Nouvelle Filière</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" id="filiereAction" value="add_filiere">
                    <input type="hidden" name="id"     id="filiereId">
                    <input type="hidden" name="tab"    value="filieres">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Code * <small class="text-muted">(ex: LIC-CG)</small></label>
                            <input type="text" name="code" id="fCode" class="form-control" style="border-radius:10px;font-family:monospace;font-weight:700;text-transform:uppercase" required placeholder="BTS-CG" maxlength="20">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Nom de la Filière *</label>
                            <input type="text" name="nom" id="fNom" class="form-control" style="border-radius:10px" required placeholder="Ex: Comptabilité et Gestion">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Département *</label>
                            <select name="departement_id" id="fDeptId" class="form-select" style="border-radius:10px" required>
                                <option value="">— Choisir —</option>
                                <?php foreach ($departements as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['code'] . ' — ' . $d['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Niveau</label>
                            <select name="niveau" id="fNiveau" class="form-select" style="border-radius:10px">
                                <option value="BTS">BTS</option>
                                <option value="Licence" selected>Licence</option>
                                <option value="Master">Master</option>
                                <option value="Formation Accélérée">Formation Accélérée</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Durée (ans)</label>
                            <input type="number" name="duree" id="fDuree" class="form-control" style="border-radius:10px" value="3" min="1" max="5">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Description</label>
                            <textarea name="description" id="fDesc" class="form-control" style="border-radius:10px" rows="2" placeholder="Description de la filière..."></textarea>
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-end mt-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" id="filiereSubmitBtn" class="btn text-white fw-semibold rounded-pill px-5" style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                            <i class="bi bi-check-circle-fill me-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- TAB 3 — CLASSES                                                           -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<?php elseif ($activeTab === 'classes'): ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="text-muted" style="font-size:0.88rem"><?= $nbClasses ?> classe(s) — Année <?= ANNEE_SCOLAIRE_ACTIVE ?></span>
    <button class="btn text-white fw-semibold rounded-pill px-4" style="background:linear-gradient(135deg,#1e3a5f,#2563eb)"
            data-bs-toggle="modal" data-bs-target="#modalClasse" onclick="resetClasseModal()">
        <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle Classe
    </button>
</div>

<!-- Recherche classes -->
<div class="card mb-4 shadow-sm" style="border:none;border-radius:14px">
    <div class="card-body py-3 px-4">
        <div class="input-group">
            <span class="input-group-text" style="background:#eff6ff;border-color:#bfdbfe;border-radius:10px 0 0 10px">
                <i class="bi bi-search" style="color:#2563eb"></i>
            </span>
            <input type="text" id="searchClasse" class="form-control" placeholder="Rechercher une classe..."
                   style="border-left:0;border-color:#bfdbfe;border-radius:0 10px 10px 0">
        </div>
    </div>
</div>

<?php
$classeParDept = [];
foreach ($classes as $c) {
    $classeParDept[$c['dept_code']][$c['filiere_nom']][] = $c;
}
?>
<?php foreach ($classeParDept as $dCode => $parFiliere): ?>
<div class="card mb-4 shadow-sm classe-group" style="border:none;border-radius:16px;overflow:hidden">
    <div style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:14px 20px">
        <div class="d-flex align-items-center gap-2">
            <span class="badge" style="background:rgba(255,255,255,0.25);font-size:0.8rem;padding:5px 12px"><?= htmlspecialchars($dCode) ?></span>
            <?php $dNom = array_values($parFiliere)[0][0]['dept_nom']; ?>
            <span class="text-white fw-semibold"><?= htmlspecialchars($dNom) ?></span>
        </div>
    </div>
    <div class="card-body p-0">
        <?php foreach ($parFiliere as $fNom => $fClasses): $nc = getNiveauColor($fClasses[0]['filiere_niveau'], $niveauColors); ?>
        <div style="border-bottom:1px solid #f1f5f9">
            <div class="px-4 py-2" style="background:#fafafa">
                <span class="badge rounded-pill me-2" style="background:<?= $nc['bg'] ?>;color:<?= $nc['color'] ?>;border:1px solid <?= $nc['border'] ?>;font-size:0.72rem">
                    <?= htmlspecialchars($fClasses[0]['filiere_niveau']) ?>
                </span>
                <span style="font-size:0.88rem;font-weight:600;color:#374151"><?= htmlspecialchars($fNom) ?></span>
                <span class="ms-2 text-muted" style="font-size:0.78rem">(<?= htmlspecialchars($fClasses[0]['filiere_code']) ?>)</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background:#f8fafc">
                        <tr>
                            <th style="font-size:0.78rem;color:#64748b;font-weight:600;padding:10px 20px">CODE</th>
                            <th style="font-size:0.78rem;color:#64748b;font-weight:600">NOM DE LA CLASSE</th>
                            <th style="font-size:0.78rem;color:#64748b;font-weight:600">NIVEAU</th>
                            <th style="font-size:0.78rem;color:#64748b;font-weight:600">CAPACITÉ</th>
                            <th style="font-size:0.78rem;color:#64748b;font-weight:600">INSCRITS</th>
                            <th style="font-size:0.78rem;color:#64748b;font-weight:600;width:100px">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fClasses as $c): ?>
                        <tr class="classe-row">
                            <td style="padding:10px 20px">
                                <code style="background:#f1f5f9;padding:3px 8px;border-radius:6px;font-weight:700;color:#1e3a5f;font-size:0.8rem"><?= htmlspecialchars($c['code']) ?></code>
                            </td>
                            <td class="fw-semibold" style="font-size:0.88rem;color:#1e293b"><?= htmlspecialchars($c['nom']) ?></td>
                            <td>
                                <?php
                                $niveauLabel = match($c['filiere_niveau']) {
                                    'BTS'    => 'BTS ' . $c['niveau'],
                                    'Master' => 'M' . $c['niveau'],
                                    default  => 'L' . $c['niveau'],
                                };
                                ?>
                                <span class="badge rounded-pill" style="background:<?= $nc['bg'] ?>;color:<?= $nc['color'] ?>;font-size:0.72rem;padding:4px 10px">
                                    <?= $niveauLabel ?>
                                </span>
                            </td>
                            <td>
                                <span style="font-size:0.85rem;color:#475569"><?= $c['capacite'] ?> places</span>
                            </td>
                            <td>
                                <?php $pct = $c['capacite'] > 0 ? round($c['nb_etudiants'] / $c['capacite'] * 100) : 0; ?>
                                <div class="d-flex align-items-center gap-2">
                                    <div style="flex:1;height:6px;background:#e2e8f0;border-radius:10px;min-width:50px">
                                        <div style="height:100%;width:<?= min(100,$pct) ?>%;background:<?= $pct>85?'#dc2626':($pct>60?'#f59e0b':'#2563eb') ?>;border-radius:10px"></div>
                                    </div>
                                    <span style="font-size:0.8rem;color:#475569;white-space:nowrap"><?= $c['nb_etudiants'] ?>/<?= $c['capacite'] ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm rounded-3" style="background:#eff6ff;color:#2563eb;border:none;width:32px;height:32px;display:flex;align-items:center;justify-content:center"
                                            onclick='editClasse(<?= json_encode($c) ?>)'>
                                        <i class="bi bi-pencil-fill" style="font-size:0.75rem"></i>
                                    </button>
                                    <form method="POST" onsubmit="return confirm('Supprimer la classe <?= htmlspecialchars(addslashes($c['nom'])) ?> ?')">
                                        <input type="hidden" name="action" value="delete_classe">
                                        <input type="hidden" name="id"     value="<?= $c['id'] ?>">
                                        <input type="hidden" name="tab"    value="classes">
                                        <button class="btn btn-sm rounded-3" style="background:#fef2f2;color:#dc2626;border:none;width:32px;height:32px;display:flex;align-items:center;justify-content:center">
                                            <i class="bi bi-trash-fill" style="font-size:0.75rem"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
<?php if (empty($classes)): ?>
<div class="card text-center py-5" style="border:2px dashed #e2e8f0;border-radius:16px">
    <i class="bi bi-mortarboard" style="font-size:3rem;color:#cbd5e1"></i>
    <p class="mt-3 text-muted">Aucune classe pour l'année <?= ANNEE_SCOLAIRE_ACTIVE ?>.</p>
</div>
<?php endif; ?>

<!-- MODAL Classe -->
<div class="modal fade" id="modalClasse" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border:none;border-radius:20px;overflow:hidden">
            <div id="classeModalHeader" style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:20px 24px">
                <div class="d-flex align-items-center justify-content-between">
                    <h5 id="classeModalTitle" class="text-white fw-bold mb-0"><i class="bi bi-plus-circle me-2"></i>Nouvelle Classe</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <form method="POST">
                    <input type="hidden" name="action"  id="classeAction" value="add_classe">
                    <input type="hidden" name="id"      id="classeId">
                    <input type="hidden" name="tab"     value="classes">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Code * <small class="text-muted">(ex: LIC-CG-L1)</small></label>
                            <input type="text" name="code" id="cCode" class="form-control" style="border-radius:10px;font-family:monospace;font-weight:700;text-transform:uppercase" required placeholder="LIC-CG-L1" maxlength="20">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Nom de la Classe *</label>
                            <input type="text" name="nom" id="cNom" class="form-control" style="border-radius:10px" required placeholder="Ex: Licence 1 Comptabilité et Gestion">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Filière *</label>
                            <select name="filiere_id" id="cFiliereId" class="form-select" style="border-radius:10px" required>
                                <option value="">— Choisir —</option>
                                <?php foreach ($filieres as $f): ?>
                                <option value="<?= $f['id'] ?>">[<?= htmlspecialchars($f['dept_code']) ?>] <?= htmlspecialchars($f['nom']) ?> (<?= htmlspecialchars($f['niveau']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Niveau</label>
                            <select name="niveau" id="cNiveau" class="form-select" style="border-radius:10px">
                                <?php for ($n=1;$n<=3;$n++): ?>
                                <option value="<?= $n ?>"><?= $n ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Capacité</label>
                            <input type="number" name="capacite" id="cCapacite" class="form-control" style="border-radius:10px" value="30" min="1" max="200">
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-end mt-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" id="classeSubmitBtn" class="btn text-white fw-semibold rounded-pill px-5" style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                            <i class="bi bi-check-circle-fill me-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$deptsJson   = json_encode($departements);
$filiersJson = json_encode(array_map(fn($f) => ['id'=>$f['id'],'nom'=>$f['nom'],'code'=>$f['code'],'departement_id'=>$f['departement_id'],'niveau'=>$f['niveau'],'duree'=>$f['duree'],'description'=>$f['description']??''], $filieres));
$classesJson = json_encode(array_map(fn($c) => ['id'=>$c['id'],'nom'=>$c['nom'],'code'=>$c['code'],'filiere_id'=>$c['filiere_id'],'niveau'=>$c['niveau'],'capacite'=>$c['capacite']], $classes));

$extraJS = <<<JS
<script>
const depts   = {$deptsJson};
const filires = {$filiersJson};
const clss    = {$classesJson};

// ── Départements ──────────────────────────────────────────────────────────────
function resetDeptModal() {
    document.getElementById('deptAction').value = 'add_dept';
    document.getElementById('deptId').value = '';
    document.getElementById('deptModalTitle').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Nouveau Département';
    document.getElementById('deptModalHeader').style.background = 'linear-gradient(135deg,#1e3a5f,#2563eb)';
    document.getElementById('formDept').reset();
}
function editDept(d) {
    document.getElementById('deptAction').value = 'edit_dept';
    document.getElementById('deptId').value = d.id;
    document.getElementById('deptModalTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Modifier : ' + d.nom;
    document.getElementById('deptModalHeader').style.background = 'linear-gradient(135deg,#991b1b,#dc2626)';
    document.getElementById('dCode').value = d.code;
    document.getElementById('dNom').value  = d.nom;
    document.getElementById('dDesc').value = d.description || '';
    new bootstrap.Modal(document.getElementById('modalDept')).show();
}

// ── Filières ──────────────────────────────────────────────────────────────────
function resetFiliereModal() {
    document.getElementById('filiereAction').value = 'add_filiere';
    document.getElementById('filiereId').value = '';
    document.getElementById('filiereModalTitle').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Nouvelle Filière';
    document.getElementById('filiereModalHeader').style.background = 'linear-gradient(135deg,#1e3a5f,#2563eb)';
}
function editFiliere(f) {
    document.getElementById('filiereAction').value = 'edit_filiere';
    document.getElementById('filiereId').value = f.id;
    document.getElementById('filiereModalTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Modifier : ' + f.nom;
    document.getElementById('filiereModalHeader').style.background = 'linear-gradient(135deg,#991b1b,#dc2626)';
    document.getElementById('fCode').value    = f.code;
    document.getElementById('fNom').value     = f.nom;
    document.getElementById('fDeptId').value  = f.departement_id;
    document.getElementById('fNiveau').value  = f.niveau;
    document.getElementById('fDuree').value   = f.duree;
    document.getElementById('fDesc').value    = f.description || '';
    new bootstrap.Modal(document.getElementById('modalFiliere')).show();
}

// ── Classes ───────────────────────────────────────────────────────────────────
function resetClasseModal() {
    document.getElementById('classeAction').value = 'add_classe';
    document.getElementById('classeId').value = '';
    document.getElementById('classeModalTitle').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Nouvelle Classe';
    document.getElementById('classeModalHeader').style.background = 'linear-gradient(135deg,#1e3a5f,#2563eb)';
}
function editClasse(c) {
    document.getElementById('classeAction').value  = 'edit_classe';
    document.getElementById('classeId').value      = c.id;
    document.getElementById('classeModalTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Modifier : ' + c.nom;
    document.getElementById('classeModalHeader').style.background = 'linear-gradient(135deg,#991b1b,#dc2626)';
    document.getElementById('cCode').value      = c.code;
    document.getElementById('cNom').value       = c.nom;
    document.getElementById('cFiliereId').value = c.filiere_id;
    document.getElementById('cNiveau').value    = c.niveau;
    document.getElementById('cCapacite').value  = c.capacite;
    new bootstrap.Modal(document.getElementById('modalClasse')).show();
}

// ── Recherche classes ─────────────────────────────────────────────────────────
const searchClasse = document.getElementById('searchClasse');
if (searchClasse) {
    searchClasse.addEventListener('input', function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('.classe-row').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(term) ? '' : 'none';
        });
    });
}
</script>
JS;
?>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
