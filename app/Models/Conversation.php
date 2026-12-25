<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Conversation extends Model
{
    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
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
