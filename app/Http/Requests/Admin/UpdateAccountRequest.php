<?php

namespace App\Http\Requests\Admin;

use App\Rules\SafePasswordLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->user())],
            'current_password' => ['required', 'string', 'max:255', 'current_password'],
            'password' => ['nullable', 'string', 'min:12', 'max:72', 'confirmed', new SafePasswordLength],
        ];
    }
}
