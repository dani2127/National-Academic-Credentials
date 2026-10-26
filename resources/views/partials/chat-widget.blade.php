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
    <button type="button" id="chat-toggle-btn" aria-label="{{ __('Open chat assistant') }}" aria-expanded="false" aria-controls="chat-window">
        <i class="bi bi-chat-dots-fill" id="chat-icon-open" aria-hidden="true"></i>
        <i class="bi bi-x-lg" id="chat-icon-close" aria-hidden="true" hidden></i>
        <span id="chat-badge" hidden></span>
    </button>

    {{-- Chat Window --}}
    <div id="chat-window" role="dialog" aria-labelledby="chat-title" hidden>
        {{-- Header --}}
        <div id="chat-header">
            <div class="d-flex align-items-center gap-2">
                <div id="chat-avatar" aria-hidden="true"><i class="bi bi-robot"></i></div>
                <div>
                    <div class="fw-bold" id="chat-title">NACVS Assistant</div>
                    <div class="fs-2xs opacity-75"><span class="chat-online-dot" aria-hidden="true"></span> Online · Ethiopia Credential System</div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="chat-ctrl-btn" id="lang-btn" aria-label="{{ __('Switch chat language') }}">EN</button>
                <button type="button" class="chat-ctrl-btn" data-chat-close aria-label="{{ __('Close chat') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
        </div>

        {{-- Messages --}}
        <div id="chat-messages" role="log" aria-live="polite">
            <div class="bot-msg">
                <div class="msg-bubble">
                    Hello! I'm the <strong>NACVS Assistant</strong>.<br><br>
                    I can help you:
                    <ul class="chat-help-list">
                        <li><i class="bi bi-patch-check" aria-hidden="true"></i> Verify a certificate number</li>
                        <li><i class="bi bi-bank" aria-hidden="true"></i> Check if a university is accredited</li>
                        <li><i class="bi bi-info-circle" aria-hidden="true"></i> Learn how the system works</li>
                        <li><i class="bi bi-shield-exclamation" aria-hidden="true"></i> Report suspicious credentials</li>
                    </ul>
                    <div class="chat-help-hint">Type a certificate number like <code>ETH-2024-AAU-000001</code> to verify instantly.</div>
                </div>
            </div>
        </div>

        {{-- Quick Replies --}}
        <div id="quick-replies">
            <button type="button" class="quick-btn" data-chat-quick="How do I verify a certificate?">How to verify?</button>
            <button type="button" class="quick-btn" data-chat-quick="What is Fayda National ID?">Fayda ID?</button>
            <button type="button" class="quick-btn" data-chat-quick="How long does approval take?">Processing time?</button>
        </div>

        {{-- Input --}}
        <div id="chat-input-area">
            <label for="chat-input" class="visually-hidden">{{ __('Message') }}</label>
            <input type="text" id="chat-input" placeholder="Type a message or certificate number..." maxlength="500" autocomplete="off">
            <button type="button" id="chat-send-btn" aria-label="{{ __('Send message') }}">
                <i class="bi bi-send-fill" aria-hidden="true"></i>
            </button>
        </div>
        <div id="chat-footer">Powered by NACVS AI · Responses are based on official MoE data</div>
    </div>
</div>
