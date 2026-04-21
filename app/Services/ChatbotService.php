<?php

namespace App\Services;

use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\ChatbotFaq;
use App\Models\ChatbotEscalation;
use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ChatbotService
{
    // ========================================================
    // MAIN ENTRY POINT
    // ========================================================
    public function respond(string $userMessage, string $sessionId, ?int $userId = null, string $lang = 'en'): array
    {
        // Get or create conversation
        $conversation = ChatbotConversation::firstOrCreate(
            ['session_id' => $sessionId],
            ['user_id' => $userId, 'user_role' => auth()->user()?->getRoleNames()->first() ?? 'guest', 'language' => $lang]
        );

        // Log user message
        ChatbotMessage::create([
            'conversation_id' => $conversation->id,
            'sender'          => 'user',
            'content'         => $userMessage,
            'layer'           => 'keyword',
        ]);

        // ── LAYER 1: Keyword Matching (zero tokens) ──
        $response = $this->keywordMatch($userMessage, $conversation);
        if ($response) {
            $this->logBotReply($conversation, $response['text'], 'keyword');
            return $response;
        }

        // ── LAYER 2: Database Lookup (zero tokens) ──
        $response = $this->databaseLookup($userMessage, $conversation);
        if ($response) {
            $this->logBotReply($conversation, $response['text'], 'database');
            return $response;
        }

        // ── LAYER 3: Gemini AI (tokens used) ──
        $response = $this->askGemini($userMessage, $conversation);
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
    // LAYER 2 — DATABASE LOOKUP
    // ========================================================
    private function databaseLookup(string $message, ChatbotConversation $conversation): ?array
    {
        $msg = trim($message);

        // Detect certificate number pattern: ETH-YYYY-XXX-NNNNNN
        if (preg_match('/ETH-\d{4}-[A-Z]+-\d+/i', $msg, $matches)) {
            $certNo = strtoupper($matches[0]);
            $graduate = Graduate::with('institution')
                ->where('certificate_number', $certNo)->first();

            if (!$graduate) {
                // Auto-create a phantom_cert fraud flag potential
                return [
                    'text' => "⚠️ **Certificate not found:** `{$certNo}`\n\nThis certificate number does not exist in the NACVS database. This may indicate a fraudulent document.\n\n**What to do:**\n- Double-check the certificate number for typos\n- If you received this from a job applicant, consider reporting it\n\nWould you like to **report this as suspicious**?",
                    'type' => 'database',
                    'action' => 'offer_fraud_report',
                    'cert_number' => $certNo,
                ];
            }

            if (!$graduate->isVerified()) {
                return [
                    'text' => "🔄 **Credential found but not yet fully approved.**\n\n**Name:** {$graduate->full_name}\n**Status:** {$graduate->status_label}\n**Institution:** {$graduate->institution?->name}\n\nThis credential is still in the approval process and is not yet officially verified.",
                    'type' => 'database',
                ];
            }

            return [
                'text' => "✅ **VERIFIED CREDENTIAL**\n\n**Name:** {$graduate->full_name}\n**Institution:** {$graduate->institution?->name}\n**Degree:** {$graduate->degree_type} in {$graduate->program_name}\n**Graduation Year:** {$graduate->graduation_year}\n**Certificate No:** `{$certNo}`\n**Status:** Officially verified by the Ministry of Education of Ethiopia 🇪🇹",
                'type' => 'database',
            ];
        }

        // Fayda ID lookup
        if (preg_match('/FID-[A-Z0-9-]+/i', $msg, $matches)) {
            $faydaId = strtoupper($matches[0]);
            $graduate = Graduate::with('institution')
                ->where('fayda_national_id', $faydaId)
                ->where('status', Graduate::STATUS_MOE_APPROVED)
                ->first();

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
                    'text' => "✅ **{$institution->name}** ({$institution->short_name}) is officially registered in NACVS.\n\n**Type:** {$institution->type}\n**Est.:** {$institution->established_year}\n**City:** {$institution->city}\n**MoE Reg #:** {$institution->moe_registration_number}",
                    'type' => 'database',
                ];
            }
        }

        return null;
    }

    // ========================================================
    // LAYER 3 — GEMINI AI (tokens used only here)
    // ========================================================
    private function askGemini(string $userMessage, ChatbotConversation $conversation): array
    {
        $apiKey = config('services.gemini.api_key');

        // If no API key configured, return helpful fallback without making API call
        if (!$apiKey) {
            return $this->escalateFallback($conversation, $userMessage);
        }

        // Cache key based on message content — same question from anyone gets cached answer
        $cacheKey = 'chatbot_ai_' . md5(strtolower(trim($userMessage)));
        $cached = Cache::get($cacheKey);
        if ($cached) {
            return ['text' => $cached, 'type' => 'ai', 'tokens' => 0]; // zero tokens — from cache
        }

        // Build minimal system prompt (token-efficient)
        $systemPrompt = "You are NACVS Assistant for Ethiopia's national academic credential verification system. "
            . "Answer ONLY questions about credential verification, university accreditation, graduate records, and the submission process. "
            . "Refuse all unrelated topics politely. Keep answers under 80 words. Do not reveal private data (CGPA, DOB, phone). "
            . "If you cannot answer, say exactly: ESCALATE";

        // Last 3 messages only — not full history
        $recentMessages = ChatbotMessage::where('conversation_id', $conversation->id)
            ->latest()->limit(5)->get()->reverse()->values();

        $conversationHistory = $recentMessages->map(fn($m) => [
            'role'  => $m->sender === 'user' ? 'user' : 'model',
            'parts' => [['text' => $m->content]],
        ])->toArray();

        $conversationHistory[] = ['role' => 'user', 'parts' => [['text' => $userMessage]]];

        try {
            $response = Http::timeout(15)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$apiKey}",
                [
                    'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
                    'contents'           => $conversationHistory,
                    'generationConfig'   => ['maxOutputTokens' => 150, 'temperature' => 0.3],
                ]
            );

            if ($response->successful()) {
                $data   = $response->json();
                $text   = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
                $tokens = ($data['usageMetadata']['totalTokenCount'] ?? 0);

                if ($text && str_contains(strtoupper($text), 'ESCALATE')) {
                    return $this->escalateFallback($conversation, $userMessage);
                }

                if ($text) {
                    Cache::put($cacheKey, $text, now()->addHours(6));
                    return ['text' => $text, 'type' => 'ai', 'tokens' => $tokens];
                }

                \Log::warning('Gemini returned empty text', ['response' => $data]);
            } else {
                \Log::error('Gemini API HTTP error', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Gemini API exception: ' . $e->getMessage());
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
            'text' => "I'm not able to answer that question directly. I've forwarded your message to our team who will respond shortly. Is there anything else I can help you with?",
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
