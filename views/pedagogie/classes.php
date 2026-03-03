<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// ─── POST ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add' || $action === 'edit') {
        $nom       = sanitize($_POST['nom']       ?? '');
        $code      = strtoupper(sanitize($_POST['code'] ?? ''));
        $filiereId = (int)($_POST['filiere_id']   ?? 0) ?: null;
        $niveau    = (int)($_POST['niveau']       ?? 1);
        $capacite  = max(1, (int)($_POST['capacite'] ?? 30));

        if (empty($nom) || empty($code) || !$filiereId) {
            setFlash('danger', 'Le nom, le code et la filière sont obligatoires.');
            header('Location: '.$_SERVER['PHP_SELF']); exit;
        }

        try {
            if ($action === 'add') {
                $db->prepare("INSERT INTO classes (code,nom,filiere_id,annee_scolaire,niveau,capacite) VALUES (?,?,?,?,?,?)")
                   ->execute([$code,$nom,$filiereId,ANNEE_SCOLAIRE_ACTIVE,$niveau,$capacite]);
                logActivity('ADD_CLASS','classes',$db->lastInsertId(),"Ajout: $nom");
                setFlash('success', "Classe <strong>$nom</strong> créée avec succès.");
            } else {
                $id = (int)$_POST['id'];
                $db->prepare("UPDATE classes SET code=?,nom=?,filiere_id=?,niveau=?,capacite=? WHERE id=?")
                   ->execute([$code,$nom,$filiereId,$niveau,$capacite,$id]);
                logActivity('EDIT_CLASS','classes',$id,"Modif: $nom");
                setFlash('success', 'Classe modifiée avec succès.');
            }
        } catch(PDOException $e) {
            $msg = str_contains($e->getMessage(),'Duplicate') ? "Le code \"$code\" est déjà utilisé." : $e->getMessage();
            setFlash('danger', $msg);
        }
        header('Location: '.$_SERVER['PHP_SELF']); exit;
    }

    if ($action === 'delete') {
        $id  = (int)$_POST['id'];
        $cnt = $db->prepare("SELECT COUNT(*) FROM students WHERE classe_id=? AND is_active=1");
        $cnt->execute([$id]);
        if ($cnt->fetchColumn() > 0) {
            setFlash('danger', 'Impossible de supprimer : cette classe contient des étudiants actifs.');
        } else {
            $db->prepare("DELETE FROM classes WHERE id=?")->execute([$id]);
            logActivity('DELETE_CLASS','classes',$id);
            setFlash('success', 'Classe supprimée.');
        }
        header('Location: '.$_SERVER['PHP_SELF']); exit;
    }
}

// ─── Mode édition (?edit=ID) ──────────────────────────────────────────────────
$editId   = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
$editData = null;
if ($editId) {
    $stmt = $db->prepare("SELECT c.*, f.niveau AS filiere_type FROM classes c LEFT JOIN filieres f ON f.id=c.filiere_id WHERE c.id=?");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// ─── Filtres ──────────────────────────────────────────────────────────────────
$filtType = sanitize($_GET['type']   ?? '');
$filtFil  = (int)($_GET['filiere']   ?? 0);

$where  = "WHERE c.annee_scolaire = ?";
$params = [ANNEE_SCOLAIRE_ACTIVE];
if ($filtType) { $where .= " AND f.niveau = ?"; $params[] = $filtType; }
if ($filtFil)  { $where .= " AND f.id = ?";     $params[] = $filtFil;  }

try {
    $stmt = $db->prepare("
        SELECT c.id, c.code, c.nom, c.niveau, c.capacite, c.annee_scolaire,
               f.id AS filiere_id, f.nom AS filiere_nom, f.niveau AS filiere_type,
               COUNT(s.id) AS nb_etudiants
        FROM   classes c
        LEFT JOIN filieres f ON f.id = c.filiere_id
        LEFT JOIN students s ON s.classe_id = c.id AND s.is_active = 1
        $where
        GROUP BY c.id
        ORDER BY FIELD(f.niveau,'BTS','CAP','Licence','Master'), f.nom, c.niveau
    ");
    $stmt->execute($params);
    $classesList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $filieres = $db->query("SELECT id,nom,niveau FROM filieres ORDER BY FIELD(niveau,'BTS','CAP','Licence','Master'),nom")->fetchAll(PDO::FETCH_ASSOC);

    // Formations accélérées + nb étudiants
    $faList = $db->query("
        SELECT fa.id, fa.code, fa.intitule,
               COUNT(s.id) AS nb_etudiants
        FROM   formations_accelerees fa
        LEFT JOIN students s ON s.formation_id = fa.id AND s.is_active = 1
        WHERE  fa.is_active = 1
        GROUP BY fa.id
        ORDER BY fa.code
    ")->fetchAll(PDO::FETCH_ASSOC);

    $sRow = $db->prepare("
        SELECT COUNT(DISTINCT c.id) AS nb_classes,
               COALESCE(SUM(c.capacite),0) AS cap_totale,
               COUNT(s.id) AS nb_etudiants
        FROM   classes c
        LEFT JOIN students s ON s.classe_id=c.id AND s.is_active=1
        WHERE  c.annee_scolaire=?
    ");
    $sRow->execute([ANNEE_SCOLAIRE_ACTIVE]);
    $statsGlob = $sRow->fetch(PDO::FETCH_ASSOC);

    // Ajouter les étudiants FA dans les stats globales
    $faEtudiants = array_sum(array_column($faList, 'nb_etudiants'));
    $statsGlob['nb_classes']   += count($faList);
    $statsGlob['nb_etudiants'] += $faEtudiants;

} catch(PDOException $e) {
    $dbError     = $e->getMessage();
    $classesList = []; $filieres = []; $faList = [];
    $statsGlob   = ['nb_classes'=>0,'cap_totale'=>0,'nb_etudiants'=>0];
}

$filByType = [];
foreach ($filieres as $f) $filByType[$f['niveau']][] = $f;

$taux = ($statsGlob['cap_totale'] > 0)
      ? round($statsGlob['nb_etudiants'] / $statsGlob['cap_totale'] * 100)
      : 0;

// Helpers
function niveauLabel(string $type, int $n): string {
    return match($type) {
        'BTS'     => 'BTS'.$n,
        'CAP'     => 'CAP'.$n,
        'Licence' => 'L'.$n,
        'Master'  => 'M'.$n,
        default   => 'Année '.$n,
    };
}
function typeColor(string $type): array {
    return match($type) {
        'BTS'     => ['#fef3c7','#d97706'],
        'CAP'     => ['#ccfbf1','#0f766e'],
        'Licence' => ['#dbeafe','#2563eb'],
        'Master'  => ['#ede9fe','#7c3aed'],
        default   => ['#f1f5f9','#64748b'],
    };
}

$pageTitle = 'Gestion des Classes';
$pageKey   = 'classes';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- ══ EN-TÊTE ══ -->
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1e3a5f">
            <i class="bi bi-mortarboard-fill me-2" style="color:#2563eb"></i>Gestion des Classes
        </h4>
        <small class="text-muted">Année scolaire <strong><?= ANNEE_SCOLAIRE_ACTIVE ?></strong></small>
    </div>
    <button class="btn text-white fw-semibold px-4 rounded-pill"
            style="background:linear-gradient(135deg,#1e3a5f,#2563eb)"
            data-bs-toggle="modal" data-bs-target="#modalClasse">
        <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle Classe
    </button>
</div>

<!-- ══ STATS CARDS ══ -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['icon'=>'mortarboard-fill','label'=>'Classes','value'=>$statsGlob['nb_classes'],'bg'=>'linear-gradient(135deg,#1e3a5f,#2563eb)'],
        ['icon'=>'people-fill','label'=>'Étudiants inscrits','value'=>$statsGlob['nb_etudiants'],'bg'=>'linear-gradient(135deg,#14532d,#16a34a)'],
        ['icon'=>'person-workspace','label'=>'Capacité totale','value'=>$statsGlob['cap_totale'],'bg'=>'linear-gradient(135deg,#78350f,#d97706)'],
        ['icon'=>'bar-chart-fill','label'=>'Taux de remplissage','value'=>$taux.'%','bg'=>'linear-gradient(135deg,#4c1d95,#7c3aed)'],
    ];
    foreach ($cards as $c): ?>
    <div class="col-6 col-md-3">
        <div class="card border-0 text-white h-100" style="background:<?= $c['bg'] ?>;border-radius:16px">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3">
                    <div style="width:46px;height:46px;background:rgba(255,255,255,.2);border-radius:12px;display:flex;align-items:center;justify-content:center">
                        <i class="bi bi-<?= $c['icon'] ?>" style="font-size:1.3rem"></i>
                    </div>
                    <div>
                        <div style="font-size:1.6rem;font-weight:800;line-height:1"><?= $c['value'] ?></div>
                        <small style="opacity:.8"><?= $c['label'] ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ══ FORMULAIRE ÉDITION INLINE ══ -->
<?php if ($editData): ?>
<?php
$editType = $editData['filiere_type'] ?? '';
$niveauMap = ['BTS'=>[1=>'BTS1',2=>'BTS2'],'CAP'=>[1=>'CAP1',2=>'CAP2'],'Licence'=>[1=>'L1',2=>'L2',3=>'L3'],'Master'=>[1=>'M1',2=>'M2']];
$niveaux = $niveauMap[$editType] ?? [1=>'Année 1',2=>'Année 2',3=>'Année 3'];
?>
<div class="card mb-4 shadow" id="formModif" style="border:none;border-radius:16px;overflow:hidden">
    <div style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:18px 24px">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-pencil-square text-white" style="font-size:1.1rem"></i>
                <span class="text-white fw-bold">Modifier la classe</span>
                <span class="badge rounded-pill ms-1" style="background:rgba(255,255,255,.2);color:#fff">
                    <?= htmlspecialchars($editData['nom']) ?>
                </span>
            </div>
            <a href="?" class="btn-close btn-close-white" title="Annuler"></a>
        </div>
    </div>
    <div class="card-body p-4">
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= $editData['id'] ?>">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Code <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control text-uppercase fw-bold"
                           value="<?= htmlspecialchars($editData['code']) ?>" required
                           style="letter-spacing:.05em">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Nom de la classe <span class="text-danger">*</span></label>
                    <input type="text" name="nom" class="form-control" required
                           value="<?= htmlspecialchars($editData['nom']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Filière <span class="text-danger">*</span></label>
                    <select name="filiere_id" class="form-select" required>
                        <option value="">— Choisir —</option>
                        <?php foreach ($filByType as $type => $list): ?>
                        <optgroup label="── <?= $type ?> ──">
                            <?php foreach ($list as $f): ?>
                            <option value="<?= $f['id'] ?>" <?= $editData['filiere_id']==$f['id']?'selected':'' ?>>
                                <?= htmlspecialchars($f['nom']) ?>
                            </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Niveau</label>
                    <select name="niveau" class="form-select">
                        <?php foreach ($niveaux as $n => $label): ?>
                        <option value="<?= $n ?>" <?= $editData['niveau']==$n?'selected':'' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Capacité</label>
                    <input type="number" name="capacite" class="form-control" min="1" max="200"
                           value="<?= $editData['capacite'] ?>">
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <a href="?" class="btn btn-light rounded-pill px-4">
                    <i class="bi bi-x-circle me-2"></i>Annuler
                </a>
                <button type="submit" class="btn text-white fw-semibold rounded-pill px-5"
                        style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                    <i class="bi bi-check-circle-fill me-2"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ══ FILTRES ══ -->
<div class="card mb-4 shadow-sm" style="border:none;border-radius:14px">
    <div class="card-body py-3 px-4">
        <form method="GET" class="row g-2 align-items-end">
            <!-- Pills type -->
            <div class="col-12 mb-1">
                <?php
                $types = [''=> 'Tous', 'BTS'=>'BTS', 'CAP'=>'CAP', 'Licence'=>'Licence', 'Master'=>'Master', 'FA'=>'Formations Accélérées'];
                foreach ($types as $val => $lbl):
                    $active = ($filtType === $val);
                    $style  = $active
                        ? 'background:linear-gradient(135deg,#1e3a5f,#2563eb);color:#fff;border-color:transparent'
                        : 'background:#f8fafc;color:#64748b;border-color:#e2e8f0';
                ?>
                <a href="?type=<?= urlencode($val) ?><?= $filtFil ? '&filiere='.$filtFil : '' ?>"
                   class="btn btn-sm rounded-pill me-1 fw-semibold" style="<?= $style ?>">
                    <?= $lbl ?>
                </a>
                <?php endforeach; ?>
            </div>
            <!-- Filière + reset -->
            <div class="col-md-5">
                <select name="filiere" class="form-select" style="border-radius:10px;border-color:#bfdbfe"
                        onchange="this.form.submit()">
                    <option value="">— Toutes les filières —</option>
                    <?php foreach ($filieres as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= $filtFil==$f['id']?'selected':'' ?>>
                        <?= htmlspecialchars($f['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($filtType): ?>
                <input type="hidden" name="type" value="<?= htmlspecialchars($filtType) ?>">
                <?php endif; ?>
            </div>
            <?php if ($filtFil || $filtType): ?>
            <div class="col-auto">
                <a href="?" class="btn btn-outline-secondary rounded-pill px-3">
                    <i class="bi bi-x-circle me-1"></i>Réinitialiser
                </a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- ══ TABLEAU ══ -->
<div class="card shadow-sm" style="border:none;border-radius:16px;overflow:hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.9rem">
            <thead style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                <tr>
                    <th class="ps-4 text-white fw-semibold py-3" style="width:130px">Code</th>
                    <th class="text-white fw-semibold">Classe</th>
                    <th class="text-white fw-semibold">Filière</th>
                    <th class="text-white fw-semibold text-center" style="width:90px">Niveau</th>
                    <th class="text-white fw-semibold text-center" style="width:220px">Effectif</th>
                    <th class="text-white fw-semibold text-center pe-4" style="width:130px">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $showRegular = ($filtType !== 'FA');
            $showFA      = ($filtType === '' || $filtType === 'FA');
            $hasRegular  = $showRegular && !empty($classesList);
            $hasFA       = $showFA && !empty($faList);
            $isEmpty     = !$hasRegular && !$hasFA;
            ?>
            <?php if ($isEmpty): ?>
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox" style="font-size:2rem"></i>
                        <p class="mt-2 mb-0">Aucune classe trouvée</p>
                    </td>
                </tr>
            <?php endif; ?>

            <?php if ($hasRegular): ?>
            <?php foreach ($classesList as $cl):
                [$bg,$fg] = typeColor($cl['filiere_type'] ?? '');
                $pct      = $cl['capacite'] > 0 ? round($cl['nb_etudiants']/$cl['capacite']*100) : 0;
                $barColor = $pct >= 90 ? '#ef4444' : ($pct >= 70 ? '#f59e0b' : '#22c55e');
                $nLabel   = niveauLabel($cl['filiere_type'] ?? '', $cl['niveau']);
            ?>
                <tr style="border-bottom:1px solid #f1f5f9">
                    <td class="ps-4">
                        <code style="background:#eff6ff;color:#2563eb;padding:3px 8px;border-radius:6px;font-size:.8rem;font-weight:700">
                            <?= htmlspecialchars($cl['code']) ?>
                        </code>
                    </td>
                    <td>
                        <div class="fw-semibold" style="color:#1e293b"><?= htmlspecialchars($cl['nom']) ?></div>
                        <small class="text-muted"><?= ANNEE_SCOLAIRE_ACTIVE ?></small>
                    </td>
                    <td>
                        <span class="badge rounded-pill" style="background:<?= $bg ?>;color:<?= $fg ?>;font-size:.75rem;padding:4px 10px">
                            <?= htmlspecialchars($cl['filiere_type'] ?? '') ?>
                        </span>
                        <div class="mt-1" style="font-size:.83rem;color:#374151;font-weight:600">
                            <?= htmlspecialchars(mb_substr($cl['filiere_nom'] ?? '—', 0, 35)) ?>
                        </div>
                    </td>
                    <td class="text-center">
                        <span class="badge rounded-pill fw-bold" style="background:<?= $bg ?>;color:<?= $fg ?>;font-size:.85rem;padding:5px 12px">
                            <?= $nLabel ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="flex-grow-1">
                                <div class="progress" style="height:8px;border-radius:8px;background:#e2e8f0">
                                    <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $barColor ?>;border-radius:8px;transition:width .6s ease"></div>
                                </div>
                            </div>
                            <div style="min-width:70px;text-align:right;font-size:.82rem">
                                <strong style="color:#1e293b"><?= $cl['nb_etudiants'] ?></strong>
                                <span class="text-muted"> / <?= $cl['capacite'] ?></span>
                            </div>
                        </div>
                        <small class="text-muted" style="font-size:.75rem"><?= $pct ?>% remplie</small>
                    </td>
                    <td class="text-center pe-4">
                        <div class="btn-group btn-group-sm">
                            <a href="students.php?filiere=<?= $cl['filiere_id'] ?>"
                               class="btn btn-outline-info" title="Voir les étudiants">
                                <i class="bi bi-people"></i>
                            </a>
                            <a href="?edit=<?= $cl['id'] ?>" class="btn btn-outline-primary" title="Modifier">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button class="btn btn-outline-danger" title="Supprimer"
                                    data-id="<?= $cl['id'] ?>"
                                    data-nom="<?= htmlspecialchars($cl['nom'], ENT_QUOTES) ?>"
                                    data-nb="<?= $cl['nb_etudiants'] ?>"
                                    onclick="supprimerClasse(this)">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($hasFA): ?>
                <!-- Séparateur Formations Accélérées -->
                <tr>
                    <td colspan="6" style="background:#f0fdf4;padding:8px 20px;border-top:2px solid #bbf7d0">
                        <span class="fw-semibold" style="color:#16a34a;font-size:.8rem;letter-spacing:.06em;text-transform:uppercase">
                            <i class="bi bi-lightning-charge-fill me-1"></i>Formations Accélérées
                        </span>
                    </td>
                </tr>
                <?php foreach ($faList as $fa): ?>
                <tr style="border-bottom:1px solid #f1f5f9">
                    <td class="ps-4">
                        <code style="background:#dcfce7;color:#16a34a;padding:3px 8px;border-radius:6px;font-size:.8rem;font-weight:700">
                            <?= htmlspecialchars($fa['code']) ?>
                        </code>
                    </td>
                    <td>
                        <div class="fw-semibold" style="color:#1e293b"><?= htmlspecialchars($fa['intitule']) ?></div>
                        <small class="text-muted">Formation Accélérée</small>
                    </td>
                    <td>
                        <span class="badge rounded-pill" style="background:#dcfce7;color:#16a34a;font-size:.75rem;padding:4px 10px">FA</span>
                        <div class="mt-1" style="font-size:.83rem;color:#374151;font-weight:600">Formation Accélérée</div>
                    </td>
                    <td class="text-center">
                        <span class="badge rounded-pill fw-bold" style="background:#dcfce7;color:#16a34a;font-size:.8rem;padding:5px 10px">—</span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="flex-grow-1">
                                <div class="progress" style="height:8px;border-radius:8px;background:#e2e8f0">
                                    <div class="progress-bar" style="width:100%;background:#22c55e;border-radius:8px;opacity:<?= $fa['nb_etudiants'] > 0 ? '.6' : '.2' ?>"></div>
                                </div>
                            </div>
                            <div style="min-width:70px;text-align:right;font-size:.82rem">
                                <strong style="color:#1e293b"><?= $fa['nb_etudiants'] ?></strong>
                                <span class="text-muted"> inscrits</span>
                            </div>
                        </div>
                    </td>
                    <td class="text-center pe-4">
                        <a href="students.php" class="btn btn-sm btn-outline-info" title="Voir les étudiants">
                            <i class="bi bi-people"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    $totalAffiches  = ($showRegular ? count($classesList) : 0) + ($showFA ? count($faList) : 0);
    $totalEtudiants = ($showRegular ? array_sum(array_column($classesList,'nb_etudiants')) : 0)
                    + ($showFA ? array_sum(array_column($faList,'nb_etudiants')) : 0);
    if ($totalAffiches > 0):
    ?>
    <div class="px-4 py-3 border-top" style="background:#f8fafc">
        <small class="text-muted">
            <strong><?= $totalAffiches ?></strong> formation(s) affichée(s) —
            <strong><?= $totalEtudiants ?></strong> étudiant(s) inscrit(s)
        </small>
    </div>
    <?php endif; ?>
</div>

<!-- Form suppression (caché) -->
<form id="formDelete" method="POST" style="display:none">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<!-- ══ MODAL AJOUT ══ -->
<div class="modal fade" id="modalClasse" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border:none;border-radius:20px;overflow:hidden">
            <div style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:20px 28px">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-plus-circle-fill text-white" style="font-size:1.2rem"></i>
                        <h5 class="text-white mb-0 fw-bold">Nouvelle Classe</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <form id="formClasse" method="POST" novalidate>
                    <input type="hidden" name="action" value="add">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Filière <span class="text-danger">*</span></label>
                            <select name="filiere_id" id="m_filiere" class="form-select" required onchange="onFiliereChange(this.value)">
                                <option value="">— Choisir une filière —</option>
                                <?php foreach ($filByType as $type => $list): ?>
                                <optgroup label="── <?= $type ?> ──">
                                    <?php foreach ($list as $f): ?>
                                    <option value="<?= $f['id'] ?>" data-type="<?= htmlspecialchars($f['niveau']) ?>">
                                        <?= htmlspecialchars($f['nom']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Niveau <span class="text-danger">*</span></label>
                            <select name="niveau" id="m_niveau" class="form-select" required>
                                <option value="">— Filière d'abord —</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Nom de la classe <span class="text-danger">*</span></label>
                            <input type="text" name="nom" id="m_nom" class="form-control" required
                                   placeholder="Ex: BTS Informatique 1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Code <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="m_code" class="form-control text-uppercase" required
                                   placeholder="Ex: BTS-IG-1" style="letter-spacing:.05em">
                            <div class="form-text">Unique, ex: LIC-TL-L1</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Capacité</label>
                            <input type="number" name="capacite" id="m_capacite" class="form-control" min="1" max="200" value="30">
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-end mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn text-white fw-semibold rounded-pill px-5"
                                style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                            <i class="bi bi-check-circle-fill me-2"></i>Créer la classe
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$_filieresJson = json_encode(array_map(fn($f) => [
    'id'    => $f['id'],
    'nom'   => $f['nom'],
    'niveau'=> $f['niveau'],
], $filieres), JSON_HEX_TAG|JSON_HEX_AMP);

$niveauxMap = json_encode([
    'BTS'     => [1=>'BTS1', 2=>'BTS2'],
    'CAP'     => [1=>'CAP1', 2=>'CAP2'],
    'Licence' => [1=>'L1',   2=>'L2',  3=>'L3'],
    'Master'  => [1=>'M1',   2=>'M2'],
]);

$extraJS = <<<JS
<script>
const filieresData = {$_filieresJson};
const niveauxMap   = {$niveauxMap};

// Mise à jour du select niveau selon la filière choisie
function onFiliereChange(filiereId) {
    const sel = document.getElementById('m_niveau');
    sel.innerHTML = '';
    if (!filiereId) {
        sel.innerHTML = '<option value="">— Filière d\'abord —</option>';
        return;
    }
    const fil = filieresData.find(f => f.id == filiereId);
    const map = fil ? (niveauxMap[fil.niveau] || {1:'Année 1', 2:'Année 2'}) : {1:'Année 1'};
    Object.entries(map).forEach(([n, lbl]) => {
        const o = document.createElement('option');
        o.value = n; o.textContent = lbl;
        sel.appendChild(o);
    });
}

// Reset modal à l'ouverture
document.getElementById('modalClasse').addEventListener('show.bs.modal', function() {
    document.getElementById('formClasse').reset();
    document.getElementById('m_niveau').innerHTML = '<option value="">— Filière d\'abord —</option>';
});

// Scroll vers formulaire édition
if (document.getElementById('formModif')) {
    document.getElementById('formModif').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Suppression avec confirmation
function supprimerClasse(btn) {
    const nom = btn.dataset.nom;
    const nb  = parseInt(btn.dataset.nb);
    if (nb > 0) {
        alert('Impossible de supprimer la classe ' + nom + ' : elle contient ' + nb + ' étudiant(s).');
        return;
    }
    if (confirm('Supprimer la classe ' + nom + ' ?\n\nCette action est IRRÉVERSIBLE.')) {
        document.getElementById('deleteId').value = btn.dataset.id;
        document.getElementById('formDelete').submit();
    }
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
