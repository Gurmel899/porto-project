<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class CatalogFilter
{
    public function apply(Builder $query, array $filters, array $columns): Builder
    {
        if (isset($filters['q'])) {
            $pattern = '%'.strtr(mb_strtolower($filters['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function (Builder $matches) use ($columns, $pattern) {
                foreach ($columns as $column) {
                    $matches->orWhereRaw("lower({$column}) like ? escape '!'", [$pattern]);
                }
            });
        }

        match ($filters['publication'] ?? null) {
            'published' => $query->where('archived', false)->where('published', true),
            'draft' => $query->where('archived', false)->where('published', false),
            'archived' => $query->where('archived', true),
            default => null,
        };

        return $query;
    }
}
