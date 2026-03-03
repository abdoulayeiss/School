<?php
/**
 * Point d'entrée principal - Router
 * school_app/index.php
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

// Redirection selon rôle
if (isLoggedIn()) {
    $role = $_SESSION['user_role'];
    switch ($role) {
        case 'admin':
            header('Location: ' . BASE_URL . 'views/admin/dashboard.php');
            break;
        case 'pedagogie':
            header('Location: ' . BASE_URL . 'views/pedagogie/dashboard.php');
            break;
        case 'comptabilite':
            header('Location: ' . BASE_URL . 'views/comptabilite/dashboard.php');
            break;
        default:
            header('Location: ' . BASE_URL . 'auth/logout.php');
    }
} else {
    header('Location: ' . BASE_URL . 'auth/login.php');
}
exit;
