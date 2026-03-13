<?php
$conn->set_charset("utf8mb4");
/**
 * Configuration de la base de données
 * Modifier selon votre configuration XAMPP
 */

// Chargement .env local si présent (développement XAMPP)
$_envFile = __DIR__ . '/../.env';
if (file_exists($_envFile)) {
    foreach (file($_envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $_line) {
        if (str_starts_with(trim($_line), '#') || !str_contains($_line, '=')) continue;
        [$_k, $_v] = explode('=', $_line, 2);
        $_ENV[trim($_k)] = trim($_v);
        putenv(trim($_k) . '=' . trim($_v));
    }
}

define('DB_HOST',    $_ENV['DB_HOST']    ?? getenv('DB_HOST')    ?: 'localhost');
define('DB_NAME',    $_ENV['DB_NAME']    ?? getenv('DB_NAME')    ?: 'school_db');
define('DB_USER',    $_ENV['DB_USER']    ?? getenv('DB_USER')    ?: 'root');
define('DB_PASS',    $_ENV['DB_PASS']    ?? getenv('DB_PASS')    ?: '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME',   $_ENV['APP_NAME']  ?? getenv('APP_NAME')   ?: 'ISDB - Gestion Scolaire');
define('APP_VERSION', '1.0.0');
define('BASE_URL',   $_ENV['BASE_URL']  ?? getenv('BASE_URL')   ?: 'http://localhost/school_app/');
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
// Calcul automatique de l'année académique
// Règle : le nouvel exercice démarre en septembre (mois >= 9)
// Ex : février 2026 → 2025-2026 | octobre 2026 → 2026-2027
$_moisCourant  = (int)date('n');
$_anneeCourante = (int)date('Y');
$_anneeDebut   = $_moisCourant >= 9 ? $_anneeCourante : $_anneeCourante - 1;
define('ANNEE_SCOLAIRE_ACTIVE', $_anneeDebut . '-' . ($_anneeDebut + 1));

/**
 * Classe Database - Singleton PDO
 */
class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE              => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE   => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES     => false,
            PDO::MYSQL_ATTR_INIT_COMMAND   => "SET NAMES utf8mb4 COLLATE utf8mb4_general_ci",
        ];
        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Connexion DB échouée: ' . $e->getMessage()]));
        }
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO {
        return $this->pdo;
    }
}
