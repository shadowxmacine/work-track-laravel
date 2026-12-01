<?php

namespace App\Http\Requests\Overtime;

use Illuminate\Foundation\Http\FormRequest;

class StoreOvertimeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'overtime_date' => ['required', 'date'],
            'started_at' => ['required', 'date_format:H:i'],
            'ended_at' => ['required', 'date_format:H:i'],
            'agenda' => ['required', 'string', 'max:255'],
            'official_note' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Pilih karyawan yang diberi jam lembur.',
            'overtime_date.required' => 'Tanggal lembur wajib diisi.',
            'started_at.required' => 'Jam datang wajib diisi.',
            'ended_at.required' => 'Jam pulang wajib diisi.',
            'agenda.required' => 'Agenda lembur wajib diisi.',
            'official_note.required' => 'Nota dinas wajib diisi.',
        ];
    }
}
