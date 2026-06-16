/**
 * Excerpt — Vanilla JS chat client (no framework).
 *
 * Demonstrates: fetch POST with FormData + CSRF, JSON response handling,
 * CSRF token rotation, HTML partial polling for message refresh.
 *
 * Expects DOM: #chat-app, #chatForm, #sendBtn, #messageInput, #chat_messages
 * Config via data-* attributes on #chat-app.
 */
const ChatApp = {
    csrfName: null,
    csrfHash: null,

    init(config) {
        if (!config.chatId) {
            return;
        }

        this.sendUrl = config.sendUrl;
        this.loadUrl = config.loadUrl;
        this.csrfName = config.csrfName;
        this.csrfHash = config.csrfHash;

        const chatForm = document.getElementById('chatForm');
        const sendBtn = document.getElementById('sendBtn');
        const messageInput = document.getElementById('messageInput');

        if (!chatForm || !sendBtn || !messageInput) {
            return;
        }

        sendBtn.addEventListener('click', () => this.sendMessage(chatForm, messageInput));
        messageInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.sendMessage(chatForm, messageInput);
            }
        });

        this.loadMessages();
        setInterval(() => this.loadMessages(), config.pollInterval || 5000);
    },

    sendMessage(chatForm, messageInput) {
        if (!messageInput.value.trim()) {
            return;
        }

        const formData = new FormData(chatForm);

        if (this.csrfName && this.csrfHash) {
            formData.set(this.csrfName, this.csrfHash);
        }

        fetch(this.sendUrl, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((res) => res.json())
            .then((data) => {
                if (data.success) {
                    messageInput.value = '';
                    if (data.csrf) {
                        this.csrfHash = data.csrf;
                        const csrfInput = chatForm.querySelector(`input[name="${this.csrfName}"]`);
                        if (csrfInput) {
                            csrfInput.value = data.csrf;
                        }
                    }
                    this.loadMessages();
                }
            })
            .catch((err) => console.error(err));
    },

    loadMessages() {
        fetch(this.loadUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((res) => res.text())
            .then((html) => {
                const chatMessages = document.getElementById('chat_messages');
                if (chatMessages) {
                    chatMessages.innerHTML = html;
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                }
            })
            .catch((err) => console.error(err));
    },
};

document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('chat-app');
    if (!el) {
        return;
    }

    ChatApp.init({
        chatId: el.dataset.chatId || '',
        sendUrl: el.dataset.sendUrl || '',
        loadUrl: el.dataset.loadUrl || '',
        csrfName: el.dataset.csrfName || '',
        csrfHash: el.dataset.csrfHash || '',
        pollInterval: parseInt(el.dataset.pollInterval || '5000', 10),
    });
});
