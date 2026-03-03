<?php
/**
 * Layout partagé - Sidebar + Header
 * Usage: require_once __DIR__ . '/../../views/layouts/main.php';
 * Requis: $pageTitle défini avant inclusion
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireLogin();

// Si le compte doit changer son mot de passe, forcer la redirection
if (!empty($_SESSION['must_change_password'])) {
    header('Location: ' . BASE_URL . 'auth/change_password.php'); exit;
}

$user = currentUser();
$role = $user['role'];

// determine logo URL (supports svg/png/jpg in assets/img)
$logoUrl = BASE_URL . 'assets/img/logo.svg';
$localLogoPath = __DIR__ . '/../../assets/img/';
foreach (['logo.png','logo.jpg','logo.jpeg','logo.svg'] as $fname) {
    if (file_exists($localLogoPath . $fname)) {
        $logoUrl = BASE_URL . 'assets/img/' . $fname;
        break;
    }
}


// Menus selon le rôle
$menus = [];

if ($role === 'admin') {
    $menus = [
        ['icon' => 'house-door-fill', 'label' => 'Accueil', 'url' => BASE_URL . 'views/admin/dashboard.php', 'key' => 'dashboard'],
        ['icon' => 'people-fill', 'label' => 'Utilisateurs', 'url' => BASE_URL . 'views/admin/users.php', 'key' => 'users'],
        ['icon' => 'person-fill', 'label' => 'Professeurs', 'url' => BASE_URL . 'views/admin/teachers.php', 'key' => 'teachers'],
        ['icon' => 'person-badge-fill', 'label' => 'Étudiants', 'url' => BASE_URL . 'views/admin/students.php', 'key' => 'students'],
        ['icon' => 'building-fill', 'label' => 'Départements & Filières', 'url' => BASE_URL . 'views/admin/departments.php', 'key' => 'departments'],
        ['icon' => 'journal-bookmark-fill', 'label' => 'Matières & UE', 'url' => BASE_URL . 'views/admin/subjects.php', 'key' => 'subjects'],
        ['icon' => 'mortarboard-fill', 'label' => 'Classes', 'url' => BASE_URL . 'views/admin/classes.php', 'key' => 'classes'],
        ['icon' => 'bar-chart-fill', 'label' => 'Notes', 'url' => BASE_URL . 'views/admin/grades.php', 'key' => 'grades'],
        ['icon' => 'calendar3-fill', 'label' => 'Emploi du temps', 'url' => BASE_URL . 'views/admin/schedule.php', 'key' => 'schedule'],
        ['icon' => 'cash-stack', 'label' => 'Paiements', 'url' => BASE_URL . 'views/admin/payments.php', 'key' => 'payments'],
        ['icon' => 'lightning-charge-fill', 'label' => 'Formations Accélérées', 'url' => BASE_URL . 'views/admin/formations.php', 'key' => 'formations'],
        ['icon' => 'clock-history', 'label' => 'Journal d\'activité', 'url' => BASE_URL . 'views/admin/logs.php', 'key' => 'logs'],
    ];
} elseif ($role === 'pedagogie') {
    $menus = [
        ['icon' => 'house-door-fill', 'label' => 'Accueil', 'url' => BASE_URL . 'views/pedagogie/dashboard.php', 'key' => 'dashboard'],
        ['icon' => 'person-fill', 'label' => 'Professeurs', 'url' => BASE_URL . 'views/pedagogie/teachers.php', 'key' => 'teachers'],
        ['icon' => 'person-badge-fill', 'label' => 'Étudiants', 'url' => BASE_URL . 'views/pedagogie/students.php', 'key' => 'students'],
        ['icon' => 'building-fill', 'label' => 'Départements & Filières', 'url' => BASE_URL . 'views/pedagogie/departments.php', 'key' => 'departments'],
        ['icon' => 'journal-bookmark-fill', 'label' => 'Matières & UE', 'url' => BASE_URL . 'views/pedagogie/subjects.php', 'key' => 'subjects'],
        ['icon' => 'mortarboard-fill', 'label' => 'Classes', 'url' => BASE_URL . 'views/pedagogie/classes.php', 'key' => 'classes'],
        ['icon' => 'bar-chart-fill', 'label' => 'Notes', 'url' => BASE_URL . 'views/pedagogie/grades.php', 'key' => 'grades'],
        ['icon' => 'calendar3-fill', 'label' => 'Emploi du temps', 'url' => BASE_URL . 'views/pedagogie/schedule.php', 'key' => 'schedule'],
        ['icon' => 'lightning-charge-fill', 'label' => 'Formations Accélérées', 'url' => BASE_URL . 'views/pedagogie/formations.php', 'key' => 'formations'],
        ['icon' => 'file-earmark-text-fill', 'label' => 'Bulletins', 'url' => BASE_URL . 'views/pedagogie/bulletins.php', 'key' => 'bulletins'],
    ];
} elseif ($role === 'comptabilite') {
    $menus = [
        ['icon' => 'house-door-fill', 'label' => 'Accueil', 'url' => BASE_URL . 'views/comptabilite/dashboard.php', 'key' => 'dashboard'],
        ['icon' => 'person-badge-fill', 'label' => 'Étudiants', 'url' => BASE_URL . 'views/comptabilite/students.php', 'key' => 'students'],
        ['icon' => 'file-earmark-text-fill', 'label' => 'Inscriptions', 'url' => BASE_URL . 'views/comptabilite/enrollments.php', 'key' => 'enrollments'],
        ['icon' => 'cash-stack', 'label' => 'Paiements', 'url' => BASE_URL . 'views/comptabilite/payments.php', 'key' => 'payments'],
        ['icon' => 'receipt', 'label' => 'Reçus', 'url' => BASE_URL . 'views/comptabilite/receipts.php', 'key' => 'receipts'],
        ['icon' => 'graph-up-arrow', 'label' => 'Rapports Financiers', 'url' => BASE_URL . 'views/comptabilite/reports.php', 'key' => 'reports'],
        ['icon' => 'person-x-fill', 'label' => 'Impayés', 'url' => BASE_URL . 'views/comptabilite/unpaid.php', 'key' => 'unpaid'],
    ];
}

$currentKey = $pageKey ?? 'dashboard';

// Couleurs par rôle
$roleColors = [
    'admin'        => ['primary' => '#1e293b', 'accent' => '#2563eb'],
    'pedagogie'    => ['primary' => '#1e293b', 'accent' => '#059669'],
    'comptabilite' => ['primary' => '#1e293b', 'accent' => '#d97706'],
];
$colors = $roleColors[$role] ?? $roleColors['admin'];

$roleLabels = [
    'admin'        => 'Administrateur',
    'pedagogie'    => 'Pédagogie',
    'comptabilite' => 'Comptabilité',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Dashboard' ?> — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: <?= $colors['primary'] ?>;
            --accent: <?= $colors['accent'] ?>;
            --topbar-height: 64px;
        }
        * { font-family: 'Inter', sans-serif; }
        body { background: #f1f5f9; margin: 0; }

        /* ===== SIDEBAR ===== */
        #sidebar {
            position: fixed;
            left: 0; top: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--sidebar-bg);
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 1000;
            transition: all 0.3s ease;
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,0.1) transparent;
        }
        #sidebar::-webkit-scrollbar { width: 4px; }
        #sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }

        .sidebar-brand {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        .brand-icon {
            width: 42px; height: 42px;
            background: var(--accent);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .brand-icon i { color: #fff; font-size: 1.3rem; }
        .brand-text { color: #fff; font-size: 0.9rem; font-weight: 600; line-height: 1.3; }
        .brand-sub  { color: rgba(255,255,255,0.5); font-size: 0.72rem; font-weight: 400; }

        .sidebar-section {
            padding: 1.2rem 1rem 0.5rem;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.35);
        }

        .nav-item { margin: 2px 8px; }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            color: rgba(255,255,255,0.65);
            border-radius: 10px;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        .nav-link i { font-size: 1.05rem; flex-shrink: 0; }
        .nav-link:hover { background: rgba(255,255,255,0.07); color: #fff; }
        .nav-link.active {
            background: var(--accent) !important;
            color: #fff !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }

        /* ===== TOPBAR ===== */
        #topbar {
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            height: var(--topbar-height);
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            gap: 1rem;
            z-index: 999;
            transition: left 0.3s;
        }

        .page-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }

        .topbar-right { margin-left: auto; display: flex; align-items: center; gap: 0.75rem; }

        .user-dropdown .dropdown-toggle {
            background: none; border: none;
            display: flex; align-items: center; gap: 10px;
            padding: 6px 12px;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .user-dropdown .dropdown-toggle:hover { background: #f1f5f9; }

        .user-avatar {
            width: 38px; height: 38px;
            background: var(--accent);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 0.9rem;
        }
        .user-info { text-align: left; line-height: 1.2; }
        .user-name  { font-size: 0.85rem; font-weight: 600; color: #1e293b; }
        .user-role  { font-size: 0.72rem; color: #64748b; }

        /* ===== MAIN CONTENT ===== */
        #main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--topbar-height);
            padding: 1.75rem;
            min-height: calc(100vh - var(--topbar-height));
            transition: margin-left 0.3s;
        }

        /* ===== CARDS ===== */
        .stat-card {
            border-radius: 16px;
            padding: 1.4rem 1.6rem;
            color: #fff;
            position: relative;
            overflow: hidden;
            border: none;
        }
        .stat-card .icon-wrap {
            width: 52px; height: 52px;
            background: rgba(255,255,255,0.2);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; margin-bottom: 1rem;
        }
        .stat-card .stat-value { font-size: 2rem; font-weight: 700; margin-bottom: 0.2rem; }
        .stat-card .stat-label { font-size: 0.82rem; opacity: 0.85; }
        .stat-card::after {
            content: '';
            position: absolute;
            top: -20px; right: -20px;
            width: 100px; height: 100px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }

        .card { border: none; border-radius: 16px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
        .card-header { background: #fff; border-bottom: 1px solid #f1f5f9; border-radius: 16px 16px 0 0 !important; padding: 1rem 1.5rem; }
        .card-header .card-title { font-weight: 700; font-size: 1rem; margin: 0; color: #1e293b; }

        /* ===== TABLES ===== */
        .table { font-size: 0.875rem; }
        .table thead th { background: #f8fafc; font-weight: 600; color: #475569; border: none; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .table tbody td { vertical-align: middle; border-color: #f1f5f9; }
        .table-hover tbody tr:hover { background: #f8fafc; }

        .badge-status { font-size: 0.75rem; padding: 5px 10px; border-radius: 20px; font-weight: 500; }

        /* ===== BUTTONS ===== */
        .btn-primary-custom {
            background: var(--accent);
            border: none; color: #fff;
            border-radius: 10px; font-weight: 600;
            padding: 9px 18px; font-size: 0.88rem;
            transition: all 0.2s;
        }
        .btn-primary-custom:hover { opacity: 0.9; transform: translateY(-1px); color: #fff; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.show { transform: translateX(0); }
            #topbar { left: 0; }
            #main-content { margin-left: 0; }
            .overlay { display: block !important; }
        }

        .overlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }

        /* Toggle button */
        .sidebar-toggle {
            background: none; border: none;
            padding: 6px; border-radius: 8px;
            cursor: pointer; color: #475569;
            font-size: 1.2rem;
            transition: background 0.2s;
        }
        .sidebar-toggle:hover { background: #f1f5f9; }
        /* print styles */
        @media print {
            body { background: #fff; }
            #sidebar, #topbar, .btn, .sidebar-toggle, .nav-link, .overlay { display: none !important; }
            #main-content { margin: 0; padding: 0; }
            .card { box-shadow: none; }
        }
    </style>
</head>
<body>

<!-- Overlay mobile -->
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- ===== SIDEBAR ===== -->
<nav id="sidebar">
    <a class="sidebar-brand" href="<?= BASE_URL ?>index.php">
        <div class="brand-icon">
            <img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo ISDB" style="width: 100%; height: 100%; object-fit: contain;">
        </div>
        <div>
            <div class="brand-text">ISDB</div>
            <div class="brand-sub"><?= $roleLabels[$role] ?? '' ?></div>
        </div>
    </a>

    <div class="sidebar-section">Navigation</div>

    <?php foreach ($menus as $menu): ?>
    <div class="nav-item">
        <a href="<?= $menu['url'] ?>" class="nav-link <?= $currentKey === $menu['key'] ? 'active' : '' ?>">
            <i class="bi bi-<?= $menu['icon'] ?>"></i>
            <span><?= $menu['label'] ?></span>
        </a>
    </div>
    <?php endforeach; ?>

    <div class="sidebar-section mt-3">Compte</div>
    <div class="nav-item">
        <a href="<?= BASE_URL ?>auth/change_password.php" class="nav-link <?= $currentKey === 'change_password' ? 'active' : '' ?>">
            <i class="bi bi-key-fill"></i>
            <span>Mon mot de passe</span>
        </a>
    </div>
    <div class="nav-item">
        <a href="<?= BASE_URL ?>auth/logout.php" class="nav-link text-danger-soft">
            <i class="bi bi-box-arrow-left"></i>
            <span>Déconnexion</span>
        </a>
    </div>
</nav>

<!-- ===== TOPBAR ===== -->
<header id="topbar">
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <h1 class="page-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>

    <div class="topbar-right">
        <!-- Année scolaire -->
        <span class="badge bg-light text-secondary border" style="font-size:0.78rem;padding:6px 12px">
            <i class="bi bi-calendar3 me-1"></i><?= ANNEE_SCOLAIRE_ACTIVE ?>
        </span>

        <!-- User dropdown -->
        <?php
        $_photoUrl = null;
        try {
            $_uStmt = Database::getInstance()->getConnection()
                        ->prepare("SELECT photo FROM users WHERE id=?");
            $_uStmt->execute([$user['id']]);
            $_uPhoto = $_uStmt->fetchColumn();
            if ($_uPhoto) {
                $_photoPath = __DIR__ . '/../../assets/uploads/profiles/' . $_uPhoto;
                if (file_exists($_photoPath)) {
                    $_photoUrl = BASE_URL . 'assets/uploads/profiles/' . $_uPhoto;
                }
            }
        } catch(Exception $_e) {}
        ?>
        <div class="dropdown user-dropdown">
            <button class="dropdown-toggle" data-bs-toggle="dropdown">
                <div class="user-avatar" style="<?= $_photoUrl ? 'padding:0;overflow:hidden' : '' ?>">
                    <?php if ($_photoUrl): ?>
                    <img src="<?= htmlspecialchars($_photoUrl) ?>" alt=""
                         style="width:100%;height:100%;object-fit:cover;border-radius:50%">
                    <?php else: ?>
                    <?= strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)) ?>
                    <?php endif; ?>
                </div>
                <div class="user-info d-none d-md-block">
                    <div class="user-name"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></div>
                    <div class="user-role"><?= $roleLabels[$role] ?? $role ?></div>
                </div>
                <i class="bi bi-chevron-down" style="font-size:0.7rem;color:#94a3b8"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:12px;min-width:180px">
                <li><h6 class="dropdown-header"><?= htmlspecialchars($user['email']) ?></h6></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>auth/profile.php"><i class="bi bi-person me-2"></i>Profil</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>auth/change_password.php"><i class="bi bi-key me-2"></i>Changer mon mot de passe</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>auth/logout.php"><i class="bi bi-box-arrow-left me-2"></i>Déconnexion</a></li>
            </ul>
        </div>
    </div>
</header>

<!-- ===== MAIN ===== -->
<main id="main-content">
<?php
// Le contenu de la page sera inclus ici
// Chaque page doit appeler : renderFlash() pour afficher les messages
?>
