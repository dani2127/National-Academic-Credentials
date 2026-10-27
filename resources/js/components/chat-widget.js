/**
 * NACVS chat assistant widget (markup: resources/views/partials/chat-widget.blade.php).
 * Endpoints and texts come from data attributes on #nacvs-chat-widget (texts from
 * lang/{en,am}/chatbot.php → widget), so no Blade is needed here.
 *
 * The conversation lives on the server (ChatbotService): this widget only shows it.
 * - On page load it restores the conversation, so changing page doesn't wipe the chat.
 * - While open it checks for staff replies every 20 s; a badge shows replies that
 *   arrived while it was closed.
 * - Every failure (expired session, server error, timeout, offline) gets a visible reply:
 *   the chat never just goes silent.
 */
const POLL_MS = 20000;
const REQUEST_TIMEOUT_MS = 20000;
const SEEN_KEY = 'nacvs-chat-seen';   // newest message id the visitor has seen
const LANG_KEY = 'nacvs-chat-lang';

const store = {
    get: (key) => { try { return sessionStorage.getItem(key); } catch { return null; } },
    set: (key, value) => { try { sessionStorage.setItem(key, String(value)); } catch { /* private mode */ } },
};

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
        quick: $('quick-replies'),
        input: $('chat-input'),
        sendBtn: $('chat-send-btn'),
        langBtn: $('lang-btn'),
        toggleBtn: $('chat-toggle-btn'),
    };
    const urls = { message: root.dataset.messageUrl, history: root.dataset.historyUrl };
    let texts = { en: {}, am: {} };
    try { texts = JSON.parse(root.dataset.texts || '{}'); } catch { /* keep the empty fallback */ }

    let isOpen = false;
    let busy = false;         // a message is on its way: no second one until it's answered
    let lastId = 0;           // newest message shown
    let pollTimer = null;
    let lang = store.get(LANG_KEY) === 'am' ? 'am' : 'en';
    const t = (key) => texts[lang]?.[key] ?? texts.en?.[key] ?? '';

    const scrollToBottom = () => { els.messages.scrollTop = els.messages.scrollHeight; };

    // Escape first: replies can contain text other people control (graduate names, FAQ
    // answers, staff replies, cached AI output), so it must never be treated as HTML.
    // Then convert markdown-like **bold**, `code` and newlines to HTML.
    const toHtml = (text) => String(text)
        .replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*([^*\n]+)\*/g, '<em>$1</em>')
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\n/g, '<br>');

    const appendMsg = (sender, text) => {
        const div = document.createElement('div');
        div.className = sender === 'bot' ? 'bot-msg' : 'user-msg';
        div.innerHTML = `<div class="msg-bubble">${toHtml(text)}</div>`;
        els.messages.appendChild(div);
        scrollToBottom();
        return div;
    };

    // Welcome message and quick replies follow the EN/AM toggle
    const welcome = appendMsg('bot', '');
    const renderLanguage = () => {
        els.langBtn.textContent = lang.toUpperCase();
        welcome.firstElementChild.innerHTML = toHtml(t('welcome'));
        els.input.placeholder = t('placeholder');
        els.quick.replaceChildren(...(t('quick') || []).map(({ label, message }) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'quick-btn';
            btn.textContent = label;
            btn.disabled = busy;
            btn.addEventListener('click', () => send(message));
            return btn;
        }));
    };

    const showBadge = () => {
        els.badge.textContent = '!';
        els.badge.hidden = false;
    };

    const markSeen = () => store.set(SEEN_KEY, lastId);

    const showTyping = () => {
        const div = document.createElement('div');
        div.className = 'bot-msg';
        div.id = 'typing-indicator';
        div.innerHTML = '<div class="typing-bubble"><span></span><span></span><span></span></div>';
        els.messages.appendChild(div);
        scrollToBottom();
    };
    const hideTyping = () => $('typing-indicator')?.remove();

    const setBusy = (value) => {
        busy = value;
        els.sendBtn.disabled = value;
        els.quick.querySelectorAll('button').forEach((btn) => { btn.disabled = value; });
        root.setAttribute('aria-busy', String(value));
    };

    /** Messages newer than `after`, appended to the chat. Returns how many staff replies arrived. */
    const fetchHistory = async (after) => {
        if (!urls.history) return 0;
        try {
            const res = await fetch(`${urls.history}?after=${after}`, {
                headers: { Accept: 'application/json' },
                signal: AbortSignal.timeout?.(REQUEST_TIMEOUT_MS),
            });
            if (!res.ok) return 0;
            const { messages = [] } = await res.json();
            let staffReplies = 0;
            messages.forEach((m) => {
                if (m.id <= lastId) return;
                appendMsg(m.sender, m.text);
                lastId = m.id;
                if (m.layer === 'staff' && m.id > Number(store.get(SEEN_KEY) || 0)) staffReplies++;
            });
            return staffReplies;
        } catch {
            return 0;   // offline or slow: try again on the next poll
        }
    };

    const startPolling = () => {
        if (!pollTimer) pollTimer = setInterval(() => fetchHistory(lastId).then(markSeen), POLL_MS);
    };
    const stopPolling = () => {
        clearInterval(pollTimer);
        pollTimer = null;
    };

    const setOpen = (open) => {
        isOpen = open;
        els.window.hidden = !open;
        els.iconOpen.hidden = open;
        els.iconClose.hidden = !open;
        els.toggleBtn.setAttribute('aria-expanded', String(open));
        els.toggleBtn.setAttribute('aria-label', open ? 'Close chat assistant' : 'Open chat assistant');
        if (open) {
            els.badge.hidden = true;
            markSeen();
            startPolling();
            els.input.focus();
            scrollToBottom();
        } else {
            stopPolling();
            if (document.activeElement && els.window.contains(document.activeElement)) {
                els.toggleBtn.focus();   // keep keyboard focus somewhere sensible
            }
        }
    };

    /** POST a message. Always resolves to { reply, ... }: failures become a reply the visitor can read. */
    const postMessage = async (body) => {
        let res;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
            res = await fetch(urls.message, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify(body),
                signal: AbortSignal.timeout?.(REQUEST_TIMEOUT_MS),
            });
        } catch (e) {
            return { reply: t(e?.name === 'TimeoutError' || e?.name === 'AbortError' ? 'timeout' : 'offline') };
        }

        if (res.status === 419) return { reply: t('session_expired') };   // page open longer than the session
        if (res.status === 429) return { reply: t('too_fast') };
        if (!res.ok) return { reply: t('error') };

        try {
            const data = await res.json();
            return data.reply ? data : { reply: t('error') };
        } catch {
            return { reply: t('error') };
        }
    };

    const send = async (text) => {
        const message = String(text).trim();
        if (!message || busy) return;

        appendMsg('user', message);
        setBusy(true);
        showTyping();
        const data = await postMessage({ message, lang });
        hideTyping();
        appendMsg('bot', data.reply);
        if (data.message_id) lastId = Math.max(lastId, data.message_id);
        if (isOpen) markSeen(); else showBadge();
        setBusy(false);
        if (isOpen) els.input.focus();
    };

    // Wiring (replaces the old inline onclick="..." handlers)
    els.toggleBtn.addEventListener('click', () => setOpen(!isOpen));
    root.querySelector('[data-chat-close]')?.addEventListener('click', () => setOpen(false));
    root.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) setOpen(false);
    });
    els.langBtn.addEventListener('click', () => {
        lang = lang === 'en' ? 'am' : 'en';
        store.set(LANG_KEY, lang);
        renderLanguage();
    });
    els.sendBtn.addEventListener('click', () => {
        send(els.input.value);
        els.input.value = '';
    });
    els.input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !busy) {
            send(els.input.value);
            els.input.value = '';
        }
    });

    renderLanguage();

    // Restore the conversation; badge if staff answered while the visitor was away
    fetchHistory(0).then((staffReplies) => {
        if (staffReplies > 0 && !isOpen) showBadge();
    });
}
