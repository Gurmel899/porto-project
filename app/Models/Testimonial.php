<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = ['name', 'company', 'review', 'rating', 'position', 'featured', 'published'];

    protected function casts(): array
    {
        return ['featured' => 'boolean', 'published' => 'boolean', 'archived' => 'boolean'];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('featured')->orderBy('position')->orderBy('id');
    }
}
