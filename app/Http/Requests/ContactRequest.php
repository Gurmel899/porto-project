<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function getRedirectUrl(): string
    {
        return route('portfolio.index').'#contact';
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\x00-\x1f\x7f]/'],
            'email' => ['required', 'string', 'email', 'max:255', 'not_regex:/[\x00-\x1f\x7f]/'],
            'subject' => ['required', 'string', 'max:150', 'not_regex:/[\x00-\x1f\x7f]/'],
            'message' => ['required', 'string', 'min:10', 'max:3000', 'not_regex:/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom ini wajib diisi.',
            'string' => 'Masukkan teks.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'min.string' => 'Minimal :min karakter.',
            'max.string' => 'Maksimal :max karakter.',
            'not_regex' => 'Teks memuat karakter kontrol yang tidak didukung.',
        ];
    }
}
