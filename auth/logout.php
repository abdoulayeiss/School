<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

if (isLoggedIn()) {
    logActivity('LOGOUT', 'users', $_SESSION['user_id']);
}

session_destroy();
header('Location: ' . BASE_URL . 'auth/login.php');
exit;
