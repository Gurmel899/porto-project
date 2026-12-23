<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected $fillable = ['body', 'from_admin'];

    protected function casts(): array
    {
        return ['from_admin' => 'boolean'];
    }
}
