<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FooterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:500'],
            'copyright' => ['required', 'string', 'max:160'],
            'show_cv' => ['required', 'boolean'],
            'socials' => ['present', 'array', 'list', 'max:20'],
            'socials.*' => ['array:label,icon,url,position,visible'],
            'socials.*.label' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'socials.*.icon' => ['required', Rule::in(config('footer.icons'))],
            'socials.*.url' => ['nullable', 'string', 'url:https', 'max:1000'],
            'socials.*.position' => ['required', 'integer', 'between:0,9999'],
            'socials.*.visible' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'socials.*.url.url' => 'Gunakan tautan HTTPS yang valid.',
            'socials.*.label.distinct' => 'Setiap akun harus memiliki nama yang berbeda.',
        ];
    }
}
