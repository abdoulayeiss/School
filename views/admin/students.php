<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// ─── POST ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add' || $action === 'edit') {
        $niveauEtude = sanitize($_POST['niveau_etude'] ?? '');
        if ($niveauEtude === 'Autre') {
            $niveauEtude = sanitize($_POST['niveau_etude_autre'] ?? '') ?: 'Autre';
        }

        // Filière "Autre" → niveau personnalisé dans niveau_etude
        $filiereNomPost = $_POST['f_filiere_nom_raw'] ?? '';
        if ($filiereNomPost === 'autre') {
            $_POST['classe_id']   = 0;
            // Le champ niveau_etude_autre sera utilisé pour stocker le niveau personnalisé
        }

        $data = [
            'matricule'        => sanitize($_POST['matricule']        ?? ''),
            'nom'              => sanitize($_POST['nom']              ?? ''),
            'prenom'           => sanitize($_POST['prenom']           ?? ''),
            'sexe'             => in_array($_POST['sexe'] ?? '', ['M','F']) ? $_POST['sexe'] : 'M',
            'date_naissance'   => $_POST['date_naissance'] ?: null,
            'lieu_naissance'   => sanitize($_POST['lieu_naissance']   ?? ''),
            'telephone'        => sanitize($_POST['telephone']        ?? ''),
            'cni'              => sanitize($_POST['cni']              ?? '') ?: null,
            'niveau_etude'     => $niveauEtude ?: null,
            'telephone_tuteur' => sanitize($_POST['telephone_tuteur'] ?? ''),
            'type_cours'       => in_array($_POST['type_cours']   ?? '', ['jour','soir']) ? $_POST['type_cours']   : 'jour',
            'type_bourse'      => in_array($_POST['type_bourse']  ?? '', ['NB','BE'])   ? $_POST['type_bourse']  : 'NB',
            'email'            => sanitize($_POST['email']            ?? '') ?: null,
            'classe_id'        => (int)($_POST['classe_id']    ?? 0) ?: null,
            'formation_id'     => (int)($_POST['formation_id'] ?? 0) ?: null,
            'annee_scolaire'   => ANNEE_SCOLAIRE_ACTIVE,
        ];

        try {
            if ($action === 'add') {
                if (empty($data['matricule'])) {
                    $y    = date('Y');
                    $last = $db->query("SELECT MAX(CAST(SUBSTRING_INDEX(matricule,'-',-1) AS UNSIGNED)) FROM students WHERE matricule LIKE 'ISDB-{$y}-%'")->fetchColumn();
                    $data['matricule'] = 'ISDB-' . $y . '-' . str_pad((int)$last + 1, 4, '0', STR_PAD_LEFT);
                }
                $stmt = $db->prepare("
                    INSERT INTO students
                        (matricule, nom, prenom, sexe, date_naissance, lieu_naissance,
                         telephone, cni, niveau_etude, telephone_tuteur, type_cours, type_bourse, email,
                         classe_id, formation_id, annee_scolaire)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                ");
                $stmt->execute(array_values($data));
                logActivity('ADD_STUDENT', 'students', $db->lastInsertId(), 'Ajout: ' . $data['nom']);
                setFlash('success', 'Étudiant ajouté avec succès.');
            } else {
                $id   = (int)$_POST['id'];
                $stmt = $db->prepare("
                    UPDATE students SET
                        matricule=?, nom=?, prenom=?, sexe=?, date_naissance=?, lieu_naissance=?,
                        telephone=?, cni=?, niveau_etude=?, telephone_tuteur=?, type_cours=?, type_bourse=?, email=?,
                        classe_id=?, formation_id=?
                    WHERE id=?
                ");
                $vals = array_values($data);
                array_pop($vals);
                $stmt->execute([...$vals, $id]);
                logActivity('EDIT_STUDENT', 'students', $id, 'Modification: ' . $data['nom']);
                setFlash('success', 'Étudiant modifié avec succès.');
            }
        } catch (PDOException $e) {
            setFlash('danger', 'Erreur : ' . ($e->getCode() == 23000 ? 'Ce matricule ou cette CNI existe déjà.' : $e->getMessage()));
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM students WHERE id = ?")->execute([$id]);
        logActivity('DELETE_STUDENT', 'students', $id);
        setFlash('success', 'Étudiant supprimé définitivement.');
    }

    header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query([
        'search' => $_GET['search'] ?? '', 'filiere' => $_GET['filiere'] ?? '',
        'niveau' => $_GET['niveau'] ?? '', 'type_cours' => $_GET['type_cours'] ?? '',
    ]));
    exit;
}

// ─── Filtres ──────────────────────────────────────────────────────────────────
$search    = sanitize($_GET['search']     ?? '');
$filiereId = (int)($_GET['filiere']       ?? 0);
$niveauKey = sanitize($_GET['niveau']     ?? '');
$typeCours = sanitize($_GET['type_cours'] ?? '');
$perPage   = 20;
$page      = max(1, (int)($_GET['page']  ?? 1));

$where  = "WHERE s.is_active = 1";
$params = [];

if ($search) {
    $where  .= " AND (s.nom LIKE ? OR s.prenom LIKE ? OR s.matricule LIKE ?)";
    $params  = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($filiereId) {
    $where   .= " AND c.filiere_id = ?";
    $params[] = $filiereId;
}
if ($niveauKey) {
    switch ($niveauKey) {
        case 'BTS':    $where .= " AND f.niveau LIKE '%BTS%'"; break;
        case 'CAP':    $where .= " AND f.niveau LIKE '%CAP%'"; break;
        case 'L1':     $where .= " AND c.niveau = 1 AND f.niveau LIKE '%Licence%'"; break;
        case 'L2':     $where .= " AND c.niveau = 2 AND f.niveau LIKE '%Licence%'"; break;
        case 'L3':     $where .= " AND c.niveau = 3 AND f.niveau LIKE '%Licence%'"; break;
        case 'Master': $where .= " AND f.niveau LIKE '%Master%'"; break;
        case 'FA':     $where .= " AND s.formation_id IS NOT NULL"; break;
    }
}
if ($typeCours) {
    $where   .= " AND s.type_cours = ?";
    $params[] = $typeCours;
}

try {
    $countStmt = $db->prepare("
        SELECT COUNT(*) FROM students s
        LEFT JOIN classes               c  ON c.id  = s.classe_id
        LEFT JOIN filieres              f  ON f.id  = c.filiere_id
        LEFT JOIN formations_accelerees fa ON fa.id = s.formation_id
        $where
    ");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $pag   = paginate($total, $perPage, $page);

    $stmt = $db->prepare("
        SELECT s.id, s.matricule, s.nom, s.prenom, s.sexe,
               s.telephone, s.cni, s.niveau_etude, s.email, s.date_naissance,
               s.lieu_naissance, s.telephone_tuteur, s.type_cours, s.type_bourse,
               s.classe_id, s.formation_id,
               c.nom AS classe_nom, c.niveau AS classe_niveau,
               f.id AS filiere_id, f.nom AS filiere_nom, f.niveau AS filiere_niveau,
               fa.intitule AS formation_nom, fa.code AS formation_code
        FROM students s
        LEFT JOIN classes               c  ON c.id  = s.classe_id
        LEFT JOIN filieres              f  ON f.id  = c.filiere_id
        LEFT JOIN formations_accelerees fa ON fa.id = s.formation_id
        $where ORDER BY s.nom, s.prenom
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$perPage, $pag['offset']]));
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $filieres   = $db->query("SELECT id, nom, niveau FROM filieres ORDER BY niveau, nom")->fetchAll();
    $classes    = $db->query("SELECT id, nom, filiere_id FROM classes WHERE annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "' ORDER BY nom")->fetchAll();
    $formations = $db->query("SELECT id, code, intitule FROM formations_accelerees WHERE is_active = 1 ORDER BY code")->fetchAll();
} catch (PDOException $e) {
    $dbError    = $e->getMessage();
    $total      = 0;
    $pag        = paginate(0, $perPage, 1);
    $students   = [];
    $filieres   = [];
    $classes    = [];
    $formations = [];
}

$y             = date('Y');
$lastSeq       = $db->query("SELECT MAX(CAST(SUBSTRING_INDEX(matricule,'-',-1) AS UNSIGNED)) FROM students WHERE matricule LIKE 'ISDB-{$y}-%'")->fetchColumn();
$nextMatricule = 'ISDB-' . $y . '-' . str_pad((int)$lastSeq + 1, 4, '0', STR_PAD_LEFT);

$pageTitle = 'Gestion des Étudiants';
$pageKey   = 'students';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<?php if (isset($dbError)): ?>
<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><strong>Erreur SQL :</strong> <?= htmlspecialchars($dbError) ?></div>
<?php endif; ?>

<!-- ── Barre de recherche + filtres ─────────────────────────────────────────── -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control"
                           placeholder="Nom, prénom ou matricule..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <select name="filiere" class="form-select">
                    <option value="">Toutes les filières</option>
                    <?php foreach ($filieres as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= $filiereId == $f['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($f['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="niveau" class="form-select">
                    <option value="">Tous les niveaux</option>
                    <option value="BTS"    <?= $niveauKey === 'BTS'    ? 'selected' : '' ?>>BTS</option>
                    <option value="CAP"    <?= $niveauKey === 'CAP'    ? 'selected' : '' ?>>CAP</option>
                    <option value="L1"     <?= $niveauKey === 'L1'     ? 'selected' : '' ?>>Licence 1</option>
                    <option value="L2"     <?= $niveauKey === 'L2'     ? 'selected' : '' ?>>Licence 2</option>
                    <option value="L3"     <?= $niveauKey === 'L3'     ? 'selected' : '' ?>>Licence 3</option>
                    <option value="Master" <?= $niveauKey === 'Master' ? 'selected' : '' ?>>Master</option>
                    <option value="FA"     <?= $niveauKey === 'FA'     ? 'selected' : '' ?>>Form. Accélérée</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="type_cours" class="form-select">
                    <option value="">Jour & Soir</option>
                    <option value="jour" <?= $typeCours === 'jour' ? 'selected' : '' ?>>☀ Jour</option>
                    <option value="soir" <?= $typeCours === 'soir' ? 'selected' : '' ?>>🌙 Soir</option>
                </select>
            </div>
            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel-fill me-1"></i>Filtrer
                </button>
                <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
            <div class="col-md-auto ms-auto">
                <button type="button" class="btn btn-success"
                        data-bs-toggle="modal" data-bs-target="#modalStudent">
                    <i class="bi bi-plus-lg me-1"></i>Ajouter un étudiant
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── Tableau ───────────────────────────────────────────────────────────────── -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span class="fw-semibold">Étudiants <span class="text-muted fw-normal ms-1">(<?= number_format($total) ?>)</span></span>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0" style="font-size:0.88rem">
            <thead>
                <tr>
                    <th>Matricule</th>
                    <th>Étudiant</th>
                    <th>Téléphone</th>
                    <th>Filière / Formation</th>
                    <th>Cours</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                <tr><td colspan="6" class="text-center py-5 text-muted">
                    <i class="bi bi-inbox" style="font-size:2.5rem"></i>
                    <div class="mt-2">Aucun étudiant trouvé</div>
                </td></tr>
                <?php else: ?>
                <?php foreach ($students as $s): ?>
                <tr>
                    <td><code class="text-primary fw-semibold"><?= htmlspecialchars($s['matricule']) ?></code></td>
                    <td>
                        <div class="fw-semibold"><?= htmlspecialchars($s['prenom'] . ' ' . $s['nom']) ?></div>
                        <small class="text-muted"><?= $s['sexe'] === 'F' ? '♀ F' : '♂ M' ?><?= $s['niveau_etude'] ? ' · ' . htmlspecialchars($s['niveau_etude']) : '' ?></small>
                    </td>
                    <td><?= htmlspecialchars($s['telephone'] ?? '-') ?></td>
                    <td>
                        <?php if (!empty($s['formation_id'])): ?>
                        <span class="badge rounded-pill" style="background:#dcfce7;color:#16a34a">⚡ FA 7 mois</span>
                        <div class="small text-muted mt-1"><?= htmlspecialchars($s['formation_code'] . ' — ' . $s['formation_nom']) ?></div>
                        <?php else: ?>
                        <div><?= htmlspecialchars($s['filiere_nom'] ?? '-') ?></div>
                        <small class="text-muted"><?= htmlspecialchars($s['classe_nom'] ?? '-') ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($s['type_cours'] === 'soir'): ?>
                        <span class="badge" style="background:#1e1b4b;color:#a5b4fc">🌙 Soir</span>
                        <?php else: ?>
                        <span class="badge" style="background:#fefce8;color:#ca8a04;border:1px solid #fde047">☀ Jour</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php
                        $btnData = json_encode([
                            'id'               => $s['id'],
                            'matricule'        => $s['matricule'],
                            'nom'              => $s['nom'],
                            'prenom'           => $s['prenom'],
                            'sexe'             => $s['sexe'],
                            'date_naissance'   => $s['date_naissance'],
                            'lieu_naissance'   => $s['lieu_naissance'],
                            'telephone'        => $s['telephone'],
                            'cni'              => $s['cni'],
                            'niveau_etude'     => $s['niveau_etude'],
                            'telephone_tuteur' => $s['telephone_tuteur'],
                            'type_cours'       => $s['type_cours'],
                            'email'            => $s['email'],
                            'classe_id'        => $s['classe_id'],
                            'formation_id'     => $s['formation_id'],
                            'filiere_id'       => $s['filiere_id'],
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                        ?>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary btn-edit" title="Modifier"
                                    data-student='<?= $btnData ?>'>
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-outline-danger btn-delete" title="Supprimer"
                                    data-id="<?= $s['id'] ?>"
                                    data-nom="<?= htmlspecialchars($s['prenom'].' '.$s['nom'], ENT_QUOTES) ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pag['total_pages'] > 1): ?>
    <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <small class="text-muted">Page <?= $pag['current_page'] ?>/<?= $pag['total_pages'] ?> · <?= $total ?> résultats</small>
        <nav><ul class="pagination pagination-sm mb-0">
            <?php if ($pag['has_prev']): ?><li class="page-item"><a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&filiere=<?= $filiereId ?>&niveau=<?= urlencode($niveauKey) ?>&type_cours=<?= urlencode($typeCours) ?>">‹</a></li><?php endif; ?>
            <?php for ($i = max(1,$page-2); $i <= min($pag['total_pages'],$page+2); $i++): ?>
            <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&filiere=<?= $filiereId ?>&niveau=<?= urlencode($niveauKey) ?>&type_cours=<?= urlencode($typeCours) ?>"><?= $i ?></a></li>
            <?php endfor; ?>
            <?php if ($pag['has_next']): ?><li class="page-item"><a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&filiere=<?= $filiereId ?>&niveau=<?= urlencode($niveauKey) ?>&type_cours=<?= urlencode($typeCours) ?>">›</a></li><?php endif; ?>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>

<!-- ════════════ MODAL ════════════ -->
<div class="modal fade" id="modalStudent" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalStudentTitle">
                    <i class="bi bi-person-plus-fill me-2 text-success"></i>Ajouter un Étudiant
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="studentForm">
                <div class="modal-body" style="max-height:65vh;overflow-y:auto">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id"     id="studentId">

                    <!-- ── Identité ── -->
                    <h6 class="fw-semibold text-primary mb-3"><i class="bi bi-person-badge me-2"></i>Identité</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Matricule</label>
                            <div class="input-group">
                                <input type="text" name="matricule" id="f_matricule" class="form-control" readonly
                                       style="font-family:monospace;font-weight:600;background:#f8fafc;color:#2563eb">
                                <button type="button" class="btn btn-outline-secondary" onclick="regenererMatricule()" title="Générer un nouveau matricule">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            </div>
                            <div class="form-text text-muted" style="font-size:.72rem">Généré automatiquement</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Nom *</label>
                            <input type="text" name="nom" id="f_nom" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Prénom *</label>
                            <input type="text" name="prenom" id="f_prenom" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Sexe *</label>
                            <select name="sexe" id="f_sexe" class="form-select">
                                <option value="M">M</option>
                                <option value="F">F</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Date de naissance</label>
                            <input type="date" name="date_naissance" id="f_dob" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Lieu de naissance</label>
                            <input type="text" name="lieu_naissance" id="f_lieu" class="form-control" placeholder="Ville, Pays">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Niveau d'étude</label>
                            <select name="niveau_etude" id="f_niveau_etude" class="form-select" onchange="toggleAutreNiveau(this.value)">
                                <option value="">— Choisir —</option>
                                <option value="BAC">BAC</option>
                                <option value="Terminal">Terminal</option>
                                <option value="BFEM">BFEM</option>
                                <option value="Autre">Autre (à préciser)</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="bloc_autre_niveau" style="display:none">
                            <label class="form-label small fw-semibold">Préciser le niveau <span class="text-danger">*</span></label>
                            <input type="text" name="niveau_etude_autre" id="f_niveau_etude_autre" class="form-control" placeholder="Ex: Licence 1, DUT, BTS...">
                        </div>
                    </div>

                    <!-- ── Contacts ── -->
                    <h6 class="fw-semibold mb-3" style="color:#16a34a"><i class="bi bi-telephone me-2"></i>Contacts</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tél. personnel *</label>
                            <input type="text" name="telephone" id="f_tel" class="form-control" required placeholder="+221 77 000 00 00">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tél. tuteur</label>
                            <input type="text" name="telephone_tuteur" id="f_tel_tuteur" class="form-control" placeholder="+221 77 000 00 00">
                        </div>
                    </div>

                    <!-- ── Scolarité ── -->
                    <h6 class="fw-semibold mb-3" style="color:#2563eb"><i class="bi bi-mortarboard me-2"></i>Scolarité</h6>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Filière / Formation</label>
                            <select id="f_filiere_nom" class="form-select" onchange="onFiliereNomChange(this)">
                                <option value="">— Choisir —</option>
                                <?php if (!empty($filieres)):
                                    $uniqueNoms = array_values(array_unique(array_column($filieres, 'nom')));
                                ?>
                                <optgroup label="Filières Académiques">
                                    <?php foreach ($uniqueNoms as $nom): ?>
                                    <option value="nom_<?= htmlspecialchars($nom, ENT_QUOTES) ?>">
                                        <?= htmlspecialchars($nom) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endif; ?>
                                <?php if (!empty($formations)): ?>
                                <optgroup label="⚡ Formations Accélérées">
                                    <?php foreach ($formations as $fa): ?>
                                    <option value="fa_<?= $fa['id'] ?>">
                                        <?= htmlspecialchars($fa['intitule']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endif; ?>
                                <optgroup label="─────────────────">
                                    <option value="autre">Autre (saisie manuelle)</option>
                                </optgroup>
                            </select>

                            <!-- Niveau académique (filière avec plusieurs niveaux) -->
                            <div id="bloc_niveau_fil" class="d-none mt-2">
                                <label class="form-label small fw-semibold">Niveau</label>
                                <select id="f_niveau_fil" class="form-select" onchange="onNiveauFilChange(this)">
                                </select>
                            </div>

                            <!-- Niveau personnalisé (option "Autre") -->
                            <div id="bloc_niveau_autre" class="d-none mt-2">
                                <label class="form-label small fw-semibold">
                                    Préciser le niveau / la classe <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="niveau_etude_autre" id="f_niveau_autre"
                                       class="form-control" placeholder="Ex : L2 Informatique, BTS Comptabilité...">
                            </div>

                            <input type="hidden" name="f_filiere_nom_raw" id="f_filiere_nom_raw" value="">
                            <input type="hidden" name="filiere_id"   id="f_filiere_id" value="">
                            <input type="hidden" name="formation_id" id="f_formation_id" value="">
                        </div>
                        <div class="col-md-4" id="bloc_classe_col">
                            <label class="form-label small fw-semibold">Classe</label>
                            <select name="classe_id" id="f_classe" class="form-select">
                                <option value="">— Choisir —</option>
                                <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['id'] ?>" data-filiere="<?= $c['filiere_id'] ?>">
                                    <?= htmlspecialchars($c['nom']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Type de cours *</label>
                            <div class="d-flex gap-3 mt-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type_cours" id="tc_jour" value="jour" checked>
                                    <label class="form-check-label" for="tc_jour">☀ Jour</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type_cours" id="tc_soir" value="soir">
                                    <label class="form-check-label" for="tc_soir">🌙 Soir</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Type de bourse</label>
                            <select name="type_bourse" id="f_type_bourse" class="form-select">
                                <option value="NB">NB</option>
                                <option value="BE">BE</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success px-4 fw-semibold">
                        <i class="bi bi-check-circle-fill me-1"></i>Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Form suppression -->
<form id="deleteForm" method="POST" style="display:none">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id"     id="deleteId">
</form>

<?php
$_classesJson    = json_encode(array_map(fn($c) => ['id' => $c['id'], 'nom' => $c['nom'], 'filiere_id' => $c['filiere_id']], $classes));
$_nextMatJson    = json_encode($nextMatricule);
$_niveauxStd     = json_encode(['BAC', 'Terminal', 'BFEM']);
$_filieresJson   = json_encode(array_map(fn($f) => ['id' => (int)$f['id'], 'nom' => $f['nom'], 'niveau' => $f['niveau']], $filieres), JSON_UNESCAPED_UNICODE);

$extraJS = <<<JS
<script>
const allClasses    = {$_classesJson};
const allFilieres   = {$_filieresJson};
const nextMatricule = {$_nextMatJson};
const niveauxStd    = {$_niveauxStd};

function regenererMatricule() {
    const y  = new Date().getFullYear();
    const ts = String(Date.now()).slice(-4);
    document.getElementById('f_matricule').value = 'ISDB-' + y + '-' + ts;
}

function toggleAutreNiveau(val) {
    const bloc  = document.getElementById('bloc_autre_niveau');
    const input = document.getElementById('f_niveau_etude_autre');
    const isAutre = val === 'Autre';
    bloc.style.display = isAutre ? '' : 'none';
    input.required = isAutre;
    if (!isAutre) input.value = '';
}

function onFiliereNomChange(sel) {
    const val         = sel.value;
    const blocClasse  = document.getElementById('bloc_classe_col');
    const blocNiveau  = document.getElementById('bloc_niveau_fil');
    const blocAutre   = document.getElementById('bloc_niveau_autre');
    const inpAutre    = document.getElementById('f_niveau_autre');

    document.getElementById('f_filiere_id').value    = '';
    document.getElementById('f_formation_id').value  = '';
    document.getElementById('f_filiere_nom_raw').value = val;
    document.getElementById('f_classe').value        = '';

    // Cacher tous les blocs secondaires par défaut
    blocNiveau.classList.add('d-none');
    blocAutre.classList.add('d-none');
    inpAutre.required = false;

    if (!val) {
        blocClasse.style.display = '';
        filterClasses('');
        return;
    }

    if (val === 'autre') {
        // Saisie manuelle → cacher classe, montrer champ texte niveau
        blocClasse.style.display = 'none';
        blocAutre.classList.remove('d-none');
        inpAutre.required = true;
        inpAutre.focus();
        return;
    }

    if (val.startsWith('fa_')) {
        document.getElementById('f_formation_id').value = val.substring(3);
        blocClasse.style.display = 'none';
        return;
    }

    // Filière académique — val = "nom_<Nom>"
    const nom      = val.substring(4);
    const matching = allFilieres.filter(f => f.nom === nom);
    if (matching.length === 1) {
        document.getElementById('f_filiere_id').value = matching[0].id;
        blocClasse.style.display = '';
        filterClasses(matching[0].id);
    } else {
        // Plusieurs niveaux → sélecteur de niveau
        const niveauSel = document.getElementById('f_niveau_fil');
        niveauSel.innerHTML = '<option value="">— Choisir le niveau —</option>';
        matching.forEach(f => {
            const opt = document.createElement('option');
            opt.value = f.id;
            opt.textContent = f.niveau;
            niveauSel.appendChild(opt);
        });
        blocNiveau.classList.remove('d-none');
        blocClasse.style.display = 'none';
    }
}

function onNiveauFilChange(sel) {
    const filId     = sel.value;
    const blocClasse = document.getElementById('bloc_classe_col');
    document.getElementById('f_filiere_id').value = filId;
    if (filId) {
        blocClasse.style.display = '';
        filterClasses(filId);
    } else {
        blocClasse.style.display = 'none';
    }
}

function filterClasses(filiereId) {
    const sel = document.getElementById('f_classe');
    const cur = sel.value;
    sel.innerHTML = '<option value="">— Choisir —</option>';
    allClasses.forEach(c => {
        if (!filiereId || c.filiere_id == filiereId) {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = c.nom;
            if (c.id == cur) opt.selected = true;
            sel.appendChild(opt);
        }
    });
}

function editStudent(s) {
    document.getElementById('modalStudentTitle').innerHTML =
        '<i class="bi bi-pencil-square me-2 text-primary"></i>Modifier l\'Étudiant';
    document.getElementById('formAction').value   = 'edit';
    document.getElementById('studentId').value    = s.id;
    document.getElementById('f_matricule').value  = s.matricule        || '';
    document.getElementById('f_nom').value        = s.nom              || '';
    document.getElementById('f_prenom').value     = s.prenom           || '';
    document.getElementById('f_sexe').value       = s.sexe             || 'M';
    document.getElementById('f_dob').value        = s.date_naissance   || '';
    document.getElementById('f_lieu').value       = s.lieu_naissance   || '';
    document.getElementById('f_tel').value        = s.telephone        || '';
    document.getElementById('f_tel_tuteur').value = s.telephone_tuteur || '';

    // Niveau d'étude
    const niv = s.niveau_etude || '';
    if (niv && !niveauxStd.includes(niv)) {
        // Valeur personnalisée → sélectionner "Autre" et pré-remplir le champ texte
        document.getElementById('f_niveau_etude').value      = 'Autre';
        toggleAutreNiveau('Autre');
        document.getElementById('f_niveau_etude_autre').value = niv;
    } else {
        document.getElementById('f_niveau_etude').value = niv;
        toggleAutreNiveau(niv);
    }

    // Filière / Formation
    const blocClasse = document.getElementById('bloc_classe_col');
    const blocNiveau = document.getElementById('bloc_niveau_fil');
    if (s.formation_id) {
        document.getElementById('f_filiere_nom').value    = 'fa_' + s.formation_id;
        document.getElementById('f_formation_id').value   = s.formation_id;
        document.getElementById('f_filiere_id').value     = '';
        blocNiveau.classList.add('d-none');
        blocClasse.style.display = 'none';
    } else if (s.filiere_id) {
        const fil = allFilieres.find(f => f.id == s.filiere_id);
        if (fil) {
            document.getElementById('f_filiere_nom').value = 'nom_' + fil.nom;
            const matching = allFilieres.filter(f => f.nom === fil.nom);
            if (matching.length > 1) {
                // Pré-remplir le sélecteur de niveau
                const niveauSel = document.getElementById('f_niveau_fil');
                niveauSel.innerHTML = '<option value="">— Choisir le niveau —</option>';
                matching.forEach(f => {
                    const opt = document.createElement('option');
                    opt.value = f.id;
                    opt.textContent = f.niveau;
                    if (f.id == s.filiere_id) opt.selected = true;
                    niveauSel.appendChild(opt);
                });
                blocNiveau.classList.remove('d-none');
            } else {
                blocNiveau.classList.add('d-none');
            }
        }
        document.getElementById('f_filiere_id').value   = s.filiere_id;
        document.getElementById('f_formation_id').value = '';
        blocClasse.style.display = '';
        filterClasses(s.filiere_id);
        setTimeout(() => { document.getElementById('f_classe').value = s.classe_id || ''; }, 50);
    } else {
        document.getElementById('f_filiere_nom').value   = '';
        document.getElementById('f_filiere_id').value    = '';
        document.getElementById('f_formation_id').value  = '';
        blocNiveau.classList.add('d-none');
        blocClasse.style.display = '';
        filterClasses('');
    }

    const tc = s.type_cours || 'jour';
    document.getElementById('tc_jour').checked = (tc === 'jour');
    document.getElementById('tc_soir').checked = (tc === 'soir');
    document.getElementById('f_type_bourse').value = s.type_bourse || 'NB';

    // getOrCreateInstance évite de créer plusieurs instances sur le même élément
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalStudent')).show();
}

// ── Réinitialisation quand la modale s'ouvre via le bouton "Ajouter" ──────────
document.getElementById('modalStudent').addEventListener('show.bs.modal', function(e) {
    if (e.relatedTarget) {
        console.log('[DEBUG] Modale ouverte en mode Ajout');
        document.getElementById('modalStudentTitle').innerHTML =
            '<i class="bi bi-person-plus-fill me-2 text-success"></i>Ajouter un Étudiant';
        document.getElementById('formAction').value = 'add';
        document.getElementById('studentForm').reset();
        toggleAutreNiveau('');
        document.getElementById('f_filiere_nom').value      = '';
        document.getElementById('f_filiere_id').value       = '';
        document.getElementById('f_formation_id').value     = '';
        document.getElementById('f_filiere_nom_raw').value  = '';
        document.getElementById('bloc_niveau_fil').classList.add('d-none');
        document.getElementById('bloc_niveau_autre').classList.add('d-none');
        document.getElementById('f_niveau_autre').required  = false;
        document.getElementById('bloc_classe_col').style.display = '';
        filterClasses('');
        document.getElementById('f_matricule').value = nextMatricule;
    }
});

// ── Event delegation — Modifier & Supprimer ───────────────────────────────────
document.addEventListener('click', function(e) {

    // Bouton Modifier
    const btnEdit = e.target.closest('.btn-edit');
    if (btnEdit) {
        console.log('[DEBUG] Modifier cliqué, data-student =', btnEdit.dataset.student);
        try {
            const s = JSON.parse(btnEdit.dataset.student);
            console.log('[DEBUG] Données étudiant parsées :', s);
            editStudent(s);
        } catch (err) {
            console.error('[DEBUG] Erreur de parse JSON :', err);
            alert('Erreur lors du chargement des données de l\'étudiant.');
        }
        return;
    }

    // Bouton Supprimer
    const btnDel = e.target.closest('.btn-delete');
    if (btnDel) {
        const id  = btnDel.dataset.id;
        const nom = btnDel.dataset.nom;
        console.log('[DEBUG] Supprimer cliqué, id=' + id + ', nom=' + nom);
        deleteStudent(id, nom);
        return;
    }
});

function deleteStudent(id, nom) {
    if (confirm('Supprimer définitivement ' + nom + ' ?\n\nCette action est IRRÉVERSIBLE.')) {
        console.log('[DEBUG] Suppression confirmée, id=' + id);
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}

// Ouvrir le modal "Ajouter" automatiquement si ?add=1 dans l'URL
if (new URLSearchParams(window.location.search).get('add') === '1') {
    document.addEventListener('DOMContentLoaded', function() {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalStudent')).show();
    });
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
