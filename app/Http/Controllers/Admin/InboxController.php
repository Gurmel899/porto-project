<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\InboxFilterRequest;
use App\Models\ChatMessage;
use App\Models\ContactMessage;
use App\Models\Conversation;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InboxController
{
    public function unread(): JsonResponse
    {
        $messages = ChatMessage::where('from_admin', false)->whereNull('read_at')
            ->selectRaw('count(*) as total, max(id) as latest')->first();

        return response()->json([
            'unread_contacts' => ContactMessage::whereNull('read_at')->count(),
            'unanswered' => ContactMessage::doesntHave('sentReplies')->count(),
            'count' => (int) $messages->total,
            'waiting' => $this->awaitingReply(Conversation::query())->count(),
            'latest' => $messages->latest === null ? null : (int) $messages->latest,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(InboxFilterRequest $request, ?Conversation $conversation = null): View
    {
        $filters = $request->chatFilters();
        $chats = $this->paginatedChats($conversation?->id, $filters);

        return view('admin.inbox', compact('chats', 'conversation', 'filters'));
    }

    public function visitors(InboxFilterRequest $request): Response
    {
        $filters = $request->chatFilters();
        $chats = $this->paginatedChats(null, $filters, true);

        return response()->view('admin.inbox-visitors', compact('chats', 'filters'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function threads(InboxFilterRequest $request): Response
    {
        $visitorList = $request->validated('view') === 'visitors';
        $selectedId = $visitorList ? null : ($request->integer('selected') ?: null);
        $filters = $request->chatFilters();
        $chats = $this->paginatedChats($selectedId, $filters, $visitorList);

        return response()->view('admin.inbox-list', compact('chats', 'selectedId', 'visitorList', 'filters'))
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Portfolio-Partial', 'inbox-threads');
    }

    private function awaitingReply(Builder $query): Builder
    {
        return $query->where('closed', false)->whereHas('messages', $this->latestVisitorMessage(...));
    }

    private function latestVisitorMessage(Builder $messages): Builder
    {
        return $messages->where('from_admin', false)
            ->whereRaw('chat_messages.id = (select max(m.id) from chat_messages as m where m.conversation_id = conversations.id)');
    }

    private function searchPattern(string $search): string
    {
        return '%'.strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    private function paginatedChats(?int $selectedId, array $filters, bool $visitorList = false): Paginator
    {
        $unread = fn (Builder $q) => $q->where('from_admin', false)->whereNull('read_at');
        $query = Conversation::withCount(['messages as unread' => $unread])
            ->withExists(['messages as waiting' => $this->latestVisitorMessage(...)]);

        if (isset($filters['q'])) {
            $pattern = $this->searchPattern($filters['q']);
            $idTerm = preg_replace('/^(pengunjung\s*)?#?\s*/i', '', $filters['q']);
            $query->where(function (Builder $matches) use ($pattern, $idTerm) {
                $matches->whereHas('messages', fn (Builder $messages) => $messages
                    ->whereRaw("lower(body) like ? escape '!'", [$pattern]));
                if (ctype_digit($idTerm)) {
                    $matches->orWhereRaw('cast(conversations.id as text) = ?', [$idTerm]);
                }
            });
        }

        match ($filters['status'] ?? null) {
            'active' => $query->where('closed', false),
            'closed' => $query->where('closed', true),
            'waiting' => $this->awaitingReply($query),
            default => null,
        };
        match ($filters['read'] ?? null) {
            'unread' => $query->whereHas('messages', $unread),
            'read' => $query->whereDoesntHave('messages', $unread),
            default => null,
        };

        if ($visitorList) {
            $query->addSelect(['latest_incoming' => ChatMessage::select('body')
                ->whereColumn('conversation_id', 'conversations.id')
                ->where('from_admin', false)->latest('id')->limit(1)]);
        }

        return $query->latest('updated_at')->latest('id')->simplePaginate(20)
            ->withPath($visitorList ? route('admin.inbox.visitors') : route('admin.inbox', ['conversation' => $selectedId]))
            ->appends($filters);
    }

    public function destroy(Request $request, Conversation $conversation): RedirectResponse
    {
        $request->validate(['confirm_delete' => ['required', 'accepted']]);

        DB::transaction(function () use ($conversation) {
            $chat = Conversation::lockForUpdate()->findOrFail($conversation->id);
            $chat->messages()->delete();
            $chat->delete();
        });

        return to_route('admin.inbox')->with('success', 'Percakapan dan seluruh pesannya berhasil dihapus.');
    }

    public function close(Conversation $conversation): RedirectResponse
    {
        $conversation->closed = true;
        $conversation->save();

        return back()->with('success', 'Percakapan selesai.');
    }

    public function readContact(ContactMessage $contact): JsonResponse|RedirectResponse
    {
        ContactMessage::whereKey($contact->id)->whereNull('read_at')->update(['read_at' => now()]);

        return request()->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function contacts(InboxFilterRequest $request): View
    {
        $filters = $request->contactFilters();
        $query = ContactMessage::withExists('sentReplies');

        if (isset($filters['q'])) {
            $pattern = $this->searchPattern($filters['q']);
            $query->where(fn (Builder $matches) => $matches
                ->whereRaw("lower(name) like ? escape '!'", [$pattern])
                ->orWhereRaw("lower(email) like ? escape '!'", [$pattern])
                ->orWhereRaw("lower(subject) like ? escape '!'", [$pattern])
                ->orWhereRaw("lower(message) like ? escape '!'", [$pattern]));
        }
        match ($filters['read'] ?? null) {
            'unread' => $query->whereNull('read_at'),
            'read' => $query->whereNotNull('read_at'),
            default => null,
        };
        match ($filters['reply'] ?? null) {
            'unanswered' => $query->doesntHave('sentReplies'),
            'replied' => $query->has('sentReplies'),
            default => null,
        };

        return view('admin.contacts', ['contacts' => $query->latest('id')->simplePaginate(15)->appends($filters), 'filters' => $filters]);
    }
}
