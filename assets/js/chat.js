/**
 * chat.js
 * Gestion du chat en mode AJAX (polling toutes les 2 s).
 * Fonctionnalités :  
 *  - envoi de message via fetch POST (`send_message.php`)  
 *  - récupération des nouveaux messages via fetch GET (`fetch_messages.php`)  
 *  - affichage, scroll automatique, toasts d’erreur.
 */

let lastMessageId = 0; // numéro du dernier message reçu
let pollInterval = null;

/**
 * Affiche un toast Bootstrap.
 * @param {string} msg
 * @param {string} type ('primary'|'danger'|'success'|...)
 */
function showToast(msg, type = 'primary') {
    const toastEl = document.getElementById('toast');
    const toastBody = document.getElementById('toastMessage');
    toastBody.textContent = msg;
    toastEl.className = `toast align-items-center text-bg-${type} border-0`;
    const toast = new bootstrap.Toast(toastEl);
    toast.show();
}

/**
 * Récupère les messages depuis le serveur (polling).
 */
async function loadMessages() {
    try {
        const resp = await fetch(`php/fetch_messages.php?last_id=${lastMessageId}`);
        if (!resp.ok) throw new Error('Erreur serveur');
        const data = await resp.json();
        if (data.error) throw new Error(data.error);
        const msgs = data.messages || [];
        const chatBox = document.getElementById('chatBox');
        msgs.forEach(m => {
            const div = document.createElement('div');
            div.className = 'mb-2';
            const time = new Date(m.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            div.innerHTML = `<strong>${m.username}</strong> <small class="text-muted">${time}</small><br>${m.content}`;
            chatBox.appendChild(div);
            lastMessageId = Math.max(lastMessageId, m.id);
        });
        // Scroll automatique si déjà en bas ou si aucun scroll (premier load)
        if (chatBox.scrollHeight - chatBox.scrollTop <= chatBox.clientHeight + 30) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    } catch (err) {
        console.error(err);
        showToast(err.message, 'danger');
    }
}

/**
 * Envoie le message écrit dans le formulaire.
 * @param {Event} e
 */
async function sendMessage(e) {
    e.preventDefault();
    const input = document.getElementById('msgInput');
    const content = input.value.trim();
    if (!content) return;

    const formData = new FormData();
    formData.append('csrf', csrfToken);
    formData.append('content', content);

    try {
        const resp = await fetch('php/send_message.php', {
            method: 'POST',
            body: formData,
        });
        const data = await resp.json();
        if (!resp.ok) throw new Error(data.error || 'Erreur serveur');
        // Message ajouté, on le pousse immédiatement dans le chat
        const chatBox = document.getElementById('chatBox');
        const m = data.message;
        const div = document.createElement('div');
        div.className = 'mb-2';
        const time = new Date(m.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        div.innerHTML = `<strong>${m.username}</strong> <small class="text-muted">${time}</small><br>${m.content}`;
        chatBox.appendChild(div);
        chatBox.scrollTop = chatBox.scrollHeight;
        lastMessageId = Math.max(lastMessageId, m.id);
        input.value = '';
    } catch (err) {
        console.error(err);
        showToast(err.message, 'danger');
    }
}

/**
 * Déconnexion
 */
async function logout() {
    try {
        const resp = await fetch('php/logout.php');
        const data = await resp.json();
        if (data.success) {
            location.reload();
        } else {
            throw new Error(data.error || 'Déconnexion impossible');
        }
    } catch (e) {
        console.error(e);
        showToast(e.message, 'danger');
    }
}

/**
 * Initialisation : gestion des événements et lancement du polling.
 */
function initChat() {
    console.log("initChat was called!");
    // Si on a le formulaire du message → on est en mode chat
    const msgForm = document.getElementById('msgForm');
    if (msgForm) {
        msgForm.addEventListener('submit', sendMessage);
        document.getElementById('logoutBtn').addEventListener('click', logout);
        // Démarrer le poll immédiatement, puis toutes les 2 s
        loadMessages();
        pollInterval = setInterval(loadMessages, 2000);
    }

    // Gestion des formulaires d’inscription / connexion (AJAX)
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(registerForm);
            try {
                const resp = await fetch('php/register.php', { method: 'POST', body: fd });
                const data = await resp.json();
                if (data.success) {
                    showToast(data.success, 'success');
                    // Après inscription on force la connexion via login (ou reload)
                    setTimeout(() => location.reload(), 1500);
                } else {
                    throw new Error(data.error);
                }
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });
    }

    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(loginForm);
            try {
                const resp = await fetch('php/login.php', { method: 'POST', body: fd });
                const data = await resp.json();
                if (data.success) {
                    showToast(data.success, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    throw new Error(data.error);
                }
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });
    }

    // Sélection du mode temps‑réel (pour le cas WebSocket)
    const rtMode = document.getElementsByName('rtMode');
    rtMode.forEach(r => r.addEventListener('change', () => {
        if (r.value === 'ws') {
            // Désactiver le polling
            clearInterval(pollInterval);
            // Lancer le client WebSocket (défini dans chat_ws.js)
            initWebSocket();
        } else {
            // Retour AJAX
            if (typeof ws !== 'undefined') ws.close();
            loadMessages();
            pollInterval = setInterval(loadMessages, 2000);
        }
    }));
}
