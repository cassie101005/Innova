/**
 * InnovaPOS - IA Chat
 * Comunicación con el agente inteligente
 */

(function initIAChat() {
    var input = document.getElementById('ia-input');
    var sendBtn = document.getElementById('ia-send');
    var messagesContainer = document.getElementById('ia-messages');

    if (!input || !sendBtn) return;

    // Enter key to send
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            enviarPregunta();
        }
    });
})();

function enviarSugerencia(chip) {
    var text = chip.textContent.trim();
    document.getElementById('ia-input').value = text;
    enviarPregunta();
}

function enviarPregunta() {
    var input = document.getElementById('ia-input');
    var pregunta = input.value.trim();

    if (!pregunta) return;

    var messagesContainer = document.getElementById('ia-messages');
    var suggestionsEl = document.getElementById('ia-suggestions');
    var sendBtn = document.getElementById('ia-send');

    // Hide suggestions after first message
    if (suggestionsEl) suggestionsEl.style.display = 'none';

    // Add user message
    var userMsg = document.createElement('div');
    userMsg.className = 'ia-message ia-message--user';
    userMsg.textContent = pregunta;
    messagesContainer.appendChild(userMsg);

    // Clear input
    input.value = '';

    // Add typing indicator
    var typingMsg = document.createElement('div');
    typingMsg.className = 'ia-message ia-message--bot ia-message--typing';
    typingMsg.id = 'ia-typing';
    typingMsg.innerHTML = '<span></span><span></span><span></span>';
    messagesContainer.appendChild(typingMsg);

    // Scroll to bottom
    messagesContainer.scrollTop = messagesContainer.scrollHeight;

    // Disable send
    sendBtn.disabled = true;
    sendBtn.innerHTML = '<span class="spinner"></span>';

    // Send to API
    fetchAPI('api/ia.php', {
        method: 'POST',
        body: JSON.stringify({ pregunta: pregunta })
    })
        .then(function (result) {
            // Remove typing
            var typing = document.getElementById('ia-typing');
            if (typing) typing.remove();

            var botMsg = document.createElement('div');
            botMsg.className = 'ia-message ia-message--bot';

            if (result.success) {
                botMsg.innerHTML = parseMarkdown(result.respuesta);
            } else {
                botMsg.innerHTML = '<p>⚠️ ' + (result.message || 'Error al consultar la IA') + '</p>';
            }

            messagesContainer.appendChild(botMsg);
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        })
        .catch(function () {
            var typing = document.getElementById('ia-typing');
            if (typing) typing.remove();

            var errMsg = document.createElement('div');
            errMsg.className = 'ia-message ia-message--bot';
            errMsg.innerHTML = '<p>❌ Error de conexión. Verifica tu configuración y vuelve a intentar.</p>';
            messagesContainer.appendChild(errMsg);
        })
        .finally(function () {
            sendBtn.disabled = false;
            sendBtn.innerHTML = '📤 Enviar';
            input.focus();
        });
}

/**
 * Basic markdown to HTML parser
 */
function parseMarkdown(text) {
    if (!text) return '';

    var html = text
        // Headers
        .replace(/^### (.*$)/gm, '<h3>$1</h3>')
        .replace(/^## (.*$)/gm, '<h2>$1</h2>')
        .replace(/^# (.*$)/gm, '<h1>$1</h1>')
        // Bold
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        // Italic
        .replace(/\*(.*?)\*/g, '<em>$1</em>')
        // Code inline
        .replace(/`(.*?)`/g, '<code>$1</code>')
        // Unordered lists
        .replace(/^[\-\*] (.*$)/gm, '<li>$1</li>')
        // Ordered lists
        .replace(/^\d+\. (.*$)/gm, '<li>$1</li>')
        // Line breaks
        .replace(/\n\n/g, '</p><p>')
        .replace(/\n/g, '<br>');

    // Wrap lists
    html = html.replace(/(<li>.*<\/li>)/gs, '<ul>$1</ul>');
    // Remove nested ul
    html = html.replace(/<\/ul>\s*<ul>/g, '');

    return '<p>' + html + '</p>';
}
