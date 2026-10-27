<?php

namespace App\Services;

use App\Models\ChatbotConversation;
use App\Models\ChatbotEscalation;
use App\Models\ChatbotMessage;
use App\Models\HigherEducationInstitution;
use App\Services\Chatbot\ChatbotIntents;
use App\Services\Chatbot\FaqMatcher;
use App\Services\Chatbot\GroqClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The NACVS assistant: decides which layer answers a message and keeps the conversation.
 *
 *   0. pending fraud offer + "yes"   → file the report          (no tokens)
 *   1. certificate / Fayda / HEI      → VerificationService       (no tokens)
 *   2. admin FAQs                     → Chatbot\FaqMatcher        (no tokens)
 *   3. built-in intents               → Chatbot\ChatbotIntents    (no tokens)
 *   4. Groq LLM                       → Chatbot\GroqClient
 *   5. nothing fits                   → staff ticket; the answer comes back into the chat
 *
 * State: the conversation is found by the Laravel session's chatbot_session_id
 * (unique in the database); the pending fraud offer is kept in the session by the controller.
 */
class ChatbotService
{
    /** Earlier messages the AI sees, not counting the new question. */
    private const AI_HISTORY = 4;

    public function __construct(
        private VerificationService $verifier,
        private ChatbotIntents $intents,
        private FaqMatcher $faqs,
        private GroqClient $groq,
    ) {}

    public function conversationFor(string $sessionId, ?int $userId = null, string $lang = 'en'): ChatbotConversation
    {
        // createOrFirst: when two requests for a new session arrive together, the second
        // one finds the row the first created (session_id is unique) instead of duplicating it
        $conversation = ChatbotConversation::createOrFirst(
            ['session_id' => $sessionId],
            ['user_id' => $userId, 'user_role' => $this->role(), 'language' => $lang]
        );

        $changes = [];
        // The visitor can switch EN/AM mid-chat; answers must follow the current choice
        if ($conversation->language !== $lang) {
            $changes['language'] = $lang;
        }
        // Signed in after the chat started (the session survives login): link the account
        if ($userId && !$conversation->user_id) {
            $changes += ['user_id' => $userId, 'user_role' => $this->role()];
        }
        if ($changes) {
            $conversation->update($changes);
        }

        return $conversation;
    }

    // ========================================================
    // MAIN ENTRY POINT
    // ========================================================
    /**
     * @param string|null $pendingFraudCert certificate the bot offered to report in its last reply
     * @return array{text: string, type: string, layer: string, action?: string, cert_number?: string, message_id: int}
     */
    public function respond(string $userMessage, string $sessionId, ?int $userId = null, string $lang = 'en', ?string $pendingFraudCert = null): array
    {
        $conversation = $this->conversationFor($sessionId, $userId, $lang);

        $question = ChatbotMessage::create([
            'conversation_id' => $conversation->id,
            'sender'          => 'user',
            'content'         => $userMessage,
            'layer'           => null,   // only bot replies say which layer answered
        ]);
        $conversation->increment('message_count');

        $response = $this->route($userMessage, $conversation, $question->id, $pendingFraudCert);

        $reply = $this->logBotReply($conversation, $response['text'], $response['layer'], $response['tokens'] ?? 0);
        if (!empty($response['tokens'])) {
            $conversation->increment('tokens_used', $response['tokens']);
        }

        return $response + ['message_id' => $reply->id];
    }

    /** Which layer answers. First match wins. */
    private function route(string $message, ChatbotConversation $conversation, int $questionId, ?string $pendingFraudCert): array
    {
        $lang = $this->intents->replyLanguage($message, $conversation->language);

        // 0. "yes" to "report this as suspicious?"
        if ($pendingFraudCert && $this->intents->isAffirmative($message)) {
            return [
                'text'   => $this->fileFraudReport($conversation, $pendingFraudCert, null, $lang),
                'type'   => 'fraud_reported',
                'layer'  => 'escalation',
                'action' => 'fraud_reported',
            ];
        }

        // 1. Certificate number / Fayda ID / institution: must be looked up even when the
        //    message also contains a generic keyword like "verify certificate"
        if ($response = $this->databaseLookup($message)) {
            return $response + ['layer' => 'database'];
        }

        // 2. Admin-managed FAQs
        if ($faq = $this->faqs->best($message, $lang)) {
            return ['text' => $faq->answer, 'type' => 'faq', 'layer' => 'keyword'];
        }

        // 3. Built-in intents
        if ($text = $this->intents->answer($message, $lang)) {
            return ['text' => $text, 'type' => 'keyword', 'layer' => 'keyword'];
        }

        // 4–5. AI, or a staff ticket
        return $this->askAi($message, $conversation, $questionId, $lang);
    }

    // ========================================================
    // LAYER 1 — DATABASE LOOKUP
    // Goes through VerificationService like every other check, so it is
    // logged and fraud-checked, and only an approved credential's details are shown.
    // ========================================================
    private function databaseLookup(string $message): ?array
    {
        $msg = trim($message);

        // Certificate number: PREFIX-YYYY-HEI-NNNNNN (prefix is configurable, e.g. ETH)
        if (preg_match('/\b[A-Z]{2,5}-\d{4}-[A-Z]+-\d+\b/i', $msg, $matches)) {
            $certNo = strtoupper($matches[0]);
            $result = $this->verifier->verify(VerificationService::TYPE_CERTIFICATE, $certNo, 'chatbot', [
                'verifier_ip' => request()?->ip(),
                'verified_by' => auth()->id(),
            ]);
            $graduate = $result->graduate;

            if (!$graduate) {
                return [
                    'text' => "⚠️ **Certificate not found:** `{$certNo}`\n\nThis certificate number does not exist in the NACVS database. This may indicate a fraudulent document.\n\n**What to do:**\n- Double-check the certificate number for typos\n- If you received this from a job applicant, consider reporting it\n\nWould you like to **report this as suspicious**? Reply **yes** to send a report to the Ministry of Education.",
                    'type' => 'database',
                    'action' => 'offer_fraud_report',
                    'cert_number' => $certNo,
                ];
            }

            if (!$result->valid()) {
                // Don't reveal who the record belongs to unless it is officially verified
                return [
                    'text' => "❌ **Not a verified credential:** `{$certNo}`\n\nThis certificate number is not officially verified by the Ministry of Education. It may still be in review, or it may have been rejected or revoked. Ask the holder to check their graduate portal.",
                    'type' => 'database',
                ];
            }

            return [
                'text' => "✅ **VERIFIED CREDENTIAL**\n\n**Name:** {$graduate->full_name}\n**Institution:** {$graduate->institution?->name}\n**Degree:** {$graduate->degree_type} in {$graduate->program_name}\n**Graduation Year:** {$graduate->graduation_year}\n**Certificate No:** `{$certNo}`\n**Status:** Officially verified by the Ministry of Education of Ethiopia 🇪🇹",
                'type' => 'database',
            ];
        }

        // Fayda ID lookup — signed-in employers only (see User::canLookupByFayda)
        if (preg_match('/FID-[A-Z0-9-]+/i', $msg, $matches)) {
            if (!auth()->user()?->canLookupByFayda()) {
                return [
                    'text' => "🔒 Looking up a credential by **Fayda National ID** is only available to signed-in employers. Anyone can verify a credential with its **certificate number** (for example `ETH-2024-AAU-000001`).",
                    'type' => 'database',
                ];
            }

            $faydaId = strtoupper($matches[0]);
            $result = $this->verifier->verify(VerificationService::TYPE_FAYDA, $faydaId, 'chatbot', [
                'verifier_ip' => request()?->ip(),
                'verified_by' => auth()->id(),
            ]);
            $graduate = $result->valid() ? $result->graduate : null;

            if ($graduate) {
                return [
                    'text' => "✅ **VERIFIED** — Fayda ID `{$faydaId}` is linked to an approved credential.\n\n**Name:** {$graduate->full_name}\n**Institution:** {$graduate->institution?->name}\n**Degree:** {$graduate->degree_type} in {$graduate->program_name}",
                    'type' => 'database',
                ];
            }

            return [
                'text' => "❌ No verified credential found for Fayda ID `{$faydaId}`. The person may not have a credential in the system yet, or the ID may be incorrect.",
                'type' => 'database',
            ];
        }

        // Institution: "is AAU accredited?"
        if (preg_match('/\bis (.{2,80}?) (accredited|registered|recognised|recognized|official)\b/i', $msg, $matches)) {
            $name = trim($matches[1]);
            $like = '%' . addcslashes($name, '%_\\') . '%';   // the visitor's text is not a LIKE pattern
            $institution = HigherEducationInstitution::where('name', 'like', $like)
                ->orWhere('short_name', 'like', $like)->first();
            if ($institution) {
                return [
                    'text' => "✅ **{$institution->name}** ({$institution->short_name}) is officially registered in NACVS.\n\n**City:** {$institution->city}, {$institution->region}\n**MoE Reg #:** {$institution->moe_registration_number}",
                    'type' => 'database',
                ];
            }
        }

        return null;
    }

    // ========================================================
    // LAYER 4 — GROQ AI
    // ========================================================
    private function askAi(string $message, ChatbotConversation $conversation, int $questionId, string $lang): array
    {
        if (!$this->groq->isConfigured()) {
            return $this->escalateFallback($conversation, $message, $lang);
        }

        $user = auth()->user();
        $role = $this->role();

        // Earlier turns only: the new question is added once, at the end
        $history = ChatbotMessage::where('conversation_id', $conversation->id)
            ->where('id', '<', $questionId)
            ->latest('id')->limit(self::AI_HISTORY)->get()->reverse()->values();

        // Cache per audience, language and context: a follow-up like "how long?" means
        // something different after each answer, so the previous answer is part of the key
        $lastAnswer = $history->last(fn ($m) => $m->sender === 'bot')?->content ?? '';
        $cacheKey = 'chatbot_ai_' . md5(implode('|', [
            $lang, $role, $user ? 1 : 0, md5($lastAnswer), mb_strtolower(trim($message)),
        ]));
        if ($cached = Cache::get($cacheKey)) {
            return ['text' => $cached, 'type' => 'ai', 'layer' => 'ai', 'tokens' => 0];
        }

        $messages = [['role' => 'system', 'content' => $this->systemPrompt($user !== null, $role, $lang)]];
        foreach ($history as $m) {
            $messages[] = ['role' => $m->sender === 'user' ? 'user' : 'assistant', 'content' => $m->content];
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        $result = $this->groq->chat($messages);
        if (!$result) {
            return $this->escalateFallback($conversation, $message, $lang);
        }

        $marker = strtoupper($result['text']);

        // Off-topic: say so, don't bother staff
        if (str_contains($marker, 'OFF_TOPIC')) {
            return [
                'text'   => $lang === 'am'
                    ? 'ስለ NACVS ጉዳዮች ብቻ ነው የምረዳው፦ የማስረጃ ማረጋገጫ፣ የዩኒቨርሲቲ መዝገቦች፣ የሰርተፊኬት ሁኔታ እና የማስገባት ሂደት። ስለ NACVS ምን ልርዳዎት?'
                    : 'I can only help with NACVS-related questions like credential verification, university records, certificate status, and the submission process. Is there anything about NACVS I can help you with?',
                'type'   => 'off_topic',
                'layer'  => 'ai',
                'tokens' => $result['tokens'],
            ];
        }

        // About NACVS but the AI can't answer: staff ticket
        if (str_contains($marker, 'ESCALATE')) {
            return ['tokens' => $result['tokens']] + $this->escalateFallback($conversation, $message, $lang);
        }

        Cache::put($cacheKey, $result['text'], now()->addHours(6));

        return ['text' => $result['text'], 'type' => 'ai', 'layer' => 'ai', 'tokens' => $result['tokens']];
    }

    private function systemPrompt(bool $isLoggedIn, string $role, string $lang): string
    {
        $prompt = "You are NACVS Assistant for Ethiopia's national academic credential verification system. "
            . "CRITICAL RULES:\n"
            . "- You are a READ-ONLY information assistant. You CANNOT update, modify, or change any records, certificates, names, or data.\n"
            . "- You CANNOT perform actions like updating credentials, changing names, approving submissions, or accessing user accounts.\n"
            . "- Keep answers under 80 words. Do not reveal private data (CGPA, DOB, phone).\n"
            . ($lang === 'am' ? "- Reply in Amharic.\n" : '');

        $prompt .= $isLoggedIn
            ? "- The user IS logged in as: {$role}. For account-specific actions (check status, download certificate, update profile), direct them to use their portal. Do NOT claim you can do these actions yourself.\n"
            : "- The user is NOT logged in (guest). For ANY account-specific questions (my credential, my status, my certificate), tell them to LOG IN first. Only answer GENERAL questions about how NACVS works.\n";

        return $prompt
            . "TOPICS you can answer: credential verification process, university accreditation, graduate records submission, "
            . "approval process, certificate download process, Fayda ID, QR codes, fraud reporting, NACVS system usage.\n"
            . "OFF-TOPIC: If question is completely unrelated to NACVS/credentials/universities, respond with EXACTLY: OFF_TOPIC\n"
            . "ESCALATE: If question IS about NACVS but you cannot answer, respond with EXACTLY: ESCALATE";
    }

    // ========================================================
    // ESCALATION — staff tickets, and their answers coming back
    // ========================================================
    /**
     * Opens a staff ticket, or adds the question to this conversation's open ticket of the
     * same type, so one visitor can't create a ticket per message.
     */
    public function escalate(int $conversationId, string $userQuestion, string $type, ?int $institutionId = null): ChatbotEscalation
    {
        $open = ChatbotEscalation::where('conversation_id', $conversationId)
            ->where('escalation_type', $type)->where('status', 'open')
            ->latest('id')->first();

        if ($open) {
            $open->update([
                'user_question'  => Str::limit($open->user_question . "\n\n" . $userQuestion, 5000, ''),
                'institution_id' => $open->institution_id ?? $institutionId,
            ]);

            return $open;
        }

        return ChatbotEscalation::create([
            'conversation_id' => $conversationId,
            'user_question'   => $userQuestion,
            'escalation_type' => $type,
            'institution_id'  => $institutionId,
            'status'          => 'open',
        ]);
    }

    /** "Yes, report it": a ticket for the Ministry's Fraud page. Returns the reply text. */
    public function fileFraudReport(ChatbotConversation $conversation, string $certNumber, ?string $details, string $lang): string
    {
        $this->escalate(
            conversationId: $conversation->id,
            userQuestion:   "Suspected fraudulent certificate: {$certNumber}." . (filled($details) ? " Details: {$details}" : ''),
            type:           'fraud_officer',
        );

        return $lang === 'am'
            ? "✅ የማጭበርበር ሪፖርትዎ ገብቷል። የትምህርት ሚኒስቴር የማጭበርበር ኦፊሰር የምስክር ወረቀት `{$certNumber}` ን ይመረምራል። የኢትዮጵያን የምስክር ወረቀት ሥርዓት ደህንነት ለመጠበቅ ስላገዙ እናመሰግናለን። 🛡️"
            : "✅ Your fraud report has been submitted. Our Fraud Officer at the Ministry of Education will investigate certificate `{$certNumber}` and follow up. Thank you for helping keep Ethiopia's credential system secure. 🛡️";
    }

    /** Staff resolved a ticket: put their answer into the visitor's chat. */
    public function deliverStaffReply(ChatbotEscalation $escalation): void
    {
        if (!filled($escalation->staff_response) || !$escalation->conversation) {
            return;
        }

        $intro = $escalation->conversation->language === 'am'
            ? "💬 **ከNACVS ሠራተኞች የተሰጠ መልስ**፦\n\n"
            : "💬 **Reply from NACVS staff:**\n\n";

        $this->logBotReply($escalation->conversation, $intro . $escalation->staff_response, 'staff');
    }

    /**
     * Messages of this session's conversation, for the widget to restore the chat after a
     * page change and to pick up staff replies. Only newer than $afterId when given.
     */
    public function history(string $sessionId, int $afterId = 0, int $limit = 30): Collection
    {
        $conversation = ChatbotConversation::where('session_id', $sessionId)->first();
        if (!$conversation) {
            return collect();
        }

        return ChatbotMessage::where('conversation_id', $conversation->id)
            ->where('id', '>', $afterId)
            ->latest('id')->limit($limit)->get()->reverse()->values()
            ->map(fn (ChatbotMessage $m) => ['id' => $m->id, 'sender' => $m->sender, 'text' => $m->content, 'layer' => $m->layer]);
    }

    private function escalateFallback(ChatbotConversation $conversation, string $question, string $lang): array
    {
        $this->escalate(
            $conversation->id,
            $question,
            $this->intents->isAboutFraud($question) ? 'fraud_officer' : 'chatbot_admin',   // fraud → Ministry Fraud page
            $this->mentionedInstitutionId($question),
        );

        return [
            'text'   => $lang === 'am'
                ? 'ለዚህ ጥያቄ በቀጥታ መልስ መስጠት አልቻልኩም። ጥያቄዎን ለቡድናችን አስተላልፌያለሁ፤ መልሳቸው እዚሁ ውይይት ውስጥ ይታያል (ገጹን ክፍት ያድርጉ ወይም በ2 ሰዓት ውስጥ ይመለሱ)። ሌላ የምረዳዎት ነገር አለ?'
                : "I'm not able to answer that directly, so I've passed your question to our team. Their answer will appear right here in this chat (keep the page open or come back within 2 hours). Is there anything else I can help you with?",
            'type'   => 'escalation',
            'layer'  => 'escalation',
            'tokens' => 0,
        ];
    }

    /** An institution named in the question, so staff see which HEI it is about. */
    private function mentionedInstitutionId(string $question): ?int
    {
        $institutions = Cache::remember('chatbot_institution_names', now()->addHour(), fn () => HigherEducationInstitution::query()
            ->get(['id', 'name', 'short_name'])->map->only(['id', 'name', 'short_name'])->all());

        foreach ($institutions as $hei) {
            if ($this->intents->mentions($question, array_filter([$hei['short_name'], $hei['name']]))) {
                return $hei['id'];
            }
        }

        return null;
    }

    // ========================================================
    // HELPERS
    // ========================================================
    private function logBotReply(ChatbotConversation $conversation, string $text, string $layer, int $tokens = 0): ChatbotMessage
    {
        return ChatbotMessage::create([
            'conversation_id' => $conversation->id,
            'sender'          => 'bot',
            'content'         => $text,
            'layer'           => $layer,
            'tokens_used'     => $tokens,
        ]);
    }

    private function role(): string
    {
        return auth()->user()?->getRoleNames()->first() ?? 'guest';
    }
}
