<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ContactReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
            'submission' => ['required', 'uuid'],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.contact', $this->route('contact'));
    }
}
