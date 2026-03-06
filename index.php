<?php
require_once __DIR__.'/php/config.php';
$csrf = generateCsrfToken();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Chat temps reel - PHP/MySQL</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?= time() ?>">
</head>
<body>
<div class="container py-5">
<?php if (empty($_SESSION['user_id'])): ?>
    <div class="row g-4">
        <div class="col-md-6">
            <h3>Inscription</h3>
            <form id="registerForm" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <div class="mb-3">
                    <label class="form-label">Pseudo</label>
                    <input type="text" name="username" class="form-control" required minlength="3" placeholder="Choisissez un pseudo">
                </div>
                <div class="mb-3">
                    <label class="form-label">E-mail</label>
                    <input type="email" name="email" class="form-control" required placeholder="votre@email.com">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mot de passe</label>
                    <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min. 6 caracteres">
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirmer</label>
                    <input type="password" name="confirm" class="form-control" required minlength="6" placeholder="Retapez le mot de passe">
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-user-plus"></i> S'inscrire</button>
            </form>
        </div>
        <div class="col-md-6">
            <h3>Connexion</h3>
            <form id="loginForm" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <div class="mb-3">
                    <label class="form-label">E-mail</label>
                    <input type="email" name="email" class="form-control" required placeholder="votre@email.com">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mot de passe</label>
                    <input type="password" name="password" class="form-control" required placeholder="Votre mot de passe">
                </div>
                <button type="submit" class="btn btn-success w-100"><i class="fa-solid fa-right-to-bracket"></i> Se connecter</button>
            </form>
        </div>
    </div>
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index:11"><div id="toast" class="toast align-items-center text-bg-primary border-0" role="alert"><div class="d-flex"><div class="toast-body" id="toastMessage"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div></div></div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/chat.js?v=<?= time() ?>"></script>
    <script>
        const csrfToken = "<?= $csrf ?>";
        document.addEventListener('DOMContentLoaded', function() { initChat(); });
    </script>
<?php else: ?>
    <div class="chat-header d-flex justify-content-between align-items-center mb-3">
        <h4><i class="fa-solid fa-comments"></i> Chat global</h4>
        <button id="logoutBtn" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Deconnexion</button>
    </div>
    <div id="chatBox" class="border rounded p-3 mb-3" style="height:450px; overflow-y:auto;"></div>
    <form id="msgForm" class="d-flex gap-2">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input id="msgInput" type="text" class="form-control" placeholder="Ecrire un message..." maxlength="500" autocomplete="off" required>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Envoyer</button>
    </form>
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index:11"><div id="toast" class="toast align-items-center text-bg-primary border-0" role="alert"><div class="d-flex"><div class="toast-body" id="toastMessage"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div></div></div>
    <div class="mt-3 mode-selector">
        <span class="me-2 text-secondary"><i class="fa-solid fa-signal"></i> Mode :</span>
        <label class="form-check-label me-3"><input type="radio" name="rtMode" value="ajax" checked class="form-check-input"> AJAX</label>
        <label class="form-check-label"><input type="radio" name="rtMode" value="ws" class="form-check-input"> WebSocket</label>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/chat.js?v=<?= time() ?>"></script>
    <script src="assets/js/chat_ws.js?v=<?= time() ?>"></script>
    <script>
        const csrfToken = "<?= $csrf ?>";
        const userName = "<?= htmlspecialchars($_SESSION['username'], ENT_QUOTES) ?>";
        document.addEventListener('DOMContentLoaded', function() { initChat(); });
    </script>
<?php endif; ?>
</div>
</body>
</html>