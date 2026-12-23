<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = ['title', 'issuer', 'category', 'issued_on', 'expires_on', 'credential', 'verification_url', 'position', 'published'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'expires_on' => 'date', 'published' => 'boolean', 'archived' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true)->where('archived', false);
    }

    public function expired(): bool
    {
        return $this->expires_on?->isBefore(today()) ?? false;
    }
}
