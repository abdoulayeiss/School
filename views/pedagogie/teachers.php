<?php
$pageTitle = 'Gestion des Professeurs';
$pageKey   = 'teachers';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('pedagogie', 'admin');

$db = Database::getInstance()->getConnection();

// Edit mode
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
                setFlash('success', 'Professeur modifié.');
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
                setFlash('success', 'Professeur ajouté.');
            }
            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
            exit;
        } catch (PDOException $e) {
            setFlash('danger', 'Erreur : ' . $e->getMessage());
        }
    }
}

if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    try {
        $db->prepare("DELETE FROM teachers WHERE id = ?")->execute([$deleteId]);
        logActivity('DELETE_TEACHER', 'teachers', $deleteId);
        setFlash('success', 'Professeur supprimé.');
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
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

$nbPermanent = count(array_filter($teachers, fn($t) => $t['type_contrat'] === 'permanent'));
$nbVacataire = count($teachers) - $nbPermanent;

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
            <!-- Stats -->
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
            <div class="col-auto">
                <button class="btn btn-light fw-semibold rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalProf">
                    <i class="bi bi-person-plus-fill me-2" style="color:#dc2626"></i>Ajouter un Professeur
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══ BARRE DE RECHERCHE ══ -->
<div class="card mb-4 shadow-sm" style="border:none;border-radius:14px">
    <div class="card-body py-3 px-4">
        <div class="row align-items-center g-3">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text" style="background:#eff6ff;border-color:#bfdbfe;border-radius:10px 0 0 10px">
                        <i class="bi bi-search" style="color:#2563eb"></i>
                    </span>
                    <input type="text" id="searchTeacher" class="form-control" placeholder="Rechercher un professeur..."
                           style="border-left:0;border-color:#bfdbfe;border-radius:0 10px 10px 0">
                </div>
            </div>
            <div class="col-auto">
                <div class="d-flex gap-2">
                    <button class="btn btn-sm rounded-pill filter-btn active" data-filter="all"
                            style="background:#1e3a5f;color:#fff;border:none;padding:6px 16px">Tous</button>
                    <button class="btn btn-sm rounded-pill filter-btn" data-filter="permanent"
                            style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;padding:6px 16px">Permanents</button>
                    <button class="btn btn-sm rounded-pill filter-btn" data-filter="vacataire"
                            style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;padding:6px 16px">Vacataires</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══ GRILLE DES PROFESSEURS ══ -->
<div class="row g-4" id="teacherGrid">
    <?php if (empty($teachers)): ?>
    <div class="col-12">
        <div class="card text-center py-5" style="border:2px dashed #e2e8f0;border-radius:16px;background:#fafafa">
            <div><i class="bi bi-person-x" style="font-size:3rem;color:#cbd5e1"></i></div>
            <p class="mt-3 text-muted">Aucun professeur enregistré dans le système.</p>
            <button class="btn btn-primary rounded-pill px-4 mx-auto" style="width:fit-content" data-bs-toggle="modal" data-bs-target="#modalProf">
                <i class="bi bi-plus-circle me-2"></i>Ajouter le premier professeur
            </button>
        </div>
    </div>
    <?php else: ?>
    <?php foreach ($teachers as $t):
        $isPerm   = $t['type_contrat'] === 'permanent';
        $initials = strtoupper(substr($t['prenom'],0,1) . substr($t['nom'],0,1));
        $avatarBg = $isPerm ? 'linear-gradient(135deg,#1e3a5f,#2563eb)' : 'linear-gradient(135deg,#991b1b,#dc2626)';
    ?>
    <div class="col-md-6 col-lg-4 teacher-card-wrap" data-contrat="<?= $t['type_contrat'] ?>">
        <div class="card h-100 shadow-sm" style="border:none;border-radius:16px;overflow:hidden;transition:transform .2s"
             onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
            <!-- Bandeau coloré en haut -->
            <div style="height:6px;background:<?= $isPerm ? 'linear-gradient(90deg,#2563eb,#1d4ed8)' : 'linear-gradient(90deg,#dc2626,#b91c1c)' ?>"></div>
            <div class="card-body p-4">
                <!-- En-tête de la carte -->
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div style="width:56px;height:56px;border-radius:14px;background:<?= $avatarBg ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:1.15rem;flex-shrink:0;box-shadow:0 4px 12px rgba(0,0,0,0.15)">
                        <?= $initials ?>
                    </div>
                    <div class="flex-grow-1 min-width-0">
                        <div class="fw-bold text-truncate" style="font-size:0.95rem;color:#1e293b">
                            <?= htmlspecialchars($t['prenom'] . ' ' . $t['nom']) ?>
                        </div>
                        <div style="font-size:0.75rem;color:#94a3b8"><?= htmlspecialchars($t['matricule']) ?></div>
                    </div>
                    <?php if ($isPerm): ?>
                    <span class="badge rounded-pill" style="background:#dbeafe;color:#1d4ed8;font-size:0.72rem;padding:5px 10px;flex-shrink:0">
                        <i class="bi bi-patch-check-fill me-1"></i>Permanent
                    </span>
                    <?php else: ?>
                    <span class="badge rounded-pill" style="background:#fee2e2;color:#b91c1c;font-size:0.72rem;padding:5px 10px;flex-shrink:0">
                        <i class="bi bi-clock me-1"></i>Vacataire
                    </span>
                    <?php endif; ?>
                </div>

                <!-- Infos -->
                <div style="background:#f8fafc;border-radius:10px;padding:12px;margin-bottom:12px">
                    <?php if (!empty($t['specialite'])): ?>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-mortarboard-fill" style="color:#2563eb;font-size:0.85rem;width:16px"></i>
                        <span style="font-size:0.84rem;color:#374151;font-weight:600"><?= htmlspecialchars($t['specialite']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($t['grade'])): ?>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-award-fill" style="color:#f59e0b;font-size:0.85rem;width:16px"></i>
                        <span style="font-size:0.82rem;color:#64748b"><?= htmlspecialchars($t['grade']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($t['telephone'])): ?>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-telephone-fill" style="color:#2563eb;font-size:0.85rem;width:16px"></i>
                        <span style="font-size:0.82rem;color:#64748b"><?= htmlspecialchars($t['telephone']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($t['email'])): ?>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-envelope-fill" style="color:#dc2626;font-size:0.85rem;width:16px"></i>
                        <span style="font-size:0.78rem;color:#64748b" class="text-truncate"><?= htmlspecialchars($t['email']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Cours assignés -->
                <?php if (!empty($t['enseignements'])): ?>
                <div style="font-size:0.78rem;color:#64748b;border-top:1px solid #f1f5f9;padding-top:10px;margin-top:4px">
                    <i class="bi bi-book me-1" style="color:#2563eb"></i>
                    <?= htmlspecialchars(mb_substr($t['enseignements'], 0, 60)) ?><?= mb_strlen($t['enseignements']) > 60 ? '...' : '' ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Pied de carte avec actions -->
            <div class="card-footer border-0 p-3" style="background:#f8fafc">
                <div class="d-flex gap-2">
                    <?php $tdData = json_encode([
                        'id'           => $t['id'],
                        'matricule'    => $t['matricule'],
                        'nom'          => $t['nom'],
                        'prenom'       => $t['prenom'],
                        'email'        => $t['email']        ?? '',
                        'telephone'    => $t['telephone']    ?? '',
                        'cni'          => $t['cni']          ?? '',
                        'specialite'   => $t['specialite']   ?? '',
                        'grade'        => $t['grade']        ?? '',
                        'type_contrat' => $t['type_contrat'] ?? 'vacataire',
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
                    <button class="btn btn-sm flex-grow-1 rounded-pill fw-semibold"
                            style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;font-size:0.82rem"
                            onclick="ouvrirEdition(this)"
                            data-teacher='<?= $tdData ?>'>
                        <i class="bi bi-pencil-fill me-1"></i>Modifier
                    </button>
                    <a href="?delete=<?= $t['id'] ?>" class="btn btn-sm rounded-pill fw-semibold"
                       style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;font-size:0.82rem"
                       onclick="return confirm('Supprimer <?= htmlspecialchars(addslashes($t['prenom'].' '.$t['nom'])) ?> ?')">
                        <i class="bi bi-trash-fill me-1"></i>Supprimer
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- ══ MODAL AJOUTER / MODIFIER ══ -->
<div class="modal fade" id="modalProf" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border:none;border-radius:20px;overflow:hidden">
            <div id="modalProfHeader" style="background:linear-gradient(135deg,#1e3a5f,#2563eb);padding:20px 28px">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-plus-fill text-white" style="font-size:1.2rem"></i>
                        <h5 id="modalProfTitre" class="text-white mb-0 fw-bold">Nouveau Professeur</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <form id="formProf" method="POST" novalidate>
                    <input type="hidden" name="teacher_id" id="modalTeacherId">

                    <div id="matriculeBlock" class="mb-3 p-3 rounded-3" style="background:#f1f5f9;border-left:4px solid #dc2626;display:none">
                        <small class="text-muted d-block" style="font-size:0.72rem;text-transform:uppercase">Matricule</small>
                        <div id="matriculeVal" class="fw-bold mt-1" style="color:#1e3a5f"></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Prénom <span class="text-danger">*</span></label>
                            <input type="text" name="prenom" id="mPrenom" class="form-control" style="border-radius:10px" required placeholder="Prénom">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" id="mNom" class="form-control" style="border-radius:10px" required placeholder="Nom de famille">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Email</label>
                            <div class="input-group">
                                <span class="input-group-text" style="border-radius:10px 0 0 10px;background:#f8fafc;border-color:#e2e8f0"><i class="bi bi-envelope" style="color:#2563eb"></i></span>
                                <input type="email" name="email" id="mEmail" class="form-control" style="border-left:0;border-radius:0 10px 10px 0" placeholder="adresse@email.com">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Téléphone</label>
                            <div class="input-group">
                                <span class="input-group-text" style="border-radius:10px 0 0 10px;background:#f8fafc;border-color:#e2e8f0"><i class="bi bi-telephone" style="color:#2563eb"></i></span>
                                <input type="tel" name="telephone" id="mTel" class="form-control" style="border-left:0;border-radius:0 10px 10px 0" placeholder="+225 07 XXXXXXXX">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">CNI</label>
                            <div class="input-group">
                                <span class="input-group-text" style="border-radius:10px 0 0 10px;background:#f8fafc;border-color:#e2e8f0"><i class="bi bi-credit-card-2-front" style="color:#2563eb"></i></span>
                                <input type="text" name="cni" id="mCni" class="form-control" style="border-left:0;border-radius:0 10px 10px 0" placeholder="Numéro CNI">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Spécialité / Matière</label>
                            <input type="text" name="specialite" id="mSpec" class="form-control" style="border-radius:10px" placeholder="Ex: Comptabilité, Informatique...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Grade</label>
                            <select name="grade" id="mGrade" class="form-select" style="border-radius:10px">
                                <option value="">— Sélectionner —</option>
                                <option>Maître</option>
                                <option>Maître Assistant</option>
                                <option>Assistant</option>
                                <option>Vacataire</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;color:#374151">Type de contrat</label>
                            <div class="d-flex gap-3 mt-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type_contrat" id="mPerm" value="permanent">
                                    <label class="form-check-label fw-semibold" for="mPerm" style="color:#2563eb">Permanent</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type_contrat" id="mVac" value="vacataire" checked>
                                    <label class="form-check-label fw-semibold" for="mVac" style="color:#dc2626">Vacataire</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Boutons -->
                    <div class="d-flex gap-2 justify-content-end mt-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="save_teacher" id="btnSaveProf"
                                class="btn text-white fw-semibold rounded-pill px-5"
                                style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                            <i class="bi bi-check-circle-fill me-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$extraJS = <<<'JSCODE'
<script>

// ── Reset modale quand on ouvre via le bouton "Ajouter un Professeur" ──────────
document.getElementById('modalProf').addEventListener('show.bs.modal', function(e) {
    if (e.relatedTarget) {
        document.getElementById('modalProfTitre').textContent = 'Nouveau Professeur';
        document.getElementById('modalTeacherId').value       = '';
        document.getElementById('matriculeBlock').style.display = 'none';
        document.getElementById('formProf').reset();
        document.getElementById('mVac').checked = true;
    }
});

// ── Ouvre la modale en mode Modification ──────────────────────────────────────
function ouvrirEdition(btn) {
    let s;
    try {
        s = JSON.parse(btn.dataset.teacher);
    } catch (err) {
        console.error('[DEBUG] Erreur parse data-teacher :', err);
        alert('Impossible de charger les données du professeur.');
        return;
    }
    console.log('[DEBUG] Modifier professeur :', s);

    // Titre de la modale
    document.getElementById('modalProfTitre').textContent = 'Modifier — ' + s.prenom + ' ' + s.nom;

    // ID caché (pour le POST)
    document.getElementById('modalTeacherId').value = s.id;

    // Afficher le matricule en lecture seule
    document.getElementById('matriculeBlock').style.display = '';
    document.getElementById('matriculeVal').textContent     = s.matricule || '';

    // Remplir les champs du formulaire
    document.getElementById('mPrenom').value = s.prenom     || '';
    document.getElementById('mNom').value    = s.nom        || '';
    document.getElementById('mEmail').value  = s.email      || '';
    document.getElementById('mTel').value    = s.telephone  || '';
    document.getElementById('mCni').value    = s.cni        || '';
    document.getElementById('mSpec').value   = s.specialite || '';
    document.getElementById('mGrade').value  = s.grade      || '';

    // Radios type de contrat
    document.getElementById('mPerm').checked = (s.type_contrat === 'permanent');
    document.getElementById('mVac').checked  = (s.type_contrat !== 'permanent');

    // Ouvrir la modale
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProf')).show();
}

// ── Recherche live ─────────────────────────────────────────────────────────────
document.getElementById('searchTeacher').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.teacher-card-wrap').forEach(card => {
        card.style.display = card.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// ── Filtres Tous / Permanents / Vacataires ─────────────────────────────────────
document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filter-btn').forEach(b => {
            b.style.background = b.dataset.filter === 'permanent' ? '#eff6ff' : b.dataset.filter === 'vacataire' ? '#fef2f2' : '#eff6ff';
            b.style.color      = b.dataset.filter === 'permanent' ? '#2563eb' : b.dataset.filter === 'vacataire' ? '#dc2626' : '#2563eb';
            b.classList.remove('active');
        });
        this.style.background = '#1e3a5f';
        this.style.color      = '#fff';
        this.classList.add('active');

        const filter = this.dataset.filter;
        document.querySelectorAll('.teacher-card-wrap').forEach(card => {
            card.style.display = (filter === 'all' || card.dataset.contrat === filter) ? '' : 'none';
        });
    });
});

</script>
JSCODE;
?>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
