<?php
/**
 * login.php
 * Authentifie l’utilisateur, crée la session.
 */

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Méthode HTTP non autorisée.'], 405);
}

// CSRF check
if (!validateCsrfToken($_POST['csrf'] ?? '')) {
    jsonResponse(['error' => 'Token CSRF invalide.'], 403);
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($password)) {
    jsonResponse(['error' => 'Identifiants incomplets.'], 400);
}

try {
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT id, username, password FROM users WHERE email = :e LIMIT 1');
    $stmt->execute([':e' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(['error' => 'E‑mail ou mot de passe incorrect.'], 401);
    }

    // Auth OK → stocker les infos essentielles dans la session
    $_SESSION['user_id']   = (int)$user['id'];
    $_SESSION['username'] = $user['username'];

    // Regénérer l’ID de session pour éviter le fixation
    session_regenerate_id(true);

    jsonResponse(['success' => 'Connexion réussie.']);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Erreur serveur.'], 500);
}
