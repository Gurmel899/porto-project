<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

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
        ];
    }

    public function messages(): array
    {
        return [
            'ended_at.after_or_equal' => 'Bulan selesai tidak boleh lebih awal dari bulan mulai.',
            'started_at.after_or_equal' => 'Gunakan tahun mulai 1900 atau setelahnya.',
            '*.date_format' => 'Masukkan bulan dalam format YYYY-MM.',
        ];
    }

    public function entryData(): array
    {
        $data = $this->validated();
        $data['started_at'] .= '-01';
        $data['ended_at'] = ! empty($data['ended_at']) ? $data['ended_at'].'-01' : null;

        return $data;
    }
}
