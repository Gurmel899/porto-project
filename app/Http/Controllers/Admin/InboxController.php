<?php

namespace App\Http\Controllers\Admin;

use App\Models\ChatMessage;
use App\Models\ContactMessage;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InboxController
{
    public function unread(): JsonResponse
    {
        $messages = ChatMessage::where('from_admin', false)->whereNull('read_at');

        return response()->json(['unread_contacts' => ContactMessage::whereNull('read_at')->count(), 'unanswered' => ContactMessage::doesntHave('sentReplies')->count(), 'count' => $messages->count(), 'latest' => $messages->max('id')])->header('Cache-Control', 'private, no-store');
    }

    public function index(?Conversation $conversation = null): View
    {
        $chats = Conversation::withCount(['messages as unread' => fn ($q) => $q->where('from_admin', false)->whereNull('read_at')])
            ->latest('updated_at')->latest('id')->simplePaginate(20);

        return view('admin.inbox', compact('chats', 'conversation'));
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

    public function contacts(): View
    {
        return view('admin.contacts', ['contacts' => ContactMessage::withExists('sentReplies')->latest('id')->simplePaginate(15)]);
    }
}
