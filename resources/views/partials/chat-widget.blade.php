{{-- ============================================================
     NACVS AI CHAT WIDGET
     Floating chat bubble on the public pages. Behaviour: resources/js/components/chat-widget.js,
     styles: resources/css/components/chat-widget.css
     Token-efficient: keyword/DB layers first, Groq AI only for complex queries
     ============================================================ --}}

{{-- Widget texts in both languages (lang/{en,am}/chatbot.php → widget): the EN/AM toggle switches instantly --}}
<div id="nacvs-chat-widget"
     data-message-url="{{ route('chatbot.message') }}"
     data-history-url="{{ route('chatbot.history') }}"
     data-feedback-url="{{ route('chatbot.feedback') }}"
     data-texts="{{ json_encode(['en' => __('chatbot.widget', [], 'en'), 'am' => __('chatbot.widget', [], 'am')]) }}">
    {{-- Toggle Button --}}
    <button type="button" id="chat-toggle-btn" aria-label="{{ __('Open chat assistant') }}" aria-expanded="false" aria-controls="chat-window">
        <i class="ph-duotone ph-chat-circle-dots" id="chat-icon-open" aria-hidden="true"></i>
        <i class="ph-duotone ph-x" id="chat-icon-close" aria-hidden="true" hidden></i>
        <span id="chat-badge" hidden></span>
    </button>

    {{-- Chat Window --}}
    <div id="chat-window" role="dialog" aria-labelledby="chat-title" hidden>
        {{-- Header --}}
        <div id="chat-header">
            <div class="d-flex align-items-center gap-2">
                <div id="chat-avatar" aria-hidden="true"><i class="ph-duotone ph-robot"></i></div>
                <div>
                    <div class="fw-bold" id="chat-title">NACVS Assistant</div>
                    <div class="fs-2xs opacity-75"><span class="chat-online-dot" aria-hidden="true"></span> Online · Ethiopia Credential System</div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="chat-ctrl-btn" id="lang-btn" aria-label="{{ __('Switch chat language') }}">EN</button>
                <button type="button" class="chat-ctrl-btn" data-chat-close aria-label="{{ __('Close chat') }}"><i class="ph-duotone ph-x" aria-hidden="true"></i></button>
            </div>
        </div>

        {{-- Messages --}}
        {{-- Welcome message and quick replies are drawn by the widget in the chosen language --}}
        <div id="chat-messages" role="log" aria-live="polite"></div>

        {{-- Quick Replies --}}
        <div id="quick-replies"></div>

        {{-- Input --}}
        <div id="chat-input-area">
            <label for="chat-input" class="visually-hidden">{{ __('Message') }}</label>
            <input type="text" id="chat-input" placeholder="{{ __('chatbot.widget.placeholder') }}" maxlength="500" autocomplete="off">
            <button type="button" id="chat-send-btn" aria-label="{{ __('Send message') }}">
                <i class="ph-duotone ph-paper-plane-tilt" aria-hidden="true"></i>
            </button>
        </div>
        <div id="chat-footer">Powered by NACVS AI · Responses are based on official MoE data</div>
    </div>
</div>
