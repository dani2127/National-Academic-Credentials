<?php

namespace App\Http\Controllers;

use App\Services\ChatbotService;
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
                // The widget needs this to offer "type yes to report" for an unknown certificate
                'cert_number' => $result['cert_number'] ?? null,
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
     * Diagnostic endpoint — /chatbot-admin/diagnose, chatbot-admin and super-admin only
     * (it makes a paid Groq call, so it must not be public).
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
        $apiKey = config('services.groq.api_key');
        if (!$apiKey) {
            $results['groq_api_key'] = '❌ GROQ_API_KEY not set in .env';
        } else {
            $results['groq_api_key'] = '✅ API key is set'; // never echo any part of the key
        }

        // 3. Test actual Groq API call
        if ($apiKey) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ])->timeout(10)->post(config('services.groq.url'), [
                    'model'    => config('services.groq.model'),
                    'messages' => [['role' => 'user', 'content' => 'Say: NACVS test OK']],
                    'max_tokens' => 20,
                ]);

                if ($response->successful()) {
                    $text = $response->json()['choices'][0]['message']['content'] ?? 'no text';
                    $results['groq_api_call'] = '✅ Groq API responded: ' . trim($text);
                } else {
                    $results['groq_api_call'] = '❌ Groq API error: ' . $response->status() . ' — '
                        . Str::limit((string) ($response->json('error.message') ?? $response->body()), 200);
                }
            } catch (\Exception $e) {
                $results['groq_api_call'] = '❌ Connection failed: ' . $e->getMessage();
            }
        } else {
            $results['groq_api_call'] = '⏭️ Skipped — no API key';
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
                'If key missing'    => 'Add GROQ_API_KEY in .env file',
                'Get free Groq key' => 'https://console.groq.com — free, no credit card',
            ]
        ]);
    }

    /**
     * User confirms they want to submit a fraud report via chat.
     */
    public function reportFraud(Request $request)
    {
        $request->validate(['cert_number' => 'required|string|max:50', 'details' => 'nullable|string|max:500', 'lang' => 'nullable|in:en,am']);

        // Always record the report: before, it was silently dropped (while still saying
        // "submitted") when the visitor had no chat conversation in their session yet
        $sessionId = $request->session()->get('chatbot_session_id', Str::uuid()->toString());
        $request->session()->put('chatbot_session_id', $sessionId);
        $conversation = $this->chatbot->conversationFor($sessionId, auth()->id(), $request->input('lang', 'en'));

        $this->chatbot->escalate(
            conversationId: $conversation->id,
            userQuestion:   "Suspected fraudulent certificate: {$request->cert_number}." . (filled($request->details) ? " Details: {$request->details}" : ''),
            type:           'fraud_officer',
        );

        return response()->json(['reply' => $request->input('lang') === 'am'
            ? "✅ የማጭበርበር ሪፖርትዎ ገብቷል። የትምህርት ሚኒስቴር የማጭበርበር ኦፊሰር የምስክር ወረቀት `{$request->cert_number}` ን ይመረምራል። የኢትዮጵያን የምስክር ወረቀት ሥርዓት ደህንነት ለመጠበቅ ስላገዙ እናመሰግናለን። 🛡️"
            : "✅ Your fraud report has been submitted. Our Fraud Officer at the Ministry of Education will investigate certificate `{$request->cert_number}` and follow up. Thank you for helping keep Ethiopia's credential system secure. 🛡️"]);
    }
}
