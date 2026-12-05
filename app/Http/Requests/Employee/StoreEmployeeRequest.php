<?php

namespace App\Http\Requests\Employee;

use App\Http\Requests\Employee\Concerns\ValidatesDivisionPosition;
use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeRequest extends FormRequest
{
    use ValidatesDivisionPosition;

    public function authorize(): bool
    {
        return $this->user()?->isEmployeeManager() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            ...$this->divisionPositionRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'Username sudah terdaftar. Gunakan username lain.',
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
            'password.min' => 'Password minimal 6 karakter.',
            'division_id.required' => 'Bidang divisi wajib dipilih untuk karyawan dan pimpinan.',
            'job_position_id.required' => 'Jabatan pekerjaan wajib dipilih sesuai bidangnya.',
            'avatar.image' => 'Foto profil harus berupa gambar (JPG, PNG, WEBP).',
        ];
    }
}
