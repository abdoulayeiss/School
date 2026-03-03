<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// ── Migrations silencieuses ────────────────────────────────────────────────
try { $db->exec("ALTER TABLE users ADD COLUMN telephone VARCHAR(20)  NULL AFTER email"); }     catch(Exception $e) {}
try { $db->exec("ALTER TABLE users ADD COLUMN photo     VARCHAR(255) NULL AFTER telephone"); } catch(Exception $e) {}
try { $db->exec("ALTER TABLE users ADD COLUMN bio       TEXT         NULL AFTER photo"); }     catch(Exception $e) {}

// ── POST — traité AVANT tout envoi HTML ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_info') {
        $prenom = sanitize($_POST['prenom']    ?? '');
        $nom    = sanitize($_POST['nom']       ?? '');
        $email  = sanitize($_POST['email']     ?? '');
        $tel    = sanitize($_POST['telephone'] ?? '');
        $bio    = sanitize($_POST['bio']       ?? '');

        if (empty($prenom) || empty($nom) || empty($email)) {
            setFlash('danger', 'Prénom, nom et email sont obligatoires.');
        } else {
            $chk = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $chk->execute([$email, $_SESSION['user_id']]);
            if ($chk->fetch()) {
                setFlash('danger', 'Cet email est déjà utilisé par un autre compte.');
            } else {
                $db->prepare("UPDATE users SET prenom=?,nom=?,email=?,telephone=?,bio=? WHERE id=?")
                   ->execute([$prenom, $nom, $email, $tel ?: null, $bio ?: null, $_SESSION['user_id']]);
                $_SESSION['user_nom']    = $nom;
                $_SESSION['user_prenom'] = $prenom;
                $_SESSION['user_email']  = $email;
                logActivity('EDIT_PROFILE', 'users', $_SESSION['user_id'], 'Mise à jour profil');
                setFlash('success', 'Profil mis à jour avec succès.');
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }

    if ($action === 'upload_photo') {
        $uploadDir = __DIR__ . '/../assets/uploads/profiles/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $file = $_FILES['photo'] ?? null;
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $finfo   = finfo_open(FILEINFO_MIME_TYPE);
            $mime    = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime, $allowed)) {
                setFlash('danger', 'Format non accepté. Utilisez JPG, PNG, GIF ou WEBP.');
            } elseif ($file['size'] > 3 * 1024 * 1024) {
                setFlash('danger', 'La photo ne doit pas dépasser 3 Mo.');
            } else {
                $old = $db->prepare("SELECT photo FROM users WHERE id=?");
                $old->execute([$_SESSION['user_id']]);
                $oldPhoto = $old->fetchColumn();
                if ($oldPhoto && file_exists($uploadDir . $oldPhoto)) {
                    unlink($uploadDir . $oldPhoto);
                }
                $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $filename = 'user_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
                move_uploaded_file($file['tmp_name'], $uploadDir . $filename);
                $db->prepare("UPDATE users SET photo=? WHERE id=?")->execute([$filename, $_SESSION['user_id']]);
                logActivity('UPLOAD_PHOTO', 'users', $_SESSION['user_id']);
                setFlash('success', 'Photo de profil mise à jour.');
            }
        } else {
            setFlash('danger', 'Aucun fichier reçu ou erreur lors de l\'envoi.');
        }
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }

    if ($action === 'remove_photo') {
        $uploadDir = __DIR__ . '/../assets/uploads/profiles/';
        $old = $db->prepare("SELECT photo FROM users WHERE id=?");
        $old->execute([$_SESSION['user_id']]);
        $oldPhoto = $old->fetchColumn();
        if ($oldPhoto && file_exists($uploadDir . $oldPhoto)) {
            unlink($uploadDir . $oldPhoto);
        }
        $db->prepare("UPDATE users SET photo=NULL WHERE id=?")->execute([$_SESSION['user_id']]);
        setFlash('success', 'Photo supprimée.');
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }
}

// ── Charger les données fraîches ──────────────────────────────────────────
$stmt = $db->prepare("SELECT u.*, r.label AS role_label FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$me = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$me) { header('Location: ' . BASE_URL . 'auth/logout.php'); exit; }

$photoUrl  = null;
$photoFile = __DIR__ . '/../assets/uploads/profiles/' . ($me['photo'] ?? '');
if (!empty($me['photo']) && file_exists($photoFile)) {
    $photoUrl = BASE_URL . 'assets/uploads/profiles/' . $me['photo'];
}
$initiales = strtoupper(substr($me['prenom'],0,1) . substr($me['nom'],0,1));

// ── Layout ────────────────────────────────────────────────────────────────
$pageTitle = 'Mon Profil';
$pageKey   = 'profile';
require_once __DIR__ . '/../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- ══ HEADER PROFIL ══ -->
<div class="card mb-4" style="border:none;border-radius:20px;overflow:hidden;
     background:linear-gradient(135deg,#1e3a5f 0%,#2563eb 60%,#7c3aed 100%)">
    <div class="card-body py-4 px-4">
        <div class="row align-items-center g-4">
            <!-- Avatar -->
            <div class="col-auto">
                <div class="position-relative" style="width:100px;height:100px">
                    <?php if ($photoUrl): ?>
                    <img src="<?= htmlspecialchars($photoUrl) ?>" alt="Photo"
                         style="width:100px;height:100px;border-radius:50%;object-fit:cover;
                                border:4px solid rgba(255,255,255,.35)">
                    <?php else: ?>
                    <div style="width:100px;height:100px;border-radius:50%;
                                background:rgba(255,255,255,.2);border:4px solid rgba(255,255,255,.35);
                                display:flex;align-items:center;justify-content:center;
                                color:#fff;font-size:2.2rem;font-weight:700">
                        <?= $initiales ?>
                    </div>
                    <?php endif; ?>
                    <!-- Bouton caméra rapide -->
                    <label for="quickPhoto" title="Changer la photo"
                           style="position:absolute;bottom:0;right:0;width:30px;height:30px;
                                  background:#fff;border-radius:50%;cursor:pointer;
                                  display:flex;align-items:center;justify-content:center;
                                  box-shadow:0 2px 8px rgba(0,0,0,.25)">
                        <i class="bi bi-camera-fill" style="color:#2563eb;font-size:.85rem"></i>
                    </label>
                    <form id="quickPhotoForm" method="POST" enctype="multipart/form-data" style="display:none">
                        <input type="hidden" name="action" value="upload_photo">
                        <input type="file" id="quickPhoto" name="photo" accept="image/*"
                               onchange="this.form.submit()">
                    </form>
                </div>
            </div>
            <!-- Info -->
            <div class="col">
                <h3 class="text-white fw-bold mb-1">
                    <?= htmlspecialchars($me['prenom'] . ' ' . $me['nom']) ?>
                </h3>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge rounded-pill px-3 py-2"
                          style="background:rgba(255,255,255,.2);color:#fff;font-size:.8rem">
                        <i class="bi bi-shield-check me-1"></i><?= htmlspecialchars($me['role_label']) ?>
                    </span>
                    <span style="color:rgba(255,255,255,.7);font-size:.85rem">
                        <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($me['email']) ?>
                    </span>
                    <?php if (!empty($me['telephone'])): ?>
                    <span style="color:rgba(255,255,255,.7);font-size:.85rem">
                        <i class="bi bi-phone me-1"></i><?= htmlspecialchars($me['telephone']) ?>
                    </span>
                    <?php endif; ?>
                </div>
                <?php if ($me['last_login']): ?>
                <div class="mt-2" style="color:rgba(255,255,255,.55);font-size:.78rem">
                    <i class="bi bi-clock me-1"></i>Dernière connexion :
                    <?= date('d/m/Y à H:i', strtotime($me['last_login'])) ?>
                </div>
                <?php endif; ?>
            </div>
            <!-- Membre depuis -->
            <div class="col-auto d-none d-md-block">
                <div class="text-center" style="background:rgba(255,255,255,.12);border-radius:14px;padding:14px 24px">
                    <div class="text-white fw-bold" style="font-size:1.1rem">
                        <?= date('d/m/Y', strtotime($me['created_at'])) ?>
                    </div>
                    <div style="color:rgba(255,255,255,.6);font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">
                        Membre depuis
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- ══ COLONNE GAUCHE : Informations personnelles ══ -->
    <div class="col-lg-7">
        <div class="card shadow-sm" style="border:none;border-radius:16px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-4 d-flex align-items-center gap-2" style="color:#2563eb">
                    <i class="bi bi-person-circle fs-5"></i> Informations personnelles
                </h6>
                <form method="POST" novalidate>
                    <input type="hidden" name="action" value="update_info">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Prénom <span class="text-danger">*</span></label>
                            <input type="text" name="prenom" class="form-control" required
                                   value="<?= htmlspecialchars($me['prenom']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" class="form-control" required
                                   value="<?= htmlspecialchars($me['nom']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#eff6ff;border-color:#bfdbfe">
                                    <i class="bi bi-envelope" style="color:#2563eb"></i>
                                </span>
                                <input type="email" name="email" class="form-control" required
                                       value="<?= htmlspecialchars($me['email']) ?>"
                                       style="border-left:0">
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Téléphone</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f0fdf4;border-color:#bbf7d0">
                                    <i class="bi bi-phone" style="color:#16a34a"></i>
                                </span>
                                <input type="tel" name="telephone" class="form-control"
                                       value="<?= htmlspecialchars($me['telephone'] ?? '') ?>"
                                       placeholder="+221 7X XXX XX XX"
                                       style="border-left:0">
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">
                                Bio <span class="text-muted fw-normal">(courte présentation)</span>
                            </label>
                            <textarea name="bio" class="form-control" rows="3"
                                      placeholder="Quelques mots sur vous…"
                                      style="resize:none"><?= htmlspecialchars($me['bio'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn text-white fw-semibold rounded-pill px-5"
                                style="background:linear-gradient(135deg,#1e3a5f,#2563eb)">
                            <i class="bi bi-check-circle-fill me-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ══ COLONNE DROITE ══ -->
    <div class="col-lg-5">

        <!-- Photo de profil -->
        <div class="card shadow-sm mb-4" style="border:none;border-radius:16px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3 d-flex align-items-center gap-2" style="color:#7c3aed">
                    <i class="bi bi-image fs-5"></i> Photo de profil
                </h6>
                <div class="text-center mb-3">
                    <?php if ($photoUrl): ?>
                    <img src="<?= htmlspecialchars($photoUrl) ?>" alt="Photo"
                         style="width:120px;height:120px;border-radius:50%;object-fit:cover;
                                border:4px solid #ede9fe;box-shadow:0 4px 20px rgba(124,58,237,.2)">
                    <?php else: ?>
                    <div style="width:120px;height:120px;border-radius:50%;
                                background:linear-gradient(135deg,#ede9fe,#dbeafe);
                                display:flex;align-items:center;justify-content:center;margin:0 auto;
                                border:4px solid #ede9fe">
                        <span style="font-size:2.5rem;font-weight:700;color:#7c3aed"><?= $initiales ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data" class="mb-2">
                    <input type="hidden" name="action" value="upload_photo">
                    <label class="form-label small fw-semibold">Choisir une photo</label>
                    <input type="file" name="photo" class="form-control mb-2"
                           accept="image/jpeg,image/png,image/gif,image/webp">
                    <div class="text-muted mb-2" style="font-size:.75rem">
                        JPG, PNG, GIF ou WEBP — max 3 Mo
                    </div>
                    <button type="submit" class="btn btn-outline-primary rounded-pill w-100">
                        <i class="bi bi-upload me-1"></i>Envoyer la photo
                    </button>
                </form>
                <?php if ($photoUrl): ?>
                <form method="POST" onsubmit="return confirm('Supprimer la photo de profil ?')">
                    <input type="hidden" name="action" value="remove_photo">
                    <button type="submit" class="btn btn-outline-danger rounded-pill w-100">
                        <i class="bi bi-trash me-1"></i>Supprimer la photo
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sécurité & Infos compte -->
        <div class="card shadow-sm" style="border:none;border-radius:16px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3 d-flex align-items-center gap-2" style="color:#d97706">
                    <i class="bi bi-shield-lock fs-5"></i> Sécurité
                </h6>
                <a href="<?= BASE_URL ?>auth/change_password.php"
                   class="btn fw-semibold rounded-pill w-100 mb-3"
                   style="background:linear-gradient(135deg,#d97706,#b45309);color:#fff">
                    <i class="bi bi-key-fill me-2"></i>Changer mon mot de passe
                </a>
                <hr class="my-3">
                <div class="row g-2" style="font-size:.82rem">
                    <div class="col-6">
                        <div class="p-2 rounded-2" style="background:#f8fafc">
                            <div class="text-muted" style="font-size:.72rem">Rôle</div>
                            <div class="fw-semibold" style="color:#1e293b">
                                <?= htmlspecialchars($me['role_label']) ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded-2" style="background:#f8fafc">
                            <div class="text-muted" style="font-size:.72rem">Statut</div>
                            <div><span class="badge bg-success rounded-pill">Actif</span></div>
                        </div>
                    </div>
                    <?php if ($me['last_login']): ?>
                    <div class="col-12">
                        <div class="p-2 rounded-2" style="background:#f8fafc">
                            <div class="text-muted" style="font-size:.72rem">Dernière connexion</div>
                            <div class="fw-semibold" style="color:#1e293b">
                                <?= date('d/m/Y à H:i', strtotime($me['last_login'])) ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
