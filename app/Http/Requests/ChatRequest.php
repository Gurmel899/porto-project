<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->routeIs('admin.*') || $this->user()?->can('access-admin');
    }

    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:1500']];
    }
}
