<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TimelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'organization' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:100'],
            'started_at' => ['required', 'date_format:Y-m', 'after_or_equal:1900-01'],
            'ended_at' => ['nullable', 'date_format:Y-m', 'after_or_equal:started_at'],
            'description' => ['nullable', 'string', 'max:2000'],
            'position' => ['required', 'integer', 'between:0,9999'],
            'published' => ['required', 'boolean'],
            'document' => $this->route('kind') === 'work'
                ? ['nullable', 'file', 'mimetypes:application/pdf,image/jpeg,image/png,image/webp', 'extensions:pdf,jpg,jpeg,png,webp', 'max:2048']
                : ['prohibited'],
            'document_public' => $this->route('kind') === 'work' ? ['sometimes', 'boolean'] : ['prohibited'],
            'remove_document' => $this->route('kind') === 'work' ? ['sometimes', 'boolean'] : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'document.mimetypes' => 'Gunakan berkas PDF, JPG, PNG, atau WebP.',
            'document.extensions' => 'Ekstensi berkas harus PDF, JPG, JPEG, PNG, atau WebP.',
            'document.max' => 'Ukuran berkas maksimal 2 MB.',
            'ended_at.after_or_equal' => 'Bulan selesai tidak boleh lebih awal dari bulan mulai.',
            'started_at.after_or_equal' => 'Gunakan tahun mulai 1900 atau setelahnya.',
            '*.date_format' => 'Masukkan bulan dalam format YYYY-MM.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->boolean('remove_document') && $this->hasFile('document')) {
                    $validator->errors()->add('document', 'Pilih unggah pengganti atau hapus dokumen, bukan keduanya.');
                }
            },
        ];
    }

    public function entryData(): array
    {
        $data = $this->safe()->except(['document', 'document_public', 'remove_document']);
        $data['started_at'] .= '-01';
        $data['ended_at'] = ! empty($data['ended_at']) ? $data['ended_at'].'-01' : null;

        return $data;
    }
}
