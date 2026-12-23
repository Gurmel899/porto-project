<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TimelineEntry extends Model
{
    public const LABELS = ['work' => 'Pengalaman Kerja', 'education' => 'Pendidikan'];

    protected $fillable = ['title', 'organization', 'location', 'started_at', 'ended_at', 'description', 'position', 'published'];

    protected function casts(): array
    {
        return ['started_at' => 'date', 'ended_at' => 'date', 'published' => 'boolean', 'archived' => 'boolean'];
    }

    public function label(): string
    {
        return self::LABELS[$this->kind];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->latest('started_at')->latest('id');
    }
}
