<?php
$pageTitle = 'Gestion des Professeurs';
$pageKey   = 'teachers';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// Fetch teachers (after POST so redirect happens first)
$editId   = null;
$editData = null;
if (isset($_GET['edit']) && $_GET['edit'] !== 'new') {
    $editId = (int)$_GET['edit'];
    $stmt   = $db->prepare("SELECT * FROM teachers WHERE id = ?");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch();
}

// Detect cni column
$hasCni = false;
try {
    $col    = $db->query("SHOW COLUMNS FROM teachers LIKE 'cni'")->fetch();
    $hasCni = (bool)$col;
} catch (Exception $e) { $hasCni = false; }

// POST — save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_teacher'])) {
    $nom          = sanitize($_POST['nom'] ?? '');
    $prenom       = sanitize($_POST['prenom'] ?? '');
    $email        = sanitize($_POST['email'] ?? '');
    $telephone    = sanitize($_POST['telephone'] ?? '');
    $cni          = sanitize($_POST['cni'] ?? '');
    $specialite   = sanitize($_POST['specialite'] ?? '');
    $grade        = sanitize($_POST['grade'] ?? '');
    $type_contrat = sanitize($_POST['type_contrat'] ?? 'vacataire');
    $teacherId    = isset($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;

    if (empty($nom) || empty($prenom)) {
        setFlash('danger', 'Le nom et le prénom sont requis.');
    } else {
        try {
            if ($teacherId) {
                if ($hasCni) {
                    $stmt = $db->prepare("UPDATE teachers SET nom=?,prenom=?,email=?,telephone=?,cni=?,specialite=?,grade=?,type_contrat=? WHERE id=?");
                    $stmt->execute([$nom,$prenom,$email,$telephone,$cni,$specialite,$grade,$type_contrat,$teacherId]);
                } else {
                    $stmt = $db->prepare("UPDATE teachers SET nom=?,prenom=?,email=?,telephone=?,specialite=?,grade=?,type_contrat=? WHERE id=?");
                    $stmt->execute([$nom,$prenom,$email,$telephone,$specialite,$grade,$type_contrat,$teacherId]);
                }
                logActivity('UPDATE_TEACHER', 'teachers', $teacherId);
                setFlash('success', 'Professeur modifié avec succès.');
            } else {
                $matricule = 'PROF-' . date('YmdHis');
                if ($hasCni) {
                    $stmt = $db->prepare("INSERT INTO teachers (matricule,nom,prenom,email,telephone,cni,specialite,grade,type_contrat) VALUES (?,?,?,?,?,?,?,?,?)");
                    $stmt->execute([$matricule,$nom,$prenom,$email,$telephone,$cni,$specialite,$grade,$type_contrat]);
                } else {
                    $stmt = $db->prepare("INSERT INTO teachers (matricule,nom,prenom,email,telephone,specialite,grade,type_contrat) VALUES (?,?,?,?,?,?,?,?)");
                    $stmt->execute([$matricule,$nom,$prenom,$email,$telephone,$specialite,$grade,$type_contrat]);
                }
                logActivity('CREATE_TEACHER', 'teachers', $db->lastInsertId());
                setFlash('success', 'Professeur ajouté avec succès.');
            }
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } catch (PDOException $e) {
            setFlash('danger', 'Erreur : ' . $e->getMessage());
        }
    }
}

// GET — delete
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    try {
        $db->prepare("DELETE FROM teachers WHERE id = ?")->execute([$deleteId]);
        logActivity('DELETE_TEACHER', 'teachers', $deleteId);
        setFlash('success', 'Professeur supprimé.');
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        setFlash('danger', 'Erreur suppression : ' . $e->getMessage());
    }
}

// Load list
$teachers = $db->query(
    "SELECT t.*, GROUP_CONCAT(CONCAT(m.libelle,' (',c.nom,')') SEPARATOR ', ') AS enseignements
     FROM teachers t
     LEFT JOIN enseignements e ON e.teacher_id = t.id AND e.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
     LEFT JOIN matieres m ON m.id = e.matiere_id
     LEFT JOIN classes c  ON c.id = e.classe_id
     GROUP BY t.id ORDER BY t.nom, t.prenom"
)->fetchAll();

$nbPermanent  = count(array_filter($teachers, fn($t) => $t['type_contrat'] === 'permanent'));
$nbVacataire  = count($teachers) - $nbPermanent;

require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- ══ BANNIÈRE HEADER ══ -->
<div class="card mb-4" style="background:linear-gradient(135deg,#1e3a5f 0%,#2563eb 55%,#dc2626 100%);border:none;border-radius:16px;overflow:hidden">
    <div class="card-body py-4 px-4">
        <div class="row align-items-center g-3">
            <div class="col">
                <div class="d-flex align-items-center gap-3">
                    <div style="background:rgba(255,255,255,0.15);border-radius:14px;width:54px;height:54px;display:flex;align-items:center;justify-content:center">
                        <i class="bi bi-person-workspace" style="font-size:1.6rem;color:#fff"></i>
                    </div>
                    <div>
                        <h4 class="text-white fw-bold mb-0">Corps Enseignant</h4>
                        <span style="color:rgba(255,255,255,0.7);font-size:0.82rem">ISDB &mdash; Année <?= ANNEE_SCOLAIRE_ACTIVE ?></span>
                    </div>
                </div>
            </div>
            <!-- Compteurs -->
            <div class="col-auto d-flex gap-3">
                <div class="text-center" style="background:rgba(255,255,255,0.12);border-radius:12px;padding:10px 20px">
                    <div class="text-white fw-bold" style="font-size:1.6rem"><?= count($teachers) ?></div>
                    <div style="color:rgba(255,255,255,0.7);font-size:0.72rem;text-transform:uppercase;letter-spacing:.05em">Total</div>
                </div>
                <div class="text-center" style="background:rgba(255,255,255,0.12);border-radius:12px;padding:10px 20px">
                    <div style="color:#86efac;font-weight:700;font-size:1.6rem"><?= $nbPermanent ?></div>
                    <div style="color:rgba(255,255,255,0.7);font-size:0.72rem;text-transform:uppercase;letter-spacing:.05em">Permanents</div>
                </div>
                <div class="text-center" style="background:rgba(255,255,255,0.12);border-radius:12px;padding:10px 20px">
                    <div style="color:#fca5a5;font-weight:700;font-size:1.6rem"><?= $nbVacataire ?></div>
                    <div style="color:rgba(255,255,255,0.7);font-size:0.72rem;text-transform:uppercase;letter-spacing:.05em">Vacataires</div>
                </div>
            </div>
            <?php if (!$editId): ?>
            <div class="col-auto">
                <a href="?edit=new" class="btn btn-light fw-semibold rounded-pill px-4 shadow-sm">
                    <i class="bi bi-person-plus-fill me-2" style="color:#dc2626"></i>Ajouter un Professeur
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- ══ FORMULAIRE ══ -->
    <div class="col-lg-4">
        <div class="card shadow-sm" style="border:none;border-radius:16px;overflow:hidden">
            <!-- En-tête coloré selon mode -->
            <div style="background:<?= $editId ? 'linear-gradient(135deg,#991b1b,#dc2626)' : 'linear-gradient(135deg,#1e3a5f,#2563eb)' ?>;padding:18px 20px">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi <?= $editId ? 'bi-pencil-square' : 'bi-person-plus-fill' ?>" style="color:#fff;font-size:1.1rem"></i>
                    <span class="text-white fw-semibold"><?= $editId ? 'Modifier le Professeur' : 'Nouveau Professeur' ?></span>
                </div>
            </div>
            <div class="card-body p-4">
                <form method="POST" novalidate>
                    <?php if ($editId !== null && $editId !== 'new'): ?>
                    <input type="hidden" name="teacher_id" value="<?= $editId ?>">
                    <div class="mb-3 p-3 rounded-3" style="background:#f1f5f9;border-left:4px solid #dc2626">
                        <small class="text-muted d-block" style="font-size:0.72rem;text-transform:uppercase;letter-spacing:.04em">Matricule</small>
                        <div class="fw-bold mt-1" style="font-size:0.9rem;color:#1e3a5f"><?= htmlspecialchars($editData['matricule'] ?? '') ?></div>
                    </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Prénom <span class="text-danger">*</span></label>
                        <input type="text" name="prenom" class="form-control" style="border-radius:10px"
                               value="<?= htmlspecialchars($editData['prenom'] ?? '') ?>" required placeholder="Prénom du professeur">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Nom <span class="text-danger">*</span></label>
                        <input type="text" name="nom" class="form-control" style="border-radius:10px"
                               value="<?= htmlspecialchars($editData['nom'] ?? '') ?>" required placeholder="Nom de famille">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Email</label>
                        <div class="input-group">
                            <span class="input-group-text" style="border-radius:10px 0 0 10px;background:#f8fafc;border-color:#e2e8f0"><i class="bi bi-envelope" style="color:#2563eb"></i></span>
                            <input type="email" name="email" class="form-control" style="border-radius:0 10px 10px 0;border-left:0"
                                   value="<?= htmlspecialchars($editData['email'] ?? '') ?>" placeholder="adresse@email.com">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Téléphone</label>
                        <div class="input-group">
                            <span class="input-group-text" style="border-radius:10px 0 0 10px;background:#f8fafc;border-color:#e2e8f0"><i class="bi bi-telephone" style="color:#2563eb"></i></span>
                            <input type="tel" name="telephone" class="form-control" style="border-radius:0 10px 10px 0;border-left:0"
                                   value="<?= htmlspecialchars($editData['telephone'] ?? '') ?>" placeholder="+225 07 XXXXXXXX">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">CNI</label>
                        <div class="input-group">
                            <span class="input-group-text" style="border-radius:10px 0 0 10px;background:#f8fafc;border-color:#e2e8f0"><i class="bi bi-credit-card-2-front" style="color:#2563eb"></i></span>
                            <input type="text" name="cni" class="form-control" style="border-radius:0 10px 10px 0;border-left:0"
                                   value="<?= htmlspecialchars($editData['cni'] ?? '') ?>" placeholder="Numéro CNI">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Spécialité / Matière</label>
                        <input type="text" name="specialite" class="form-control" style="border-radius:10px"
                               value="<?= htmlspecialchars($editData['specialite'] ?? '') ?>" placeholder="Ex: Comptabilité, Informatique...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Grade</label>
                        <select name="grade" class="form-select" style="border-radius:10px">
                            <option value="">— Sélectionner —</option>
                            <?php foreach (['Maître','Maître Assistant','Assistant','Vacataire'] as $g): ?>
                            <option <?= ($editData['grade'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Type de contrat</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type_contrat" id="perm" value="permanent"
                                    <?= ($editData['type_contrat'] ?? 'vacataire') === 'permanent' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="perm" style="color:#2563eb;font-weight:600">Permanent</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type_contrat" id="vac" value="vacataire"
                                    <?= ($editData['type_contrat'] ?? 'vacataire') === 'vacataire' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="vac" style="color:#dc2626;font-weight:600">Vacataire</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" name="save_teacher"
                                class="btn fw-semibold flex-grow-1 text-white rounded-pill"
                                style="background:<?= $editId ? '#dc2626' : '#2563eb' ?>">
                            <i class="bi bi-<?= $editId ? 'check-circle-fill' : 'plus-circle-fill' ?> me-2"></i>
                            <?= $editId ? 'Mettre à jour' : 'Enregistrer' ?>
                        </button>
                        <?php if ($editId !== null): ?>
                        <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-outline-secondary rounded-pill px-4">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ══ TABLEAU DES PROFESSEURS ══ -->
    <div class="col-lg-8">
        <div class="card shadow-sm" style="border:none;border-radius:16px;overflow:hidden">
            <div style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:16px 20px">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-table text-white"></i>
                        <span class="text-white fw-semibold">Liste des Professeurs</span>
                        <span class="badge rounded-pill" style="background:rgba(255,255,255,0.25);font-size:0.78rem"><?= count($teachers) ?></span>
                    </div>
                    <!-- Recherche inline -->
                    <div style="position:relative;width:240px">
                        <i class="bi bi-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:rgba(255,255,255,0.6);font-size:0.85rem"></i>
                        <input type="text" id="searchTeacher" placeholder="Rechercher..." class="form-control form-control-sm"
                               style="padding-left:34px;border-radius:20px;background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);color:#fff">
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="teacherTable">
                        <thead style="background:#f8fafc">
                            <tr>
                                <th style="font-size:0.8rem;color:#64748b;font-weight:600;padding:14px 16px">PROFESSEUR</th>
                                <th style="font-size:0.8rem;color:#64748b;font-weight:600">SPÉCIALITÉ</th>
                                <th style="font-size:0.8rem;color:#64748b;font-weight:600">CONTACT</th>
                                <th style="font-size:0.8rem;color:#64748b;font-weight:600">CONTRAT</th>
                                <th style="font-size:0.8rem;color:#64748b;font-weight:600;width:100px">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($teachers)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x" style="font-size:2.5rem;color:#cbd5e1"></i>
                                    <p class="mt-2 mb-0">Aucun professeur enregistré</p>
                                    <a href="?edit=new" class="btn btn-sm btn-primary rounded-pill mt-3">Ajouter le premier</a>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($teachers as $t):
                                $isPerm = $t['type_contrat'] === 'permanent';
                                $initials = strtoupper(substr($t['prenom'],0,1) . substr($t['nom'],0,1));
                            ?>
                            <tr class="teacher-row" style="border-bottom:1px solid #f1f5f9">
                                <td style="padding:14px 16px">
                                    <div class="d-flex align-items-center gap-3">
                                        <div style="width:42px;height:42px;border-radius:12px;background:<?= $isPerm ? 'linear-gradient(135deg,#1e3a5f,#2563eb)' : 'linear-gradient(135deg,#991b1b,#dc2626)' ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:0.9rem;flex-shrink:0">
                                            <?= $initials ?>
                                        </div>
                                        <div>
                                            <div class="fw-semibold" style="font-size:0.9rem;color:#1e293b">
                                                <?= htmlspecialchars($t['prenom'] . ' ' . $t['nom']) ?>
                                            </div>
                                            <div style="font-size:0.75rem;color:#94a3b8"><?= htmlspecialchars($t['matricule']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($t['specialite'])): ?>
                                    <span style="font-size:0.85rem;color:#374151"><?= htmlspecialchars($t['specialite']) ?></span>
                                    <?php if (!empty($t['grade'])): ?>
                                    <div style="font-size:0.75rem;color:#94a3b8"><?= htmlspecialchars($t['grade']) ?></div>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <span class="text-muted" style="font-size:0.82rem">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($t['telephone'])): ?>
                                    <div style="font-size:0.82rem"><i class="bi bi-telephone me-1" style="color:#2563eb"></i><?= htmlspecialchars($t['telephone']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($t['email'])): ?>
                                    <div style="font-size:0.78rem;color:#64748b"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($t['email']) ?></div>
                                    <?php endif; ?>
                                    <?php if (empty($t['telephone']) && empty($t['email'])): ?>
                                    <span class="text-muted" style="font-size:0.82rem">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isPerm): ?>
                                    <span class="badge rounded-pill" style="background:#dbeafe;color:#1d4ed8;padding:6px 12px;font-size:0.78rem">
                                        <i class="bi bi-patch-check-fill me-1"></i>Permanent
                                    </span>
                                    <?php else: ?>
                                    <span class="badge rounded-pill" style="background:#fee2e2;color:#b91c1c;padding:6px 12px;font-size:0.78rem">
                                        <i class="bi bi-clock me-1"></i>Vacataire
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="?edit=<?= $t['id'] ?>" class="btn btn-sm rounded-3" title="Modifier"
                                           style="background:#eff6ff;color:#2563eb;border:none;width:34px;height:34px;display:flex;align-items:center;justify-content:center">
                                            <i class="bi bi-pencil-fill" style="font-size:0.78rem"></i>
                                        </a>
                                        <a href="?delete=<?= $t['id'] ?>" class="btn btn-sm rounded-3" title="Supprimer"
                                           style="background:#fef2f2;color:#dc2626;border:none;width:34px;height:34px;display:flex;align-items:center;justify-content:center"
                                           onclick="return confirm('Supprimer le professeur <?= htmlspecialchars(addslashes($t['prenom'].' '.$t['nom'])) ?> ?')">
                                            <i class="bi bi-trash-fill" style="font-size:0.78rem"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Attribution cours -->
        <div class="card mt-4 shadow-sm" style="border:none;border-radius:16px;overflow:hidden">
            <div style="background:linear-gradient(135deg,#7c3aed,#6d28d9);padding:14px 20px">
                <span class="text-white fw-semibold"><i class="bi bi-book-fill me-2"></i>Attribution des Cours</span>
            </div>
            <div class="card-body py-3 px-4">
                <p class="text-muted mb-0" style="font-size:0.88rem">
                    Pour attribuer des matières aux professeurs par classe, utilisez le module
                    <strong>Enseignements</strong> dans la section pédagogie.
                </p>
            </div>
        </div>
    </div>
</div>

<?php
$extraJS = <<<'JS'
// Recherche dans le tableau
document.getElementById('searchTeacher').addEventListener('input', function() {
    const term = this.value.toLowerCase();
    document.querySelectorAll('#teacherTable .teacher-row').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(term) ? '' : 'none';
    });
});
// Placeholder couleur
document.getElementById('searchTeacher').addEventListener('focus', function() {
    this.style.color = '#fff';
});
JS;
?>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
