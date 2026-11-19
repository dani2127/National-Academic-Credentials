/**
 * NACVS chat assistant widget (markup: resources/views/partials/chat-widget.blade.php).
 * Endpoints and texts come from data attributes on #nacvs-chat-widget (texts from
 * lang/{en,am}/chatbot.php → widget), so no Blade is needed here.
 *
 * The conversation lives on the server (ChatbotService): this widget only shows it.
 * - On page load it restores the conversation, so changing page doesn't wipe the chat.
 *   Only for visitors who have chatted (localStorage flag): everyone else costs nothing.
 * - Only while a question is waiting for staff does it check for their reply (every 20 s);
 *   a badge shows a reply that arrived while the chat was closed.
 * - Each bot answer can be rated 👍 / 👎 (Chatbot dashboard).
 * - Every failure (expired session, server error, timeout, offline) gets a visible reply:
 *   the chat never just goes silent.
 */
const POLL_MS = 20000;
const REQUEST_TIMEOUT_MS = 20000;
const SEEN_KEY = 'nacvs-chat-seen';   // newest message id the visitor has seen
const LANG_KEY = 'nacvs-chat-lang';
const ACTIVE_KEY = 'nacvs-chat-active';          // when this browser last chatted (all tabs)
const ACTIVE_MS = 2 * 60 * 60 * 1000;            // the server session (and chat) lasts 2 hours

const store = {
    get: (key) => { try { return sessionStorage.getItem(key); } catch { return null; } },
    set: (key, value) => { try { sessionStorage.setItem(key, String(value)); } catch { /* private mode */ } },
};
const markActive = () => { try { localStorage.setItem(ACTIVE_KEY, String(Date.now())); } catch { /* private mode */ } };
const recentlyActive = () => {
    try { return Date.now() - Number(localStorage.getItem(ACTIVE_KEY) || 0) < ACTIVE_MS; } catch { return true; }
};

// Status emoji in replies (✅ ❌ ⚠️ …) shown as Phosphor icons; same table as App\Support\Emoji.
const EMOJI_ICONS = [
    ['✅', 'check-circle text-success'], ['❌', 'x-circle text-danger'],
    ['⚠️', 'warning text-warning'], ['⚠', 'warning text-warning'],
    ['\u{1F512}', 'lock'], ['\u{1F4AC}', 'chat-circle-dots'],
    ['\u{1F44D}', 'thumbs-up'], ['\u{1F44E}', 'thumbs-down'],
];
const toIcons = (html) => EMOJI_ICONS.reduce(
    (out, [emoji, icon]) => out.split(emoji).join(`<i class="ph-duotone ph-${icon}" aria-hidden="true"></i>`),
    html.replace(/([0-9])️?⃣/gu, '$1.').replace(/\u{1F44B} ?| ?\u{1F393}/gu, ''),
);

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
    const urls = { message: root.dataset.messageUrl, history: root.dataset.historyUrl, feedback: root.dataset.feedbackUrl };
    let texts = { en: {}, am: {} };
    try { texts = JSON.parse(root.dataset.texts || '{}'); } catch { /* keep the empty fallback */ }

    let isOpen = false;
    let busy = false;         // a message is on its way: no second one until it's answered
    let lastId = 0;           // newest message shown
    let pollTimer = null;
    let waitingForStaff = false;
    let lang = store.get(LANG_KEY) === 'am' ? 'am' : 'en';
    const t = (key) => texts[lang]?.[key] ?? texts.en?.[key] ?? '';

    const scrollToBottom = () => { els.messages.scrollTop = els.messages.scrollHeight; };

    // Escape first: replies can contain text other people control (graduate names, FAQ
    // answers, staff replies, cached AI output), so it must never be treated as HTML.
    // Then convert markdown-like **bold**, `code` and newlines to HTML.
    const toHtml = (text) => toIcons(String(text)
        .replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*([^*\n]+)\*/g, '<em>$1</em>')
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\n/g, '<br>'));

    /** 👍 / 👎 under a bot answer; the rating is stored with that message on the server. */
    const addFeedback = (div, messageId) => {
        const bar = document.createElement('div');
        bar.className = 'msg-feedback';
        const buttons = [[true, 'thumbs-up', 'helpful'], [false, 'thumbs-down', 'not_helpful']].map(([helpful, icon, label]) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.innerHTML = `<i class="ph-duotone ph-${icon}" aria-hidden="true"></i>`;
            btn.setAttribute('aria-label', t(label));
            btn.setAttribute('aria-pressed', 'false');
            btn.addEventListener('click', async () => {
                buttons.forEach((b) => { b.disabled = true; });
                btn.setAttribute('aria-pressed', 'true');
                btn.title = t('rated');
                try {
                    await fetch(urls.feedback, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json', Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        },
                        body: JSON.stringify({ message_id: messageId, helpful }),
                    });
                } catch { /* a lost rating is not worth bothering the visitor about */ }
            });
            return btn;
        });
        bar.append(...buttons);
        div.appendChild(bar);
    };

    const appendMsg = (sender, text, messageId = null) => {
        const div = document.createElement('div');
        div.className = sender === 'bot' ? 'bot-msg' : 'user-msg';
        div.innerHTML = `<div class="msg-bubble">${toHtml(text)}</div>`;
        if (sender === 'bot' && messageId && urls.feedback) addFeedback(div, messageId);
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
            const { messages = [], waiting_for_staff: waiting = false } = await res.json();
            let staffReplies = 0;
            messages.forEach((m) => {
                if (m.id <= lastId) return;
                appendMsg(m.sender, m.text, m.sender === 'bot' ? m.id : null);
                lastId = m.id;
                if (m.layer === 'staff' && m.id > Number(store.get(SEEN_KEY) || 0)) staffReplies++;
            });
            setWaiting(waiting);
            return staffReplies;
        } catch {
            return 0;   // offline or slow: try again on the next poll
        }
    };

    // Check for staff replies only while a question is waiting for them
    const poll = () => fetchHistory(lastId).then((staffReplies) => {
        if (isOpen) markSeen(); else if (staffReplies > 0) showBadge();
    });
    const setWaiting = (waiting) => {
        waitingForStaff = Boolean(waiting);
        if (waitingForStaff && !pollTimer) {
            pollTimer = setInterval(poll, POLL_MS);
        } else if (!waitingForStaff && pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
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
            els.input.focus();
            scrollToBottom();
        } else {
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
        markActive();
        setBusy(true);
        showTyping();
        const data = await postMessage({ message, lang });
        hideTyping();
        appendMsg('bot', data.reply, data.message_id ?? null);
        if (data.message_id) lastId = Math.max(lastId, data.message_id);
        if ('waiting_for_staff' in data) setWaiting(data.waiting_for_staff);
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

    // Buttons elsewhere on the page can open the assistant with a question, e.g. the
    // "Report a suspected fake" button on a not-found result sends the certificate number,
    // and the assistant checks it and offers to report it to the Ministry
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-chat-ask]');
        if (!trigger) return;
        e.preventDefault();
        setOpen(true);
        send(trigger.dataset.chatAsk);
    });

    renderLanguage();

    // Restore the conversation (only for visitors who chatted recently); badge if staff
    // answered while the visitor was away
    if (recentlyActive()) {
        fetchHistory(0).then((staffReplies) => {
            if (staffReplies > 0 && !isOpen) showBadge();
        });
    }
}
