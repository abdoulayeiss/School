<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$db     = Database::getInstance()->getConnection();
$forced = !empty($_SESSION['must_change_password']); // 1ère connexion pédagogie
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPass = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($newPass) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($newPass !== $confirm) {
        $error = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $hashed = password_hash($newPass, PASSWORD_BCRYPT);
        $db->prepare("UPDATE users SET password=?, must_change_password=0 WHERE id=?")
           ->execute([$hashed, $_SESSION['user_id']]);
        unset($_SESSION['must_change_password']);
        logActivity('CHANGE_PASSWORD', 'users', $_SESSION['user_id'], 'Mot de passe changé');
        setFlash('success', 'Mot de passe mis à jour avec succès.');
        header('Location: ' . BASE_URL . 'index.php'); exit;
    }
}

$user = currentUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Changer mon mot de passe — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body {
            background: linear-gradient(135deg, #1a2a4a 0%, #2563eb 50%, #1e40af 100%);
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
        }
        .card-wrap {
            width: 100%; max-width: 460px; padding: 1rem;
        }
        .pass-card {
            background: #fff;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 25px 60px rgba(0,0,0,0.3);
        }
        .icon-top {
            width: 72px; height: 72px;
            background: linear-gradient(135deg, #2563eb, #1e40af);
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 1.2rem;
        }
        .form-control {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
        }
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.2rem rgba(37,99,235,.15);
        }
        .btn-submit {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            border: none; color: #fff;
            border-radius: 10px;
            padding: 12px; font-weight: 600;
            width: 100%;
            transition: opacity .2s;
        }
        .btn-submit:hover { opacity: .9; color: #fff; }
        .strength-bar { height: 4px; border-radius: 4px; transition: all .3s; }
        .copyright { color: rgba(255,255,255,.6); text-align: center; margin-top: 1.2rem; font-size: .8rem; }
    </style>
</head>
<body>
<div class="card-wrap">
    <div class="pass-card">
        <div class="icon-top">
            <i class="bi bi-key-fill text-white" style="font-size:1.8rem"></i>
        </div>

        <h4 class="fw-bold text-center mb-1" style="color:#1e293b">Changer mon mot de passe</h4>
        <p class="text-center text-muted mb-4" style="font-size:.88rem">
            <?php if ($forced): ?>
                Bienvenue <strong><?= htmlspecialchars($user['prenom']) ?></strong> !
                Veuillez définir votre mot de passe personnel avant de continuer.
            <?php else: ?>
                Connecté en tant que <strong><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></strong>
            <?php endif; ?>
        </p>

        <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Nouveau mot de passe</label>
                <div class="input-group">
                    <input type="password" name="new_password" id="new_password" class="form-control"
                           placeholder="Minimum 8 caractères" required autofocus
                           oninput="checkStrength(this.value)">
                    <button type="button" class="btn btn-outline-secondary" onclick="toggleVis('new_password','eye1')">
                        <i class="bi bi-eye" id="eye1"></i>
                    </button>
                </div>
                <!-- Barre de force -->
                <div class="mt-2">
                    <div class="d-flex justify-content-between mb-1">
                        <small class="text-muted">Force du mot de passe</small>
                        <small id="strength_label" class="text-muted">—</small>
                    </div>
                    <div style="background:#e2e8f0;border-radius:4px;overflow:hidden">
                        <div id="strength_bar" class="strength-bar" style="width:0;background:#e2e8f0"></div>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-semibold">Confirmer le mot de passe</label>
                <div class="input-group">
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control"
                           placeholder="Répéter le mot de passe" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="toggleVis('confirm_password','eye2')">
                        <i class="bi bi-eye" id="eye2"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="bi bi-check-circle-fill me-2"></i>Enregistrer le mot de passe
            </button>
        </form>

        <?php if (!$forced): ?>
        <div class="text-center mt-3">
            <a href="<?= BASE_URL ?>index.php" style="font-size:.85rem;color:#64748b">
                <i class="bi bi-arrow-left me-1"></i>Retour au tableau de bord
            </a>
        </div>
        <?php endif; ?>
    </div>
    <p class="copyright">© <?= date('Y') ?> <?= APP_NAME ?></p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleVis(inputId, eyeId) {
    var inp = document.getElementById(inputId);
    var eye = document.getElementById(eyeId);
    if (inp.type === 'password') { inp.type = 'text';     eye.className = 'bi bi-eye-slash'; }
    else                         { inp.type = 'password'; eye.className = 'bi bi-eye'; }
}

function checkStrength(val) {
    var bar   = document.getElementById('strength_bar');
    var label = document.getElementById('strength_label');
    if (!val) { bar.style.width = '0'; bar.style.background = '#e2e8f0'; label.textContent = '—'; return; }

    var score = 0;
    if (val.length >= 8)  score++;
    if (val.length >= 12) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    var levels = [
        { pct: '20%', color: '#ef4444', text: 'Très faible' },
        { pct: '40%', color: '#f97316', text: 'Faible' },
        { pct: '60%', color: '#eab308', text: 'Moyen' },
        { pct: '80%', color: '#22c55e', text: 'Fort' },
        { pct: '100%',color: '#16a34a', text: 'Très fort' },
    ];
    var lvl = levels[Math.min(score, 4)];
    bar.style.width      = lvl.pct;
    bar.style.background = lvl.color;
    label.textContent    = lvl.text;
    label.style.color    = lvl.color;
}
</script>
</body>
</html>
