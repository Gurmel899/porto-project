<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Project extends Model
{
    protected $fillable = ['title', 'category', 'description', 'year', 'status', 'stack', 'github_url', 'demo_url', 'problem', 'solution', 'outcome', 'position', 'published', 'featured'];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'featured' => 'boolean', 'archived' => 'boolean', 'gallery' => 'array'];
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->orderBy('skills.position')->orderBy('skills.id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true)->where('archived', false);
    }
}
