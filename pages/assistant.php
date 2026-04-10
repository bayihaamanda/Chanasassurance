<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: ../index.php"); exit(); }
include('../config/database.php');
$page_title = "Assistant Amanda";
include('../includes/header.php');
?>

<div class="page-header">
    <div class="page-title">Assistant IA Amanda<span>Votre assistante virtuelle intelligente</span></div>
</div>

<div class="assistant-layout">
    <!-- Amanda Panel -->
    <div>
        <div class="amanda-panel">
            <img src="../images/amanda.jpeg" alt="Amanda" class="amanda-avatar"
                 onerror="this.style.display='none'">
            <div class="amanda-name">Amanda</div>
            <div class="amanda-title">Assistante IA Chanas</div>
            <div class="amanda-status">
                <div class="status-dot"></div> En ligne
            </div>
        </div>

        <div class="card" style="margin-top:16px;">
            <div class="card-header"><div class="card-title"><i class="fas fa-lightbulb"></i> Suggestions</div></div>
            <div class="card-body" style="padding:12px;">
                <?php
                $questions = [
                    "Comment ajouter un nouveau client ?",
                    "Quels types d'assurance proposez-vous ?",
                    "Comment déclarer un sinistre ?",
                    "Comment créer un contrat ?",
                    "Combien de clients actifs ?",
                ];
                foreach ($questions as $q): ?>
                <button onclick="sendSuggestion('<?= htmlspecialchars(addslashes($q)) ?>')"
                    style="display:block; width:100%; text-align:left; background:var(--gray-50); border:1px solid var(--gray-200); border-radius:6px; padding:8px 10px; margin-bottom:8px; font-size:12px; cursor:pointer; transition:all 0.2s;"
                    onmouseover="this.style.background='#eff6ff'; this.style.borderColor='var(--primary-light)'"
                    onmouseout="this.style.background='var(--gray-50)'; this.style.borderColor='var(--gray-200)'">
                    <i class="fas fa-comment-dots" style="color:var(--primary); margin-right:6px;"></i>
                    <?= htmlspecialchars($q) ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Chat -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-comments"></i> Conversation avec Amanda</div>
            <button onclick="clearChat()" class="btn btn-sm btn-outline"><i class="fas fa-trash"></i> Effacer</button>
        </div>
        <div class="card-body" style="padding:16px;">
            <div class="chat-window" id="chat-window">
                <div class="chat-message bot">
                    <div class="chat-avatar-icon"><i class="fas fa-robot"></i></div>
                    <div class="chat-bubble">
                        Bonjour ! Je suis <strong>Amanda</strong>, votre assistante virtuelle Chanas Assurance. 🛡️<br><br>
                        Je peux vous aider à gérer vos clients, contrats, sinistres et répondre à toutes vos questions sur l'assurance. Comment puis-je vous aider aujourd'hui ?
                    </div>
                </div>
            </div>
            <div class="chat-input-area">
                <input type="text" id="chat-input" placeholder="Posez votre question à Amanda..."
                       onkeypress="if(event.key==='Enter') sendMessage()">
                <button class="btn-voice" id="btn-voice" onclick="toggleVoice()" title="Parler">
                    <i class="fas fa-microphone"></i>
                </button>
                <button class="btn-send" onclick="sendMessage()" title="Envoyer">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// ============================================================
// ASSISTANT AMANDA - LOGIQUE INTELLIGENTE
// ============================================================

let recognition = null;
let isRecording = false;

// Base de connaissances locale pour réponses rapides
const localKnowledge = {
    "bonjour|salut|hello": "Bonjour ! Je suis Amanda, votre assistante Chanas Assurance. Comment puis-je vous aider ? 😊",
    "client|ajouter client|nouveau client": "Pour ajouter un nouveau client, cliquez sur le menu <strong>Clients</strong> dans la barre latérale, puis sur le bouton <strong>Nouveau client</strong>. Remplissez les informations (nom, prénom, email, téléphone, ville...) et enregistrez.",
    "contrat|nouveau contrat|créer contrat": "Pour créer un contrat, rendez-vous dans <strong>Contrats</strong> → <strong>Nouveau contrat</strong>. Sélectionnez le client, le type d'assurance, définissez la prime et les dates. Le numéro de contrat est généré automatiquement.",
    "sinistre|déclarer sinistre|réclamation": "Pour déclarer un sinistre, allez dans <strong>Sinistres</strong> → <strong>Déclarer un sinistre</strong>. Sélectionnez le client et le contrat concerné, indiquez la date et décrivez l'incident en détail.",
    "paiement|prime|payer": "Les paiements se gèrent dans la section <strong>Paiements</strong>. Vous pouvez enregistrer les paiements par espèces, mobile money, virement ou chèque.",
    "type assurance|assurance auto|assurance vie|assurance santé": "Nous proposons plusieurs types d'assurance : <strong>Auto</strong>, <strong>Santé</strong>, <strong>Vie</strong>, <strong>Habitation</strong>, <strong>Voyage</strong> et <strong>Entreprise</strong>. Chaque type a sa prime de base configurable.",
    "dashboard|tableau de bord": "Le tableau de bord affiche un résumé complet : nombre de clients, contrats actifs, sinistres en cours et total des primes. Il permet d'accéder rapidement à toutes les fonctions.",
    "connexion|login|mot de passe": "Pour vous connecter, utilisez votre nom d'utilisateur et mot de passe fournis par l'administrateur. Le compte démo est <strong>admin / admin123</strong>.",
    "aide|help": "Je peux vous aider sur : gestion des clients, création de contrats, déclaration de sinistres, paiements des primes, et navigation dans le système. Posez-moi votre question !",
    "merci|au revoir|bye": "De rien ! N'hésitez pas si vous avez d'autres questions. Bonne journée ! 👋",
};

function findLocalAnswer(question) {
    const q = question.toLowerCase();
    for (const [keywords, answer] of Object.entries(localKnowledge)) {
        const kws = keywords.split('|');
        if (kws.some(kw => q.includes(kw))) {
            return answer;
        }
    }
    return null;
}

function addMessage(text, type = 'bot') {
    const window = document.getElementById('chat-window');
    const div = document.createElement('div');
    div.className = `chat-message ${type}`;
    const icon = type === 'bot'
        ? '<div class="chat-avatar-icon"><i class="fas fa-robot"></i></div>'
        : '<div class="chat-avatar-icon"><i class="fas fa-user"></i></div>';
    div.innerHTML = `${type === 'bot' ? icon : ''}
        <div class="chat-bubble">${text}</div>
        ${type === 'user' ? icon : ''}`;
    window.appendChild(div);
    window.scrollTop = window.scrollHeight;
}

function addTyping() {
    const window = document.getElementById('chat-window');
    const div = document.createElement('div');
    div.className = 'chat-message bot';
    div.id = 'typing-indicator';
    div.innerHTML = `<div class="chat-avatar-icon"><i class="fas fa-robot"></i></div>
        <div class="chat-bubble" style="color:var(--gray-400)">
            <span style="animation:pulse 1s infinite">●</span>
            <span style="animation:pulse 1s 0.2s infinite">●</span>
            <span style="animation:pulse 1s 0.4s infinite">●</span>
        </div>`;
    window.appendChild(div);
    window.scrollTop = window.scrollHeight;
}

function removeTyping() {
    const t = document.getElementById('typing-indicator');
    if (t) t.remove();
}

async function sendMessage() {
    const input = document.getElementById('chat-input');
    const question = input.value.trim();
    if (!question) return;

    addMessage(question, 'user');
    input.value = '';
    addTyping();

    // Réponse locale rapide
    const localAnswer = findLocalAnswer(question);
    if (localAnswer) {
        setTimeout(() => {
            removeTyping();
            addMessage(localAnswer);
            speak(localAnswer.replace(/<[^>]*>/g, ''));
        }, 800);
        return;
    }

    // Appel API Claude
    try {
        const response = await fetch('https://api.anthropic.com/v1/messages', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                model: 'claude-sonnet-4-20250514',
                max_tokens: 1000,
                system: `Tu es Amanda, l'assistante virtuelle intelligente de Chanas Assurance, une compagnie d'assurance au Tchad.
Tu réponds toujours en français, de façon amicale, professionnelle et concise.
Tu connais parfaitement :
- La gestion des clients (ajout, modification, suppression)
- La gestion des contrats d'assurance (Auto, Santé, Vie, Habitation, Voyage, Entreprise)
- La déclaration et suivi des sinistres
- L'enregistrement des paiements de primes
- Les statistiques et rapports du système
Tu guides les utilisateurs dans l'utilisation du système de gestion.
Si on te pose une question hors sujet assurance ou système, réponds poliment que tu es spécialisée dans la gestion d'assurance.`,
                messages: [{ role: 'user', content: question }]
            })
        });
        const data = await response.json();
        removeTyping();
        const answer = data.content?.[0]?.text || "Je n'ai pas pu traiter votre demande. Réessayez.";
        addMessage(answer);
        speak(answer.replace(/<[^>]*>/g, '').substring(0, 200));
    } catch (e) {
        removeTyping();
        addMessage("Je rencontre une difficulté technique. Veuillez réessayer dans un instant. 🔄");
    }
}

function sendSuggestion(text) {
    document.getElementById('chat-input').value = text;
    sendMessage();
}

function speak(text) {
    if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(text);
        u.lang = 'fr-FR';
        u.rate = 0.95;
        window.speechSynthesis.speak(u);
    }
}

function toggleVoice() {
    if (!('webkitSpeechRecognition' in window || 'SpeechRecognition' in window)) {
        alert("Reconnaissance vocale non supportée par ce navigateur.");
        return;
    }
    if (isRecording) {
        recognition.stop();
        isRecording = false;
        document.getElementById('btn-voice').classList.remove('recording');
        return;
    }
    recognition = new (window.SpeechRecognition || window.webkitSpeechRecognition)();
    recognition.lang = 'fr-FR';
    recognition.start();
    isRecording = true;
    document.getElementById('btn-voice').classList.add('recording');
    recognition.onresult = (e) => {
        document.getElementById('chat-input').value = e.results[0][0].transcript;
        isRecording = false;
        document.getElementById('btn-voice').classList.remove('recording');
        sendMessage();
    };
    recognition.onerror = () => {
        isRecording = false;
        document.getElementById('btn-voice').classList.remove('recording');
    };
}

function clearChat() {
    const w = document.getElementById('chat-window');
    w.innerHTML = `<div class="chat-message bot">
        <div class="chat-avatar-icon"><i class="fas fa-robot"></i></div>
        <div class="chat-bubble">Conversation effacée. Comment puis-je vous aider ? 😊</div>
    </div>`;
}

// Salutation vocale au chargement
window.addEventListener('load', () => {
    setTimeout(() => {
        speak("Bonjour, je suis Amanda, votre assistante Chanas Assurance. Comment puis-je vous aider ?");
    }, 1000);
});
</script>

<?php include('../includes/footer.php'); ?>
