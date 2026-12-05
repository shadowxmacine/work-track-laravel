<?php

namespace App\Http\Requests\Boss;

use App\Enums\CareerLevel;
use App\Enums\UserRole;
use App\Models\Division;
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
                $division = Division::find($this->integer('division_id'));

                if ($role && $level && $role->level() !== $level->numericLevel()) {
                    $validator->errors()->add(
                        'career_level',
                        'Jenjang level harus sesuai dengan tingkat role yang dipilih ('.$role->careerLevel()->shortLabel().').'
                    );
                }

                if ($role && $division && ! $division->allowsRole($role)) {
                    $validator->errors()->add(
                        'role',
                        "Role {$role->label()} tidak cocok untuk bidang {$division->name}."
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
