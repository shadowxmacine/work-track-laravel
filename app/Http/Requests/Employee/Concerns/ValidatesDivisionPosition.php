<?php

namespace App\Http\Requests\Employee\Concerns;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\JobPosition;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesDivisionPosition
{
    protected function divisionPositionRules(): array
    {
        return [
            'employee_code' => ['sometimes', 'nullable', 'string', 'max:30'],
            'gender' => ['sometimes', 'nullable', Rule::in(['L', 'P'])],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'employment_type' => ['sometimes', 'nullable', Rule::enum(EmploymentType::class)],
            'joined_at' => ['sometimes', 'nullable', 'date'],
            'contract_ends_at' => ['sometimes', 'nullable', 'date', Rule::when($this->filled('joined_at'), ['after_or_equal:joined_at'])],
            'annual_leave_quota' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:30'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'division_id' => ['required', 'exists:divisions,id'],
            'job_position_id' => ['required', 'exists:job_positions,id'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $roleValue = $this->input('role');
                $actor = $this->user();

                if ($roleValue && $actor) {
                    $targetRole = UserRole::tryFrom($roleValue);
                    if ($targetRole && ! $actor->role->canManageRole($targetRole)) {
                        $validator->errors()->add(
                            'role',
                            'Anda tidak memiliki wewenang untuk menetapkan role '.$targetRole->label().'.'
                        );
                    }
                }

                $position = JobPosition::with('division')->find($this->integer('job_position_id'));
                if (! $position) {
                    return;
                }

                if ($position->division_id !== $this->integer('division_id') || $position->role->value !== $roleValue) {
                    $validator->errors()->add(
                        'job_position_id',
                        'Jabatan pekerjaan harus sesuai dengan Role dan Bidang Divisi yang dipilih.'
                    );
                }

                $targetRole = UserRole::tryFrom((string) $roleValue);
                if ($targetRole && $position->division && ! $position->division->allowsRole($targetRole)) {
                    $validator->errors()->add(
                        'role',
                        "Role {$targetRole->label()} tidak diperbolehkan pada bidang {$position->division->name}."
                    );
                }
            },
        ];
    }
}
