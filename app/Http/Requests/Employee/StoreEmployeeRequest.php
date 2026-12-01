<?php

namespace App\Http\Requests\Employee;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'job_title' => ['required', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'Username sudah terdaftar. Gunakan username lain.',
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
            'password.min' => 'Password minimal 6 karakter.',
            'job_title.required' => 'Nama jabatan wajib diisi.',
            'avatar.image' => 'Foto profil harus berupa gambar (JPG, PNG, WEBP).',
        ];
    }
}
