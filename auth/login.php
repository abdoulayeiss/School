<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php'); exit;
}

$error = '';

// ── Authentification POST ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email']    ?? '');
    $password = $_POST['password']          ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez saisir votre mot de passe.';
    } else {
        try {
            $db   = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? AND u.is_active = 1 LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']     = $user['id'];
                $_SESSION['user_nom']    = $user['nom'];
                $_SESSION['user_prenom'] = $user['prenom'];
                $_SESSION['user_email']  = $user['email'];
                $_SESSION['user_role']   = $user['role_name'];
                $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                logActivity('LOGIN', 'users', $user['id'], 'Connexion réussie');
                if (!empty($user['must_change_password'])) {
                    $_SESSION['must_change_password'] = 1;
                    header('Location: ' . BASE_URL . 'auth/change_password.php'); exit;
                }
                header('Location: ' . BASE_URL . 'index.php'); exit;
            } else {
                $error = 'Mot de passe incorrect. Veuillez réessayer.';
                logActivity('LOGIN_FAILED', 'users', 0, 'Tentative échouée: ' . $email);
            }
        } catch (PDOException $e) {
            $error = 'Erreur système. Veuillez réessayer.';
        }
    }
}

// ── Charger les utilisateurs actifs groupés par rôle ──────────────────────
try {
    $db    = Database::getInstance()->getConnection();
    $allUsers = $db->query("
        SELECT u.id, u.nom, u.prenom, u.email, u.photo, r.name AS role_name, r.label AS role_label
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE u.is_active = 1
        ORDER BY r.name, u.prenom, u.nom
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allUsers = [];
}

// Grouper par rôle
$usersByRole = [];
foreach ($allUsers as $u) {
    $usersByRole[$u['role_name']][] = $u;
}

$departments = [
    'admin'        => ['label' => 'Administration',  'icon' => 'shield-fill',        'color' => '#ef4444', 'bg' => '#fef2f2', 'border' => '#fecaca'],
    'pedagogie'    => ['label' => 'Pédagogie',       'icon' => 'book-half',          'color' => '#059669', 'bg' => '#f0fdf4', 'border' => '#bbf7d0'],
];

// Fonction helper pour l'URL de la photo
function photoUrl(array $user): ?string {
    if (empty($user['photo'])) return null;
    $path = __DIR__ . '/../assets/uploads/profiles/' . $user['photo'];
    return file_exists($path) ? BASE_URL . 'assets/uploads/profiles/' . $user['photo'] : null;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — <?= APP_NAME ?></title>
    <link rel="icon" type="image/png" href="/school_app/IMG/Logo cercle.png">
    <link rel="manifest" href="/school_app/manifest.json">
    <meta name="theme-color" content="#1e3a5f">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body {
            background: linear-gradient(135deg, #1a2a4a 0%, #2563eb 60%, #1e40af 100%);
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 1rem;
        }
        .login-wrap { width: 100%; max-width: 680px; }

        /* ── Étapes ── */
        .step { display: none; }
        .step.active { display: block; animation: fadeIn .3s ease; }
        @keyframes fadeIn { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }

        /* ── Carte département ── */
        .dept-card {
            background: rgba(255,255,255,.1);
            border: 2px solid rgba(255,255,255,.15);
            border-radius: 20px;
            padding: 2rem 1.5rem;
            cursor: pointer;
            transition: all .25s;
            text-align: center;
            color: #fff;
        }
        .dept-card:hover {
            background: rgba(255,255,255,.18);
            border-color: rgba(255,255,255,.4);
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(0,0,0,.25);
        }
        .dept-card .dept-icon {
            width: 64px; height: 64px;
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem; margin: 0 auto 1rem;
        }
        .dept-card .dept-label { font-size: 1rem; font-weight: 700; }
        .dept-card .dept-count { font-size: .8rem; opacity: .65; margin-top: .3rem; }

        /* ── Carte profil ── */
        .profile-card {
            background: #fff;
            border-radius: 16px;
            padding: 1.2rem;
            cursor: pointer;
            transition: all .2s;
            text-align: center;
            border: 3px solid transparent;
        }
        .profile-card:hover {
            border-color: #2563eb;
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(37,99,235,.2);
        }
        .profile-avatar {
            width: 72px; height: 72px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; font-weight: 700; color: #fff;
            margin: 0 auto .8rem;
            overflow: hidden;
        }
        .profile-avatar img { width:100%; height:100%; object-fit:cover; }
        .profile-name { font-weight: 700; font-size: .9rem; color: #1e293b; }

        /* ── Step 3 (mot de passe) ── */
        .pass-card {
            background: #fff;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 25px 60px rgba(0,0,0,.3);
        }
        .selected-avatar {
            width: 90px; height: 90px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; font-weight: 700; color: #fff;
            margin: 0 auto 1rem;
            overflow: hidden;
            border: 4px solid rgba(255,255,255,.4);
        }
        .selected-avatar img { width:100%; height:100%; object-fit:cover; }
        .form-control {
            border: 2px solid #e2e8f0; border-radius: 10px;
        }
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 .2rem rgba(37,99,235,.15);
        }
        .btn-login {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            border: none; border-radius: 10px; padding: 12px;
            font-weight: 600; font-size: 1rem; width: 100%; color: #fff;
        }
        .btn-login:hover { opacity: .9; color: #fff; }
        .btn-back {
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.2);
            color: #fff; border-radius: 10px;
            padding: 8px 18px; font-size: .85rem;
            transition: all .2s;
        }
        .btn-back:hover { background: rgba(255,255,255,.2); color: #fff; }
        .title-white { color: #fff; font-weight: 700; text-align: center; margin-bottom: .4rem; }
        .sub-white { color: rgba(255,255,255,.6); text-align: center; font-size: .88rem; margin-bottom: 2rem; }
        .copyright { color: rgba(255,255,255,.5); text-align: center; margin-top: 1.5rem; font-size: .78rem; }
    </style>
</head>
<body>
<div class="login-wrap">

    <!-- ══ Logo ══ -->
    <div class="text-center mb-4">
        <img src="<?= BASE_URL ?>IMG/Logo cercle.png" alt="Logo"
             style="width:150px;height:150px;object-fit:contain;margin:0 auto 1rem;display:block;filter:drop-shadow(0 8px 24px rgba(0,0,0,.4));transition:transform .3s" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'"  >
        <div style="color:#fff;font-size:1.3rem;font-weight:700"><?= APP_NAME ?></div>
    </div>

    <!-- ════════════════════════════════════════════
         ÉTAPE 1 — Choisir le département
    ════════════════════════════════════════════ -->
    <div class="step active" id="step1">
        <h2 class="title-white">Quel est votre département ?</h2>
        <p class="sub-white">Sélectionnez votre espace pour accéder à votre profil</p>

        <div class="row g-3 justify-content-center">
            <?php foreach ($departments as $roleKey => $dept): ?>
            <?php $count = count($usersByRole[$roleKey] ?? []); if (!$count) continue; ?>
            <div class="col-md-4 col-6">
                <div class="dept-card" onclick="choixDept('<?= $roleKey ?>')">
                    <div class="dept-icon" style="background:<?= $dept['color'] ?>30">
                        <i class="bi bi-<?= $dept['icon'] ?>" style="color:<?= $dept['color'] ?>"></i>
                    </div>
                    <div class="dept-label"><?= $dept['label'] ?></div>
                    <div class="dept-count"><?= $count ?> compte<?= $count > 1 ? 's' : '' ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ════════════════════════════════════════════
         ÉTAPE 2 — Choisir son profil
    ════════════════════════════════════════════ -->
    <div class="step" id="step2">
        <div class="d-flex align-items-center gap-3 mb-4">
            <button class="btn-back" onclick="retour(1)">
                <i class="bi bi-arrow-left me-1"></i>Retour
            </button>
            <div>
                <h2 class="title-white mb-0" style="text-align:left">Choisissez votre profil</h2>
            </div>
        </div>

        <?php foreach ($departments as $roleKey => $dept): ?>
        <?php $usersInRole = $usersByRole[$roleKey] ?? []; if (!$usersInRole) continue; ?>
        <div class="dept-profiles" id="profiles_<?= $roleKey ?>" style="display:none">
            <div class="row g-3">
                <?php foreach ($usersInRole as $u): ?>
                <?php
                    $pUrl  = photoUrl($u);
                    $init  = strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1));
                    $color = $dept['color'];
                ?>
                <div class="col-md-3 col-6">
                    <div class="profile-card"
                         onclick="choixProfil(
                             '<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>',
                             '<?= htmlspecialchars($u['prenom'].' '.$u['nom'], ENT_QUOTES) ?>',
                             '<?= $pUrl ? htmlspecialchars($pUrl, ENT_QUOTES) : '' ?>',
                             '<?= $init ?>',
                             '<?= $color ?>'
                         )">
                        <div class="profile-avatar" style="background:<?= $color ?>">
                            <?php if ($pUrl): ?>
                            <img src="<?= htmlspecialchars($pUrl) ?>" alt="">
                            <?php else: ?>
                            <?= $init ?>
                            <?php endif; ?>
                        </div>
                        <div class="profile-name"><?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ════════════════════════════════════════════
         ÉTAPE 3 — Mot de passe
    ════════════════════════════════════════════ -->
    <div class="step" id="step3">
        <div class="pass-card">
            <!-- Avatar sélectionné -->
            <div id="selAvatar" class="selected-avatar" style="background:#2563eb">
                <span id="selInitiales"></span>
            </div>
            <h4 id="selNom" class="text-center fw-bold mb-1" style="color:#1e293b"></h4>
            <p class="text-center text-muted mb-4" style="font-size:.85rem">Entrez votre mot de passe</p>

            <?php if ($error): ?>
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <input type="hidden" name="email" id="loginEmail">
                <div class="mb-3">
                    <div class="input-group">
                        <input type="password" name="password" id="loginPassword"
                               class="form-control" placeholder="Mot de passe" required autofocus>
                        <button type="button" class="btn btn-outline-secondary" onclick="togglePass()">
                            <i class="bi bi-eye" id="passEye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn-login mb-3">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
                </button>
            </form>

            <div class="text-center">
                <button class="btn btn-link text-muted" style="font-size:.85rem" onclick="retour(2)">
                    <i class="bi bi-arrow-left me-1"></i>Changer de profil
                </button>
            </div>
        </div>
    </div>

    <p class="copyright">© <?= date('Y') ?> <?= APP_NAME ?> — ISDB</p>
</div>

<script>
// ── Données des profils ─────────────────────────────────────────────────────
var _currentDept = '';

function showStep(n) {
    document.querySelectorAll('.step').forEach(function(s){ s.classList.remove('active'); });
    document.getElementById('step' + n).classList.add('active');
}

// Étape 1 → 2 : choisir département
function choixDept(role) {
    _currentDept = role;
    // Masquer tous les groupes de profils, afficher le bon
    document.querySelectorAll('.dept-profiles').forEach(function(d){ d.style.display = 'none'; });
    var pane = document.getElementById('profiles_' + role);
    if (pane) pane.style.display = '';
    showStep(2);
}

// Étape 2 → 3 : choisir profil
function choixProfil(email, nom, photoUrl, initiales, color) {
    document.getElementById('loginEmail').value = email;
    document.getElementById('loginPassword').value = '';
    document.getElementById('selNom').textContent = nom;
    document.getElementById('selInitiales').textContent = initiales;

    var av = document.getElementById('selAvatar');
    av.style.background = color;
    // Vider l'avatar
    av.innerHTML = '';
    if (photoUrl) {
        var img = document.createElement('img');
        img.src = photoUrl;
        img.style.cssText = 'width:100%;height:100%;object-fit:cover;border-radius:50%';
        av.appendChild(img);
    } else {
        av.textContent = initiales;
        av.style.color = '#fff';
    }

    showStep(3);
    setTimeout(function(){ document.getElementById('loginPassword').focus(); }, 300);
}

// Retour
function retour(toStep) {
    if (toStep === 1) {
        document.querySelectorAll('.dept-profiles').forEach(function(d){ d.style.display = 'none'; });
    }
    showStep(toStep);
}

// Voir / masquer mot de passe
function togglePass() {
    var inp = document.getElementById('loginPassword');
    var eye = document.getElementById('passEye');
    if (inp.type === 'password') { inp.type = 'text';     eye.className = 'bi bi-eye-slash'; }
    else                         { inp.type = 'password'; eye.className = 'bi bi-eye'; }
}

// Si erreur de mot de passe → rester sur étape 3 avec le bon email pré-rempli
<?php if ($error && !empty($_POST['email'])): ?>
(function() {
    var email = <?= json_encode($_POST['email']) ?>;
    // Trouver le profil correspondant et aller directement à l'étape 3
    document.getElementById('loginEmail').value = email;
    showStep(3);
    document.getElementById('selNom').textContent = 'Reconnexion…';
    document.getElementById('selInitiales').textContent = '?';
})();
<?php endif; ?>
</script>
<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/school_app/sw.js');
}
</script>
</body>
</html>
