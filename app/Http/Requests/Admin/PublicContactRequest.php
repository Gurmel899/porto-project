<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PublicContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'heading' => ['required', 'string', 'max:100'],
            'intro' => ['required', 'string', 'max:600'],
            'email' => ['nullable', 'string', 'email', 'max:254'],
            'linkedin' => ['nullable', 'string', 'max:500', 'url:https', 'regex:~^https://(?:[a-z]{2,3}\.)?linkedin\.com/(?:in|company)/[^/?#\s]+~i'],
            'github' => ['nullable', 'string', 'max:500', 'url:https', 'regex:~^https://(?:www\.)?github\.com/[a-z0-9-]+/?$~i'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9](?:[ ()-]*[0-9]){6,14}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'linkedin.regex' => 'Gunakan URL profil atau perusahaan di LinkedIn.',
            'github.regex' => 'Gunakan URL profil GitHub.',
            'phone.regex' => 'Masukkan nomor HP dengan 7 hingga 15 digit.',
        ];
    }
}
