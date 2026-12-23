<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatRequest;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return $this->history(Conversation::find($request->session()->get('chat_id')));
    }

    public function store(ChatRequest $request): JsonResponse
    {
        $chat = Conversation::send($request->session()->get('chat_id'), $request->validated('body'), false);
        $request->session()->put('chat_id', $chat->id);

        return $this->history($chat);
    }

    public function show(Conversation $conversation): JsonResponse
    {
        return $this->history($conversation);
    }

    public function reply(ChatRequest $request, Conversation $conversation): JsonResponse
    {
        return $this->history(Conversation::send($conversation->id, $request->validated('body'), true));
    }

    public function read(Conversation $conversation, int $message): JsonResponse
    {
        return $this->markRead($conversation, $message, false);
    }

    public function visitorRead(Request $request, int $message): JsonResponse
    {
        $chat = Conversation::findOrFail($request->session()->get('chat_id'));

        return $this->markRead($chat, $message, true);
    }

    private function markRead(Conversation $conversation, int $message, bool $fromAdmin): JsonResponse
    {
        $incoming = $conversation->messages()->where('from_admin', $fromAdmin);
        (clone $incoming)->findOrFail($message);
        $incoming->whereNull('read_at')->where('id', '<=', $message)->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    private function history(?Conversation $chat): JsonResponse
    {
        return response()->json([
            'closed' => (bool) $chat?->closed,
            'messages' => $chat?->messages()->latest('id')->limit(100)->get(['id', 'body', 'from_admin', 'created_at', 'read_at'])->reverse()->values() ?? [],
        ])->header('Cache-Control', 'private, no-store');
    }
}
