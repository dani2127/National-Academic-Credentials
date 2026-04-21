<?php

namespace App\Http\Controllers;

use App\Services\ChatbotService;
use App\Models\ChatbotConversation;
use App\Models\ChatbotEscalation;
use Illuminate\Http\Request;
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
