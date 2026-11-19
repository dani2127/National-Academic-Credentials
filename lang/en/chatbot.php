<?php

/*
| Texts of the NACVS chat assistant (App\Services\ChatbotService and the chat widget).
| Amharic: lang/am/chatbot.php. Markdown-like **bold** and `code` are rendered by the widget.
*/

return [
    // Certificate / Fayda / institution lookups
    'verified' => "✅ **VERIFIED CREDENTIAL**\n\n**Name:** :name\n**Institution:** :institution\n**Degree:** :degree in :program\n**Graduation Year:** :year\n**Certificate No:** `:cert`\n**Status:** Officially verified by the Ministry of Education of Ethiopia 🇪🇹",
    'not_verified' => "❌ **Not a verified credential:** `:cert`\n\nThis certificate number is not officially verified by the Ministry of Education. It may still be in review, or it may have been rejected or revoked. Ask the holder to check their graduate portal.",
    'not_found' => "⚠️ **Certificate not found:** `:cert`\n\nThis certificate number does not exist in the NACVS database. This may indicate a fraudulent document.\n\n**What to do:**\n- Double-check the certificate number for typos\n- If you received this from a job applicant, consider reporting it\n\nWould you like to **report this as suspicious**? Reply **yes** to send a report to the Ministry of Education.",
    'several_checked' => 'I checked :count certificate numbers:',
    'too_many' => 'I check up to :max certificate numbers per message. Send the others in another message.',
    'limited' => 'You have made many checks in a short time. Please try again in :minutes minute(s). Organisations that check often can sign up as an employer.',
    'incomplete_cert' => "`:text` doesn't look like a complete certificate number. NACVS certificate numbers have 4 parts, for example `ETH-2024-AAU-000001` (prefix, year, institution, number). Please check the number on the certificate and try again.",
    'fayda_sign_in' => '🔒 Looking up a credential by **Fayda National ID** is only available to signed-in employers. Anyone can verify a credential with its **certificate number** (for example `ETH-2024-AAU-000001`).',
    'fayda_verified' => "✅ **VERIFIED** — Fayda ID `:id` is linked to an approved credential.\n\n**Name:** :name\n**Institution:** :institution\n**Degree:** :degree in :program",
    'fayda_not_found' => '❌ No verified credential found for Fayda ID `:id`. The person may not have a credential in the system yet, or the ID may be incorrect.',
    'institution_registered' => "✅ **:name** (:short) is officially registered in NACVS.\n\n**City:** :city, :region\n**MoE Reg #:** :reg",
    'institution_unknown' => "I couldn't find an institution called **:name** in NACVS. Check the spelling or use its short name (for example *Is AAU accredited?*).",
    'institution_which' => 'Which institution do you mean? Ask for example: *Is AAU accredited?*',
    'line_verified' => "✅ `:cert` — :name, :institution",
    'line_not_verified' => "❌ `:cert` — not a verified credential",
    'line_not_found' => "⚠️ `:cert` — not found",
    'offer_report' => "Reply **yes** to report `:cert` to the Ministry of Education as suspicious.",
    'cannot_share' => "I can't share that. I can help with verifying certificates and questions about NACVS.",

    // Fallbacks
    'clarify' => 'Could you tell me a bit more? For example, type a certificate number like `ETH-2024-AAU-000001`, or ask a question about NACVS.',
    'off_topic' => 'I can only help with NACVS-related questions like credential verification, university records, certificate status, and the submission process. Is there anything about NACVS I can help you with?',
    'escalated' => "I'm not able to answer that directly, so I've passed your question to our team. Their answer will appear right here in this chat (keep the page open or come back within 2 hours). Is there anything else I can help you with?",
    'ai_unavailable' => "I can't answer detailed questions right now. Here's what I can still do:\n- Verify a certificate: type its number, like `ETH-2024-AAU-000001`\n- Explain processing times or how verification works\n\nOr type **staff** and I'll pass your question to our team.",
    'ai_limit' => "I've answered many detailed questions in this chat today. I can still verify certificates and answer common questions, or type **staff** and I'll pass your question to our team.",
    'staff_requested' => "I've passed your question to our team. Their answer will appear right here in this chat (keep the page open or come back within 2 hours).",
    'staff_nothing' => 'Of course. What is your question? Type it and then type **staff** again, and I will pass it to our team.',
    'fraud_filed' => "✅ Your fraud report has been submitted. Our Fraud Officer at the Ministry of Education will investigate certificate `:cert` and follow up. Thank you for helping keep Ethiopia's credential system secure. 🛡️",
    'fraud_report_limit' => 'Thank you. You have already sent several reports today, so the Ministry will review those first. You can send more tomorrow.',
    'staff_reply_intro' => "💬 **Reply from NACVS staff:**\n\n",
    'error_unavailable' => '⚠️ The assistant is temporarily unavailable. Please try again in a moment.',
    'error_technical' => "I'm having a technical issue right now. Please try again in a moment.",

    // Chat widget (resources/js/components/chat-widget.js)
    'widget' => [
        'welcome' => "Hello! I'm the **NACVS Assistant**.\n\nI can help you:\n- Verify a certificate number\n- Check if a university is accredited\n- Learn how the system works\n- Report suspicious credentials\n\nType a certificate number like `ETH-2024-AAU-000001` to verify instantly.",
        'quick' => [
            ['label' => 'How to verify?', 'message' => 'How do I verify a certificate?'],
            ['label' => 'Fayda ID?', 'message' => 'What is Fayda National ID?'],
            ['label' => 'Processing time?', 'message' => 'How long does approval take?'],
        ],
        'placeholder' => 'Type a message or certificate number...',
        'session_expired' => '⏳ Your session has expired. Please reload the page (press F5) to keep chatting.',
        'too_fast' => '⏳ You are sending messages too quickly. Please wait a minute and try again.',
        'error' => '⚠️ Something went wrong. Please try again.',
        'timeout' => '⌛ The assistant is taking too long to answer. Please try again.',
        'offline' => '⚠️ Connection error. Please check your internet connection and try again.',
        'helpful' => 'Helpful',
        'not_helpful' => 'Not helpful',
        'rated' => 'Thanks for the feedback',
    ],
];
