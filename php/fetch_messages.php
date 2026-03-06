<?php
/**
 * fetch_messages.php
 * Retourne les messages créés après le dernier ID connu du client.
 * Paramètre GET : last_id (int) – le plus grand ID déjà affiché.
 */

require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    jsonResponse(['error' => 'Non authentifié.'], 401);
}

// Valeur par défaut → 0 (récupérer les 50 derniers)
$lastId = (int)($_GET['last_id'] ?? 0);
$limit  = 50; // limites de sécurité

try {
    $pdo = getPDO();
    $stmt = $pdo->prepare('
        SELECT m.id, m.content, m.created_at, u.username 
        FROM messages m 
        JOIN users u ON m.user_id = u.id 
        WHERE m.id > :last 
        ORDER BY m.id ASC 
        LIMIT :lim
    ');
    $stmt->bindValue(':last', $lastId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $messages = $stmt->fetchAll();

    // Nettoyage HTML avant envoi
    foreach ($messages as &$msg) {
        $msg['content'] = htmlspecialchars($msg['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    jsonResponse(['messages' => $messages]);
} catch (PDOException $e) {
    jsonResponse(['error' => 'Erreur serveur.'], 500);
}
