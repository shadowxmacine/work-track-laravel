<?php

namespace App\Http\Requests\Boss;

use Illuminate\Foundation\Http\FormRequest;

class StoreDivisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isBoss() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'unique:divisions,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama bidang / divisi wajib diisi.',
            'name.unique' => 'Bidang / divisi ini sudah terdaftar.',
        ];
    }
}
