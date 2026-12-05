<?php

namespace App\Http\Requests\Employee;

use App\Http\Requests\Employee\Concerns\ValidatesDivisionPosition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    use ValidatesDivisionPosition;

    public function authorize(): bool
    {
        return $this->user()?->isEmployeeManager() ?? false;
    }

    public function rules(): array
    {
        $employeeId = $this->route('employee')?->id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'username')->ignore($employeeId)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($employeeId)],
            'password' => ['nullable', 'string', 'min:6'],
            ...$this->divisionPositionRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'division_id.required' => 'Bidang divisi wajib dipilih untuk karyawan dan pimpinan.',
            'job_position_id.required' => 'Jabatan pekerjaan wajib dipilih sesuai bidangnya.',
        ];
    }
}
