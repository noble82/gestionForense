// public/js/gemini-chat.js

class DocForenseChat {
    constructor() {
        this.isOpen = false;
        this.messages = [];
        this.init();
    }

    init() {
        this.createChatElements();
        this.bindEvents();
    }

    createChatElements() {
        // Botón flotante
        const fab = document.createElement('button');
        fab.id = 'chat-fab';
        fab.className = 'btn btn-primary rounded-circle shadow position-fixed';
        fab.style.cssText = `
            bottom: 20px;
            right: 20px;
            width: 56px;
            height: 56px;
            z-index: 1050;
        `;
        fab.innerHTML = '<i class="bi bi-chat-dots fs-4"></i>';
        document.body.appendChild(fab);

        // Contenedor del chat
        const container = document.createElement('div');
        container.id = 'chat-container';
        container.className = 'position-fixed';
        container.style.cssText = `
            bottom: 90px;
            right: 20px;
            width: 380px;
            height: 500px;
            z-index: 1040;
            display: none;
        `;
        container.innerHTML = `
            <div class="card h-100 shadow">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-robot me-2"></i>DocForense Assistant</h6>
                    <button id="chat-close" class="btn btn-sm btn-outline-light">&times;</button>
                </div>
                <div id="chat-messages" class="card-body overflow-auto" style="height: calc(100% - 100px);">
                    <div class="alert alert-info small">
                        <i class="bi bi-info-circle me-1"></i>
                        Hola, soy tu asistente forense. Puedes preguntarme:
                        <ul class="mb-0 mt-2">
                            <li>Cómo asignar un documento</li>
                            <li>Qué documentos tengo pendientes</li>
                            <li>Cómo generar un reporte de clasificaciones</li>
                        </ul>
                    </div>
                </div>
                <div class="card-footer p-2">
                    <div class="input-group">
                        <input type="text" 
                               id="chat-input" 
                               class="form-control form-control-sm" 
                               placeholder="Escribe tu consulta..." 
                               maxlength="500">
                        <button id="chat-send" class="btn btn-primary btn-sm">
                            <i class="bi bi-send"></i>
                        </button>
                    </div>
                    <small class="text-muted mt-1 d-block text-end">
                        Conectado a Gemini • Respuestas en segundos
                    </small>
                </div>
            </div>
        `;
        document.body.appendChild(container);
    }

    bindEvents() {
        const fab = document.getElementById('chat-fab');
        const close = document.getElementById('chat-close');
        const input = document.getElementById('chat-input');
        const send = document.getElementById('chat-send');
        const messagesDiv = document.getElementById('chat-messages');

        fab.addEventListener('click', () => this.toggleChat());
        close.addEventListener('click', () => this.toggleChat());
        
        send.addEventListener('click', () => this.sendMessage());
        input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.sendMessage();
            }
        });

        // Scroll automático
        const observer = new MutationObserver(() => {
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        });
        observer.observe(messagesDiv, { childList: true, subtree: true });
    }

    toggleChat() {
        this.isOpen = !this.isOpen;
        const container = document.getElementById('chat-container');
        container.style.display = this.isOpen ? 'block' : 'none';
        
        if (this.isOpen) {
            document.getElementById('chat-input').focus();
        }
    }

    addMessage(text, isUser = false) {
        const messagesDiv = document.getElementById('chat-messages');
        const div = document.createElement('div');
        div.className = `mb-2 p-2 rounded ${isUser ? 'bg-primary text-white ms-auto' : 'bg-light'} text-break`;
        div.style.cssText = isUser ? 'max-width: 80%;' : 'max-width: 80%;';
        div.innerHTML = this.formatMessage(text);
        messagesDiv.appendChild(div);
    }

    formatMessage(text) {
        // Convertir *negrita* y _cursiva_
        text = text.replace(/\*(.*?)\*/g, '<strong>$1</strong>');
        text = text.replace(/_(.*?)_/g, '<em>$1</em>');
        // Convertir listas
        text = text.replace(/^\s*-\s+(.*)$/gm, '<li>$1</li>');
        text = text.replace(/(<li>.*<\/li>)/g, '<ul class="mb-1">$1</ul>');
        return text;
    }

    async sendMessage() {
    const input = document.getElementById('chat-input');
    const message = input.value.trim();
    if (!message) return;

    this.addMessage(message, true);
    input.value = '';

    const thinking = document.createElement('div');
    thinking.className = 'text-muted small mb-2';
    thinking.innerHTML = '<i class="bi bi-three-dots animate-pulse"></i> Consultando sistema...';
    document.getElementById('chat-messages').appendChild(thinking);

    try {
        // ✅ Obtener doc_id desde el badge o desde variable global
        const docIdSpan = document.getElementById('context-doc-id');
        const docId = docIdSpan ? parseInt(docIdSpan.textContent) : 0;

        const res = await fetch('index.php?pagina=gemini-chat', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                message: message,
                doc_id: docId // ✅ Envía el ID real
            })
        });

        const data = await res.json();
        document.getElementById('chat-messages').removeChild(thinking);

        if (data.success) {
            this.addMessage(data.response);
        } else {
            this.addMessage('⚠️ ' + (data.error || 'Error desconocido'));
        }
    } catch (err) {
        // ... manejo de error ...
        }
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    window.docForenseChat = new DocForenseChat();
});