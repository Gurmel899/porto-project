<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Conversation extends Model
{
    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function scopeAwaitingReply(Builder $query): Builder
    {
        return $query->where('closed', false)->whereHas('messages', self::latestVisitorMessage(...));
    }

    public static function latestVisitorMessage(Builder $messages): Builder
    {
        return $messages->where('from_admin', false)
            ->whereRaw('chat_messages.id = (select max(m.id) from chat_messages as m where m.conversation_id = conversations.id)');
    }

    public static function send(?int $id, string $body, bool $admin): self
    {
        return DB::transaction(function () use ($id, $body, $admin) {
            $chat = $id ? self::lockForUpdate()->find($id) : null;
            if (! $chat) {
                abort_if($admin, 404);
                $chat = self::create();
            }
            $chat->messages()->create(['body' => $body, 'from_admin' => $admin]);
            $chat->closed = false;
            $chat->touch();

            return $chat;
        });
    }
}
