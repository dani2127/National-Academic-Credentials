<?php

namespace App\Http\Controllers\ChatbotAdmin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotConversation;
use App\Models\ChatbotEscalation;
use App\Models\ChatbotFaq;
use App\Models\ChatbotMessage;
use App\Services\Chatbot\GeminiClient;
use App\Services\Chatbot\GroqClient;
use App\Services\ChatbotService;
use Illuminate\Http\Request;

class ChatbotAdminController extends Controller
{
    public function dashboard(GroqClient $groq)
    {
        // Visitor ratings and today's AI spending
        $quality = [
            'helpful'     => ChatbotMessage::where('feedback', 1)->count(),
            'not_helpful' => ChatbotMessage::where('feedback', -1)->count(),
            'ai'          => $groq->usageToday() + ['configured' => $groq->isConfigured()],
        ];
        $unhelpfulAnswers = ChatbotMessage::with('conversation')->where('feedback', -1)->latest()->take(5)->get();

        $stats = [
            'total_conversations' => ChatbotConversation::count(),
            'today_conversations' => ChatbotConversation::where('created_at', '>=', \App\Support\LocalDay::range(\App\Support\LocalDay::today())[0])->count(),
            'open_escalations'    => ChatbotEscalation::where('status', 'open')->count(),
            'total_tokens_used'   => ChatbotConversation::sum('tokens_used'),
            'ai_answered'         => ChatbotMessage::where('layer', 'ai')->where('sender', 'bot')->count(),
            'keyword_answered'    => ChatbotMessage::where('layer', 'keyword')->where('sender', 'bot')->count(),
            'db_answered'         => ChatbotMessage::where('layer', 'database')->where('sender', 'bot')->count(),
            'escalated'           => ChatbotMessage::where('layer', 'escalation')->where('sender', 'bot')->count(),
        ];

        $recentEscalations = ChatbotEscalation::with('conversation')
            ->where('status', 'open')
            ->latest()
            ->take(10)
            ->get();

        $topFaqs = ChatbotFaq::orderByDesc('use_count')->take(10)->get();

        return view('chatbot.admin.dashboard', compact('stats', 'recentEscalations', 'topFaqs', 'quality', 'unhelpfulAnswers'));
    }

    // ── FAQ Management ──
    public function faqs()
    {
        $faqs = ChatbotFaq::orderByDesc('use_count')->paginate(20);
        return view('chatbot.admin.faqs', compact('faqs'));
    }

    public function storeFaq(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string|max:60',
            'language' => 'required|in:en,am',
            'question' => 'required|string|max:500',
            'answer'   => 'required|string|max:2000',
            'keywords' => 'required|string', // comma-separated
        ]);

        $keywords = array_map('trim', explode(',', $validated['keywords']));

        ChatbotFaq::create([
            'category' => $validated['category'],
            'language' => $validated['language'],
            'question' => $validated['question'],
            'answer'   => $validated['answer'],
            'keywords' => $keywords,
            'is_active'=> true,
        ]);

        return back()->with('success', 'FAQ added to knowledge base.');
    }

    public function updateFaq(Request $request, ChatbotFaq $faq)
    {
        $faq->update($request->only(['question', 'answer', 'is_active']));
        return back()->with('success', 'FAQ updated.');
    }

    public function deleteFaq(ChatbotFaq $faq)
    {
        $faq->delete();
        return back()->with('success', 'FAQ removed.');
    }

    // ── Escalation Management ──
    public function escalations()
    {
        $escalations = ChatbotEscalation::with('conversation', 'assignedTo')
            ->latest()
            ->paginate(20);
        return view('chatbot.admin.escalations', compact('escalations'));
    }

    public function resolveEscalation(Request $request, ChatbotEscalation $escalation, ChatbotService $chatbot)
    {
        $request->validate(['staff_response' => 'required|string|max:1000']);

        $escalation->update([
            'status'         => 'resolved',
            'staff_response' => $request->staff_response,
            'resolved_by'    => auth()->id(),
            'resolved_at'    => now(),
        ]);

        // The visitor was told the answer would appear in their chat
        $chatbot->deliverStaffReply($escalation);

        return back()->with('success', 'Escalation resolved. The answer was sent to the visitor\'s chat.');
    }

    /** Health check for the chatbot set-up (makes one small call to each AI provider). */
    public function diagnose(GroqClient $groq, GeminiClient $gemini)
    {
        $results = [];

        try {
            $results['chatbot_tables'] = 'OK: Tables exist (' . ChatbotConversation::count() . ' conversations)';
        } catch (\Throwable $e) {
            $results['chatbot_tables'] = 'MISSING: Tables missing — run: php artisan migrate';
        }

        $results['groq_api_key'] = $groq->isConfigured() ? 'OK: API key is set' : 'MISSING: GROQ_API_KEY not set in .env';
        $results['groq_api_call'] = $groq->ping();
        $results['gemini_api_key'] = $gemini->isConfigured() ? 'OK: API key is set (Amharic answers)' : 'WARNING: GEMINI_API_KEY not set — Amharic questions go to Groq';
        $results['gemini_api_call'] = $gemini->ping();

        try {
            $faqCount = ChatbotFaq::count();
            $results['faq_count'] = $faqCount > 0
                ? "OK: {$faqCount} FAQs in knowledge base (" . ChatbotFaq::forLanguage('am')->count() . ' in Amharic)'
                : 'WARNING: No FAQs — run: php artisan db:seed --class=ChatbotFaqSeeder';
        } catch (\Throwable $e) {
            $results['faq_count'] = 'MISSING: Cannot check FAQs — tables missing';
        }

        return response()->json([
            'status'  => 'NACVS Chatbot Diagnostic Report',
            'results' => $results,
            'instructions' => [
                'If tables missing' => 'Run: php artisan migrate --force',
                'If key missing'    => 'Add GROQ_API_KEY in .env file',
                'Get free Groq key' => 'https://console.groq.com — free, no credit card',
                'Get free Gemini key' => 'https://aistudio.google.com/apikey — free, for Amharic answers',
            ],
        ]);
    }

    // ── Conversation Viewer ──
    public function conversations()
    {
        $conversations = ChatbotConversation::with('user')->withCount('messages')
            ->latest()
            ->paginate(20);
        return view('chatbot.admin.conversations', compact('conversations'));
    }

    public function showConversation(ChatbotConversation $conversation)
    {
        $conversation->load('messages', 'escalations');
        return view('chatbot.admin.conversation-detail', compact('conversation'));
    }
}
