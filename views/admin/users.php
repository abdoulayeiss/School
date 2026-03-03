<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('admin');

$db = Database::getInstance()->getConnection();

// Migration silencieuse
try { $db->exec("ALTER TABLE users ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active"); } catch(Exception $e) {}

$users = $db->query("SELECT u.*, r.name AS role_name, r.label AS role_label FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.created_at DESC")->fetchAll();
$roles = $db->query("SELECT * FROM roles ORDER BY name")->fetchAll();

// ─── POST ──────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $nom    = sanitize($_POST['nom']    ?? '');
        $prenom = sanitize($_POST['prenom'] ?? '');
        $email  = sanitize($_POST['email']  ?? '');
        $roleId = (int)$_POST['role_id'];

        // Résoudre le nom du rôle
        $roleName = '';
        foreach ($roles as $r) { if ($r['id'] == $roleId) { $roleName = $r['name']; break; } }

        if ($action === 'add') {
            $pass = trim($_POST['password'] ?? '');
            if ($pass === '') {
                // Mot de passe par défaut : prenom+nom en minuscules sans espaces
                $pass = strtolower(preg_replace('/\s+/', '', $prenom . $nom));
            }
            $hashed     = password_hash($pass, PASSWORD_BCRYPT);
            $mustChange = ($roleName === 'pedagogie') ? 1 : 0;
            try {
                $db->prepare("INSERT INTO users (nom,prenom,email,password,role_id,must_change_password) VALUES (?,?,?,?,?,?)")
                   ->execute([$nom, $prenom, $email, $hashed, $roleId, $mustChange]);
                logActivity('ADD_USER', 'users', $db->lastInsertId(), "Ajout: $email");
                $note = $mustChange
                    ? "MDP temporaire : <strong>$pass</strong> &mdash; l'utilisateur devra le changer à la 1<sup>ère</sup> connexion."
                    : "MDP par défaut : <strong>$pass</strong>";
                setFlash('success', "Utilisateur créé. $note");
            } catch (PDOException $e) {
                setFlash('danger', 'Email déjà utilisé ou erreur : ' . $e->getMessage());
            }
        } else {
            $id      = (int)$_POST['id'];
            $updates = "nom=?,prenom=?,email=?,role_id=?";
            $params  = [$nom, $prenom, $email, $roleId];
            if (!empty($_POST['password'])) {
                $updates .= ",password=?";
                $params[] = password_hash($_POST['password'], PASSWORD_BCRYPT);
            }
            $params[] = $id;
            try {
                $db->prepare("UPDATE users SET $updates WHERE id=?")->execute($params);
                logActivity('EDIT_USER', 'users', $id);
                setFlash('success', 'Utilisateur modifié.');
            } catch (PDOException $e) {
                setFlash('danger', 'Erreur : ' . $e->getMessage());
            }
        }
    } elseif ($action === 'toggle') {
        $id   = (int)$_POST['id'];
        $curr = (int)$_POST['current'];
        if ($id !== (int)$_SESSION['user_id']) {
            $db->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([$curr ? 0 : 1, $id]);
            setFlash('success', 'Statut modifié.');
        } else {
            setFlash('danger', 'Vous ne pouvez pas désactiver votre propre compte.');
        }
    } elseif ($action === 'reset_password') {
        $id = (int)$_POST['id'];
        $row = $db->prepare("SELECT prenom, nom FROM users WHERE id=?");
        $row->execute([$id]);
        $u = $row->fetch(PDO::FETCH_ASSOC);
        if ($u) {
            $defaultPass = strtolower(preg_replace('/\s+/', '', $u['prenom'] . $u['nom']));
            $hashed = password_hash($defaultPass, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET password=?, must_change_password=1 WHERE id=?")
               ->execute([$hashed, $id]);
            logActivity('RESET_PASSWORD', 'users', $id, 'Réinitialisation MDP admin');
            setFlash('success', "Mot de passe réinitialisé. Nouveau MDP : <strong>$defaultPass</strong> — l'utilisateur devra le changer à la connexion.");
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF']); exit;
}

$roleColors = ['admin' => 'danger', 'pedagogie' => 'success', 'comptabilite' => 'warning'];

$pageTitle = 'Gestion des Utilisateurs';
$pageKey   = 'users';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="mb-0 fw-bold">Utilisateurs du système</h5>
        <small class="text-muted"><?= count($users) ?> comptes enregistrés</small>
    </div>
    <button class="btn btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#modalUser">
        <i class="bi bi-person-plus-fill me-1"></i>Ajouter
    </button>
</div>

<div class="row g-4">
    <?php foreach ($users as $u): ?>
    <div class="col-md-4">
        <div class="card p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div style="width:52px;height:52px;background:var(--accent,#2563eb);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;flex-shrink:0">
                    <?= strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1)) ?>
                </div>
                <div class="flex-fill">
                    <div class="fw-bold"><?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?></div>
                    <div style="font-size:0.8rem;color:#64748b"><?= htmlspecialchars($u['email']) ?></div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                <span class="badge bg-<?= $roleColors[$u['role_name']] ?? 'secondary' ?>-subtle text-<?= $roleColors[$u['role_name']] ?? 'secondary' ?> rounded-pill px-3">
                    <?= htmlspecialchars($u['role_label']) ?>
                </span>
                <span class="badge <?= $u['is_active'] ? 'bg-success' : 'bg-secondary' ?> rounded-pill">
                    <?= $u['is_active'] ? 'Actif' : 'Inactif' ?>
                </span>
                <?php if (!empty($u['must_change_password'])): ?>
                <span class="badge bg-warning-subtle text-warning rounded-pill" title="Doit changer son mot de passe">
                    <i class="bi bi-key me-1"></i>MDP temporaire
                </span>
                <?php endif; ?>
            </div>

            <div style="font-size:0.78rem;color:#94a3b8" class="mb-3">
                Dernière connexion : <?= $u['last_login'] ? formatDate($u['last_login']) : 'Jamais' ?>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-sm btn-outline-primary flex-fill"
                        onclick='editUser(<?= json_encode($u) ?>)'>
                    <i class="bi bi-pencil me-1"></i>Modifier
                </button>
                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                <form method="POST" class="flex-fill">
                    <input type="hidden" name="action"  value="toggle">
                    <input type="hidden" name="id"      value="<?= $u['id'] ?>">
                    <input type="hidden" name="current" value="<?= $u['is_active'] ?>">
                    <button class="btn btn-sm btn-outline-<?= $u['is_active'] ? 'danger' : 'success' ?> w-100">
                        <i class="bi bi-<?= $u['is_active'] ? 'pause' : 'play' ?> me-1"></i>
                        <?= $u['is_active'] ? 'Désactiver' : 'Activer' ?>
                    </button>
                </form>
                <form method="POST" class="w-100"
                      onsubmit="return confirm('Réinitialiser le mot de passe de <?= htmlspecialchars($u['prenom'].' '.$u['nom'], ENT_QUOTES) ?> à prénom+nom ?')">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="id"     value="<?= $u['id'] ?>">
                    <button class="btn btn-sm btn-outline-warning w-100">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Réinitialiser MDP
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ══ MODAL AJOUTER / MODIFIER ══ -->
<div class="modal fade" id="modalUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalUserTitle">Ajouter un Utilisateur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body pt-3">
                    <input type="hidden" name="action" id="userAction" value="add">
                    <input type="hidden" name="id"     id="userId">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" id="u_nom" class="form-control" required
                                   oninput="onNameChange()">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Prénom <span class="text-danger">*</span></label>
                            <input type="text" name="prenom" id="u_prenom" class="form-control" required
                                   oninput="onNameChange()">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="u_email" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Rôle <span class="text-danger">*</span></label>
                            <select name="role_id" id="u_role" class="form-select" required onchange="onRoleChange()">
                                <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>" data-role="<?= $r['name'] ?>">
                                    <?= htmlspecialchars($r['label']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Info pédagogie -->
                        <div id="u_ped_info" class="col-12" style="display:none">
                            <div class="p-3 rounded-3 d-flex gap-2 align-items-start"
                                 style="background:#fefce8;border:1px solid #fde68a">
                                <i class="bi bi-info-circle-fill mt-1" style="color:#d97706;flex-shrink:0"></i>
                                <div style="font-size:.83rem;color:#92400e">
                                    <strong>Pédagogie :</strong> l'utilisateur devra <strong>définir son propre mot de passe</strong> lors de sa première connexion.
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">
                                Mot de passe
                                <span id="passHelper" class="text-muted fw-normal">(auto : prénom+nom)</span>
                            </label>
                            <div class="input-group">
                                <input type="password" name="password" id="u_pass" class="form-control"
                                       placeholder="Laisser vide = auto-généré"
                                       oninput="onPassInput()">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassVis()"
                                        title="Voir/masquer">
                                    <i class="bi bi-eye" id="u_pass_eye"></i>
                                </button>
                            </div>
                            <div id="u_pass_preview" class="mt-1" style="font-size:.78rem;color:#64748b"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                        <i class="bi bi-check-circle me-1"></i>Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraJS = <<<'JS'
<script>
var _autoMode = true; // true = le mot de passe est géré automatiquement

// ── Calcul du mot de passe automatique ──────────────────────────────────────
function autoPass() {
    var nom    = document.getElementById('u_nom').value.trim();
    var prenom = document.getElementById('u_prenom').value.trim();
    return (prenom + nom).toLowerCase().replace(/\s+/g, '');
}

function refreshPassPreview() {
    var preview = document.getElementById('u_pass_preview');
    var passEl  = document.getElementById('u_pass');
    if (document.getElementById('userAction').value === 'edit') {
        preview.textContent = '';
        return;
    }
    if (_autoMode) {
        var ap = autoPass();
        passEl.value = '';          // ne pré-remplir que le preview (le vide = auto côté PHP)
        preview.innerHTML = ap
            ? '<i class="bi bi-magic me-1"></i>Auto : <strong>' + ap + '</strong>'
            : '';
    } else {
        preview.textContent = '';
    }
}

function onNameChange() {
    if (_autoMode) refreshPassPreview();
}

function onPassInput() {
    // Si l'utilisateur efface tout, on repasse en mode auto
    _autoMode = (document.getElementById('u_pass').value === '');
    refreshPassPreview();
}

function onRoleChange() {
    var sel     = document.getElementById('u_role');
    var opt     = sel.options[sel.selectedIndex];
    var isPed   = (opt.dataset.role === 'pedagogie');
    document.getElementById('u_ped_info').style.display = isPed ? '' : 'none';
    refreshPassPreview();
}

function togglePassVis() {
    var inp = document.getElementById('u_pass');
    var eye = document.getElementById('u_pass_eye');
    if (inp.type === 'password') { inp.type = 'text';     eye.className = 'bi bi-eye-slash'; }
    else                         { inp.type = 'password'; eye.className = 'bi bi-eye'; }
}

// ── Réinitialisation à l'ouverture du modal "Ajouter" ───────────────────────
document.getElementById('modalUser').addEventListener('show.bs.modal', function(e) {
    if (!e.relatedTarget) return; // ouvert par editUser(), pas le bouton Ajouter
    document.getElementById('modalUserTitle').textContent = 'Ajouter un Utilisateur';
    document.getElementById('userAction').value = 'add';
    document.getElementById('userId').value     = '';
    document.getElementById('u_nom').value      = '';
    document.getElementById('u_prenom').value   = '';
    document.getElementById('u_email').value    = '';
    document.getElementById('u_pass').value     = '';
    document.getElementById('u_pass').type      = 'password';
    document.getElementById('u_pass_eye').className = 'bi bi-eye';
    document.getElementById('u_ped_info').style.display = 'none';
    document.getElementById('u_pass_preview').textContent = '';
    document.getElementById('passHelper').textContent = '(auto : prénom+nom)';
    _autoMode = true;
    // Sélectionner le premier rôle dans la liste
    document.getElementById('u_role').selectedIndex = 0;
    onRoleChange();
});

// ── Mode modification ────────────────────────────────────────────────────────
function editUser(u) {
    document.getElementById('modalUserTitle').textContent = 'Modifier l\'Utilisateur';
    document.getElementById('userAction').value = 'edit';
    document.getElementById('userId').value     = u.id;
    document.getElementById('u_nom').value      = u.nom;
    document.getElementById('u_prenom').value   = u.prenom;
    document.getElementById('u_email').value    = u.email;
    document.getElementById('u_role').value     = u.role_id;
    document.getElementById('u_pass').value     = '';
    document.getElementById('u_pass').type      = 'password';
    document.getElementById('u_pass_eye').className = 'bi bi-eye';
    document.getElementById('u_pass_preview').textContent = '';
    document.getElementById('u_ped_info').style.display = 'none';
    document.getElementById('passHelper').textContent = '(laisser vide = inchangé)';
    _autoMode = false;
    new bootstrap.Modal(document.getElementById('modalUser')).show();
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
