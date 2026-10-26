<?php

namespace App\Http\Controllers\ChatbotAdmin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotConversation;
use App\Models\ChatbotEscalation;
use App\Models\ChatbotFaq;
use App\Models\ChatbotMessage;
use Illuminate\Http\Request;

class ChatbotAdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'total_conversations' => ChatbotConversation::count(),
            'today_conversations' => ChatbotConversation::whereDate('created_at', today())->count(),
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

        return view('chatbot.admin.dashboard', compact('stats', 'recentEscalations', 'topFaqs'));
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

    public function resolveEscalation(Request $request, ChatbotEscalation $escalation)
    {
        $request->validate(['staff_response' => 'required|string|max:1000']);

        $escalation->update([
            'status'         => 'resolved',
            'staff_response' => $request->staff_response,
            'resolved_by'    => auth()->id(),
            'resolved_at'    => now(),
        ]);

        return back()->with('success', 'Escalation resolved.');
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
        return view('chatbot.admin.conversation_detail', compact('conversation'));
    }
}
