<?php

namespace App\Http\Requests\Boss;

use App\Enums\CareerLevel;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreJobPositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isBoss() ?? false;
    }

    public function rules(): array
    {
        return [
            'division_id' => ['required', 'exists:divisions,id'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'career_level' => ['required', Rule::enum(CareerLevel::class)],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('job_positions', 'name')
                    ->where('division_id', $this->input('division_id'))
                    ->where('role', $this->input('role')),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $role = UserRole::tryFrom((string) $this->input('role'));
                $level = CareerLevel::tryFrom((string) $this->input('career_level'));

                if ($role && $level && $level->defaultRole() !== $role) {
                    $validator->errors()->add(
                        'career_level',
                        'Jenjang level harus sesuai dengan tingkat role yang dipilih ('.$role->careerLevel()->shortLabel().').'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'division_id.required' => 'Pilih bidang divisi terlebih dahulu.',
            'role.required' => 'Pilih tingkat role.',
            'career_level.required' => 'Pilih jenjang level jabatan.',
            'name.required' => 'Nama jabatan baru wajib diisi.',
            'name.unique' => 'Jabatan ini sudah ada pada bidang dan role yang dipilih.',
        ];
    }
}
