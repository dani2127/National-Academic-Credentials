{{-- ============================================================
     NACVS AI CHAT WIDGET
     Floating chat bubble — appears on public pages
     Token-efficient: keyword/DB layers first, Groq AI only for complex queries
     ============================================================ --}}

<div id="nacvs-chat-widget">
    {{-- Toggle Button --}}
    <button id="chat-toggle-btn" title="Ask NACVS Assistant" aria-label="Open chat assistant">
        <i class="bi bi-chat-dots-fill" id="chat-icon-open"></i>
        <i class="bi bi-x-lg" id="chat-icon-close" style="display:none;"></i>
        <span id="chat-badge" style="display:none;"></span>
    </button>

    {{-- Chat Window --}}
    <div id="chat-window" style="display:none;" role="dialog" aria-label="NACVS Chat Assistant">
        {{-- Header --}}
        <div id="chat-header">
            <div class="d-flex align-items-center gap-2">
                <div id="chat-avatar">🤖</div>
                <div>
                    <div style="font-weight:700;font-size:.9rem;">NACVS Assistant</div>
                    <div style="font-size:.72rem;opacity:.8;">🟢 Online · Ethiopia Credential System</div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button class="chat-ctrl-btn" onclick="toggleLang()" title="Switch language" id="lang-btn">EN</button>
                <button class="chat-ctrl-btn" onclick="closeChat()" title="Close">✕</button>
            </div>
        </div>

        {{-- Messages --}}
        <div id="chat-messages" role="log" aria-live="polite">
            <div class="bot-msg">
                <div class="msg-bubble">
                    👋 Hello! I'm the <strong>NACVS Assistant</strong>.<br><br>
                    I can help you:
                    <ul style="margin:.5rem 0 0 1rem;padding:0;font-size:.85rem;">
                        <li>✅ Verify a certificate number</li>
                        <li>🏛️ Check if a university is accredited</li>
                        <li>📋 Learn how the system works</li>
                        <li>🛡️ Report suspicious credentials</li>
                    </ul>
                    <div style="margin-top:.6rem;font-size:.8rem;opacity:.8;">Type a certificate number like <code>ETH-2024-AAU-000001</code> to verify instantly.</div>
                </div>
            </div>
        </div>

        {{-- Quick Replies --}}
        <div id="quick-replies">
            <button class="quick-btn" onclick="sendQuick('How do I verify a certificate?')">How to verify?</button>
            <button class="quick-btn" onclick="sendQuick('What is Fayda National ID?')">Fayda ID?</button>
            <button class="quick-btn" onclick="sendQuick('How long does approval take?')">Processing time?</button>
        </div>

        {{-- Input --}}
        <div id="chat-input-area">
            <input type="text" id="chat-input" placeholder="Type a message or certificate number..." maxlength="500" autocomplete="off">
            <button id="chat-send-btn" onclick="sendMessage()" title="Send">
                <i class="bi bi-send-fill"></i>
            </button>
        </div>
        <div id="chat-footer">Powered by NACVS AI · Responses are based on official MoE data</div>
    </div>
</div>

<style>
/* ── Widget Layout ── */
#nacvs-chat-widget { position: fixed; bottom: 24px; right: 24px; z-index: 9999; font-family: 'Inter', sans-serif; }

/* ── Toggle Button ── */
#chat-toggle-btn {
    width: 58px; height: 58px; border-radius: 50%;
    background: linear-gradient(135deg, #0a3d62, #1a5f7a);
    border: none; color: #fff; font-size: 1.4rem;
    cursor: pointer; box-shadow: 0 6px 24px rgba(10,61,98,.45);
    transition: transform .2s, box-shadow .2s;
    display: flex; align-items: center; justify-content: center;
    position: relative;
}
#chat-toggle-btn:hover { transform: scale(1.08); box-shadow: 0 8px 30px rgba(10,61,98,.6); }
#chat-badge {
    position: absolute; top: -4px; right: -4px;
    background: #e74c3c; color: #fff;
    border-radius: 999px; font-size: .65rem; font-weight: 700;
    padding: 2px 6px; min-width: 18px; text-align: center;
}

/* ── Chat Window ── */
#chat-window {
    position: absolute; bottom: 72px; right: 0;
    width: 360px; max-height: 560px;
    background: #fff; border-radius: 18px;
    box-shadow: 0 20px 60px rgba(0,0,0,.18);
    display: flex; flex-direction: column;
    overflow: hidden; animation: chatSlideUp .25s ease;
}
@keyframes chatSlideUp { from { opacity:0; transform: translateY(20px); } to { opacity:1; transform: translateY(0); } }

/* ── Header ── */
#chat-header {
    background: linear-gradient(135deg, #0a3d62, #1a5f7a);
    color: #fff; padding: 14px 16px;
    display: flex; align-items: center; justify-content: space-between;
}
#chat-avatar { width:36px; height:36px; background:rgba(255,255,255,.15); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.1rem; }
.chat-ctrl-btn { background: rgba(255,255,255,.15); border:none; color:#fff; border-radius:6px; padding:4px 8px; font-size:.78rem; cursor:pointer; transition:.15s; }
.chat-ctrl-btn:hover { background:rgba(255,255,255,.25); }

/* ── Messages ── */
#chat-messages { flex:1; overflow-y:auto; padding:14px; display:flex; flex-direction:column; gap:10px; scroll-behavior:smooth; }
.bot-msg, .user-msg { display:flex; }
.user-msg { justify-content: flex-end; }
.msg-bubble {
    max-width: 84%; padding: 10px 14px; border-radius: 16px;
    font-size: .85rem; line-height: 1.5; word-break: break-word;
}
.bot-msg .msg-bubble { background:#f0f4f8; color:#0a3d62; border-bottom-left-radius:4px; }
.user-msg .msg-bubble { background:#0a3d62; color:#fff; border-bottom-right-radius:4px; }
.msg-bubble code { background:rgba(255,255,255,.3); padding:1px 4px; border-radius:4px; font-size:.8rem; }
.bot-msg .msg-bubble code { background:rgba(10,61,98,.1); color:#0a3d62; }

/* Typing indicator */
.typing-bubble { display:flex; gap:4px; padding:8px 12px; background:#f0f4f8; border-radius:16px; width:fit-content; }
.typing-bubble span { width:6px; height:6px; background:#0a3d62; border-radius:50%; animation: typingBounce 1.2s infinite; }
.typing-bubble span:nth-child(2) { animation-delay:.2s; }
.typing-bubble span:nth-child(3) { animation-delay:.4s; }
@keyframes typingBounce { 0%,60%,100%{transform:translateY(0);} 30%{transform:translateY(-6px);} }

/* ── Quick Replies ── */
#quick-replies { padding: 8px 14px; display: flex; gap: 6px; flex-wrap: wrap; border-top: 1px solid #f0f4f8; }
.quick-btn { background:#edf2f7; border:none; border-radius:999px; padding:5px 12px; font-size:.75rem; color:#0a3d62; cursor:pointer; transition:.15s; white-space:nowrap; }
.quick-btn:hover { background:#0a3d62; color:#fff; }

/* ── Input ── */
#chat-input-area { display:flex; align-items:center; gap:8px; padding:10px 14px; border-top:1px solid #e2e8f0; }
#chat-input { flex:1; border:1px solid #e2e8f0; border-radius:999px; padding:9px 14px; font-size:.85rem; outline:none; transition:.15s; }
#chat-input:focus { border-color:#0a3d62; box-shadow:0 0 0 3px rgba(10,61,98,.1); }
#chat-send-btn { width:36px;height:36px; border-radius:50%; background:#0a3d62; border:none; color:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:.2s; flex-shrink:0; }
#chat-send-btn:hover { background:#1a5f7a; transform:scale(1.05); }

/* ── Footer ── */
#chat-footer { padding: 6px 14px 10px; font-size: .65rem; color: #94a3b8; text-align: center; }

/* Mobile responsive */
@media (max-width: 480px) {
    #chat-window { width: calc(100vw - 32px); right: -8px; max-height: 70vh; }
    #nacvs-chat-widget { bottom: 80px; right: 16px; }
}
</style>

<script>
let chatOpen = false;
let currentLang = 'en';
let fraudPending = null;

function toggleChat() {
    chatOpen = !chatOpen;
    document.getElementById('chat-window').style.display = chatOpen ? 'flex' : 'none';
    document.getElementById('chat-icon-open').style.display = chatOpen ? 'none' : '';
    document.getElementById('chat-icon-close').style.display = chatOpen ? '' : 'none';
    if (chatOpen) {
        document.getElementById('chat-input').focus();
        hideBadge();
    }
}
function closeChat() { chatOpen = false; toggleChat(); }
document.getElementById('chat-toggle-btn').addEventListener('click', toggleChat);

function toggleLang() {
    currentLang = currentLang === 'en' ? 'am' : 'en';
    document.getElementById('lang-btn').textContent = currentLang.toUpperCase();
}

function sendQuick(text) { appendUserMsg(text); callApi(text); }

function sendMessage() {
    const input = document.getElementById('chat-input');
    const msg = input.value.trim();
    if (!msg) return;
    input.value = '';

    // Handle fraud report confirmation flow
    if (fraudPending && (msg.toLowerCase().includes('yes') || msg.toLowerCase().includes('report'))) {
        appendUserMsg(msg);
        submitFraudReport(fraudPending, '');
        fraudPending = null;
        return;
    }

    appendUserMsg(msg);
    callApi(msg);
}

document.getElementById('chat-input').addEventListener('keydown', e => { if (e.key === 'Enter') sendMessage(); });

function appendUserMsg(text) {
    appendMsg('user', text);
    scrollToBottom();
}

function appendMsg(sender, text) {
    const messages = document.getElementById('chat-messages');
    const div = document.createElement('div');
    div.className = sender === 'bot' ? 'bot-msg' : 'user-msg';
    // Escape first: replies can contain text other people control (graduate names, FAQ
    // answers, cached AI output), so it must never be treated as HTML.
    const escaped = String(text).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    // Then convert markdown-like **bold** and `code` and \n to HTML
    const html = escaped
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\n/g, '<br>');
    div.innerHTML = `<div class="msg-bubble">${html}</div>`;
    messages.appendChild(div);
    scrollToBottom();
    return div;
}

function showTyping() {
    const messages = document.getElementById('chat-messages');
    const div = document.createElement('div');
    div.className = 'bot-msg';
    div.id = 'typing-indicator';
    div.innerHTML = '<div class="typing-bubble"><span></span><span></span><span></span></div>';
    messages.appendChild(div);
    scrollToBottom();
}

function hideTyping() {
    const t = document.getElementById('typing-indicator');
    if (t) t.remove();
}

function scrollToBottom() {
    const m = document.getElementById('chat-messages');
    m.scrollTop = m.scrollHeight;
}

function showBadge(count) {
    const b = document.getElementById('chat-badge');
    b.textContent = count;
    b.style.display = '';
}
function hideBadge() { document.getElementById('chat-badge').style.display = 'none'; }

async function callApi(message) {
    showTyping();
    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const res = await fetch('{{ route("chatbot.message") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf ?? '' },
            body: JSON.stringify({ message, lang: currentLang }),
        });

        hideTyping();
        const data = await res.json();

        if (data.reply) {
            appendMsg('bot', data.reply);
            // If bot offers fraud reporting action
            if (data.action === 'offer_fraud_report' && data.cert_number) {
                fraudPending = data.cert_number;
                setTimeout(() => {
                    appendMsg('bot', 'Type **yes** to confirm the fraud report, or ask another question.');
                }, 400);
            }
            // Show badge if chat is closed
            if (!chatOpen) showBadge('!');
        }
    } catch (e) {
        hideTyping();
        appendMsg('bot', '⚠️ Connection error. Please try again or contact support directly.');
    }
}

async function submitFraudReport(certNumber, details) {
    showTyping();
    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const res = await fetch('{{ route("chatbot.report-fraud") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf ?? '' },
            body: JSON.stringify({ cert_number: certNumber, details }),
        });
        hideTyping();
        const data = await res.json();
        if (data.reply) appendMsg('bot', data.reply);
    } catch (e) {
        hideTyping();
        appendMsg('bot', 'Error submitting report. Please try again.');
    }
}
</script>
