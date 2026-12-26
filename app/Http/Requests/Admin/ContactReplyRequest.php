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
            'body' => ['required', 'string', 'max:5000', 'not_regex:/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/'],
            'submission' => ['required', 'uuid'],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.contact', $this->route('contact'));
    }
}
