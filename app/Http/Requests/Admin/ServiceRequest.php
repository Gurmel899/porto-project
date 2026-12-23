<?php

namespace App\Http\Requests\Admin;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('scope'))) {
            $items = collect(preg_split('/\R/', $this->input('scope')))->map(fn ($item) => trim($item))->reject(fn ($item) => $item === '');
            $this->merge(['scope' => $items->implode("\n") ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100', Rule::unique('services')->ignore($this->route('service')?->id)],
            'icon' => ['required', 'string', Rule::in(array_keys(Service::ICONS))],
            'description' => ['required', 'string', 'max:500'],
            'scope' => ['nullable', 'string', 'max:1200', 'regex:/\A[^\n]+(?:\n[^\n]+){0,7}\z/u'],
            'price' => ['nullable', 'string', 'max:80'],
            'duration' => ['nullable', 'string', 'max:60'],
            'position' => ['required', 'integer', 'between:0,9999'],
            'featured' => ['required', 'boolean'],
            'published' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'scope.regex' => 'Cakupan pekerjaan maksimal 8 poin.',
            'title.unique' => 'Nama layanan sudah digunakan. Periksa juga arsip.',
        ];
    }
}
