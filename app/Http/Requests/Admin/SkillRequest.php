<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('skills')->ignore($this->route('skill')?->id)],
            'position' => ['required', 'integer', 'between:0,99999'],
            'visible' => ['required', 'boolean'],
            'icon' => ['nullable', 'image', 'mimes:jpg,png,webp', 'max:1024', 'dimensions:max_width=2048,max_height=2048'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Nama ini sudah digunakan. Periksa juga daftar arsip.'];
    }
}
