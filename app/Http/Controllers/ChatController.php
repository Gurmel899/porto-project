<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatRequest;
use App\Models\Conversation;
use App\Models\PortfolioProfile;
use App\Services\AdminTwoFactor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function visitor(): View
    {
        return view('chat.visitor', ['profile' => PortfolioProfile::current()]);
    }

    public function index(Request $request): JsonResponse
    {
        $key = $this->visitorSessionKey($request);
        $chat = Conversation::find($request->session()->get($key));
        if (! $chat) {
            $request->session()->forget($key);
        }

        return $this->history($chat);
    }

    public function store(ChatRequest $request): JsonResponse
    {
        $key = $this->visitorSessionKey($request);
        $chat = Conversation::send($request->session()->get($key), $request->validated('body'), false);
        $request->session()->put($key, $chat->id);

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
        $chat = Conversation::findOrFail($request->session()->get($this->visitorSessionKey($request)));

        return $this->markRead($chat, $message, true);
    }

    private function visitorSessionKey(Request $request): string
    {
        if ($request->user()?->can('access-admin')) {
            abort_unless(app(AdminTwoFactor::class)->canPreview($request), 401, 'Masuk ulang untuk membuka chat pratinjau admin.');

            return 'chat_admin_preview_id';
        }

        return 'chat_id';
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
