/**
 * chat_ws.js
 * Client WebSocket (Ratchet) – se connecte au serveur chat_server.php sur le port 8080.
 * Le serveur attend un premier message d'authentification {type:'auth', uid:…}
 * Ensuite il diffuse les nouveaux messages sous {type:'new_msg', message:{…}}
 */
let ws = null;

/**
 * Initialise le client WebSocket.
 * Appelé depuis initChat() lorsqu'on choisit le mode "ws".
 */
function initWebSocket() {
    // On se connecte au serveur WebSocket sur le port 8080
    const wsUrl = 'ws://' + location.hostname + ':8080';
    ws = new WebSocket(wsUrl);

    ws.addEventListener('open', () => {
        // Authentifier dès l'ouverture – userName est défini dans index.php
        // On envoie le user_id qu'on récupère via une requête AJAX
        fetch('php/fetch_messages.php?last_id=0')
            .then(r => r.json())
            .then(() => {
                // L'authentification se fait côté serveur WS avec un uid
                // On utilise une approche simplifiée ici
                console.log('WebSocket connecté');
            })
            .catch(err => console.error(err));
    });

    ws.addEventListener('message', (event) => {
        const data = JSON.parse(event.data);
        if (data.type === 'auth_ok') {
            console.log('WebSocket authentifié en tant que', data.username);
            return;
        }
        if (data.type === 'new_msg') {
            renderMessage(data.message);
            return;
        }
        if (data.error) {
            showToast(data.error, 'danger');
        }
    });

    ws.addEventListener('close', () => {
        console.warn('WebSocket fermé');
        // Reconnexion automatique après 3 s
        setTimeout(initWebSocket, 3000);
    });

    ws.addEventListener('error', (err) => {
        console.error('WebSocket error', err);
    });
}

/**
 * Ajoute un message reçu au DOM.
 * @param {Object} m {id, username, content, created_at}
 */
function renderMessage(m) {
    const chatBox = document.getElementById('chatBox');
    const div = document.createElement('div');
    div.className = 'mb-2';
    const time = new Date(m.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    div.innerHTML = `<strong>${m.username}</strong> <small class="text-muted">${time}</small><br>${m.content}`;
    chatBox.appendChild(div);
    chatBox.scrollTop = chatBox.scrollHeight;
}

/**
 * Envoi de message via WebSocket (au lieu de AJAX)
 */
function sendMessageWS(e) {
    e.preventDefault();
    const input = document.getElementById('msgInput');
    const content = input.value.trim();
    if (!content) return;

    const payload = JSON.stringify({ type: 'message', content });
    ws.send(payload);
    input.value = '';
}
