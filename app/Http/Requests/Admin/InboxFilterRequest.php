<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class InboxFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:all,active,closed,waiting'],
            'read' => ['nullable', 'in:all,unread,read'],
            'reply' => ['nullable', 'in:all,replied,unanswered'],
            'view' => ['nullable', 'in:visitors'],
            'selected' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function chatFilters(): array
    {
        return array_filter($this->safe()->only(['q', 'status', 'read']), fn ($value, $key) => $value !== null && $value !== '' && ($key === 'q' || $value !== 'all'), ARRAY_FILTER_USE_BOTH);
    }

    public function contactFilters(): array
    {
        return array_filter($this->safe()->only(['q', 'read', 'reply']), fn ($value, $key) => $value !== null && $value !== '' && ($key === 'q' || $value !== 'all'), ARRAY_FILTER_USE_BOTH);
    }
}
