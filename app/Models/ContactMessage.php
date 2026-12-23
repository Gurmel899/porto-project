<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'subject', 'message'];

    public function replies(): HasMany
    {
        return $this->hasMany(ContactReply::class);
    }

    public function sentReplies(): HasMany
    {
        return $this->replies()->where('status', 'sent');
    }
}
