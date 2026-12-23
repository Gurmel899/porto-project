<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        $image = ['image', 'mimes:jpg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'];
        $text = ['nullable', 'string', 'max:4000'];

        return [
            'title' => ['required', 'string', 'max:120', Rule::unique('projects')->ignore($this->route('project')?->id)],
            'category' => ['required', 'string', 'max:40', 'not_in:Semua'],
            'description' => ['required', 'string', 'max:600'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'status' => ['required', Rule::in(['Selesai', 'Dalam pengembangan', 'Pemeliharaan'])],
            'stack' => ['nullable', 'string', 'max:255'],
            'problem' => $text, 'solution' => $text, 'outcome' => $text,
            'github_url' => ['nullable', 'url:https', 'max:1000', 'regex:~^https://github\.com/~i'],
            'demo_url' => ['nullable', 'url:http,https', 'max:1000'],
            'position' => ['required', 'integer', 'between:0,99999'],
            'published' => ['required', 'boolean'], 'featured' => ['required', 'boolean'],
            'skills' => ['array', 'max:50', Rule::exists('skills', 'id')],
            'skills.*' => ['integer', 'distinct'],
            'cover' => ['nullable', ...$image], 'remove_cover' => ['boolean'],
            'images' => ['array', 'max:8'], 'images.*' => $image,
            'remove' => ['array', 'max:8'], 'remove.*' => ['integer', 'distinct', Rule::in(array_keys($this->route('project')?->gallery ?? []))],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $files = $this->file('images', []);
            if (count($this->route('project')?->gallery ?? []) - count($this->input('remove', [])) + count($files) > 8) {
                $validator->errors()->add('images', 'Galeri maksimal 8 gambar.');
            }
            if (collect($files)->push($this->file('cover'))->filter()->sum(fn ($file) => $file->getSize()) > 7 * 1024 * 1024) {
                $validator->errors()->add('images', 'Total unggahan maksimal 7 MB.');
            }
        }];
    }
}
