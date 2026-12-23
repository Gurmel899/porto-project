<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        $certificate = $this->route('certificate');

        return [
            'title' => ['required', 'string', 'max:150', Rule::unique('certificates')->ignore($certificate?->id)],
            'issuer' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50', 'not_in:Semua'],
            'issued_on' => ['required', 'date_format:Y-m-d'],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:issued_on'],
            'credential' => ['nullable', 'string', 'max:150'],
            'verification_url' => ['nullable', 'string', 'max:1000', 'url:https'],
            'document' => [$certificate ? 'nullable' : 'required', 'file', 'max:2048', 'mimes:pdf,jpg,png,webp', 'mimetypes:application/pdf,image/jpeg,image/png,image/webp'],
            'position' => ['required', 'integer', 'between:0,99999'],
            'published' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.unique' => 'Nama sertifikat sudah digunakan. Tambahkan tahun atau periksa arsip.',
            'expires_on.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh sebelum tanggal terbit.',
            'verification_url.url' => 'Gunakan tautan verifikasi HTTPS.',
            'document.max' => 'Ukuran berkas maksimal 2 MB.',
        ];
    }
}
