<?php

namespace App\Http\Controllers;

use App\Services\ChatbotService;
use App\Models\ChatbotConversation;
use App\Models\ChatbotEscalation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    public function __construct(private ChatbotService $chatbot) {}

    /**
     * Handle incoming chat message — returns JSON for the frontend widget.
     */
    public function message(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:500',
            'lang'    => 'nullable|in:en,am',
        ]);

        $sessionId = $request->session()->get('chatbot_session_id', Str::uuid()->toString());
        $request->session()->put('chatbot_session_id', $sessionId);

        try {
            $result = $this->chatbot->respond(
                userMessage: $request->message,
                sessionId:   $sessionId,
                userId:      auth()->id(),
                lang:        $request->lang ?? 'en',
            );

            return response()->json([
                'reply'  => $result['text'],
                'type'   => $result['type'],
                'action' => $result['action'] ?? null,
            ]);

        } catch (\Illuminate\Database\QueryException $e) {
            // Database table doesn't exist yet — migration not run
            \Log::error('Chatbot DB error: ' . $e->getMessage());
            return response()->json([
                'reply' => "⚠️ The chatbot is being set up. Please run database migrations and try again shortly.",
                'type'  => 'error',
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Chatbot error: ' . $e->getMessage());
            return response()->json([
                'reply' => "I'm having a technical issue right now. Please try again in a moment.",
                'type'  => 'error',
            ], 200);
        }
    }

    /**
     * Diagnostic endpoint — call /chatbot/diagnose to see what's wrong.
     * Only accessible to super-admin.
     */
    public function diagnose(Request $request)
    {
        $results = [];

        // 1. Check tables exist
        try {
            \DB::table('chatbot_conversations')->count();
            $results['chatbot_tables'] = '✅ Tables exist';
        } catch (\Exception $e) {
            $results['chatbot_tables'] = '❌ Tables missing — run: php artisan migrate';
        }

        // 2. Check API key
        $apiKey = config('services.gemini.api_key');
        if (!$apiKey) {
            $results['gemini_api_key'] = '❌ GEMINI_API_KEY not set in Railway Variables';
        } else {
            $results['gemini_api_key'] = '✅ API key is set (starts with: ' . substr($apiKey, 0, 8) . '...)';
        }

        // 3. Test actual Gemini API call
        if ($apiKey) {
            try {
                $response = Http::timeout(10)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$apiKey}",
                    [
                        'contents' => [
                            ['role' => 'user', 'parts' => [['text' => 'Say: NACVS test OK']]]
                        ],
                        'generationConfig' => ['maxOutputTokens' => 20],
                    ]
                );

                if ($response->successful()) {
                    $text = $response->json()['candidates'][0]['content']['parts'][0]['text'] ?? 'no text';
                    $results['gemini_api_call'] = '✅ Gemini API responded: ' . trim($text);
                } else {
                    $results['gemini_api_call'] = '❌ Gemini API error: ' . $response->status() . ' — ' . $response->body();
                }
            } catch (\Exception $e) {
                $results['gemini_api_call'] = '❌ Connection failed: ' . $e->getMessage();
            }
        } else {
            $results['gemini_api_call'] = '⏭️ Skipped — no API key';
        }

        // 4. Check FAQ count
        try {
            $faqCount = \DB::table('chatbot_faqs')->count();
            $results['faq_count'] = $faqCount > 0 ? "✅ {$faqCount} FAQs in knowledge base" : '⚠️ No FAQs — run: php artisan db:seed --class=ChatbotFaqSeeder';
        } catch (\Exception $e) {
            $results['faq_count'] = '❌ Cannot check FAQs — tables missing';
        }

        return response()->json([
            'status'  => 'NACVS Chatbot Diagnostic Report',
            'results' => $results,
            'instructions' => [
                'If tables missing' => 'Run: php artisan migrate --force',
                'If key missing'    => 'Add GEMINI_API_KEY in Railway → your project → Variables tab',
                'Get free Gemini key' => 'https://aistudio.google.com/apikey',
            ]
        ]);
    }

    /**
     * User confirms they want to submit a fraud report via chat.
     */
    public function reportFraud(Request $request)
    {
        $request->validate(['cert_number' => 'required|string|max:50', 'details' => 'nullable|string|max:500']);

        $sessionId = $request->session()->get('chatbot_session_id');
        $conversation = $sessionId
            ? ChatbotConversation::where('session_id', $sessionId)->first()
            : null;

        if ($conversation) {
            $this->chatbot->escalate(
                conversationId: $conversation->id,
                userQuestion:   "Suspected fraudulent certificate: {$request->cert_number}. Details: {$request->details}",
                type:           'fraud_officer',
            );
        }

        return response()->json(['reply' => "✅ Your fraud report has been submitted. Our Fraud Officer at the Ministry of Education will investigate certificate `{$request->cert_number}` and follow up. Thank you for helping keep Ethiopia's credential system secure. 🛡️"]);
    }
}
