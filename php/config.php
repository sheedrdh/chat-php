<?php
/**
 * config.php
 * Configuration de la base, démarrage de session sécurisée,
 * fonctions utilitaires (CSRF, connexion PDO, anti‑spam…).
 */

declare(strict_types = 1)
;

// -------------------------------------------------
// 1. Paramètres de connexion DB (à adapter)
// -------------------------------------------------
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'realtime_chat');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP → password vide par défaut

// -------------------------------------------------
// 2. Démarrage de session sécurisée
// -------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        // Si vous avez HTTPS :
        // 'cookie_secure' => true,
        'use_strict_mode' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

// -------------------------------------------------
// 3. PDO singleton
// -------------------------------------------------
function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}

// -------------------------------------------------
// 4. CSRF token helpers
// -------------------------------------------------
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function validateCsrfToken(string $token): bool
{
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// -------------------------------------------------
// 5. Fonction anti‑spam (1 message / 2 s max)
// -------------------------------------------------
function canSendMessage(): bool
{
    $now = time();
    if (isset($_SESSION['last_msg_at']) && ($now - $_SESSION['last_msg_at']) < 2) {
        return false;
    }
    $_SESSION['last_msg_at'] = $now;
    return true;
}

// -------------------------------------------------
// 6. Fonction de réponse JSON standardisée
// -------------------------------------------------
function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
