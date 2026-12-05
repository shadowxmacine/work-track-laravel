<?php

namespace App\Http\Requests\Boss;

use App\Models\Division;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'scope' => ['nullable', 'string', Rule::in(array_keys(Division::SCOPES))],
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
