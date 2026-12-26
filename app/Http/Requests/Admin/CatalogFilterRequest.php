<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CatalogFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'publication' => ['nullable', 'in:all,published,draft,archived'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function filters(): array
    {
        return array_filter($this->safe()->only(['q', 'publication']), fn ($value, $key) => $value !== null && $value !== '' && ($key !== 'publication' || $value !== 'all'), ARRAY_FILTER_USE_BOTH);
    }
}
