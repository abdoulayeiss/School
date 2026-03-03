<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// Agrandir la colonne niveau_etude si besoin
try { $db->exec("ALTER TABLE students MODIFY COLUMN niveau_etude VARCHAR(100) NULL"); } catch(Exception $e) {}
// Ajouter formation_id si absent
try { $db->exec("ALTER TABLE students ADD COLUMN formation_id INT NULL AFTER classe_id"); } catch(Exception $e) {}
try { $db->exec("ALTER TABLE students ADD CONSTRAINT fk_ped_students_fa FOREIGN KEY (formation_id) REFERENCES formations_accelerees(id) ON DELETE SET NULL"); } catch(Exception $e) {}
// Ajouter duree_formation si absent
try { $db->exec("ALTER TABLE students ADD COLUMN duree_formation VARCHAR(20) NULL AFTER formation_id"); } catch(Exception $e) {}
// Ajouter nationalite si absent
try { $db->exec("ALTER TABLE students ADD COLUMN nationalite VARCHAR(80) NULL AFTER lieu_naissance"); } catch(Exception $e) {}

// ─── POST ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add' || $action === 'edit') {
        $niveauEtude = sanitize($_POST['niveau_etude'] ?? '');
        if ($niveauEtude === 'Autre') {
            $niveauEtude = sanitize($_POST['niveau_etude_autre'] ?? '') ?: 'Autre';
        }
        $prenom      = sanitize($_POST['prenom']           ?? '');
        $nom         = sanitize($_POST['nom']              ?? '');
        $dob         = $_POST['date_naissance']            ?: null;
        $lieu        = sanitize($_POST['lieu_naissance']   ?? '');
        $nationalite = sanitize($_POST['nationalite']      ?? '');
        $tel         = sanitize($_POST['telephone']        ?? '');
        $telTut      = sanitize($_POST['telephone_tuteur'] ?? '');
        $formationId    = (int)($_POST['formation_id'] ?? 0) ?: null;
        $classeId       = $formationId ? null : ((int)($_POST['classe_id'] ?? 0) ?: null);
        $dureeFormation = $formationId ? (sanitize($_POST['duree_formation'] ?? '') ?: null) : null;
        $typeCours      = in_array($_POST['type_cours'] ?? '', ['jour','soir']) ? $_POST['type_cours'] : null;

        if (empty($nom) || empty($prenom)) {
            setFlash('danger', 'Le nom et le prénom sont obligatoires.');
            header('Location: ' . $_SERVER['PHP_SELF']); exit;
        }

        try {
            if ($action === 'add') {
                $y   = date('Y');
                $seq = $db->query("SELECT MAX(CAST(SUBSTRING_INDEX(matricule,'-',-1) AS UNSIGNED)) FROM students WHERE matricule LIKE 'ISDB-{$y}-%'")->fetchColumn();
                $mat = 'ISDB-' . $y . '-' . str_pad((int)$seq + 1, 4, '0', STR_PAD_LEFT);
                $db->prepare("INSERT INTO students (matricule,nom,prenom,date_naissance,lieu_naissance,nationalite,niveau_etude,telephone,telephone_tuteur,classe_id,formation_id,duree_formation,type_cours,annee_scolaire,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)")
                   ->execute([$mat,$nom,$prenom,$dob,$lieu,$nationalite,$niveauEtude,$tel,$telTut,$classeId,$formationId,$dureeFormation,$typeCours,ANNEE_SCOLAIRE_ACTIVE]);
                logActivity('ADD_STUDENT','students',$db->lastInsertId(),"Ajout: $prenom $nom");
                setFlash('success', "$prenom $nom inscrit. Matricule : <strong>$mat</strong>");
            } else {
                $id = (int)$_POST['id'];
                $db->prepare("UPDATE students SET nom=?,prenom=?,date_naissance=?,lieu_naissance=?,nationalite=?,niveau_etude=?,telephone=?,telephone_tuteur=?,classe_id=?,formation_id=?,duree_formation=?,type_cours=? WHERE id=?")
                   ->execute([$nom,$prenom,$dob,$lieu,$nationalite,$niveauEtude,$tel,$telTut,$classeId,$formationId,$dureeFormation,$typeCours,$id]);
                logActivity('EDIT_STUDENT','students',$id,"Modif: $prenom $nom");
                setFlash('success', 'Étudiant modifié avec succès.');
            }
        } catch(PDOException $e) {
            setFlash('danger', 'Erreur : ' . $e->getMessage());
        }
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM students WHERE id=?")->execute([$id]);
        logActivity('DELETE_STUDENT','students',$id);
        setFlash('success', 'Étudiant supprimé définitivement.');
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }
}

// ─── Mode édition (?edit=ID) ──────────────────────────────────────────────────
$editId   = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
$editData = null;
if ($editId) {
    $stmt = $db->prepare("
        SELECT s.*, c.filiere_id, fa.intitule AS formation_nom
        FROM students s
        LEFT JOIN classes c ON c.id = s.classe_id
        LEFT JOIN formations_accelerees fa ON fa.id = s.formation_id
        WHERE s.id = ?
    ");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// ─── Chargement données ───────────────────────────────────────────────────────
$search  = sanitize($_GET['search']  ?? '');
$filtFil = (int)($_GET['filiere']    ?? 0);

$where = "WHERE s.is_active = 1"; $params = [];
if ($search) {
    $where  .= " AND (s.nom LIKE ? OR s.prenom LIKE ? OR s.matricule LIKE ?)";
    $params  = ["%$search%", "%$search%", "%$search%"];
}
if ($filtFil) { $where .= " AND f.id = ?"; $params[] = $filtFil; }

try {
    $stmt = $db->prepare("
        SELECT s.id, s.matricule, s.nom, s.prenom,
               s.date_naissance, s.lieu_naissance, s.nationalite, s.niveau_etude,
               s.telephone, s.telephone_tuteur,
               s.classe_id, c.nom AS classe_nom, c.niveau AS classe_niveau,
               f.id AS filiere_id, f.nom AS filiere_nom, f.niveau AS filiere_type,
               s.formation_id, fa.intitule AS formation_nom, s.duree_formation, s.type_cours
        FROM   students s
        LEFT JOIN classes  c ON c.id = s.classe_id
        LEFT JOIN filieres f ON f.id = c.filiere_id
        LEFT JOIN formations_accelerees fa ON fa.id = s.formation_id
        $where ORDER BY s.nom, s.prenom
    ");
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $filieres      = $db->query("SELECT id, nom, niveau FROM filieres ORDER BY FIELD(niveau,'BTS','CAP','Licence','Master'), nom")->fetchAll(PDO::FETCH_ASSOC);
    $classes       = $db->query("SELECT id, nom, filiere_id, niveau FROM classes WHERE annee_scolaire='" . ANNEE_SCOLAIRE_ACTIVE . "' ORDER BY filiere_id, niveau")->fetchAll(PDO::FETCH_ASSOC);
    $formationsAcc = $db->query("SELECT id, code, intitule FROM formations_accelerees WHERE is_active=1 ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $dbError  = $e->getMessage();
    $students = []; $filieres = []; $classes = []; $formationsAcc = [];
}

// Grouper filières par type pour les optgroups
$filByType = [];
foreach ($filieres as $f) $filByType[$f['niveau']][] = $f;

$pageTitle = 'Gestion des Étudiants';
$pageKey   = 'students';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>
<?php if (isset($dbError)): ?>
<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><strong>Erreur SQL :</strong> <?= htmlspecialchars($dbError) ?></div>
<?php endif; ?>

<!-- ══ HEADER ══ -->
<div class="card mb-4" style="background:linear-gradient(135deg,#1e3a5f 0%,#2563eb 60%,#7c3aed 100%);border:none;border-radius:16px">
    <div class="card-body py-4 px-4">
        <div class="row align-items-center g-3">
            <div class="col">
                <div class="d-flex align-items-center gap-3">
                    <div style="background:rgba(255,255,255,.15);border-radius:14px;width:54px;height:54px;display:flex;align-items:center;justify-content:center">
                        <i class="bi bi-mortarboard-fill" style="font-size:1.6rem;color:#fff"></i>
                    </div>
                    <div>
                        <h4 class="text-white fw-bold mb-0">Étudiants</h4>
                        <span style="color:rgba(255,255,255,.7);font-size:.82rem">ISDB &mdash; <?= ANNEE_SCOLAIRE_ACTIVE ?></span>
                    </div>
                </div>
            </div>
            <div class="col-auto">
                <div class="text-center" style="background:rgba(255,255,255,.12);border-radius:12px;padding:10px 24px">
                    <div class="text-white fw-bold" style="font-size:1.6rem"><?= count($students) ?></div>
                    <div style="color:rgba(255,255,255,.7);font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">Inscrits</div>
                </div>
            </div>
            <div class="col-auto">
                <button class="btn btn-light fw-semibold rounded-pill px-4 shadow-sm"
                        data-bs-toggle="modal" data-bs-target="#modalStudent">
                    <i class="bi bi-person-plus-fill me-2" style="color:#2563eb"></i>Inscrire un Étudiant
                </button>
            </div>
        </div>
    </div>
</div>

<?php if ($editData): ?>
<!-- ══ FORMULAIRE MODIFICATION INLINE ══ -->
<div class="card mb-4 shadow" style="border:none;border-radius:16px;overflow:hidden" id="formModif">
    <div style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:16px 24px">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-pencil-square text-white" style="font-size:1.1rem"></i>
                <h5 class="text-white fw-bold mb-0">
                    Modifier — <?= htmlspecialchars($editData['prenom'] . ' ' . $editData['nom']) ?>
                </h5>
                <span style="color:rgba(255,255,255,.65);font-size:.82rem">
                    &nbsp;·&nbsp; <?= htmlspecialchars($editData['matricule']) ?>
                </span>
            </div>
            <a href="?" class="btn-close btn-close-white" title="Annuler"></a>
        </div>
    </div>
    <div class="card-body p-4">
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id"     value="<?= $editData['id'] ?>">

            <!-- Identité -->
            <h6 class="fw-semibold mb-3" style="color:#2563eb"><i class="bi bi-person me-2"></i>Identité</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Prénom <span class="text-danger">*</span></label>
                    <input type="text" name="prenom" class="form-control" required
                           value="<?= htmlspecialchars($editData['prenom']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nom <span class="text-danger">*</span></label>
                    <input type="text" name="nom" class="form-control" required
                           value="<?= htmlspecialchars($editData['nom']) ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Date de naissance</label>
                    <input type="date" name="date_naissance" class="form-control"
                           value="<?= htmlspecialchars($editData['date_naissance'] ?? '') ?>">
                </div>
                <div class="col-md-7">
                    <label class="form-label small fw-semibold">Lieu de naissance</label>
                    <input type="text" name="lieu_naissance" class="form-control" placeholder="Ville, Pays"
                           value="<?= htmlspecialchars($editData['lieu_naissance'] ?? '') ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Nationalité</label>
                    <input type="text" name="nationalite" class="form-control" placeholder="Ex : Sénégalaise"
                           list="nationaliteList" autocomplete="off"
                           value="<?= htmlspecialchars($editData['nationalite'] ?? '') ?>">
                </div>
                <?php
                $niv      = $editData['niveau_etude'] ?? '';
                $niveauStd = ['BAC','Terminal','BFEM'];
                $isAutre   = $niv && !in_array($niv, $niveauStd);
                ?>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Niveau d'étude</label>
                    <select name="niveau_etude" class="form-select" id="e_niveau_etude"
                            onchange="toggleAutreEdit(this.value)">
                        <option value="">— Choisir —</option>
                        <option value="BAC"      <?= $niv === 'BAC'      ? 'selected' : '' ?>>BAC</option>
                        <option value="Terminal" <?= $niv === 'Terminal' ? 'selected' : '' ?>>Terminal</option>
                        <option value="BFEM"     <?= $niv === 'BFEM'     ? 'selected' : '' ?>>BFEM</option>
                        <option value="Autre"    <?= $isAutre            ? 'selected' : '' ?>>Autre (à préciser)</option>
                    </select>
                </div>
                <div class="col-md-6" id="e_blocAutre" style="display:<?= $isAutre ? '' : 'none' ?>">
                    <label class="form-label small fw-semibold">Préciser le niveau <span class="text-danger">*</span></label>
                    <input type="text" name="niveau_etude_autre" id="e_niveau_autre" class="form-control"
                           placeholder="Ex: DUT, BTS, Licence 1…"
                           value="<?= $isAutre ? htmlspecialchars($niv) : '' ?>"
                           <?= $isAutre ? 'required' : '' ?>>
                </div>
            </div>

            <!-- Contacts -->
            <h6 class="fw-semibold mb-3" style="color:#16a34a"><i class="bi bi-telephone me-2"></i>Contacts</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Téléphone personnel</label>
                    <div class="input-group">
                        <span class="input-group-text" style="background:#f0fdf4;border-color:#bbf7d0"><i class="bi bi-phone" style="color:#16a34a"></i></span>
                        <input type="tel" name="telephone" class="form-control"
                               value="<?= htmlspecialchars($editData['telephone'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Téléphone parent / tuteur</label>
                    <div class="input-group">
                        <span class="input-group-text" style="background:#f0fdf4;border-color:#bbf7d0"><i class="bi bi-people" style="color:#16a34a"></i></span>
                        <input type="tel" name="telephone_tuteur" class="form-control"
                               value="<?= htmlspecialchars($editData['telephone_tuteur'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <!-- Scolarité -->
            <h6 class="fw-semibold mb-3" style="color:#7c3aed"><i class="bi bi-mortarboard me-2"></i>Scolarité</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Filière souhaitée</label>
                    <select id="e_filiere" class="form-select" onchange="filtrerClassesEdit(this.value)">
                        <option value="">— Choisir une filière —</option>
                        <?php foreach ($filByType as $type => $list): ?>
                        <optgroup label="── <?= $type ?> ──">
                            <?php foreach ($list as $f): ?>
                            <option value="<?= $f['id'] ?>"
                                    <?= ($editData['filiere_id'] ?? '') == $f['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($f['nom']) ?>
                            </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endforeach; ?>
                        <?php if (!empty($formationsAcc)): ?>
                        <optgroup label="── Formations Accélérées ──">
                            <?php foreach ($formationsAcc as $fa): ?>
                            <option value="fa:<?= $fa['id'] ?>"
                                    <?= ($editData['formation_id'] ?? '') == $fa['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($fa['code'] . ' — ' . $fa['intitule']) ?>
                            </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endif; ?>
                    </select>
                    <input type="hidden" name="formation_id" id="e_formation_id"
                           value="<?= htmlspecialchars($editData['formation_id'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Classe</label>
                    <select name="classe_id" id="e_classe" class="form-select">
                        <?php
                        $curFiliere  = $editData['filiere_id']  ?? '';
                        $curClasse   = $editData['classe_id']   ?? '';
                        $curFA       = $editData['formation_id'] ?? '';
                        if ($curFA) {
                            $faName = $editData['formation_nom'] ?? 'Formation Accélérée';
                            echo '<option value="">' . htmlspecialchars($faName) . '</option>';
                        } elseif ($curFiliere) {
                            foreach ($classes as $c) {
                                if ($c['filiere_id'] == $curFiliere) {
                                    $sel = ($c['id'] == $curClasse) ? 'selected' : '';
                                    echo "<option value=\"{$c['id']}\" $sel>" . htmlspecialchars($c['nom']) . "</option>";
                                }
                            }
                        } else {
                            echo '<option value="">— Choisir d\'abord une filière —</option>';
                        }
                        ?>
                    </select>
                </div>
                <?php $curDuree = $editData['duree_formation'] ?? ''; ?>
                <div class="col-md-6" id="e_blocDuree" style="display:<?= $curFA ? '' : 'none' ?>">
                    <label class="form-label small fw-semibold">Durée de la formation</label>
                    <select name="duree_formation" id="e_duree" class="form-select">
                        <option value="">— Choisir une durée —</option>
                        <option value="3 mois"  <?= $curDuree==='3 mois'  ? 'selected':'' ?>>3 mois</option>
                        <option value="6 mois"  <?= $curDuree==='6 mois'  ? 'selected':'' ?>>6 mois</option>
                        <option value="7 mois"  <?= $curDuree==='7 mois'  ? 'selected':'' ?>>7 mois</option>
                        <option value="10 mois" <?= $curDuree==='10 mois' ? 'selected':'' ?>>10 mois</option>
                    </select>
                </div>
                <?php $curType = $editData['type_cours'] ?? ''; ?>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Type de cours</label>
                    <div class="d-flex gap-2">
                        <input type="radio" class="btn-check" name="type_cours" id="e_jour" value="jour" autocomplete="off" <?= $curType==='jour' ? 'checked':'' ?>>
                        <label class="btn btn-outline-warning fw-semibold rounded-pill px-4" for="e_jour">
                            <i class="bi bi-sun-fill me-2"></i>Jour
                        </label>
                        <input type="radio" class="btn-check" name="type_cours" id="e_soir" value="soir" autocomplete="off" <?= $curType==='soir' ? 'checked':'' ?>>
                        <label class="btn btn-outline-primary fw-semibold rounded-pill px-4" for="e_soir">
                            <i class="bi bi-moon-stars-fill me-2"></i>Soir
                        </label>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <a href="?" class="btn btn-light rounded-pill px-4">
                    <i class="bi bi-x-circle me-2"></i>Annuler
                </a>
                <button type="submit" class="btn text-white fw-semibold rounded-pill px-5"
                        style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                    <i class="bi bi-check-circle-fill me-2"></i>Enregistrer les modifications
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ══ RECHERCHE + FILTRE ══ -->
<div class="card mb-4 shadow-sm" style="border:none;border-radius:14px">
    <div class="card-body py-3 px-4">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text" style="background:#eff6ff;border-color:#bfdbfe;border-radius:10px 0 0 10px">
                        <i class="bi bi-search" style="color:#2563eb"></i>
                    </span>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                           class="form-control" placeholder="Nom, prénom ou matricule…"
                           style="border-left:0;border-color:#bfdbfe;border-radius:0 10px 10px 0">
                </div>
            </div>
            <div class="col-md-4">
                <select name="filiere" class="form-select" style="border-radius:10px;border-color:#bfdbfe">
                    <option value="">— Toutes les filières —</option>
                    <?php foreach ($filieres as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= $filtFil == $f['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($f['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-pill px-4">
                    <i class="bi bi-funnel me-1"></i>Filtrer
                </button>
                <?php if ($search || $filtFil): ?>
                <a href="?" class="btn btn-outline-secondary rounded-pill px-3">
                    <i class="bi bi-x-circle me-1"></i>Effacer
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- ══ TABLEAU ══ -->
<div class="card shadow-sm" style="border:none;border-radius:14px">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.9rem">
            <thead style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                <tr>
                    <th class="ps-4 text-white fw-semibold py-3" style="font-size:.8rem;letter-spacing:.05em">MATRICULE</th>
                    <th class="text-white fw-semibold" style="font-size:.8rem;letter-spacing:.05em">ÉTUDIANT</th>
                    <th class="text-white fw-semibold" style="font-size:.8rem;letter-spacing:.05em">CONTACTS</th>
                    <th class="text-white fw-semibold" style="font-size:.8rem;letter-spacing:.05em">FILIÈRE / CLASSE</th>
                    <th class="text-white fw-semibold text-center" style="font-size:.8rem;letter-spacing:.05em;width:100px">COURS</th>
                    <th class="text-white fw-semibold text-center pe-4" style="font-size:.8rem;letter-spacing:.05em;width:120px">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($students)): ?>
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-person-x" style="font-size:2.5rem;display:block;margin-bottom:.75rem;color:#cbd5e1"></i>
                        Aucun étudiant trouvé.
                        <div class="mt-3">
                            <button class="btn btn-primary rounded-pill px-4"
                                    data-bs-toggle="modal" data-bs-target="#modalStudent">
                                <i class="bi bi-plus-circle me-2"></i>Inscrire le premier étudiant
                            </button>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
            <?php foreach ($students as $s):
                // Badge couleur filière
                $niveauType = $s['filiere_type'] ?? '';
                $badgeStyle = match($niveauType) {
                    'BTS'     => 'background:#fef3c7;color:#d97706',
                    'Licence' => 'background:#dbeafe;color:#2563eb',
                    'Master'  => 'background:#ede9fe;color:#7c3aed',
                    'CAP'     => 'background:#ccfbf1;color:#0f766e',
                    default   => 'background:#f1f5f9;color:#64748b',
                };
                $btnData = json_encode([
                    'id'               => $s['id'],
                    'matricule'        => $s['matricule'],
                    'nom'              => $s['nom'],
                    'prenom'           => $s['prenom'],
                    'date_naissance'   => $s['date_naissance'],
                    'lieu_naissance'   => $s['lieu_naissance'],
                    'nationalite'      => $s['nationalite'],
                    'niveau_etude'     => $s['niveau_etude'],
                    'telephone'        => $s['telephone'],
                    'telephone_tuteur' => $s['telephone_tuteur'],
                    'classe_id'        => $s['classe_id'],
                    'filiere_id'       => $s['filiere_id'],
                    'filiere_nom'      => $s['filiere_nom'],
                    'filiere_type'     => $s['filiere_type'],
                    'classe_nom'       => $s['classe_nom'],
                    'formation_id'     => $s['formation_id'],
                    'formation_nom'    => $s['formation_nom'],
                    'duree_formation'  => $s['duree_formation'],
                    'type_cours'       => $s['type_cours'],
                ], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP);
            ?>
                <tr>
                    <td class="ps-4">
                        <code style="background:#eff6ff;color:#2563eb;padding:3px 8px;border-radius:6px;font-size:.82rem">
                            <?= htmlspecialchars($s['matricule']) ?>
                        </code>
                    </td>
                    <td>
                        <div class="fw-semibold" style="color:#1e293b">
                            <?= htmlspecialchars($s['prenom'] . ' ' . $s['nom']) ?>
                        </div>
                        <?php if ($s['niveau_etude']): ?>
                        <small class="text-muted d-block"><?= htmlspecialchars($s['niveau_etude']) ?></small>
                        <?php endif; ?>
                        <?php if ($s['date_naissance']): ?>
                        <small class="text-muted d-block" style="font-size:.75rem">
                            <i class="bi bi-calendar3 me-1"></i><?= htmlspecialchars(formatDate($s['date_naissance'])) ?>
                            <?= $s['lieu_naissance'] ? '· ' . htmlspecialchars($s['lieu_naissance']) : '' ?>
                        </small>
                        <?php endif; ?>
                        <?php if ($s['nationalite']): ?>
                        <small class="text-muted d-block" style="font-size:.75rem">
                            <i class="bi bi-flag me-1"></i><?= htmlspecialchars($s['nationalite']) ?>
                        </small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($s['telephone']): ?>
                        <div style="font-size:.84rem;color:#374151">
                            <i class="bi bi-phone me-1" style="color:#2563eb"></i><?= htmlspecialchars($s['telephone']) ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($s['telephone_tuteur']): ?>
                        <div style="font-size:.8rem;color:#94a3b8">
                            <i class="bi bi-people me-1"></i><?= htmlspecialchars($s['telephone_tuteur']) ?>
                        </div>
                        <?php endif; ?>
                        <?php if (!$s['telephone'] && !$s['telephone_tuteur']): ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($s['filiere_nom']): ?>
                        <span class="badge rounded-pill" style="<?= $badgeStyle ?>;font-size:.75rem;padding:4px 10px">
                            <?= htmlspecialchars($s['filiere_type'] ?? '') ?>
                        </span>
                        <div class="mt-1" style="font-size:.84rem;color:#374151;font-weight:600">
                            <?= htmlspecialchars(mb_substr($s['filiere_nom'], 0, 30)) ?>
                        </div>
                        <small class="text-muted"><?= htmlspecialchars($s['classe_nom'] ?? '—') ?></small>
                        <?php elseif ($s['formation_nom']): ?>
                        <span class="badge rounded-pill" style="background:#dcfce7;color:#16a34a;font-size:.75rem;padding:4px 10px">FA</span>
                        <div class="mt-1" style="font-size:.84rem;color:#374151;font-weight:600">
                            <?= htmlspecialchars(mb_substr($s['formation_nom'], 0, 30)) ?>
                        </div>
                        <?php if ($s['duree_formation']): ?>
                        <small class="text-muted"><i class="bi bi-clock me-1"></i><?= htmlspecialchars($s['duree_formation']) ?></small>
                        <?php else: ?>
                        <small class="text-muted">Formation Accélérée</small>
                        <?php endif; ?>
                        <?php else: ?>
                        <span class="text-muted">Non affecté</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php if ($s['type_cours'] === 'jour'): ?>
                        <span class="badge rounded-pill fw-semibold" style="background:#fef3c7;color:#d97706;font-size:.78rem;padding:5px 10px">
                            <i class="bi bi-sun-fill me-1"></i>Jour
                        </span>
                        <?php elseif ($s['type_cours'] === 'soir'): ?>
                        <span class="badge rounded-pill fw-semibold" style="background:#dbeafe;color:#2563eb;font-size:.78rem;padding:5px 10px">
                            <i class="bi bi-moon-stars-fill me-1"></i>Soir
                        </span>
                        <?php else: ?>
                        <span class="text-muted" style="font-size:.8rem">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center pe-4">
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-info" title="Voir les informations"
                                    data-student='<?= $btnData ?>'
                                    onclick="voirDetail(this)">
                                <i class="bi bi-eye"></i>
                            </button>
                            <a href="?edit=<?= $s['id'] ?>" class="btn btn-outline-primary" title="Modifier">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button class="btn btn-outline-danger" title="Supprimer"
                                    data-id="<?= $s['id'] ?>"
                                    data-nom="<?= htmlspecialchars($s['prenom'].' '.$s['nom'], ENT_QUOTES) ?>"
                                    onclick="supprimerEtudiant(this)">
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
</div>

<!-- Form suppression (caché) -->
<form id="formDelete" method="POST" style="display:none">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<!-- ══ MODAL INSCRIPTION / MODIFICATION ══ -->
<div class="modal fade" id="modalStudent" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border:none;border-radius:20px;overflow:hidden">
            <!-- Header -->
            <div style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:20px 28px">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-plus-fill text-white" style="font-size:1.2rem"></i>
                        <h5 id="modalTitle" class="text-white mb-0 fw-bold">Inscrire un Étudiant</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <!-- Body -->
            <div class="modal-body p-4" style="max-height:70vh;overflow-y:auto">
                <form id="studentForm" method="POST" novalidate>
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id"     id="studentId">

                    <!-- Matricule -->
                    <div class="mb-4 p-3 rounded-3 d-flex align-items-center gap-3" style="background:#eff6ff;border-left:4px solid #2563eb">
                        <i class="bi bi-tag-fill" style="color:#2563eb;font-size:1.1rem"></i>
                        <div>
                            <small class="text-muted d-block" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">Matricule</small>
                            <span class="fw-bold" style="color:#1e3a5f;font-size:.95rem">
                                Attribué automatiquement
                                <span class="badge ms-1" style="background:#dbeafe;color:#2563eb;font-size:.72rem;font-weight:500">ISDB-<?= date('Y') ?>-XXXX</span>
                            </span>
                        </div>
                    </div>

                    <!-- IDENTITÉ -->
                    <h6 class="fw-semibold mb-3" style="color:#2563eb">
                        <i class="bi bi-person me-2"></i>Identité
                    </h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Prénom <span class="text-danger">*</span></label>
                            <input type="text" name="prenom" id="f_prenom" class="form-control" required placeholder="Prénom">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" id="f_nom" class="form-control" required placeholder="Nom de famille">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Date de naissance</label>
                            <input type="date" name="date_naissance" id="f_dob" class="form-control">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Lieu de naissance</label>
                            <input type="text" name="lieu_naissance" id="f_lieu" class="form-control" placeholder="Ville, Pays">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Nationalité</label>
                            <input type="text" name="nationalite" id="f_nationalite" class="form-control" placeholder="Ex : Sénégalaise" list="nationaliteList" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Niveau d'étude</label>
                            <select name="niveau_etude" id="f_niveau_etude" class="form-select" onchange="toggleAutre(this.value)">
                                <option value="">— Choisir —</option>
                                <option value="BAC">BAC</option>
                                <option value="Terminal">Terminal</option>
                                <option value="BFEM">BFEM</option>
                                <option value="Autre">Autre (à préciser)</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="blocAutre" style="display:none">
                            <label class="form-label small fw-semibold">Préciser le niveau <span class="text-danger">*</span></label>
                            <input type="text" name="niveau_etude_autre" id="f_niveau_autre" class="form-control" placeholder="Ex: DUT, BTS, Licence 1…">
                        </div>
                    </div>

                    <!-- CONTACTS -->
                    <h6 class="fw-semibold mb-3" style="color:#16a34a">
                        <i class="bi bi-telephone me-2"></i>Contacts
                    </h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Téléphone personnel</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f0fdf4;border-color:#bbf7d0"><i class="bi bi-phone" style="color:#16a34a"></i></span>
                                <input type="tel" name="telephone" id="f_tel" class="form-control" placeholder="+221 7X XXX XX XX">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Téléphone parent / tuteur</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f0fdf4;border-color:#bbf7d0"><i class="bi bi-people" style="color:#16a34a"></i></span>
                                <input type="tel" name="telephone_tuteur" id="f_tel_tut" class="form-control" placeholder="+221 7X XXX XX XX">
                            </div>
                        </div>
                    </div>

                    <!-- SCOLARITÉ -->
                    <h6 class="fw-semibold mb-3" style="color:#7c3aed">
                        <i class="bi bi-mortarboard me-2"></i>Scolarité
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Filière souhaitée</label>
                            <select id="f_filiere" class="form-select" onchange="filtrerClasses(this.value)">
                                <option value="">— Choisir une filière —</option>
                                <?php foreach ($filByType as $type => $list): ?>
                                <optgroup label="── <?= $type ?> ──">
                                    <?php foreach ($list as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endforeach; ?>
                                <?php if (!empty($formationsAcc)): ?>
                                <optgroup label="── Formations Accélérées ──">
                                    <?php foreach ($formationsAcc as $fa): ?>
                                    <option value="fa:<?= $fa['id'] ?>"><?= htmlspecialchars($fa['code'] . ' — ' . $fa['intitule']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endif; ?>
                            </select>
                            <input type="hidden" name="formation_id" id="f_formation_id" value="">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Classe</label>
                            <select name="classe_id" id="f_classe" class="form-select">
                                <option value="">— Choisir d'abord une filière —</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="f_blocDuree" style="display:none">
                            <label class="form-label small fw-semibold">Durée de la formation</label>
                            <select name="duree_formation" id="f_duree" class="form-select">
                                <option value="">— Choisir une durée —</option>
                                <option value="3 mois">3 mois</option>
                                <option value="6 mois">6 mois</option>
                                <option value="7 mois">7 mois</option>
                                <option value="10 mois">10 mois</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Type de cours</label>
                            <div class="d-flex gap-2">
                                <input type="radio" class="btn-check" name="type_cours" id="f_jour" value="jour" autocomplete="off">
                                <label class="btn btn-outline-warning fw-semibold rounded-pill px-4" for="f_jour">
                                    <i class="bi bi-sun-fill me-2"></i>Jour
                                </label>
                                <input type="radio" class="btn-check" name="type_cours" id="f_soir" value="soir" autocomplete="off">
                                <label class="btn btn-outline-primary fw-semibold rounded-pill px-4" for="f_soir">
                                    <i class="bi bi-moon-stars-fill me-2"></i>Soir
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 justify-content-end mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn text-white fw-semibold rounded-pill px-5"
                                style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                            <i class="bi bi-check-circle-fill me-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ══ MODAL VOIR ══ -->
<div class="modal fade" id="modalVoir" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border:none;border-radius:20px;overflow:hidden">
            <div style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:20px 28px">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center">
                            <i class="bi bi-person-badge fs-5 text-white"></i>
                        </div>
                        <div>
                            <h5 id="voirNom" class="text-white mb-0 fw-bold">Fiche Étudiant</h5>
                            <small id="voirMatricule" style="color:rgba(255,255,255,.7)"></small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-4" id="voirBody"></div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- ══ DATALIST NATIONALITÉS ══ -->
<datalist id="nationaliteList">
    <option value="Afghane"><option value="Albanaise"><option value="Algérienne">
    <option value="Allemande"><option value="Américaine"><option value="Andorrane">
    <option value="Angolaise"><option value="Antiguaise et Barbudienne"><option value="Argentine">
    <option value="Arménienne"><option value="Australienne"><option value="Autrichienne">
    <option value="Azerbaïdjanaise"><option value="Bahamienne"><option value="Bahreïnienne">
    <option value="Bangladaise"><option value="Barbadienne"><option value="Bélarusse">
    <option value="Belge"><option value="Belizienne"><option value="Béninoise">
    <option value="Bhoutanaise"><option value="Bolivienne"><option value="Bosnienne">
    <option value="Botswanaise"><option value="Brésilienne"><option value="Britannique">
    <option value="Brunéienne"><option value="Bulgare"><option value="Burkinabée">
    <option value="Burundaise"><option value="Cambodgienne"><option value="Camerounaise">
    <option value="Canadienne"><option value="Cap-verdienne"><option value="Centrafricaine">
    <option value="Chilienne"><option value="Chinoise"><option value="Chypriote">
    <option value="Colombienne"><option value="Comorienne"><option value="Congolaise (Brazzaville)">
    <option value="Congolaise (Kinshasa)"><option value="Coréenne du Nord"><option value="Coréenne du Sud">
    <option value="Costaricaine"><option value="Croate"><option value="Cubaine">
    <option value="Danoise"><option value="Djiboutienne"><option value="Dominicaine">
    <option value="Dominiquaise"><option value="Égyptienne"><option value="Émiratie">
    <option value="Équatorienne"><option value="Érythréenne"><option value="Espagnole">
    <option value="Estonienne"><option value="Eswatinienne"><option value="Éthiopienne">
    <option value="Fidjienne"><option value="Finlandaise"><option value="Française">
    <option value="Gabonaise"><option value="Gambienne"><option value="Géorgienne">
    <option value="Ghanéenne"><option value="Grecque"><option value="Grenadienne">
    <option value="Guatémaltèque"><option value="Guinéenne"><option value="Guinéenne équatoriale">
    <option value="Guinéenne-Bissauienne"><option value="Guyanienne"><option value="Haïtienne">
    <option value="Hondurienne"><option value="Hongroise"><option value="Indienne">
    <option value="Indonésienne"><option value="Iranienne"><option value="Irakienne">
    <option value="Irlandaise"><option value="Islandaise"><option value="Israélienne">
    <option value="Italienne"><option value="Ivoirienne"><option value="Jamaïcaine">
    <option value="Japonaise"><option value="Jordanienne"><option value="Kazakhstanaise">
    <option value="Kényane"><option value="Kirghize"><option value="Kiribatienne">
    <option value="Koweïtienne"><option value="Laotienne"><option value="Lesothane">
    <option value="Lettonienne"><option value="Libanaise"><option value="Libérienne">
    <option value="Libyenne"><option value="Liechtensteinoise"><option value="Lituanienne">
    <option value="Luxembourgeoise"><option value="Macédonienne"><option value="Malgache">
    <option value="Malaisienne"><option value="Malawite"><option value="Maldivienne">
    <option value="Malienne"><option value="Maltaise"><option value="Marocaine">
    <option value="Marshallaise"><option value="Mauritanienne"><option value="Mauricienne">
    <option value="Mexicaine"><option value="Micronésienne"><option value="Moldave">
    <option value="Monégasque"><option value="Mongole"><option value="Monténégrine">
    <option value="Mozambicaine"><option value="Namibienne"><option value="Nauruane">
    <option value="Népalaise"><option value="Néo-zélandaise"><option value="Nicaraguayenne">
    <option value="Nigériane"><option value="Nigérienne"><option value="Norvégienne">
    <option value="Omanaise"><option value="Ougandaise"><option value="Ouzbèke">
    <option value="Pakistanaise"><option value="Palaosienne"><option value="Palestinienne">
    <option value="Panaméenne"><option value="Papouasienne-Néo-Guinéenne"><option value="Paraguayenne">
    <option value="Péruvienne"><option value="Philippinne"><option value="Polonaise">
    <option value="Portugaise"><option value="Qatarienne"><option value="Roumaine">
    <option value="Russe"><option value="Rwandaise"><option value="Saint-Kittsienne">
    <option value="Saint-Lucienne"><option value="Saint-Marinaise"><option value="Saint-Vincentaise">
    <option value="Salvadorienne"><option value="Samoanne"><option value="Santoméenne">
    <option value="Saoudienne"><option value="Sénégalaise"><option value="Serbe">
    <option value="Seychelloise"><option value="Sierra-léonaise"><option value="Singapourienne">
    <option value="Slovaque"><option value="Slovène"><option value="Somalienne">
    <option value="Soudanaise"><option value="Soudanaise du Sud"><option value="Sri-lankaise">
    <option value="Suédoise"><option value="Suisse"><option value="Surinamaise">
    <option value="Syrienne"><option value="Tadjike"><option value="Tanzanienne">
    <option value="Tchadienne"><option value="Tchèque"><option value="Thaïlandaise">
    <option value="Timoraise"><option value="Togolaise"><option value="Tongane">
    <option value="Trinidadienne et Tobagonaise"><option value="Tunisienne"><option value="Turkmène">
    <option value="Turque"><option value="Tuvaluane"><option value="Ukrainienne">
    <option value="Uruguayenne"><option value="Vanuataise"><option value="Vénézuélienne">
    <option value="Vietnamienne"><option value="Yéménite"><option value="Zambienne">
    <option value="Zimbabwéenne">
</datalist>

<?php
$_classesJson = json_encode(array_map(fn($c) => [
    'id'        => $c['id'],
    'nom'       => $c['nom'],
    'filiere_id'=> $c['filiere_id'],
    'niveau'    => $c['niveau'],
], $classes));
$_niveauxStd = json_encode(['BAC','Terminal','BFEM']);

$extraJS = <<<JS
<script>
const allClasses = {$_classesJson};
const niveauxStd = {$_niveauxStd};

// ── Afficher / masquer le champ "Autre" ───────────────────────────────────────
function toggleAutre(val) {
    const bloc  = document.getElementById('blocAutre');
    const input = document.getElementById('f_niveau_autre');
    const isA   = val === 'Autre';
    bloc.style.display = isA ? '' : 'none';
    input.required     = isA;
    if (!isA) input.value = '';
}

// ── Filtrer les classes selon la filière choisie ──────────────────────────────
function filtrerClasses(filiereId) {
    const sel    = document.getElementById('f_classe');
    const hidden = document.getElementById('f_formation_id');
    const cur    = sel.value;
    sel.innerHTML = '';
    hidden.value  = '';

    if (!filiereId) {
        sel.innerHTML = '<option value="">— Choisir d\'abord une filière —</option>';
        return;
    }
    // Formation Accélérée — la FA elle-même est la classe
    if (String(filiereId).startsWith('fa:')) {
        const faId = filiereId.split(':')[1];
        hidden.value = faId;
        const opt = document.querySelector('#f_filiere option[value="fa:' + faId + '"]');
        const nom = opt ? opt.textContent.trim() : 'Formation Accélérée';
        sel.innerHTML = '<option value="" selected>' + nom + '</option>';
        document.getElementById('f_blocDuree').style.display = '';
        return;
    }
    document.getElementById('f_blocDuree').style.display = 'none';
    document.getElementById('f_duree').value = '';
    const filtered = allClasses.filter(c => c.filiere_id == filiereId);
    if (!filtered.length) {
        sel.innerHTML = '<option value="">Aucune classe disponible</option>';
        return;
    }
    filtered.forEach(c => {
        const o = document.createElement('option');
        o.value       = c.id;
        o.textContent = c.nom;
        if (c.id == cur) o.selected = true;
        sel.appendChild(o);
    });
}

// ── Reset de la modale à l'ouverture ("Inscrire") ────────────────────────────
document.getElementById('modalStudent').addEventListener('show.bs.modal', function(e) {
    if (!e.relatedTarget) return;
    document.getElementById('modalTitle').textContent = 'Inscrire un Étudiant';
    document.getElementById('formAction').value       = 'add';
    document.getElementById('studentId').value        = '';
    document.getElementById('studentForm').reset();
    toggleAutre('');
    document.getElementById('f_filiere').value = '';
    filtrerClasses('');
    document.getElementById('f_blocDuree').style.display = 'none';
    document.getElementById('f_duree').value = '';
    document.getElementById('f_jour').checked = false;
    document.getElementById('f_soir').checked = false;
});

// ── Formulaire inline : toggle "Autre" ────────────────────────────────────────
function toggleAutreEdit(val) {
    const bloc  = document.getElementById('e_blocAutre');
    const input = document.getElementById('e_niveau_autre');
    if (!bloc) return;
    const isA = val === 'Autre';
    bloc.style.display = isA ? '' : 'none';
    input.required     = isA;
    if (!isA) input.value = '';
}

// ── Formulaire inline : filtrer classes selon filière ─────────────────────────
function filtrerClassesEdit(filiereId) {
    const sel    = document.getElementById('e_classe');
    const hidden = document.getElementById('e_formation_id');
    if (!sel) return;
    sel.innerHTML = '';
    if (hidden) hidden.value = '';

    if (!filiereId) {
        sel.innerHTML = '<option value="">— Choisir d\'abord une filière —</option>';
        return;
    }
    // Formation Accélérée — la FA elle-même est la classe
    if (String(filiereId).startsWith('fa:')) {
        const faId = filiereId.split(':')[1];
        if (hidden) hidden.value = faId;
        const opt = document.querySelector('#e_filiere option[value="fa:' + faId + '"]');
        const nom = opt ? opt.textContent.trim() : 'Formation Accélérée';
        sel.innerHTML = '<option value="" selected>' + nom + '</option>';
        const bd = document.getElementById('e_blocDuree');
        if (bd) bd.style.display = '';
        return;
    }
    const bdE = document.getElementById('e_blocDuree');
    if (bdE) { bdE.style.display = 'none'; document.getElementById('e_duree').value = ''; }
    const filtered = allClasses.filter(c => c.filiere_id == filiereId);
    if (!filtered.length) {
        sel.innerHTML = '<option value="">Aucune classe disponible</option>';
        return;
    }
    filtered.forEach(c => {
        const o = document.createElement('option');
        o.value = c.id; o.textContent = c.nom;
        sel.appendChild(o);
    });
}

// ── Scroll automatique vers le formulaire si ?edit= dans l'URL ───────────────
if (document.getElementById('formModif')) {
    document.getElementById('formModif').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// ── Supprimer avec confirmation ───────────────────────────────────────────────
function supprimerEtudiant(btn) {
    const nom = btn.dataset.nom;
    if (confirm('Supprimer l\'étudiant ' + nom + ' ?\\n\\nCette action est IRRÉVERSIBLE.')) {
        document.getElementById('deleteId').value = btn.dataset.id;
        document.getElementById('formDelete').submit();
    }
}

// ── Voir les informations détaillées ─────────────────────────────────────────
function voirDetail(btn) {
    var s;
    try { s = JSON.parse(btn.dataset.student); }
    catch(err) { alert('Impossible de charger les données.'); return; }

    document.getElementById('voirNom').textContent       = s.prenom + ' ' + s.nom;
    document.getElementById('voirMatricule').textContent = s.matricule || '';

    var niveauColors = { 'BTS': '#d97706', 'Licence': '#2563eb', 'Master': '#7c3aed', 'CAP': '#0f766e' };
    var couleur = niveauColors[s.filiere_type] || '#64748b';

    var scolHtml;
    if (s.filiere_nom) {
        scolHtml = '<span class="badge rounded-pill" style="background:' + couleur + '20;color:' + couleur + ';font-size:.8rem">' + (s.filiere_type || '') + '</span>' +
                   '<div class="mt-1 fw-semibold">' + s.filiere_nom + '</div>' +
                   '<small class="text-muted">' + (s.classe_nom || '—') + '</small>';
    } else if (s.formation_nom) {
        var dureeStr = s.duree_formation ? ' &nbsp;·&nbsp; <strong>' + s.duree_formation + '</strong>' : '';
        scolHtml = '<span class="badge rounded-pill" style="background:#dcfce7;color:#16a34a;font-size:.8rem">Formation Accélérée</span>' + dureeStr +
                   '<div class="mt-1 fw-semibold">' + s.formation_nom + '</div>';
    } else {
        scolHtml = '<span class="text-muted">Non affecté</span>';
    }

    document.getElementById('voirBody').innerHTML =
        '<h6 class="fw-semibold mb-3 d-flex align-items-center gap-2" style="color:#2563eb">' +
            '<i class="bi bi-person"></i> Identité' +
        '</h6>' +
        '<div class="row g-3 mb-4">' +
            '<div class="col-md-6">' +
                '<div class="p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0">' +
                    '<small class="text-muted d-block mb-1">Date de naissance</small>' +
                    '<strong>' + (s.date_naissance || '—') + '</strong>' +
                '</div>' +
            '</div>' +
            '<div class="col-md-6">' +
                '<div class="p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0">' +
                    '<small class="text-muted d-block mb-1">Lieu de naissance</small>' +
                    '<strong>' + (s.lieu_naissance || '—') + '</strong>' +
                '</div>' +
            '</div>' +
            '<div class="col-md-6">' +
                '<div class="p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0">' +
                    '<small class="text-muted d-block mb-1">Nationalité</small>' +
                    '<strong>' + (s.nationalite || '—') + '</strong>' +
                '</div>' +
            '</div>' +
            '<div class="col-md-6">' +
                '<div class="p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0">' +
                    "<small class=\"text-muted d-block mb-1\">Niveau d'étude</small>" +
                    '<strong>' + (s.niveau_etude || '—') + '</strong>' +
                '</div>' +
            '</div>' +
        '</div>' +
        '<h6 class="fw-semibold mb-3 d-flex align-items-center gap-2" style="color:#16a34a">' +
            '<i class="bi bi-telephone"></i> Contacts' +
        '</h6>' +
        '<div class="row g-3 mb-4">' +
            '<div class="col-md-6">' +
                '<div class="p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0">' +
                    '<small class="text-muted d-block mb-1">Téléphone personnel</small>' +
                    '<strong>' + (s.telephone || '—') + '</strong>' +
                '</div>' +
            '</div>' +
            '<div class="col-md-6">' +
                '<div class="p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0">' +
                    '<small class="text-muted d-block mb-1">Téléphone parent / tuteur</small>' +
                    '<strong>' + (s.telephone_tuteur || '—') + '</strong>' +
                '</div>' +
            '</div>' +
        '</div>' +
        '<h6 class="fw-semibold mb-3 d-flex align-items-center gap-2" style="color:#7c3aed">' +
            '<i class="bi bi-mortarboard"></i> Scolarité' +
        '</h6>' +
        '<div class="p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0">' +
            '<small class="text-muted d-block mb-2">Filière / Classe</small>' +
            scolHtml +
        '</div>' +
        (s.type_cours ? (
            '<div class="mt-3 p-3 rounded d-flex align-items-center gap-2" style="background:#f8fafc;border:1px solid #e2e8f0">' +
                '<small class="text-muted">Type de cours :</small>' +
                (s.type_cours === 'jour'
                    ? '<span class="badge rounded-pill" style="background:#fef3c7;color:#d97706;font-size:.85rem;padding:5px 12px"><i class="bi bi-sun-fill me-1"></i>Cours du Jour</span>'
                    : '<span class="badge rounded-pill" style="background:#dbeafe;color:#2563eb;font-size:.85rem;padding:5px 12px"><i class="bi bi-moon-stars-fill me-1"></i>Cours du Soir</span>') +
            '</div>'
        ) : '');

    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalVoir')).show();
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
