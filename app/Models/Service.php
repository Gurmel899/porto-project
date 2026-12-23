<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    public const ICONS = [
        'skills' => 'Kode', 'grid' => 'Desain', 'settings' => 'Sistem',
        'trend' => 'Analitik', 'chat' => 'Konsultasi', 'portfolio' => 'Bisnis',
    ];

    protected $fillable = ['title', 'icon', 'description', 'scope', 'price', 'duration', 'position', 'featured', 'published'];

    protected function casts(): array
    {
        return ['featured' => 'boolean', 'published' => 'boolean', 'archived' => 'boolean'];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('featured')->orderBy('position')->orderBy('id');
    }

    public function items(): array
    {
        return preg_split('/\R/', $this->scope ?? '', -1, PREG_SPLIT_NO_EMPTY);
    }
}
