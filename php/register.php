<?php
/**
 * register.php
 * Validation des données d'inscription, insertion sécurisée avec PDO.
 */

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Méthode HTTP non autorisée.'], 405);
}

// CSRF check
if (!validateCsrfToken($_POST['csrf'] ?? '')) {
    jsonResponse(['error' => 'Token CSRF invalide.'], 403);
}

// Récupération et nettoyage des champs
$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email']    ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm']  ?? '';

// Validation basique
$errors = [];
if (strlen($username) < 3) $errors[] = 'Le pseudo doit contenir au moins 3 caractères.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Adresse e‑mail invalide.';
if (strlen($password) < 6) $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
if ($password !== $confirm) $errors[] = 'Les deux mots de passe ne correspondent pas.';

if ($errors) {
    jsonResponse(['error' => implode(' ', $errors)], 400);
}

// Insertion en base
try {
    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO users (username, email, password) VALUES (:u, :e, :p)');
    $stmt->execute([
        ':u' => $username,
        ':e' => $email,
        ':p' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    jsonResponse(['success' => 'Compte créé, vous pouvez vous connecter.']);
} catch (PDOException $e) {
    // Gestion d’unicité
    if ($e->getCode() === '23000') {
        jsonResponse(['error' => 'Pseudo ou e‑mail déjà utilisé.'], 409);
    }
    jsonResponse(['error' => 'Erreur serveur.'], 500);
}
