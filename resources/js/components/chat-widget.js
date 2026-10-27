/**
 * NACVS chat assistant widget (markup: resources/views/partials/chat-widget.blade.php).
 * The endpoints come from data attributes on #nacvs-chat-widget, so no Blade is needed here.
 */
export function initChatWidget() {
    const root = document.getElementById('nacvs-chat-widget');
    if (!root) return;

    const $ = (id) => document.getElementById(id);
    const els = {
        window: $('chat-window'),
        iconOpen: $('chat-icon-open'),
        iconClose: $('chat-icon-close'),
        badge: $('chat-badge'),
        messages: $('chat-messages'),
        input: $('chat-input'),
        langBtn: $('lang-btn'),
    };
    const urls = { message: root.dataset.messageUrl, report: root.dataset.reportUrl };

    let isOpen = false;
    let lang = 'en';
    let fraudPending = null;

    const toggleBtn = $('chat-toggle-btn');

    const setOpen = (open) => {
        isOpen = open;
        els.window.hidden = !open;
        els.iconOpen.hidden = open;
        els.iconClose.hidden = !open;
        toggleBtn.setAttribute('aria-expanded', String(open));
        toggleBtn.setAttribute('aria-label', open ? 'Close chat assistant' : 'Open chat assistant');
        if (open) {
            els.input.focus();
            els.badge.hidden = true;
        } else if (document.activeElement && els.window.contains(document.activeElement)) {
            toggleBtn.focus();   // keep keyboard focus somewhere sensible
        }
    };

    const scrollToBottom = () => { els.messages.scrollTop = els.messages.scrollHeight; };

    const appendMsg = (sender, text) => {
        const div = document.createElement('div');
        div.className = sender === 'bot' ? 'bot-msg' : 'user-msg';
        // Escape first: replies can contain text other people control (graduate names,
        // FAQ answers, cached AI output), so it must never be treated as HTML.
        const escaped = String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        // Then convert markdown-like **bold**, `code` and newlines to HTML
        const html = escaped
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\n/g, '<br>');
        div.innerHTML = `<div class="msg-bubble">${html}</div>`;
        els.messages.appendChild(div);
        scrollToBottom();
        return div;
    };

    const showTyping = () => {
        const div = document.createElement('div');
        div.className = 'bot-msg';
        div.id = 'typing-indicator';
        div.innerHTML = '<div class="typing-bubble"><span></span><span></span><span></span></div>';
        els.messages.appendChild(div);
        scrollToBottom();
    };
    const hideTyping = () => $('typing-indicator')?.remove();

    const post = async (url, body) => {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(body),
        });
        if (res.status === 429) {
            return { reply: '⏳ You are sending messages too quickly. Please wait a minute and try again.' };
        }
        return res.json();
    };

    const ask = async (message) => {
        showTyping();
        try {
            const data = await post(urls.message, { message, lang });
            hideTyping();
            if (!data.reply) return;

            appendMsg('bot', data.reply);
            // The bot offers to report an unknown certificate number
            if (data.action === 'offer_fraud_report' && data.cert_number) {
                fraudPending = data.cert_number;
                setTimeout(() => appendMsg('bot', 'Type **yes** to confirm the fraud report, or ask another question.'), 400);
            }
            if (!isOpen) {
                els.badge.textContent = '!';
                els.badge.hidden = false;
            }
        } catch {
            hideTyping();
            appendMsg('bot', '⚠️ Connection error. Please try again or contact support directly.');
        }
    };

    const reportFraud = async (certNumber) => {
        showTyping();
        try {
            const data = await post(urls.report, { cert_number: certNumber, details: '', lang });
            hideTyping();
            if (data.reply) appendMsg('bot', data.reply);
        } catch {
            hideTyping();
            appendMsg('bot', 'Error submitting report. Please try again.');
        }
    };

    const send = (text) => {
        const msg = text.trim();
        if (!msg) return;

        appendMsg('user', msg);
        // Confirming a fraud report offered by the bot
        if (fraudPending && /\b(yes|report)\b/i.test(msg)) {
            reportFraud(fraudPending);
            fraudPending = null;
            return;
        }
        ask(msg);
    };

    // Wiring (replaces the old inline onclick="..." handlers)
    toggleBtn.addEventListener('click', () => setOpen(!isOpen));
    root.querySelector('[data-chat-close]')?.addEventListener('click', () => setOpen(false));
    root.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) setOpen(false);
    });
    els.langBtn.addEventListener('click', () => {
        lang = lang === 'en' ? 'am' : 'en';
        els.langBtn.textContent = lang.toUpperCase();
    });
    root.querySelectorAll('[data-chat-quick]').forEach((btn) => {
        btn.addEventListener('click', () => send(btn.dataset.chatQuick));
    });
    $('chat-send-btn').addEventListener('click', () => {
        send(els.input.value);
        els.input.value = '';
    });
    els.input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            send(els.input.value);
            els.input.value = '';
        }
    });
}
