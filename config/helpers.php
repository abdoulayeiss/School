<?php
/**
 * Helpers : Session, Auth, Sécurité
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ======= AUTH HELPERS ======= */

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'auth/login.php');
        exit;
    }
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $roles)) {
        header('Location: ' . BASE_URL . 'views/errors/403.php');
        exit;
    }
}

function currentUser(): array {
    return [
        'id'     => $_SESSION['user_id']    ?? null,
        'nom'    => $_SESSION['user_nom']   ?? '',
        'prenom' => $_SESSION['user_prenom'] ?? '',
        'email'  => $_SESSION['user_email'] ?? '',
        'role'   => $_SESSION['user_role']  ?? '',
    ];
}

function hasRole(string ...$roles): bool {
    return in_array($_SESSION['user_role'] ?? '', $roles);
}

/* ======= SÉCURITÉ ======= */

function sanitize(string $data): string {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function generateToken(): string {
    return bin2hex(random_bytes(32));
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function renderFlash(): string {
    $flash = getFlash();
    if (!$flash) return '';
    $icon = $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'danger' ? 'x-circle' : 'info-circle');
    return "<div class='alert alert-{$flash['type']} alert-dismissible fade show' role='alert'>
                <i class='bi bi-{$icon} me-2'></i>{$flash['message']}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

/* ======= FORMATAGE ======= */

function formatDate(string $date): string {
    if (!$date) return '-';
    return date('d/m/Y', strtotime($date));
}

function formatMontant(float $montant): string {
    return number_format($montant, 0, ',', ' ') . ' FCFA';
}

function getMention(float $note): array {
    if ($note >= 16) return ['label' => 'Très Bien', 'class' => 'success'];
    if ($note >= 14) return ['label' => 'Bien', 'class' => 'primary'];
    if ($note >= 12) return ['label' => 'Assez Bien', 'class' => 'info'];
    if ($note >= 10) return ['label' => 'Passable', 'class' => 'warning'];
    return ['label' => 'Insuffisant', 'class' => 'danger'];
}

/* ======= LOGGING ======= */

function logActivity(string $action, string $table = '', int $recordId = 0, string $details = ''): void {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO activity_log (user_id, action, table_name, record_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $action,
            $table,
            $recordId ?: null,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
    } catch (Exception $e) {
        // Silently fail - logging shouldn't break app
    }
}

/* ======= PAGINATION ======= */

function paginate(int $total, int $perPage, int $currentPage): array {
    $totalPages = (int) ceil($total / $perPage);
    $offset     = ($currentPage - 1) * $perPage;
    return [
        'total'        => $total,
        'per_page'     => $perPage,
        'current_page' => $currentPage,
        'total_pages'  => $totalPages,
        'offset'       => $offset,
        'has_prev'     => $currentPage > 1,
        'has_next'     => $currentPage < $totalPages,
    ];
}
