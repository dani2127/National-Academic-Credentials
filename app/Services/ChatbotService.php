<?php

namespace App\Services;

use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\ChatbotFaq;
use App\Models\ChatbotEscalation;
use App\Models\HigherEducationInstitution;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ChatbotService
{
    public function __construct(private VerificationService $verifier) {}

    public function conversationFor(string $sessionId, ?int $userId = null, string $lang = 'en'): ChatbotConversation
    {
        $conversation = ChatbotConversation::firstOrCreate(
            ['session_id' => $sessionId],
            ['user_id' => $userId, 'user_role' => auth()->user()?->getRoleNames()->first() ?? 'guest', 'language' => $lang]
        );

        // The visitor can switch EN/AM mid-chat; answers must follow the current choice
        if ($conversation->language !== $lang) {
            $conversation->update(['language' => $lang]);
        }

        return $conversation;
    }

    // ========================================================
    // MAIN ENTRY POINT
    // ========================================================
    public function respond(string $userMessage, string $sessionId, ?int $userId = null, string $lang = 'en'): array
    {
        // Get or create conversation
        $user = auth()->user();
        $userRole = $user?->getRoleNames()->first() ?? 'guest';
        $isLoggedIn = $user !== null;

        $conversation = $this->conversationFor($sessionId, $userId, $lang);

        // Log user message
        ChatbotMessage::create([
            'conversation_id' => $conversation->id,
            'sender'          => 'user',
            'content'         => $userMessage,
            'layer'           => 'keyword',
        ]);

        // ── LAYER 1: Database Lookup (zero tokens) ──
        // Runs first: a message that contains a certificate number or Fayda ID must be
        // looked up, even if it also matches a generic keyword like "verify certificate".
        $response = $this->databaseLookup($userMessage, $conversation);
        if ($response) {
            $this->logBotReply($conversation, $response['text'], 'database');
            return $response;
        }

        // ── LAYER 2: Keyword Matching (zero tokens) ──
        $response = $this->keywordMatch($userMessage, $conversation);
        if ($response) {
            $this->logBotReply($conversation, $response['text'], 'keyword');
            return $response;
        }

        // ── LAYER 3: Groq AI (fast, free) ──
        $response = $this->askGroq($userMessage, $conversation, $isLoggedIn, $userRole);
        $this->logBotReply($conversation, $response['text'], 'ai', $response['tokens'] ?? 0);

        // Update token counter
        $conversation->increment('tokens_used', $response['tokens'] ?? 0);
        $conversation->increment('message_count');

        return $response;
    }

    // ========================================================
    // LAYER 1 — KEYWORD MATCHING
    // ========================================================
    private function keywordMatch(string $message, ChatbotConversation $conversation): ?array
    {
        $msg = strtolower(trim($message));

        // First check the DB FAQ knowledge base
        $faqs = ChatbotFaq::active()->forLanguage($conversation->language)->get();
        foreach ($faqs as $faq) {
            foreach ($faq->keywords as $keyword) {
                if (str_contains($msg, strtolower($keyword))) {
                    $faq->increment('use_count');
                    return ['text' => $faq->answer, 'type' => 'faq'];
                }
            }
        }

        // Built-in fallback keyword rules
        $rules = [
            ['how.*verify|verify.*certificate|check.*cert|verification process' => $this->verifyGuide()],
            ['how long|waiting|when.*approved|processing time'                  => "Processing times: HEI review takes 1–5 business days. Ministry of Education review takes 3–7 business days. You can check your status anytime by logging in to your graduate portal."],
            ['download.*cert|get.*pdf|my certificate|print.*cert'               => "Log in to your graduate portal and go to **My Credential** to download your PDF certificate. If you don't see the download button, your credential may still be pending Ministry approval."],
            ['fake|suspicious|fraud|not real|forgery'                           => "⚠️ To report a suspected fraudulent certificate, please provide the certificate number and details. I will escalate your report directly to our Fraud Officer. Would you like to proceed?"],
            ['accredit|registered.*uni|official.*uni|list.*uni'                 => "All universities registered in NACVS are officially accredited by the Ethiopian Ministry of Education. You can view the full list at the Ministry of Education website. Would you like to verify a specific institution?"],
            ['fayda|national id|digital id'                                     => "The Fayda National ID is Ethiopia's digital identity system. It is used in NACVS to prevent duplicate and fraudulent credential submissions. Each graduate's record is linked to their unique Fayda ID."],
            ['rejected|why.*reject|rejection reason'                            => "If your credential was rejected, the reason is shown in your graduate portal under **My Credential → Status**. Common reasons include missing information or data mismatches. Contact your university registrar to correct and resubmit."],
            ['hello|hi |hey |greetings|salam'                                   => "👋 Hello! I'm the NACVS Assistant. I can help you verify credentials, answer questions about Ethiopia's academic credential system, or connect you to the right person. What can I help you with?"],
            ['thank|thanks|thank you|shukran'                                   => "You're welcome! If you have any more questions about NACVS, feel free to ask. 🎓"],
            ['who are you|what are you|what is nacvs'                           => "I'm the NACVS AI Assistant — Ethiopia's national academic credential verification system chatbot. I can verify certificates, answer questions about the system, and connect you to the right staff member when needed."],
        ];

        foreach ($rules as $ruleSet) {
            foreach ($ruleSet as $pattern => $reply) {
                if (preg_match("/$pattern/i", $msg)) {
                    return ['text' => $reply, 'type' => 'keyword'];
                }
            }
        }

        return null;
    }

    // ========================================================
    // LAYER 1 — DATABASE LOOKUP
    // Goes through VerificationService like every other check, so it is
    // logged and fraud-checked, and only an approved credential's details are shown.
    // ========================================================
    private function databaseLookup(string $message, ChatbotConversation $conversation): ?array
    {
        $msg = trim($message);

        // Detect certificate number pattern: PREFIX-YYYY-HEI-NNNNNN (prefix is configurable, e.g. ETH)
        if (preg_match('/\b[A-Z]{2,5}-\d{4}-[A-Z]+-\d+\b/i', $msg, $matches)) {
            $certNo = strtoupper($matches[0]);
            $result = $this->verifier->verify(VerificationService::TYPE_CERTIFICATE, $certNo, 'chatbot', [
                'verifier_ip' => request()?->ip(),
                'verified_by' => auth()->id(),
            ]);
            $graduate = $result->graduate;

            if (!$graduate) {
                // Auto-create a phantom_cert fraud flag potential
                return [
                    'text' => "⚠️ **Certificate not found:** `{$certNo}`\n\nThis certificate number does not exist in the NACVS database. This may indicate a fraudulent document.\n\n**What to do:**\n- Double-check the certificate number for typos\n- If you received this from a job applicant, consider reporting it\n\nWould you like to **report this as suspicious**?",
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

        // Institution lookup
        if (preg_match('/is (.*?) (accredited|registered|recognised|official)/i', $msg, $matches)) {
            $name = trim($matches[1]);
            $institution = HigherEducationInstitution::where('name', 'like', "%{$name}%")
                ->orWhere('short_name', 'like', "%{$name}%")->first();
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
    // LAYER 3 — GROQ AI (fast, free, OpenAI-compatible)
    // ========================================================
    private function askGroq(string $userMessage, ChatbotConversation $conversation, bool $isLoggedIn = false, string $userRole = 'guest'): array
    {
        $apiKey = config('services.groq.api_key');

        // If no API key configured, return helpful fallback without making API call
        if (!$apiKey) {
            return $this->escalateFallback($conversation, $userMessage);
        }

        // Cache per question *and* audience: the system prompt differs by role and login,
        // so an answer written for a logged-in Ministry user must not be served to a guest
        $cacheKey = 'chatbot_ai_' . md5($userRole . '|' . ($isLoggedIn ? '1' : '0') . '|' . strtolower(trim($userMessage)));
        $cached = Cache::get($cacheKey);
        if ($cached) {
            return ['text' => $cached, 'type' => 'ai', 'tokens' => 0]; // zero tokens — from cache
        }

        // Build system prompt based on user authentication status
        $systemPrompt = "You are NACVS Assistant for Ethiopia's national academic credential verification system. "
            . "CRITICAL RULES:\n"
            . "- You are a READ-ONLY information assistant. You CANNOT update, modify, or change any records, certificates, names, or data.\n"
            . "- You CANNOT perform actions like updating credentials, changing names, approving submissions, or accessing user accounts.\n"
            . "- Keep answers under 80 words. Do not reveal private data (CGPA, DOB, phone).\n";

        if ($isLoggedIn) {
            $systemPrompt .= "- The user IS logged in as: {$userRole}. "
                . "For account-specific actions (check status, download certificate, update profile), direct them to use their portal. "
                . "Do NOT claim you can do these actions yourself.\n";
        } else {
            $systemPrompt .= "- The user is NOT logged in (guest). "
                . "For ANY account-specific questions (my credential, my status, my certificate), tell them to LOG IN first. "
                . "Only answer GENERAL questions about how NACVS works.\n";
        }

        $systemPrompt .= "TOPICS you can answer: credential verification process, university accreditation, graduate records submission, "
            . "approval process, certificate download process, Fayda ID, QR codes, fraud reporting, NACVS system usage.\n"
            . "OFF-TOPIC: If question is completely unrelated to NACVS/credentials/universities, respond with EXACTLY: OFF_TOPIC\n"
            . "ESCALATE: If question IS about NACVS but you cannot answer, respond with EXACTLY: ESCALATE";

        // Last 3 messages only — not full history
        $recentMessages = ChatbotMessage::where('conversation_id', $conversation->id)
            ->latest()->limit(3)->get()->reverse()->values();

        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($recentMessages as $m) {
            $messages[] = ['role' => $m->sender === 'user' ? 'user' : 'assistant', 'content' => $m->content];
        }
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])->timeout(15)->post(config('services.groq.url'), [
                'model'       => config('services.groq.model'),
                'messages'    => $messages,
                'max_tokens'  => 150,
                'temperature' => 0.3,
            ]);

            if ($response->successful()) {
                $data   = $response->json();
                $text   = $data['choices'][0]['message']['content'] ?? null;
                $tokens = ($data['usage']['total_tokens'] ?? 0);

                // Off-topic: reject immediately, don't bother staff
                if ($text && str_contains(strtoupper(trim($text)), 'OFF_TOPIC')) {
                    return [
                        'text'   => "I can only help with NACVS-related questions like credential verification, university records, certificate status, and the submission process. Is there anything about NACVS I can help you with?",
                        'type'   => 'off_topic',
                        'tokens' => $tokens,
                    ];
                }

                // NACVS-related but AI can't answer: escalate to staff
                if ($text && str_contains(strtoupper(trim($text)), 'ESCALATE')) {
                    return $this->escalateFallback($conversation, $userMessage);
                }

                if ($text) {
                    Cache::put($cacheKey, $text, now()->addHours(6));
                    return ['text' => trim($text), 'type' => 'ai', 'tokens' => $tokens];
                }

                \Log::warning('Groq returned empty text', ['response' => $data]);
            } else {
                \Log::error('Groq API HTTP error', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Groq API exception: ' . $e->getMessage());
        }

        return $this->escalateFallback($conversation, $userMessage);
    }

    // ========================================================
    // ESCALATION — when no layer can answer
    // ========================================================
    public function escalate(int $conversationId, string $userQuestion, string $type, ?int $institutionId = null): ChatbotEscalation
    {
        return ChatbotEscalation::create([
            'conversation_id' => $conversationId,
            'user_question'   => $userQuestion,
            'escalation_type' => $type,
            'institution_id'  => $institutionId,
            'status'          => 'open',
        ]);
    }

    private function escalateFallback(ChatbotConversation $conversation, string $question): array
    {
        $this->escalate($conversation->id, $question, 'chatbot_admin');
        return [
            'text' => $conversation->language === 'am'
                ? 'ለዚህ ጥያቄ በቀጥታ መልስ መስጠት አልቻልኩም። መልእክትዎን ለቡድናችን አስተላልፌያለሁ፤ በቅርቡ ምላሽ ይሰጣሉ። ሌላ የምረዳዎት ነገር አለ?'
                : "I'm not able to answer that question directly. I've forwarded your message to our team who will respond shortly. Is there anything else I can help you with?",
            'type' => 'escalation',
            'tokens' => 0,
        ];
    }

    // ========================================================
    // HELPERS
    // ========================================================
    private function logBotReply(ChatbotConversation $conversation, string $text, string $layer, int $tokens = 0): void
    {
        ChatbotMessage::create([
            'conversation_id' => $conversation->id,
            'sender'          => 'bot',
            'content'         => $text,
            'layer'           => $layer,
            'tokens_used'     => $tokens,
        ]);
    }

    private function verifyGuide(): string
    {
        return "**How to verify a credential on NACVS:**\n\n"
            . "1️⃣ Enter the **Certificate Number** (e.g. `ETH-2024-AAU-000042`) in the search box on the homepage\n"
            . "2️⃣ Or scan the **QR code** on the physical certificate\n"
            . "3️⃣ Or search by **Fayda National ID**\n\n"
            . "✅ A verified credential will show the graduate's name, institution, degree, and Ministry approval.\n\n"
            . "You can also type a certificate number directly here and I'll verify it instantly!";
    }
}
