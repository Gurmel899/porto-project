<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PortfolioProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->roles)) {
            $this->merge(['roles' => collect(preg_split('/\R/', $this->roles))->map(fn ($role) => trim($role))->filter()->values()->all()]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'bio' => ['required', 'string', 'max:2000'],
            'roles' => ['required', 'array', 'list', 'max:10'],
            'roles.*' => ['required', 'string', 'distinct:ignore_case', 'max:60'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:2048'],
        ];
    }
}
