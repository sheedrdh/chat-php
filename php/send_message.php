<?php
/**
 * send_message.php
 * Enregistre un nouveau message et le renvoie au client.
 * Doit être appelé avec une session authentifiée.
 */

require_once __DIR__ . '/config.php';

// Vérifier que l'utilisateur est bien connecté
if (empty($_SESSION['user_id'])) {
    jsonResponse(['error' => 'Non authentifié.'], 401);
}

// Méthode POST uniquement
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Méthode HTTP non autorisée.'], 405);
}

// CSRF token
if (!validateCsrfToken($_POST['csrf'] ?? '')) {
    jsonResponse(['error' => 'Token CSRF invalide.'], 403);
}

// Limite anti‑spam
if (!canSendMessage()) {
    jsonResponse(['error' => 'Vous envoyez les messages trop rapidement.'], 429);
}

// Récupérer le texte
$content = trim($_POST['content'] ?? '');
if ($content === '') {
    jsonResponse(['error' => 'Le message est vide.'], 400);
}
if (mb_strlen($content) > 500) {
    jsonResponse(['error' => 'Message trop long (max. 500 caractères).'], 400);
}

// Sécuriser le contenu (HTML entities) – on stocke le texte “tel quel”, mais on le nettoie à l’affichage.
try {
    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO messages (user_id, room_id, content) VALUES (:uid, :rid, :msg)');
    $stmt->execute([
        ':uid' => $_SESSION['user_id'],
        ':rid' => null,               // salon global – adapter si vous avez des rooms
        ':msg' => $content,
    ]);
    $messageId = (int)$pdo->lastInsertId();

    // Récupérer le message complet (avec timestamp & username) pour le renvoyer immédiatement
    $stmt = $pdo->prepare('
        SELECT m.id, m.content, m.created_at, u.username 
        FROM messages m 
        JOIN users u ON m.user_id = u.id 
        WHERE m.id = :mid
    ');
    $stmt->execute([':mid' => $messageId]);
    $msg = $stmt->fetch();

    // Encode HTML pour éviter XSS côté client
    $msg['content'] = htmlspecialchars($msg['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    jsonResponse(['success' => 'Message envoyé.', 'message' => $msg]);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Erreur serveur.'], 500);
}
