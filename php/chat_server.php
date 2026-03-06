<?php
/**
 * chat_server.php
 * Serveur WebSocket RP Ratchet.
 * - Authentifie les utilisateurs via un token JWT ou via la session (simplifié ici: query param `uid`).
 * - Diffuse les nouveaux messages à tous les clients connectés.
 * - Persiste chaque message en base (re‑utilise les mêmes fonctions que send_message.php).
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/config.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

class Chat implements MessageComponentInterface
{
    /** @var \SplObjectStorage|ConnectionInterface[] */
    protected $clients;
    /** @var array Mapping connection => user_id */
    protected $userIds = [];

    public function __construct()
    {
        $this->clients = new \SplObjectStorage;
        echo "Chat WebSocket server démarré.\n";
    }

    public function onOpen(ConnectionInterface $conn)
    {
        // Attente d’un message JSON contenant {type:'auth', uid:123}
        $this->clients->attach($conn);
    // Pas d'auth automatisée – on attend le message d'auth.
    }

    public function onMessage(ConnectionInterface $from, $msg)
    {
        $data = json_decode($msg, true);
        if (!$data || !isset($data['type'])) {
            $from->send(json_encode(['error' => 'Message invalide.']));
            return;
        }

        // -------------------------------------------------
        // 1️⃣ Authentification
        // -------------------------------------------------
        if ($data['type'] === 'auth') {
            $uid = (int)($data['uid'] ?? 0);
            if ($uid <= 0) {
                $from->send(json_encode(['error' => 'UID manquant.']));
                $from->close();
                return;
            }
            // Vérifier que l'UID existe réellement (facultatif mais recommandé)
            $pdo = getPDO();
            $stmt = $pdo->prepare('SELECT id, username FROM users WHERE id = :id');
            $stmt->execute([':id' => $uid]);
            $user = $stmt->fetch();
            if (!$user) {
                $from->send(json_encode(['error' => 'Utilisateur inconnu.']));
                $from->close();
                return;
            }
            $this->userIds[$from->resourceId] = $user; // sauvegarde
            $from->send(json_encode(['type' => 'auth_ok', 'username' => $user['username']]));
            return;
        }

        // -------------------------------------------------
        // 2️⃣ Message texte
        // -------------------------------------------------
        if ($data['type'] === 'message') {
            // Vérifier qu’on est authentifié
            if (empty($this->userIds[$from->resourceId])) {
                $from->send(json_encode(['error' => 'Non authentifié.']));
                return;
            }

            $content = trim($data['content'] ?? '');
            if ($content === '' || mb_strlen($content) > 500) {
                $from->send(json_encode(['error' => 'Contenu invalide.']));
                return;
            }

            // Anti‑spam simple (1 msg / 2s) – on utilise un timestamp stocké dans la connexion
            if (isset($from->lastMsgAt) && (time() - $from->lastMsgAt) < 2) {
                $from->send(json_encode(['error' => 'Trop rapide.']));
                return;
            }
            $from->lastMsgAt = time();

            // Persistance en base
            $pdo = getPDO();
            $stmt = $pdo->prepare('INSERT INTO messages (user_id, content) VALUES (:uid, :msg)');
            $stmt->execute([
                ':uid' => $this->userIds[$from->resourceId]['id'],
                ':msg' => $content,
            ]);
            $mid = (int)$pdo->lastInsertId();

            // Récupérer le message complet
            $stmt = $pdo->prepare('
                SELECT m.id, m.content, m.created_at, u.username 
                FROM messages m 
                JOIN users u ON m.user_id = u.id 
                WHERE m.id = :mid
            ');
            $stmt->execute([':mid' => $mid]);
            $msg = $stmt->fetch();
            $msg['content'] = htmlspecialchars($msg['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            // Broadcast à tous les clients connectés (authentifiés)
            $payload = json_encode(['type' => 'new_msg', 'message' => $msg]);
            foreach ($this->clients as $client) {
                if (isset($this->userIds[$client->resourceId])) {
                    $client->send($payload);
                }
            }
            return;
        }

        // -------------------------------------------------
        // 3️⃣ Message inconnu
        // -------------------------------------------------
        $from->send(json_encode(['error' => 'Type inconnu.']));
    }

    public function onClose(ConnectionInterface $conn)
    {
        $this->clients->detach($conn);
        unset($this->userIds[$conn->resourceId]);
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        error_log('WebSocket error: ' . $e->getMessage());
        $conn->close();
    }
}

// -----------------------------------------------------------------
// Lancement du serveur
// -----------------------------------------------------------------
$port = 8080; // modifier si le port 8080 est occupé
$loop = React\EventLoop\Factory::create();
$webSock = new React\Socket\Server('0.0.0.0:' . $port, $loop);
$webServer = new Ratchet\Server\IoServer(
    new Ratchet\Http\HttpServer(
    new Ratchet\WebSocket\WsServer(
    new Chat()
    )
    ),
    $webSock,
    $loop    );
echo "WebSocket server listening on ws://0.0.0.0:$port\n";
$loop->run();
