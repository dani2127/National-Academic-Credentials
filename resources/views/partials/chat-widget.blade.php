{{-- ============================================================
     NACVS AI CHAT WIDGET
     Floating chat bubble on the public pages. Behaviour: resources/js/components/chat-widget.js,
     styles: resources/css/components/chat-widget.css
     Token-efficient: keyword/DB layers first, Groq AI only for complex queries
     ============================================================ --}}

<div id="nacvs-chat-widget"
     data-message-url="{{ route('chatbot.message') }}"
     data-report-url="{{ route('chatbot.report-fraud') }}">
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
                <button class="chat-ctrl-btn" title="Switch language" id="lang-btn">EN</button>
                <button class="chat-ctrl-btn" data-chat-close title="Close">✕</button>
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
            <button class="quick-btn" data-chat-quick="How do I verify a certificate?">How to verify?</button>
            <button class="quick-btn" data-chat-quick="What is Fayda National ID?">Fayda ID?</button>
            <button class="quick-btn" data-chat-quick="How long does approval take?">Processing time?</button>
        </div>

        {{-- Input --}}
        <div id="chat-input-area">
            <input type="text" id="chat-input" placeholder="Type a message or certificate number..." maxlength="500" autocomplete="off">
            <button id="chat-send-btn" title="Send">
                <i class="bi bi-send-fill"></i>
            </button>
        </div>
        <div id="chat-footer">Powered by NACVS AI · Responses are based on official MoE data</div>
    </div>
</div>
