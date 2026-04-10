<?php
session_start();
if(!isset($_SESSION['user'])) { header("Location: login.php"); exit(); }
include("config/layout.php");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assistant Amanda — Chanas Assurance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php renderSidebar('assistant'); ?>
<div class="main-wrapper">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Assistant Amanda</h1>
            <div class="breadcrumb">Dashboard / Assistant IA</div>
        </div>
        <div class="topbar-right">
            <button class="btn btn-outline btn-sm" onclick="clearChat()">🗑️ Effacer</button>
        </div>
    </div>

    <div class="page-content" style="height:calc(100vh - 70px - 56px);overflow:hidden">
        <div class="assistant-container">
            <!-- Profile -->
            <div class="assistant-profile">
                <img src="images/imageamanda.jpeg" alt="Amanda" class="assistant-photo">
                <div class="assistant-name">Amanda</div>
                <div class="assistant-status">
                    <div class="status-dot"></div>
                    En ligne — Prête à vous aider
                </div>
                <p style="font-size:12px;color:#9CA3AF;margin-top:10px;line-height:1.5">
                    Votre assistante intelligente pour tout ce qui concerne l'assurance chez Chanas.
                </p>
                <hr class="divider">
                <div class="quick-questions">
                    <h4>Questions rapides</h4>
                    <button class="quick-btn" onclick="sendQuick('Comment ajouter un nouveau client ?')">👥 Ajouter un client</button>
                    <button class="quick-btn" onclick="sendQuick('Comment créer un contrat ?')">📋 Créer un contrat</button>
                    <button class="quick-btn" onclick="sendQuick('Comment déclarer un sinistre ?')">⚠️ Déclarer un sinistre</button>
                    <button class="quick-btn" onclick="sendQuick('Quels types d\'assurance proposez-vous ?')">🛡️ Types d'assurance</button>
                    <button class="quick-btn" onclick="sendQuick('Comment enregistrer un paiement ?')">💳 Paiements</button>
                    <button class="quick-btn" onclick="sendQuick('Bonjour Amanda !')">👋 Dire bonjour</button>
                </div>
            </div>

            <!-- Chat -->
            <div class="chat-window">
                <div class="chat-header">
                    <img src="images/imageamanda.jpeg" style="width:36px;height:36px;border-radius:50%;object-fit:cover" alt="Amanda">
                    <div>
                        <div style="font-weight:700;font-size:14px">Amanda</div>
                        <div style="font-size:11px;color:#10B981">● En ligne</div>
                    </div>
                    <span style="margin-left:auto;font-size:11px;color:#9CA3AF">Assistante Chanas Assurance</span>
                </div>

                <div class="chat-messages" id="chat-messages">
                    <div class="message bot">
                        <div class="msg-avatar bot"><img src="images/imageamanda.jpeg" alt="Amanda"></div>
                        <div>
                            <div class="msg-bubble">
                                👋 Bonjour ! Je suis <strong>Amanda</strong>, votre assistante virtuelle chez Chanas Assurance.<br><br>
                                Je suis là pour vous aider avec :<br>
                                • La gestion des <strong>clients</strong><br>
                                • La création de <strong>contrats</strong><br>
                                • Les déclarations de <strong>sinistres</strong><br>
                                • Les <strong>paiements</strong><br>
                                • Toutes vos questions sur l'assurance<br><br>
                                Comment puis-je vous aider aujourd'hui ? 😊
                            </div>
                            <div class="msg-time"><?= date('H:i') ?></div>
                        </div>
                    </div>
                </div>

                <div class="chat-input-area">
                    <textarea class="chat-input" id="user-input" placeholder="Posez votre question à Amanda..." rows="1" onkeydown="handleKey(event)"></textarea>
                    <button class="btn-mic" id="btn-mic" onclick="toggleMic()" title="Parler">🎤</button>
                    <button class="btn-send" onclick="sendMessage()" title="Envoyer">➤</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const responses = {
    salutations: {
        triggers: ['bonjour','salut','hello','bonsoir','coucou','hi'],
        reply: "Bonjour ! Je suis Amanda, votre assistante Chanas Assurance. Comment puis-je vous aider aujourd'hui ?"
    },
    client: {
        triggers: ['client','ajouter client','nouveau client','créer client','gérer client'],
        reply: "Pour <strong>gérer les clients</strong>, rendez-vous dans le menu <strong>👥 Clients</strong>.<br><br>Vous pouvez :<br>• <strong>Ajouter</strong> un nouveau client en cliquant sur \"Nouveau Client\"<br>• <strong>Rechercher</strong> un client par nom ou email<br>• <strong>Filtrer</strong> par statut (Actif, Inactif, Suspendu)<br>• <strong>Supprimer</strong> un client si nécessaire"
    },
    contrat: {
        triggers: ['contrat','créer contrat','nouveau contrat','gestion contrat','assurance contrat'],
        reply: "Pour créer un <strong>contrat d'assurance</strong> :<br><br>1️⃣ Allez dans <strong>📋 Contrats</strong><br>2️⃣ Cliquez sur <strong>\"Nouveau Contrat\"</strong><br>3️⃣ Sélectionnez le <strong>client</strong><br>4️⃣ Choisissez le <strong>type d'assurance</strong><br>5️⃣ Renseignez le <strong>montant</strong> et les <strong>dates</strong><br>6️⃣ Cliquez sur <strong>\"Créer le Contrat\"</strong> ✅"
    },
    sinistre: {
        triggers: ['sinistre','déclarer','accident','dommage','incident','sinistres'],
        reply: "Pour <strong>déclarer un sinistre</strong> :<br><br>1️⃣ Rendez-vous dans <strong>⚠️ Sinistres</strong><br>2️⃣ Cliquez sur <strong>\"Déclarer Sinistre\"</strong><br>3️⃣ Sélectionnez le <strong>contrat concerné</strong><br>4️⃣ Renseignez la <strong>date</strong> et le <strong>type de sinistre</strong><br>5️⃣ Décrivez l'incident et indiquez le <strong>montant réclamé</strong><br><br>⚠️ <em>En cas d'urgence, contactez directement votre agence.</em>"
    },
    paiement: {
        triggers: ['paiement','payer','régler','prime','cotisation','règlement'],
        reply: "Pour enregistrer un <strong>paiement</strong> :<br><br>1️⃣ Allez dans <strong>💳 Paiements</strong><br>2️⃣ Cliquez sur <strong>\"Enregistrer Paiement\"</strong><br>3️⃣ Sélectionnez le <strong>contrat</strong><br>4️⃣ Indiquez le <strong>montant</strong> et la <strong>date</strong><br>5️⃣ Choisissez le <strong>mode de paiement</strong> (espèces, mobile money, virement, chèque)<br>6️⃣ Ajoutez une <strong>référence</strong> pour le suivi"
    },
    types: {
        triggers: ['type assurance','types','automobile','auto','vie','santé','habitation','voyage','agricole'],
        reply: "Chanas Assurance propose <strong>6 types de couverture</strong> :<br><br>🚗 <strong>AUTO</strong> — Assurance Automobile (50K–500K FCFA)<br>❤️ <strong>VIE</strong> — Assurance Vie (20K–1M FCFA)<br>🏥 <strong>SANTÉ</strong> — Assurance Santé (30K–300K FCFA)<br>🏠 <strong>HABITATION</strong> — Assurance Habitation (15K–200K FCFA)<br>✈️ <strong>VOYAGE</strong> — Assurance Voyage (5K–50K FCFA)<br>🌾 <strong>AGRICOLE</strong> — Assurance Agricole (25K–400K FCFA)"
    },
    dashboard: {
        triggers: ['tableau de bord','dashboard','statistiques','stats','chiffres'],
        reply: "Le <strong>Tableau de Bord</strong> vous donne une vue d'ensemble :<br><br>📊 Nombre de clients actifs<br>📋 Contrats en cours<br>💰 Primes totales<br>⚠️ Sinistres ouverts<br>💳 Paiements encaissés<br>⏰ Contrats expirant bientôt<br><br>Cliquez sur <strong>📊 Tableau de Bord</strong> dans le menu."
    },
    merci: {
        triggers: ['merci','thank','super','bravo','parfait','excellent'],
        reply: "Avec plaisir ! 😊 N'hésitez pas si vous avez d'autres questions. Je suis là pour vous aider ! 🛡️"
    },
    aide: {
        triggers: ['aide','help','assistance','question','problème'],
        reply: "Je peux vous aider avec :<br><br>👥 <strong>Gestion des clients</strong><br>📋 <strong>Création de contrats</strong><br>⚠️ <strong>Déclaration de sinistres</strong><br>💳 <strong>Enregistrement de paiements</strong><br>🛡️ <strong>Types d'assurance disponibles</strong><br>📊 <strong>Lecture du tableau de bord</strong><br><br>Que souhaitez-vous savoir ?"
    }
};

function getResponse(question) {
    const q = question.toLowerCase();
    for(const key in responses) {
        for(const trigger of responses[key].triggers) {
            if(q.includes(trigger)) return responses[key].reply;
        }
    }
    return "Je n'ai pas trouvé de réponse à votre question 🤔<br><br>Voici ce que je peux faire :<br>• Expliquer les <strong>fonctionnalités</strong> de l'application<br>• Guider sur la gestion des <strong>clients, contrats, sinistres</strong><br>• Informer sur les <strong>types d'assurance</strong><br><br>Reformulez votre question ou utilisez les <strong>questions rapides</strong> à gauche.";
}

function addMessage(text, isUser) {
    const container = document.getElementById('chat-messages');
    const time = new Date().toLocaleTimeString('fr-FR', {hour:'2-digit',minute:'2-digit'});
    const div = document.createElement('div');
    div.className = 'message ' + (isUser ? 'user' : 'bot');
    if(isUser) {
        div.innerHTML = `<div class="msg-avatar user-av">👤</div><div><div class="msg-bubble">${text}</div><div class="msg-time">${time}</div></div>`;
    } else {
        div.innerHTML = `<div class="msg-avatar bot"><img src="images/imageamanda.jpeg" alt="Amanda" style="width:100%;height:100%;object-fit:cover"></div><div><div class="msg-bubble">${text}</div><div class="msg-time">${time}</div></div>`;
    }
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}

function showTyping() {
    const container = document.getElementById('chat-messages');
    const div = document.createElement('div');
    div.className = 'message bot typing-indicator';
    div.id = 'typing';
    div.innerHTML = `<div class="msg-avatar bot"><img src="images/imageamanda.jpeg" alt="Amanda" style="width:100%;height:100%;object-fit:cover"></div><div><div class="msg-bubble"><div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div></div></div>`;
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}

function hideTyping() {
    const t = document.getElementById('typing');
    if(t) t.remove();
}

function sendMessage() {
    const input = document.getElementById('user-input');
    const text = input.value.trim();
    if(!text) return;
    addMessage(text, true);
    input.value = '';
    showTyping();
    const reply = getResponse(text);
    setTimeout(() => {
        hideTyping();
        addMessage(reply, false);
        speak(reply.replace(/<[^>]+>/g, ''));
    }, 800 + Math.random()*500);
}

function sendQuick(q) {
    document.getElementById('user-input').value = q;
    sendMessage();
}

function handleKey(e) {
    if(e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

function speak(text) {
    if('speechSynthesis' in window) {
        speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(text);
        u.lang = 'fr-FR';
        u.rate = 1,4;
        speechSynthesis.speak(u);
    }
}

let recognition = null;
function toggleMic() {
    const btn = document.getElementById('btn-mic');
    if(!recognition) {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        if(!SR) { alert('Reconnaissance vocale non supportée.'); return; }
        recognition = new SR();
        recognition.lang = 'fr-FR';
        recognition.onstart = () => btn.classList.add('listening');
        recognition.onresult = (e) => {
            document.getElementById('user-input').value = e.results[0][0].transcript;
            sendMessage();
        };
        recognition.onend = () => { btn.classList.remove('listening'); recognition = null; };
    }
    recognition.start();
}

function clearChat() {
    const c = document.getElementById('chat-messages');
    c.innerHTML = '';
    addMessage("Chat effacé. Comment puis-je vous aider ? 😊", false);
}

// Auto-greet
window.onload = () => {
    setTimeout(() => speak("Bonjour, je suis Amanda, votre assistante Chanas Assurance. Comment puis-je vous aider ?"), 500);
};
</script>
</body>
</html>
