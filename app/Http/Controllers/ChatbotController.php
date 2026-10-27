<?php

namespace App\Http\Controllers;

use App\Services\ChatbotService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Public chat endpoints used by the widget (resources/js/components/chat-widget.js).
 * The conversation logic lives in ChatbotService; this class only handles the session.
 */
class ChatbotController extends Controller
{
    /** Session key: certificate the bot offered to report in its last reply ("reply yes"). */
    private const PENDING_FRAUD = 'chatbot_pending_fraud';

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

        $sessionId = $this->sessionId($request);

        try {
            $result = $this->chatbot->respond(
                userMessage:      $request->message,
                sessionId:        $sessionId,
                userId:           auth()->id(),
                lang:             $request->lang ?? 'en',
                pendingFraudCert: $request->session()->get(self::PENDING_FRAUD),
            );
        } catch (QueryException $e) {
            Log::error('Chatbot DB error: ' . $e->getMessage());

            return $this->failure(__('chatbot.error_unavailable', [], $request->lang ?? 'en'));
        } catch (Throwable $e) {
            Log::error('Chatbot error: ' . $e->getMessage());

            return $this->failure(__('chatbot.error_technical', [], $request->lang ?? 'en'));
        }

        // The offer to report lasts exactly one reply: "yes" now files it, anything else drops it
        if (($result['action'] ?? null) === 'offer_fraud_report') {
            $request->session()->put(self::PENDING_FRAUD, $result['cert_number']);
        } else {
            $request->session()->forget(self::PENDING_FRAUD);
        }

        return response()->json([
            'reply'       => $result['text'],
            'type'        => $result['type'],
            'action'      => $result['action'] ?? null,
            'cert_number' => $result['cert_number'] ?? null,
            'message_id'  => $result['message_id'],
        ]);
    }

    /**
     * The conversation so far (restores the chat after a page change) and staff replies
     * that arrived since `after`. Returns nothing for a session that never chatted.
     */
    public function history(Request $request)
    {
        $request->validate(['after' => 'nullable|integer|min:0']);

        $sessionId = $request->session()->get('chatbot_session_id');

        return response()->json([
            'messages' => $sessionId ? $this->chatbot->history($sessionId, (int) $request->query('after', 0)) : [],
        ]);
    }

    /**
     * Report a suspicious certificate directly (kept for API clients; the widget now just
     * sends "yes" to the bot's offer, which is handled in message()).
     */
    public function reportFraud(Request $request)
    {
        $request->validate([
            // A real certificate number format, not free text: every report is work for the Ministry
            'cert_number' => ['required', 'string', 'max:50', 'regex:/^[A-Z]{2,5}-\d{4}-[A-Z0-9]+-\d+$/i'],
            'details'     => 'nullable|string|max:500',
            'lang'        => 'nullable|in:en,am',
        ]);

        $lang = $request->input('lang', 'en');
        $conversation = $this->chatbot->conversationFor($this->sessionId($request), auth()->id(), $lang);
        $request->session()->forget(self::PENDING_FRAUD);

        return response()->json([
            'reply' => $this->chatbot->fileFraudReport($conversation, $request->cert_number, $request->details, $lang),
        ]);
    }

    private function sessionId(Request $request): string
    {
        $sessionId = $request->session()->get('chatbot_session_id') ?: Str::uuid()->toString();
        $request->session()->put('chatbot_session_id', $sessionId);

        return $sessionId;
    }

    private function failure(string $reply)
    {
        // 200 so the widget shows the text instead of a generic connection error
        return response()->json(['reply' => $reply, 'type' => 'error'], 200);
    }
}
